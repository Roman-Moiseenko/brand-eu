<?php

namespace App\Modules\Shop\Infrastructure\Observers;

use App\Modules\Catalog\Infrastructure\Models\Brand;
use App\Modules\Shop\Infrastructure\Persistence\CacheInvalidationRegistry;

class BrandCacheObserver
{
    public function __construct(
        private CacheInvalidationRegistry $registry
    ) {}

    public function saved(Brand $brand): void
    {
        $this->registry->forgetBrand($brand->id);
    }

    public function deleted(Brand $brand): void
    {
        $this->registry->forgetBrand($brand->id);
    }
}
