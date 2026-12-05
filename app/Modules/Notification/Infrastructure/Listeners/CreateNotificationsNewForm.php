<?php

namespace App\Modules\Notification\Infrastructure\Listeners;

use App\Modules\Mail\Entity\MailTemplateRegistry;
use App\Modules\Notification\Application\Actions\Max\CreateMaxNotificationUseCase;
use App\Modules\Notification\Application\Actions\Telegram\CreateTelegramNotificationUseCase;
use App\Modules\Order\Application\Actions\ViewOrderUseCase;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use App\Modules\Shared\Infrastructure\Events\LeadFormCollected;
use NotificationChannels\Max\Exceptions\CouldNotSendNotification;

readonly class CreateNotificationsNewForm
{
    /**
     * Create the event listener.
     */
    public function __construct(
        private MailServiceInterface              $mailService,
        private CreateMaxNotificationUseCase      $maxNotificationUseCase,
        private CreateTelegramNotificationUseCase $telegramNotificationUseCase,

    )
    {
    }

    /**
     * Handle the event.
     * @throws CouldNotSendNotification
     */
    public function handle(LeadFormCollected $form): void
    {

        $leadData = $form->leadData;

        $template = MailTemplateRegistry::get('lead.form');
        $data = $leadData->data;

        $this->mailService->send(
            $template,
            ['data' => $data,],
            new Recipient(email: config('mail.notification.address'), clientId: null)
        );

        $strings[] = 'Форма обратной связи';
        $strings[] = $leadData->data['form'];
        unset($leadData->data['form']);
        unset($leadData->data['agreement']);
        foreach ($leadData->data as $key => $value)
            $strings[] = $key . ': ' . $value;

        //Уведомления в рабочие чаты
        if (config('app.env') == 'production') {
            $this->maxNotificationUseCase->execute($strings, null);
            $this->telegramNotificationUseCase->execute($strings, null);
        }
    }
}
