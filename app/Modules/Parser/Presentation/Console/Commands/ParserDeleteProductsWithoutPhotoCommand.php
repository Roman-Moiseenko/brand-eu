<?php

declare(strict_types=1);

namespace App\Modules\Parser\Presentation\Console\Commands;

use App\Console\CreatesApplication;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Parser\Infrastructure\Models\ParserProduct;
use Illuminate\Console\Command;

class ParserDeleteProductsWithoutPhotoCommand extends Command
{
    use CreatesApplication;

    protected $signature = 'parser:delete-products-without-photo';
    protected $description = 'Удаляет Product и связанный ParserProduct, если у товара нет фотографий (gallery)';

    private const string MODEL_TYPE = 'catalog.product';
    private const string PHOTO_TYPE = 'gallery';

    public function handle(): int
    {
        // Один запрос к БД: все товары без фотографий галереи (без N+1)
        $productIds = Product::query()
            ->leftJoin('photos', function ($join) {
                $join->on('photos.imageable_id', '=', 'products.id')
                    ->where('photos.model_type', '=', self::MODEL_TYPE)
                    ->where('photos.type', '=', self::PHOTO_TYPE);
            })
            ->whereNull('photos.id')
            ->pluck('products.id')
            ->all();

        if (empty($productIds)) {
            $this->info('Товаров без фотографий не найдено.');

            return self::SUCCESS;
        }

        $this->info('Найдено товаров без фотографий: ' . count($productIds));

        $deletedParserProducts = ParserProduct::whereIn('product_id', $productIds)->delete();
        $deletedProducts = Product::whereIn('id', $productIds)->forceDelete();

        $this->info(sprintf(
            'Готово. Удалено ParserProduct: %d, Product: %d.',
            $deletedParserProducts,
            $deletedProducts,
        ));

        return self::SUCCESS;
    }
}
