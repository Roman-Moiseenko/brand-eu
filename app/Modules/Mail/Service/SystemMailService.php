<?php

namespace App\Modules\Mail\Service;

use App\Modules\Mail\Job\JobSystemMail;
use App\Modules\Mail\Mailable\AbstractMailable;
use App\Modules\Mail\Entity\SystemMail;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Modules\Mail\Entity\MailTemplate;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Bus\Queueable;

class SystemMailService implements MailServiceInterface
{

    public function create(AbstractMailable $mailable, int $client_id, array $emails): SystemMail
    {


        return SystemMail::register($mailable, $client_id, $emails);
    }

    public function repeat(SystemMail $mail): void
    {

        $data['html'] = $mail->content;

        Mail::send('mail.repeat', $data, function($message) use ($mail) {
            $message->to($mail->emails, $mail->client->first_name)->subject($mail->title);

            foreach($mail->attachments as $file) {
                $message->attach($file);
            }
            $mail->count++;
            $mail->save();
        });
    }

    public function send(MailTemplate $template, array $data, Recipient $recipient, array $attachments = []): void
    {
        JobSystemMail::dispatch($template, $data, $recipient, $attachments)->onQueue(QueueName::MAIL);
    }

    public function sendJob(MailTemplate $template, array $data, Recipient $recipient, array $attachments = []): void
    {
        // Создаём стандартное Laravel-письмо «на лету», без отдельных классов
        $mail = new class($template, $data, $attachments) extends Mailable
        {
            use Queueable, SerializesModels;

            public function __construct(
                private readonly MailTemplate $template,
                private readonly array        $data,
                private readonly array        $attachmentPaths,
            ) {}

            public function envelope(): Envelope
            {
                return new Envelope(
                    from: new Address(
                        config('mail.from.address'),
                        config('mail.from.name')
                    ),
                    subject: $this->template->subject,
                );
            }

            public function content(): Content
            {
                return new Content(
                    markdown: $this->template->view,
                    with: $this->data,
                );
            }

            public function attachments(): array
            {
                return array_merge(
                    $this->template->getAttachments($this->data),
                    array_map(
                        static fn (string $path) => Attachment::fromPath($path),
                        $this->attachmentPaths,
                    ),
                );
            }
        };

        Mail::mailer('system')->to($recipient->email)->send($mail);

        // Логирование в SystemMail для статистики. Не должно ронять задачу
        // после успешной отправки письма, иначе очередь повторно отправит письмо.
        try {
            if (!is_null($recipient->clientId)) {
                SystemMail::register($mail, $recipient->clientId, [$recipient->email]);
            }
        } catch (\Throwable $e) {
            Log::error('Ошибка логирования письма в SystemMail: ' . $e->getMessage(), [
                'template' => $template->code,
                'email' => $recipient->email,
            ]);
        }
    }

}
