<?php

namespace App\Modules\Order\Application\Actions\Mail;

use App\Modules\Auth\Application\Actions\Client\ViewClientUseCase;
use App\Modules\Mail\Entity\MailTemplateRegistry;
use App\Modules\Order\Application\Actions\ViewOrderUseCase;
use App\Modules\Order\Infrastructure\Persistence\Report\InvoiceReportService;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use App\Modules\Shared\Domain\Entities\UserPermission;

readonly class SendMailOrderInvoiceUseCase
{
    public function __construct(
        private MailServiceInterface $mailService,
        private ViewClientUseCase    $clientUseCase,
        private ViewOrderUseCase     $orderUseCase,
        private InvoiceReportService $invoiceReportService,
    )
    {
    }

    public function execute(int $orderId, array|null $emails): void
    {

        $template = MailTemplateRegistry::get('order.invoice');
        $orderData = $this->orderUseCase->execute($orderId);

        //Из фронта нет данных о других email, берем от клиента
        if (empty($emails)) {
            $client = $this->clientUseCase->execute(
                $orderData->client->id,
                new UserPermission(permissions: ['auth.buyer.view'])
            );
            $emails[] = $client->email->value;
        }

        $invoice = $this->invoiceReportService->xlsx($orderId);

        foreach ($emails as $email) {
            $this->mailService->send($template,
                [
                    'order' => $orderData,
                    'linkPayment' => null,
                ],
                new Recipient(email: $email, clientId: $orderData->client->id),
                [$invoice],
            );
        }
    }
}
