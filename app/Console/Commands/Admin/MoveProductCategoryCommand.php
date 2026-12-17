<?php

declare(strict_types=1);

namespace App\Console\Commands\Admin;

use App\Modules\Catalog\Infrastructure\Models\Product;
use Illuminate\Console\Command;

/**
 * Переносит товары-«футболки» из категории 87 в категорию 24.
 *
 * Условия выборки:
 *   - main_category_id = 87 (проверяем только главную категорию);
 *   - brand_id = 4;
 *   - в названии есть слово «футболка» (без учёта регистра).
 */
class MoveProductCategoryCommand extends Command
{
    protected const FROM_CATEGORY_ID = 87;
    protected const TO_CATEGORY_ID = 24;
    protected const BRAND_ID = 4;
    protected const NAME_PATTERN = '%футболка%';

    protected $signature = 'catalog:move-category';

    protected $description = 'Перенос товаров-футболок (main_category_id=87, brand_id=4) в категорию 24';

    public function handle(): int
    {
        $query = Product::query()
            ->where('main_category_id', self::FROM_CATEGORY_ID)
            ->where('brand_id', self::BRAND_ID)
            ->whereRaw('LOWER(name) LIKE ?', [self::NAME_PATTERN]);

        $count = (clone $query)->count();

        $this->info("Найдено товаров: {$count}");

        if ($count === 0) {
            $this->warn('Товары не найдены. Ничего не изменено.');

            return self::SUCCESS;
        }

        $updated = $query->update(['main_category_id' => self::TO_CATEGORY_ID]);

        $this->info("Перенесено товаров из категории " . self::FROM_CATEGORY_ID . " в категорию " . self::TO_CATEGORY_ID . ": {$updated}");

        return self::SUCCESS;
    }
}
