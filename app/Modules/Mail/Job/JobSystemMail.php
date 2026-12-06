<?php

namespace App\Modules\Mail\Job;

use App\Modules\Mail\Entity\MailTemplate;
use App\Modules\Mail\Service\SystemMailService;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class JobSystemMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Письма не должны отправляться повторно: при ошибке после успешной
     * отправки (например, при логировании в SystemMail) очередь не должна
     * ретраить задачу и дублировать письмо клиенту.
     */
    public int $tries = 1;


    public function __construct(
        private readonly MailTemplate $template,
        private readonly array $data, private readonly
        Recipient $recipient,
        private readonly array $attachments = [],
    ){}

    public function handle(SystemMailService $mailService): void
    {
        $mailService->sendJob($this->template, $this->data, $this->recipient, $this->attachments);
    }
}
