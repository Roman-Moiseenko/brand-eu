<?php

namespace App\Modules\Shop\Application\DTOs\Entities;

use App\Modules\Shop\Application\DTOs\Elements\DimensionsData;
use App\Modules\Shop\Application\DTOs\Elements\ImageInfoData;
use App\Modules\Shop\Application\DTOs\Elements\ProductSizeData;
use App\Modules\Shop\Application\DTOs\Elements\ProductSizeWidthData;
use App\Modules\Shop\Application\DTOs\Elements\PromotionProductData;

class ProductData
{

    public function __construct(
        public int                  $id,
        public string               $name,
        public string               $slug,
        public string               $code,

        public string               $categoryName,
        /** @var ImageInfoData $images */
        public array                $images = [],

        public bool                 $isWish,
        public bool                 $inCart = false,
        public int                  $count_reviews,
        public float                $rating,
        public bool                 $isSale,
        public PromotionProductData $promotion,
        public float                $price,
        public float                $price_previous,
        public float                $public,
        public bool                 $isNew, // новый
        public string               $brandLogo,
        public string               $brandName,
        public string               $brandSlug,
        public string               $brandCountry,

        public string               $description,

        public DimensionsData       $dimensions,
        public bool                 $isRegion,
        public bool                 $isDelivery,
        public string               $short,
        public string               $care, //Уход
        public bool                 $onlyOnOrder,
        public int                  $quantity = 1,
        /**
         * Доступные размеры товара (products_sizes с is_active = true).
         *
         * Одна ось: массив ProductSizeData.
         * Две оси: массив ProductSizeWidthData (сгруппировано по ширине).
         *
         * @var ProductSizeData[]|ProductSizeWidthData[]
         */
        public array                $sizes = [],
        /** Признак двухосной размерной сетки (size + width). */
        public bool                 $twoAxes = false,
        public ?string              $publishedAt = null,
        public ?string              $updatedAt = null,


    )
    {

    }
}
