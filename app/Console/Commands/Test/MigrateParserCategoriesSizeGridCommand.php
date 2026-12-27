<?php

declare(strict_types=1);

namespace App\Console\Commands\Test;

use App\Modules\Parser\Infrastructure\Models\ParserCategory;
use Illuminate\Console\Command;

class MigrateParserCategoriesSizeGridCommand extends Command
{
    protected $signature = 'test:migrate-parser-categories-size-grid';

    protected $description = 'Замена сетки 1 на 13 у parser_categories (кроме New Balance, brand_id=2)';

    private const SOURCE_GRID_ID = 1;
    private const TARGET_GRID_ID = 13;
    private const EXCLUDED_BRAND_ID = 2;

    public function handle(): int
    {
        $updated = ParserCategory::where('size_grid_id', self::SOURCE_GRID_ID)
            ->where(function ($query) {
                $query->whereNull('brand_id')
                    ->orWhere('brand_id', '!=', self::EXCLUDED_BRAND_ID);
            })
            ->update(['size_grid_id' => self::TARGET_GRID_ID]);

        $this->info(sprintf(
            'Готово: parser_categories обновлено %d. size_grid_id=%d -> %d',
            $updated,
            self::SOURCE_GRID_ID,
            self::TARGET_GRID_ID,
        ));

        return self::SUCCESS;
    }
}
