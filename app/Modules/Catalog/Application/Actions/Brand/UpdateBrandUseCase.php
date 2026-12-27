<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions\Brand;

use App\Modules\Catalog\Application\DTOs\Brand\BrandUpdateData;
use App\Modules\Catalog\Domain\Entities\BrandEntity;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Shared\Domain\Entities\UserPermission;
use App\Modules\Shared\Domain\Exceptions\AccessDeniedException;
use App\Modules\Shared\Domain\ValueObjects\Meta;
use App\Modules\Shared\Domain\ValueObjects\Slug;

readonly class UpdateBrandUseCase
{
    public function __construct(
        private BrandRepositoryInterface $brandRepository,
    )
    {
    }

    public function execute(int $id, BrandUpdateData $dto, UserPermission $userPermission): BrandEntity
    {
        if (!$userPermission->can('catalog.product.edit')) {
            throw new AccessDeniedException();
        }

        $brand = $this->brandRepository->getById($id);

        $brand->name = trim($dto->name);
        $brand->url = $dto->url ?? '';
        $brand->description = $dto->description ?? '';
        $brand->currencyId = $dto->currencyId;
        $brand->color = $dto->color;
        $brand->country = $dto->country;
        $brand->tagLine = $dto->tagLine;
        $brand->discount = $dto->discount ?? 0;

        // Обновляем Meta
        if ($dto->metaTitle !== null || $dto->metaDescription !== null) {
            $currentMeta = $brand->meta ?? Meta::default();
            $brand->meta = new Meta(
                title: $dto->metaTitle ?? $currentMeta->getTitle(),
                description: $dto->metaDescription ?? $currentMeta->getDescription(),
            );
        }

        if (empty(trim($dto->slug ?? ''))) {
            $slug = new Slug($brand->name);
        } else {
            $slug = new Slug($dto->slug);
        }

        if ($this->brandRepository->existsSlug((string) $slug, $brand->id)) {
            $slug = new Slug((string) $slug . '-' . uniqid());
        }

        $brand->slug = $slug;

        return $this->brandRepository->save($brand);
    }
}
