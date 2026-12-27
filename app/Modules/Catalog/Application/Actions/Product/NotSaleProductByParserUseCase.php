<?php

namespace App\Modules\Catalog\Application\Actions\Product;

use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;
use App\Modules\Parser\Infrastructure\Persistence\ParserProductRepository;

readonly class NotSaleProductByParserUseCase
{

    public function __construct(
        private ParserProductRepository    $parserProductRepository,
        private ProductRepositoryInterface $productRepository,

    ){}

    public function execute(int $parserProductId): void
    {
        $parserProduct = $this->parserProductRepository->getById($parserProductId);
        $product = $this->productRepository->getById($parserProduct->productId);
        $product->notSale = true;

        $this->productRepository->save($product);

    }
}
