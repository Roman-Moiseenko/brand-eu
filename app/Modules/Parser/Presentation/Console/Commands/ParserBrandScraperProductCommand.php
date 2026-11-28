<?php

declare(strict_types=1);

namespace App\Modules\Parser\Presentation\Console\Commands;

use App\Console\CreatesApplication;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;
use App\Modules\Parser\Domain\Entities\ScraperProductEntity;
use App\Modules\Parser\Domain\Interfaces\ParserProductRepositoryInterface;
use App\Modules\Parser\Domain\Interfaces\ScraperProductRepositoryInterface;
use Illuminate\Console\Command;

class ParserBrandScraperProductCommand extends Command
{
    use CreatesApplication;

    protected $signature = 'parser:scraper-products {brand=Adidas : Название бренда}';
    protected $description = 'Создает записи ScraperProduct для товаров бренда на основе связанных ParserProduct';

    public function handle(
        BrandRepositoryInterface $brandRepository,
        ProductRepositoryInterface $productRepository,
        ParserProductRepositoryInterface $parserProductRepository,
        ScraperProductRepositoryInterface $scraperProductRepository,
    ): int {
        $brandName = (string) $this->argument('brand');

        $brand = $brandRepository->getByName($brandName);

        if ($brand === null) {
            $this->error("Бренд '{$brandName}' не найден.");

            return self::FAILURE;
        }

        $this->info(sprintf('Бренд: %s (#%d)', $brand->name, $brand->id));

        $products = $productRepository->getAllByBrandId($brand->id);
        $this->info('Найдено товаров в каталоге: ' . count($products));

        $created = 0;
        $skipped = 0;

        foreach ($products as $product) {
            $parserProduct = $parserProductRepository->getByProductId($product->id);

            if ($parserProduct === null) {
                $skipped++;
                continue;
            }

            if ($parserProduct->categoryId === null || $parserProduct->url === '') {
                $skipped++;
                continue;
            }

            if ($scraperProductRepository->existsByUrl($parserProduct->url)) {
                $skipped++;
                continue;
            }

            $scraperProductRepository->save(new ScraperProductEntity(
                parserCategoryId: $parserProduct->categoryId,
                brandId: $brand->id,
                url: $parserProduct->url,
            ));

            $created++;
        }

        $this->info(sprintf('Готово. Создано: %d, пропущено: %d.', $created, $skipped));

        return self::SUCCESS;
    }
}
