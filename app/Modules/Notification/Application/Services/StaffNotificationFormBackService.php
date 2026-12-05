<?php

namespace App\Modules\Notification\Application\Services;

use App\Modules\Mail\Entity\MailTemplateRegistry;
use App\Modules\Mail\Mailable\Inner\FormBackMail;
use App\Modules\Notification\Presentation\Views\Max\MaxFormBackNotification;
use App\Modules\Notification\Presentation\Views\Telegram\TelegramFormBackNotification;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\Max\Exceptions\CouldNotSendNotification;
use NotificationChannels\Max\MaxMessage;

class StaffNotificationFormBackService
{

    public function __construct(private MailServiceInterface $mailService)
    {
    }

    /**
     * @throws CouldNotSendNotification
     */
    public function execute(LeadSourceFormData $leadData)
    {
        //TODO Получить список контактов а) общий, б) по сотрудникам

        //TODO отправить всем сообщения через Job


        if (is_null($leadData->orderId)) {
            \Log::info('Уведомляем о новой форме !');
        } else {
            \Log::info('Уведомляем о новом заказе !');
        }
        //MAINDO - Отключить перед запуском
        return;

        if (is_null($leadData->orderId)) {
            $mail = new FormBackMail($leadData);

            $template = MailTemplateRegistry::get('lead.form');
        } else {
            //MAINDO сделать письмо
           // $mail = new OrderNewBackMail($leadData);
            $template = MailTemplateRegistry::get('lead.order');
        }
        //Отправляем письмо
        $email = config('shop.mail.notification');
        Mail::mailer('system')->to($email)->send($mail);

        //Отправляем телеграм

        // Отправка в чат по ID (например, -1001234567890 для группы)
        $chatId = '-1001234567890'; // или просто 123456789

        Notification::route('telegram', $chatId)
            ->notify(new TelegramFormBackNotification($leadData));

        //Отправляем в Max
        $maxChatId = -44555555;
        //Notification::route('max', $maxChatId)->notify(new MaxFormBackNotification($leadData));
        new MaxFormBackNotification($leadData)->toChat($maxChatId);
        //Для сотрудников new MaxFormBackNotification($leadData)->toUser($client->maxChatId);

    }
}
