<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence;

use App\Modules\Catalog\Application\DTOs\Brand\FilterBrandIndexData;
use App\Modules\Catalog\Domain\Entities\BrandEntity;
use App\Modules\Catalog\Domain\Interfaces\BrandRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Models\Brand;
use App\Modules\Shared\Domain\ValueObjects\Meta;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;

class BrandRepository implements BrandRepositoryInterface
{
    /**
     * @return BrandEntity[]
     */
    public function getAll(): array
    {
        $models = Brand::orderBy('sort')->orderBy('name')->get();

        return $models->map(fn(Brand $model) => $this->hydrate($model))->toArray();
    }

    public function getById(int $id): BrandEntity
    {
        $model = Brand::find($id);

        if (!$model) {
            throw new ModelNotFoundException("Brand with id {$id} not found");
        }

        return $this->hydrate($model);
    }

    public function save(BrandEntity $brand): BrandEntity
    {
        $model = $brand->id
            ? Brand::findOrFail($brand->id)
            : new Brand();

        $model->name = $brand->name;
        $model->slug = (string) $brand->slug;
        $model->description = $brand->description;
        $model->country = $brand->country;
        $model->tag_line = $brand->tagLine;
        $model->sort = $brand->sort;
        $model->color = $brand->color;

        $model->url = $brand->url;
        $model->currency_id = $brand->currencyId;
        $model->parser_class = $brand->parserClass;
        $model->meta = $brand->meta ? [
            'title' => $brand->meta->getTitle(),
            'description' => $brand->meta->getDescription(),
        ] : [];

        $model->save();

        return $this->hydrate($model->fresh());
    }

    public function delete(int $id): void
    {
        $model = Brand::find($id);

        if (!$model) {
            throw new ModelNotFoundException("Brand with id {$id} not found");
        }

        $model->delete();
    }

    public function hasProducts(int $id): bool
    {
        $model = Brand::find($id);

        if (!$model) {
            throw new ModelNotFoundException("Brand with id {$id} not found");
        }

        return $model->products()->exists();
    }

    public function getByName(string $name): ?BrandEntity
    {
        $model = Brand::whereRaw('LOWER(name) = LOWER(?)', [trim($name)])->first();

        if (!$model) {
            return null;
        }

        return $this->hydrate($model);
    }

    public function getBySlug(string $slug): ?BrandEntity
    {
        $model = Brand::where('slug', $slug)->first();

        if (!$model) {
            return null;
        }

        return $this->hydrate($model);
    }

    /**
     * @return BrandEntity[]
     */
    public function searchByName(string $name): array
    {
        $models = Brand::orderBy('name')
            ->whereRaw("LOWER(name) LIKE LOWER(?)", ["%{$name}%"])
            ->get();

        return $models->map(fn(Brand $model) => $this->hydrate($model))->toArray();
    }

    public function getIkeaId(): int
    {
        $model = Brand::where('name', BrandEntity::IKEA)->first();

        if (!$model) {
            throw new ModelNotFoundException("Brand '" . BrandEntity::IKEA . "' not found");
        }

        return $model->id;
    }

    public function getNbId(): int
    {
        $model = Brand::where('name', BrandEntity::NB)->first();

        if (!$model) {
            throw new ModelNotFoundException("Brand '" . BrandEntity::NB . "' not found");
        }

        return $model->id;
    }

    public function existsSlug(string $slug, ?int $excludeId = null): bool
    {
        $query = Brand::where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    private function hydrate(Brand $model): BrandEntity
    {
        $entity = new BrandEntity(
            name: $model->name,
            description: $model->description ?? '',
            url: $model->url ?? '',
            slug: new Slug($model->slug ?: $model->name),
        );

        $entity->id = $model->id;
        $entity->currencyId = $model->currency_id;
        $entity->parserClass = $model->parser_class;
        $entity->tagLine = $model->tag_line ?? '';
        $entity->country = $model->country ?? '';
        $entity->sort = $model->sort ?? 0;
        $entity->color = $model->color ?? '';

        $metaData = is_array($model->meta) ? $model->meta : [];
        $entity->meta = new Meta(
            title: $metaData['title'] ?? '',
            description: $metaData['description'] ?? '',
        );

        return $entity;
    }

    public function moveUp(int $id): void
    {
        $orderedIds = $this->getOrderedIds();
        $index = array_search($id, $orderedIds, true);

        if ($index === false || $index === 0) {
            return;
        }

        [$orderedIds[$index], $orderedIds[$index - 1]] = [$orderedIds[$index - 1], $orderedIds[$index]];

        $this->applyOrder($orderedIds);
    }

    public function moveDown(int $id): void
    {
        $orderedIds = $this->getOrderedIds();
        $index = array_search($id, $orderedIds, true);

        if ($index === false || $index === count($orderedIds) - 1) {
            return;
        }

        [$orderedIds[$index], $orderedIds[$index + 1]] = [$orderedIds[$index + 1], $orderedIds[$index]];

        $this->applyOrder($orderedIds);
    }

    /**
     * Текущий порядок брендов (по sort, затем по id).
     *
     * @return int[]
     */
    private function getOrderedIds(): array
    {
        return Brand::orderBy('sort')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    /**
     * Массовая перестройка порядка: перенумеровывает sort по позиции в списке.
     *
     * @param int[] $orderedIds
     */
    private function applyOrder(array $orderedIds): void
    {
        $models = Brand::whereIn('id', $orderedIds)->get()->keyBy('id');

        foreach ($orderedIds as $position => $brandId) {
            $model = $models->get($brandId);

            if ($model === null) {
                continue;
            }

            $model->sort = $position;
            $model->save();
        }
    }

    public function filteredPaginated(FilterBrandIndexData $filter): LengthAwarePaginator
    {
        $query = Brand::withCount('products')->orderBy('sort')->orderBy('id');

        $filter->count = 0;

        if (!is_null($filter->name) && trim($filter->name) !== '') {
            $name = trim($filter->name);
            $query->where('name', 'like', "%{$name}%");
            $filter->count++;
        }

        return $query->paginate($filter->perPage)
            ->through(fn(Brand $model) => $this->hydrate($model));
    }
}
