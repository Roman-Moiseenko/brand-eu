<?php

namespace App\Modules\Shop\Infrastructure\Observers;

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Shop\Infrastructure\Persistence\CacheInvalidationRegistry;

class ProductCacheObserver
{
    public function __construct(
        private readonly CacheInvalidationRegistry $registry
    ) {}

    public function saved(Product $product): void
    {
        $this->registry->forgetSitemap();
        $this->forgetBrandWidgets($product);
    }

    public function deleted(Product $product): void
    {
        $this->registry->forgetSitemap();
        $this->forgetBrandWidgets($product);
    }

    /**
     * Сброс кеша виджетов бренда, к которому относится товар.
     * Кеш списка брендов (brand_widget_data) сбрасывается тоже, т.к. содержит count товаров.
     */
    private function forgetBrandWidgets(Product $product): void
    {
        if (!empty($product->brand_id)) {
            $this->registry->forgetBrandWidgets((int) $product->brand_id);
        }
    }
}
