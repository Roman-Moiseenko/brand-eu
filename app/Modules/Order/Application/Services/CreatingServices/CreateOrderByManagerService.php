<?php

namespace App\Modules\Order\Application\Services\CreatingServices;

use App\Modules\Lead\Application\Actions\SetManagerLeadFromOrderUseCase;
use App\Modules\Lead\Application\Actions\SetStatusLeadFromOrderUseCase;
use App\Modules\Lead\Domain\ValueObjects\LeadStatusValue;
use App\Modules\Order\Application\Actions\Order\CreateOrderUseCase;
use App\Modules\Order\Application\Actions\Order\SetStatusOrderUseCase;
use App\Modules\Order\Application\Actions\OrderLogger\CreateOrderLoggerUseCase;
use App\Modules\Order\Application\DTOs\Order\StatusOrderAssignData;
use App\Modules\Order\Application\DTOs\OrderLogger\OrderLoggerCreateData;
use App\Modules\Order\Domain\Entities\OrderEntity;
use App\Modules\Order\Domain\ValueObjects\OrderStatus;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceOrderData;
use App\Modules\Shared\Application\Interfaces\TransactionManagerInterface;
use App\Modules\Shared\Domain\Entities\UserPermission;
use App\Modules\Shared\Domain\Exceptions\AccessDeniedException;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;
use App\Modules\Shared\Infrastructure\Events\LeadOrderCollected;
use Illuminate\Events\Dispatcher;

readonly class CreateOrderByManagerService
{

    public function __construct(
        private SetStatusOrderUseCase          $setStatusOrderUseCase,
        private Dispatcher                     $dispatcher,
        private CreateOrderUseCase             $createOrderUseCase,
        private SetStatusLeadFromOrderUseCase  $leadFromOrderUseCase,
        private SetManagerLeadFromOrderUseCase $setManagerLeadUseCase,
        private CreateOrderLoggerUseCase       $loggerUseCase,
        private TransactionManagerInterface    $transactionManager,
    )
    {
    }

    public function execute(int|null $clientId, int $staffId, UserPermission $permission): ?OrderEntity
    {
        if (!$permission->can('order.order.create')) throw new AccessDeniedException();

        return $this->transactionManager->execute(function () use ($clientId, $staffId, $permission) {

            //1. Создаем Заказ
            $orderEntity = $this->createOrderUseCase->execute($clientId, $staffId, $permission);

            //2. Создаем Лид (т.к. у заказа есть менеджер, лид присвоится ему)
            $leadData = new LeadSourceOrderData(
                id: $orderEntity->id,
                able: 'order.order',
                orderId: $orderEntity->id,
                clientId: $clientId,
            );
            $this->dispatcher->dispatch(new LeadOrderCollected($leadData));
            //3. Меняем статус на в работе
            $dto = new StatusOrderAssignData($orderEntity->id, OrderStatus::inWork());
            $this->setStatusOrderUseCase->execute($dto);
            //4. Меняем статус лиду
            $this->leadFromOrderUseCase->execute($dto->orderId, LeadStatusValue::IN_WORK);
            //5. Устанавливаем менеджера лиду
            $this->setManagerLeadUseCase->execute($orderEntity->id, $staffId);
            //6. Записываем лог
            $log = new OrderLoggerCreateData(action: 'Заказ создан менеджером');
            $this->loggerUseCase->execute($orderEntity->id, $log);
            return $orderEntity;
        });

    }

}
