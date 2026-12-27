<?php

declare(strict_types=1);

namespace App\Console\Commands\Test;

use App\Modules\Catalog\Domain\Entities\ProductSizeEntity;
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

    private const CHUNK_SIZE = 200;

    public function handle(): int
    {
        $productIds = DB::table('products')
            ->where('size_grid_id', self::SOURCE_GRID_ID)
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

        foreach (array_chunk($productIds, self::CHUNK_SIZE) as $chunk) {
            DB::transaction(function () use ($chunk, &$deleted, &$updated): void {
                // 1. Читаем варианты размеров через query builder (без гидрации Eloquent-моделей)
                $rows = DB::table('products_sizes')
                    ->whereIn('product_id', $chunk)
                    ->orderBy('id')
                    ->get(['id', 'product_id', 'values']);

                $byProduct = [];
                foreach ($rows as $row) {
                    $byProduct[(int) $row->product_id][] = $row;
                }

                $deleteIds = [];
                $updateRows = [];

                foreach ($byProduct as $sizes) {
                    $seen = [];

                    foreach ($sizes as $size) {
                        $values = json_decode($size->values, true);
                        $values = is_array($values) ? $values : [];

                        $width = $values['width'] ?? null;
                        unset($values['width']);

                        // Полноты B, 2E и любые другие кроме D — удаляем
                        if ($width !== null && $width !== self::KEEP_WIDTH) {
                            $deleteIds[] = (int) $size->id;
                            continue;
                        }

                        // D (и записи без width) — оставляем, но уже без width;
                        // если получается дубль — оставляем первую, остальные удаляем
                        $key = ProductSizeEntity::keyFromValues($values);

                        if (isset($seen[$key])) {
                            $deleteIds[] = (int) $size->id;
                            continue;
                        }

                        $seen[$key] = true;
                        $updateRows[] = ['id' => (int) $size->id, 'values' => $values];
                    }
                }

                // 2. Удаляем позиции B/2E и дубли, обнуляя их stock
                if ($deleteIds !== []) {
                    DB::table('stock')
                        ->whereIn('products_sizes_id', $deleteIds)
                        ->update(['products_sizes_id' => null]);

                    DB::table('products_sizes')
                        ->whereIn('id', $deleteIds)
                        ->delete();

                    $deleted += count($deleteIds);
                }

                // 3. Перезаписываем values оставшихся позиций без width
                foreach ($updateRows as $upd) {
                    DB::table('products_sizes')
                        ->where('id', $upd['id'])
                        ->update(['values' => json_encode($upd['values'], JSON_UNESCAPED_UNICODE)]);

                    $updated++;
                }

                // 4. Переключаем размерную сетку у товаров этой порции
                DB::table('products')
                    ->whereIn('id', $chunk)
                    ->update(['size_grid_id' => self::TARGET_GRID_ID]);

                unset($rows, $byProduct, $deleteIds, $updateRows);
            });

            $bar->advance(count($chunk));
        }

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
}
