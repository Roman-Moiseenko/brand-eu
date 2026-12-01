<?php

namespace App\Console\Commands\Test;

use App\Console\CreatesApplication;
use App\Modules\Mail\Entity\MailTemplateRegistry;
use App\Modules\Shared\Application\Interfaces\Mail\MailServiceInterface;
use App\Modules\Shared\Domain\Entities\Mail\Recipient;
use Illuminate\Console\Command;

class MailTestCommand extends Command
{
    use CreatesApplication;


    protected $signature = 'mail:test {email? : Адрес получателя тестового письма}';
    protected $description = 'Тестируем работу почты';

    public function handle(MailServiceInterface $mailService): int
    {
        $email = $this->argument('email') ?? 'saint_johnny@mail.ru';

        $this->line('Используемый сервис почты: ' . get_class($mailService));

        $system = config('mail.mailers.system', []);
        $password = $system['password'] ?? null;
        $this->table(
            ['Параметр', 'Значение'],
            [
                ['mailer', 'system'],
                ['host', $system['host'] ?? '(не задан)'],
                ['port', $system['port'] ?? '(не задан)'],
                ['encryption', $system['encryption'] ?? '(не задана)'],
                ['username', $system['username'] ?? '(пусто)'],
                ['password', $password ? '(задан, ' . strlen($password) . ' симв.)' : '(пусто)'],
                ['from', config('mail.from.address') . ' / ' . config('mail.from.name')],
            ]
        );

        try {
            $template = MailTemplateRegistry::get('test');
            $mailService->send(
                $template,
                [],
                new Recipient(email: $email, clientId: null)
            );

            $this->info("Письмо отправлено на {$email}");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            \Log::warning($e->getMessage());
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}

