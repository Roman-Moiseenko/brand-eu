<?php

declare(strict_types=1);

namespace App\Console\Commands\Test;

use App\Modules\Accounting\Infrastructure\Models\Stock;
use App\Modules\Catalog\Domain\Entities\ProductSizeEntity;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\ProductSize;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateProductsSizeGridCommand extends Command
{
    protected $signature = 'test:migrate-products-size-grid';

    protected $description = 'Замена сетки 1 на 13 у товаров (кроме New Balance, brand_id=2): products.size_grid_id=13, в products_sizes убираем width (B/2E удаляем, D оставляем)';

    private const SOURCE_GRID_ID = 1;
    private const TARGET_GRID_ID = 13;
    private const EXCLUDED_BRAND_ID = 2;
    private const KEEP_WIDTH = 'D';

    public function handle(): int
    {
        $productIds = Product::where('size_grid_id', self::SOURCE_GRID_ID)
            ->where(function ($query) {
                $query->whereNull('brand_id')
                    ->orWhere('brand_id', '!=', self::EXCLUDED_BRAND_ID);
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        if ($productIds === []) {
            $this->info('Нет товаров для миграции.');
            return self::SUCCESS;
        }

        $this->info('Найдено товаров: ' . count($productIds));

        $deleted = 0;
        $updated = 0;

        $bar = $this->output->createProgressBar(count($productIds));
        $bar->start();

        DB::transaction(function () use ($productIds, $bar, &$deleted, &$updated): void {
            // 1. Переключаем размерную сетку товаров
            Product::whereIn('id', $productIds)
                ->update(['size_grid_id' => self::TARGET_GRID_ID]);

            foreach (array_chunk($productIds, 500) as $chunk) {
                $groups = ProductSize::whereIn('product_id', $chunk)
                    ->orderBy('id')
                    ->get()
                    ->groupBy('product_id');

                foreach ($groups as $sizes) {
                    [$deleteIds, $updateRows] = $this->processSizes($sizes);

                    if ($deleteIds !== []) {
                        Stock::whereIn('products_sizes_id', $deleteIds)
                            ->update(['products_sizes_id' => null]);
                        ProductSize::whereIn('id', $deleteIds)->delete();
                        $deleted += count($deleteIds);
                    }

                    foreach ($updateRows as $id => $values) {
                        ProductSize::where('id', $id)->update(['values' => $values]);
                        $updated++;
                    }
                }

                $bar->advance(count($chunk));
            }
        });

        $bar->finish();

        $this->newLine();
        $this->info(sprintf(
            'Готово: size_grid_id=%d -> %d. Обновлено размеров: %d, удалено позиций (B/2E/дубли): %d',
            self::SOURCE_GRID_ID,
            self::TARGET_GRID_ID,
            $updated,
            $deleted,
        ));

        return self::SUCCESS;
    }

    /**
     * Для одного товара определяем, какие позиции удалить (width B/2E или дубли),
     * а какие оставить с удалённым ключом width.
     *
     * @param \Illuminate\Support\Collection<int, ProductSize> $sizes
     * @return array{0: int[], 1: array<int, array<string, string>>}
     */
    private function processSizes($sizes): array
    {
        $deleteIds = [];
        $updateRows = [];
        $seenKeys = [];

        foreach ($sizes as $size) {
            $values = is_array($size->values) ? $size->values : [];
            $width = $values['width'] ?? null;
            unset($values['width']);

            // B, 2E и любые другие полноты, кроме D — удаляем
            if ($width !== null && $width !== self::KEEP_WIDTH) {
                $deleteIds[] = $size->id;
                continue;
            }

            // D (и записи без width) — оставляем, но уже без width;
            // если после удаления width получается дубль — оставляем первую, остальные удаляем
            $key = ProductSizeEntity::keyFromValues($values);

            if (isset($seenKeys[$key])) {
                $deleteIds[] = $size->id;
                continue;
            }

            $seenKeys[$key] = true;
            $updateRows[$size->id] = $values;
        }

        return [$deleteIds, $updateRows];
    }
}
