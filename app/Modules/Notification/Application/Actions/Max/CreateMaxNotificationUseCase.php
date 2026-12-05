<?php

namespace App\Modules\Notification\Application\Actions\Max;

use App\Modules\Notification\Presentation\Views\Max\MaxFormBackNotification;
use App\Modules\Shared\Application\DTOs\Lead\LeadSourceFormData;
use NotificationChannels\Max\MaxMessage;

class CreateMaxNotificationUseCase
{
    public function execute(array $strings, ?string $button): void
    {
        $maxChatId = config('shop.max-chat-id');
        if (empty($maxChatId)) return;
        $message = '';
        foreach ($strings as $string) {
            $message .= '<p><b>'  .$string . '</b></p>';
        }
        if (!is_null($button))
        $message .= '<p><a href="' . $button . '">Перейти</a></p>';

        MaxMessage::create($message)->html()->toChat($maxChatId)->send();
    }

}
