<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs\Brand;

use App\Modules\Catalog\Domain\Entities\BrandEntity;
use Spatie\LaravelData\Data;

class BrandViewData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $url,
        public readonly ?string $description,
        public readonly ?int $currencyId,
        public readonly ?string $parserClass,

        public readonly ?string $color,
        public readonly ?string $country,
        public readonly ?string $tagLine,
        public readonly int $discount,
        public readonly ?array $meta = null,

    )
    {
    }

    public static function fromEntity(BrandEntity $brand): self
    {
        return new self(
            id: $brand->id,
            name: $brand->name,
            slug: (string) $brand->slug,
            url: $brand->url ?: null,
            description: $brand->description ?: null,
            currencyId: $brand->currencyId,
            parserClass: $brand->parserClass,
            color: $brand->color ?: null,
            country: $brand->country ?: null,
            tagLine: $brand->tagLine ?: null,
            discount: $brand->discount,
            meta: $brand->meta ? [
                'title' => $brand->meta->getTitle(),
                'description' => $brand->meta->getDescription(),
            ] : null,
        );
    }
}
