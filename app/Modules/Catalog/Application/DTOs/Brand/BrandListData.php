<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs\Brand;

use App\Modules\Catalog\Domain\Entities\BrandEntity;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

class BrandListData extends Data
{
    public function __construct(
        #[Required, Numeric]
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $parser = null,
        public readonly ?string $slug = null,
        public readonly ?string $country = null,
        public readonly ?string $tag_line = null,
        public readonly ?string $color = null,
    )
    {
    }

    public static function fromEntity(BrandEntity $entity): self
    {
        return new self(
            id: $entity->id,
            name: $entity->name,
            parser: $entity->parserClass,
            slug: (string) $entity->slug,
            country: $entity->country,
            tag_line: $entity->tagLine,
            color: $entity->color,
        );
    }

    /**
     * @param BrandEntity[] $entities
     * @return self[]
     */
    public static function fromEntityArray(array $entities): array
    {
        return array_map(fn(BrandEntity $entity) => self::fromEntity($entity), $entities);
    }
}
