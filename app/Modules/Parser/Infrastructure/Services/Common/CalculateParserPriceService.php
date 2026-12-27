<?php

namespace App\Modules\Parser\Infrastructure\Services\Common;

use App\Modules\Accounting\Application\Actions\ProductPrice\SetPriceUseCase;
use App\Modules\Accounting\Application\DTOs\ProductPrice\SetProductPriceData;
use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Catalog\Application\Actions\Brand\GetBrandByProductUseCase;
use App\Modules\Setting\Entity\Settings;

readonly class CalculateParserPriceService
{

    public function __construct(
        private SetPriceUseCase $setPriceUseCase,
        private Settings $settings,
        private GetBrandByProductUseCase $getBrandByProductUseCase,
    )
    {

    }

    /**
     * @param float $priceSell
     * @param int $productId
     * @param int|null $currency - на будущее, когда будут не только злоты
     * @return void
     */
    public function execute(float $priceSell, int $productId, ?int $currency = null): void
    {
        //TODO получаем бренд по $productId
        // $ratioRetail умножаем на коэфициент из бренда

        $brand = $this->getBrandByProductUseCase->execute($productId);

        $ratioRetail = $this->settings->parser->parser_coefficient;
        $ratioCost = $this->settings->parser->parser_cost;
        $retail = (int)ceil($priceSell * $ratioRetail);
        $minimal = (int)ceil($priceSell * $ratioCost);
        $cost = (int)ceil($priceSell * $ratioCost);


        $dto = new SetProductPriceData($productId, $retail, PriceType::RETAIL);
        $this->setPriceUseCase->execute($dto);

        $dto = new SetProductPriceData($productId, $minimal, PriceType::MINIMAL);
        $this->setPriceUseCase->execute($dto);

        $dto = new SetProductPriceData($productId, $cost, PriceType::COST);
        $this->setPriceUseCase->execute($dto);

    }
}
