<?php

namespace App\Modules\Catalog\Infrastructure\Job;

use App\Modules\Catalog\Domain\Entities\SizeGridEntity;
use App\Modules\Catalog\Domain\Interfaces\ProductSizeRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class JobRebuildProduct implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        readonly private int $productId,
        readonly private SizeGridEntity $grid,
    )
    {
    }


    public function handle(ProductSizeRepositoryInterface $productSizeRepository,): void
    {
        $productSizeRepository->rebuildForProduct($this->productId, $this->grid, []);
    }
}
