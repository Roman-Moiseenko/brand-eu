<?php

namespace App\Modules\Order\Application\Services\StatusServices;

use App\Modules\Lead\Application\Actions\SetStatusLeadFromOrderUseCase;
use App\Modules\Lead\Domain\ValueObjects\LeadStatusValue;
use App\Modules\Order\Application\Actions\Order\SetStatusOrderUseCase;
use App\Modules\Order\Application\Actions\OrderLogger\CreateOrderLoggerUseCase;
use App\Modules\Order\Application\DTOs\Order\StatusOrderAssignData;
use App\Modules\Order\Application\DTOs\OrderLogger\OrderLoggerCreateData;
use App\Modules\Order\Domain\ValueObjects\OrderStatus;
use App\Modules\Shared\Application\Interfaces\TransactionManagerInterface;
use App\Modules\Shared\Domain\Entities\UserPermission;
use App\Modules\Shared\Domain\Exceptions\AccessDeniedException;

readonly class StatusCompletedOrderService
{
    public function __construct(
        private TransactionManagerInterface $transactionManager,
        private SetStatusOrderUseCase $statusOrderUseCase,
        private SetStatusLeadFromOrderUseCase $leadFromOrderUseCase,
        private CreateOrderLoggerUseCase $loggerUseCase,
    ){}

    public function execute(int $orderId, UserPermission $permission): void
    {
        if (!$permission->can('order.order.edit')) throw new AccessDeniedException();

        $this->transactionManager->execute(function () use ($orderId) {
            //1. Логируем до смены статуса: для завершённого заказа логирование запрещено
            $log = new OrderLoggerCreateData(action: 'Заказ завершен');
            $this->loggerUseCase->execute($orderId, $log);

            //2. Меняем статус
            $dto = new StatusOrderAssignData($orderId, OrderStatus::completed());

            $this->statusOrderUseCase->execute($dto);
            $this->leadFromOrderUseCase->execute($dto->orderId, LeadStatusValue::COMPLETED);
        });

        //MAINDO 2. Отправка Письма клиенту, что заказ Завершен
        //$this->sendMailReturnOrderClientUseCase->execute($orderId, $email);

    }
}
