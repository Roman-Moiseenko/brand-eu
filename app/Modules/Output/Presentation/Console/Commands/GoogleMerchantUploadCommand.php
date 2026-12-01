<?php

declare(strict_types=1);

namespace App\Modules\Output\Presentation\Console\Commands;

use App\Modules\Output\Application\Services\GoogleMerchantUploadService;
use App\Modules\Output\Infrastructure\Jobs\GoogleMerchantUploadJob;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Illuminate\Console\Command;

class GoogleMerchantUploadCommand extends Command
{
    protected $signature = 'output:google-merchant
                            {--test= : Тестовый режим: без значения — один товар, число — количество товаров}';

    protected $description = 'Загрузка всех товаров в Google Merchant';

    private const int CHUNK_SIZE = 100;

    public function __construct(
        private readonly GoogleMerchantUploadService $uploadService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $test = $this->option('test');

        if ($test !== null) {
            return $this->handleTest($test);
        }

        // Полная выгрузка: разбиваем товары на чанки по 100 и ставим задачи в очередь photo.
        $productIds = $this->uploadService->getProductIds();
        $chunks = array_chunk($productIds, self::CHUNK_SIZE);

        foreach ($chunks as $chunk) {
            GoogleMerchantUploadJob::dispatch($chunk)->onQueue(QueueName::PHOTO);
        }

        $this->info(sprintf(
            'Товаров к выгрузке: %d. Поставлено задач в очередь "%s": %d.',
            count($productIds),
            QueueName::PHOTO,
            count($chunks),
        ));

        return self::SUCCESS;
    }

    private function handleTest(mixed $test): int
    {
        if ($test === true || $test === '') {
            $limit = 1;
            $this->info('Тестовый режим: загрузка одного товара...');
        } else {
            $limit = max(0, (int) $test);
            $this->info(sprintf('Тестовый режим: загрузка %d товаров...', $limit));
        }

        $productIds = $this->uploadService->getProductIds($limit);
        $results = $this->uploadService->uploadByIds($productIds);

        foreach ($results as $result) {
            $status = $result['ok'] ? 'OK' : 'ERROR';

            $this->line(sprintf('[%s] %s — %s', $status, $result['id'], $result['title']));
            $this->line(json_encode(
                $result['response'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT,
            ));
        }

        $this->info(sprintf('Загружено записей: %d', count($results)));

        return self::SUCCESS;
    }
}
