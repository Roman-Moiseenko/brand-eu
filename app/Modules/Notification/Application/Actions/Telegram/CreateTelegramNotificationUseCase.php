<?php

namespace App\Modules\Notification\Application\Actions\Telegram;

use App\Modules\Notification\Presentation\Views\Telegram\TelegramFormBackNotification;
use App\Modules\Setting\Entity\Settings;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class CreateTelegramNotificationUseCase
{

    public function execute(array $strings, ?string $button)
    {
        //$chatId = '-1001234567890'; // или просто 123456789

        $chatId = config('shop.telegram-chat-id');
        if (empty($chatId)) return;
        $message = '';
        foreach ($strings as $string) {
            $message .= $string . "\n\r";
        }

        $tg =TelegramMessage::create()->content($message);
        if (!is_null($button)) {
            $tg->button('Перейти', $button, 1);
        }

        $tg->to($chatId)->send();

    }
}
