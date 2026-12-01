<?php

declare(strict_types=1);

namespace App\Modules\Output\Presentation\Console\Commands;

use App\Modules\Output\Application\Services\GoogleMerchantUploadService;
use Illuminate\Console\Command;

class GoogleMerchantRegisterCommand extends Command
{
    protected $signature = 'output:google-merchant-register';

    protected $description = 'Регистрация GCP-проекта сервисного аккаунта в Merchant Center (registerGcp)';

    public function __construct(
        private readonly GoogleMerchantUploadService $uploadService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->uploadService->registerGcp();

        if ($result['ok']) {
            $this->info('GCP-проект успешно зарегистрирован в Merchant Center.');
        } else {
            $this->error(sprintf('Ошибка регистрации (HTTP %d).', $result['status']));
        }

        $this->line(json_encode(
            $result['body'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT,
        ));

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
