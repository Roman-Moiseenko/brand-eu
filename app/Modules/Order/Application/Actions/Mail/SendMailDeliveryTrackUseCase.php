<?php

namespace App\Modules\Order\Application\Actions\Mail;

use App\Modules\Auth\Application\Actions\Client\ViewClientUseCase;
use App\Modules\Mail\Entity\MailTemplateRegistry;
use App\Modules\Order\Application\Actions\ViewOrderUseCase;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use App\Modules\Shared\Domain\Entities\UserPermission;

readonly class SendMailDeliveryTrackUseCase
{
    public function __construct(
        private MailServiceInterface $mailService,
        private ViewClientUseCase    $clientUseCase,
        private ViewOrderUseCase     $orderUseCase,
    )
    {
    }

    public function execute(int $orderId, string $service, string $track): void
    {
        $template = MailTemplateRegistry::get('order.track');
        $orderData = $this->orderUseCase->execute($orderId);

        //Из фронта нет данных о других email, берем от клиента

        $client = $this->clientUseCase->execute(
            $orderData->client->id,
            new UserPermission(permissions: ['auth.buyer.view'])
        );
        $email = $client->email->value;


        $this->mailService->send($template,
            [
                'order' => $orderData,
                'service' => $service,
                'track' => $track,
            ],
            new Recipient(email: $email, clientId: $orderData->client->id)
        );

    }
}
