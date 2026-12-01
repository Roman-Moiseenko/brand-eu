<?php

declare(strict_types=1);

namespace App\Modules\Output\Infrastructure\Jobs;

use App\Modules\Output\Application\Services\GoogleMerchantUploadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Загружает порцию товаров в Google Merchant.
 *
 * Конструктор получает массив ID товаров (чанк), чтобы задачу можно было
 * ставить в очередь и обрабатывать параллельно.
 */
class GoogleMerchantUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param int[] $productIds
     */
    public function __construct(
        private readonly array $productIds,
    ) {}

    public function handle(GoogleMerchantUploadService $uploadService): void
    {
        $uploadService->uploadByIds($this->productIds);
    }
}
