<?php

namespace App\Modules\Order\Application\Services\StatusServices;

use App\Modules\Lead\Application\Actions\SetStatusLeadFromOrderUseCase;
use App\Modules\Lead\Domain\ValueObjects\LeadStatusValue;
use App\Modules\Order\Application\Actions\Mail\SendMailDeliveryTrackUseCase;
use App\Modules\Order\Application\Actions\Order\SetStatusOrderUseCase;
use App\Modules\Order\Application\Actions\OrderLogger\CreateOrderLoggerUseCase;
use App\Modules\Order\Application\DTOs\Order\StatusOrderAssignData;
use App\Modules\Order\Application\DTOs\OrderLogger\OrderLoggerCreateData;
use App\Modules\Order\Domain\Interfaces\OrderRepositoryInterface;
use App\Modules\Order\Domain\ValueObjects\OrderStatus;
use App\Modules\Shared\Application\Interfaces\TransactionManagerInterface;
use App\Modules\Shared\Domain\Entities\UserPermission;
use App\Modules\Shared\Domain\Exceptions\AccessDeniedException;

readonly class StatusDeliveryOrderService
{
    public function __construct(
        private TransactionManagerInterface $transactionManager,
        private SendMailDeliveryTrackUseCase $sendDeliveryTrackUseCase,
        private SetStatusOrderUseCase $statusOrderUseCase,
        private SetStatusLeadFromOrderUseCase $leadFromOrderUseCase,
        private OrderRepositoryInterface $repository,
        private CreateOrderLoggerUseCase $loggerUseCase,
    ){}

    public function execute(int $orderId, string $service, string $track, UserPermission $permission): void
    {
        if (!$permission->can('order.order.edit')) throw new AccessDeniedException();

        $this->transactionManager->execute(function () use ($orderId, $service, $track) {

            $orderEntity = $this->repository->getById($orderId);

            if ($orderEntity->status->value->getValue() != OrderStatus::PAID)
                throw new \DomainException('Не верный статус');

            //1. Меняем статус
            $dto = new StatusOrderAssignData($orderId, OrderStatus::delivery());

            $this->statusOrderUseCase->execute($dto);

            $this->leadFromOrderUseCase->execute($dto->orderId, LeadStatusValue::DELIVERY);

            $log = new OrderLoggerCreateData(action: 'Заказ отправлен клиенту', object: $service, value: $track);
            $this->loggerUseCase->execute($orderEntity->id, $log);
        });


        //2. Отправка Счета клиенту
        $this->sendDeliveryTrackUseCase->execute($orderId, $service, $track);
    }


}
