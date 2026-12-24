<?php

namespace App\Modules\Catalog\Application\Services;

use App\Modules\Catalog\Domain\Entities\ModificationEntity;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use App\Modules\Catalog\Domain\Interfaces\AttributeRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\ModificationRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\AttributeName;

/**
 * Создать модификацию по атрибуту "Цвет" и добавить в неё базовый товар.
 */
readonly class CreateModificationByProductService
{

    public function __construct(
        private ModificationRepositoryInterface $modificationRepository,
        private AttributeRepositoryInterface    $attributeRepository,
        private ModificationValuesResolver      $modificationValuesResolver, )
    {
    }

    public function byColor(ProductEntity $product): ?ModificationEntity
    {
        // Повторный прогон парсера: модификация с именем товара уже могла быть
        // создана ранее, но не нашлась по product_id (товар пересоздан/связь потеряна).
        $existing = $this->modificationRepository->findByName($product->name);
        if ($existing !== null) {
            return $existing;
        }

        $color = $this->attributeRepository->findByName(AttributeName::COLOR);
        if ($color === null || $color->id === null) {
            return null;
        }

        $attributes = [$color->id];

        $entity = ModificationEntity::create(
            name: $product->name,
            attributes: $attributes,
        );

        $values = $this->modificationValuesResolver->forProduct(
            productId: $product->id,
            attributes: $attributes,
        );

        $entity->addProduct($product->id, $values->toArray(), primary: true);

        return $this->modificationRepository->save($entity);
    }
}
