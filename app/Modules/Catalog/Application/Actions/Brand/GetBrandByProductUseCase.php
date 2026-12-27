<?php

namespace App\Modules\Catalog\Application\Actions\Brand;

use App\Modules\Catalog\Domain\Entities\BrandEntity;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;

class GetBrandByProductUseCase
{

    public function __construct(private BrandRepositoryInterface $repository)
    {
    }

    public function execute(int $productId): BrandEntity
    {

    }
}
