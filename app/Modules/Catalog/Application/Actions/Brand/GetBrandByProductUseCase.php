<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions\Brand;

use App\Modules\Catalog\Domain\Entities\BrandEntity;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;

readonly class GetBrandByProductUseCase
{
    public function __construct(
        private BrandRepositoryInterface $brandRepository,
        private ProductRepositoryInterface $productRepository,
    )
    {
    }

    public function execute(int $productId): BrandEntity
    {
        $product = $this->productRepository->getById($productId);

        return $this->brandRepository->getById($product->brandId);
    }
}
