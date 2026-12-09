<?php

declare(strict_types=1);

namespace App\Modules\Shop\Application\Services;

use App\Modules\Content\Application\Services\WidgetImageResolverService;
use App\Modules\Content\Domain\Interfaces\WidgetInstanceRepositoryInterface;
use App\Modules\Content\Domain\Interfaces\WidgetRepositoryInterface;
use App\Modules\Content\Domain\ValueObjects\ProductGroupType;
use App\Modules\Shared\Application\Actions\GetImageThumbByRowUseCase;
use App\Modules\Shop\Application\DTOs\Elements\WidgetPageData;
use App\Modules\Shop\Infrastructure\Persistence\CacheInvalidationRegistry;
use App\Modules\Shop\Infrastructure\Persistence\Query\ProductIndexQueryRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Обогащает WidgetPageData:
 *  - поля с format: 'widget' — заменяет ID дочерних экземпляров виджетов на WidgetPageData;
 *  - поля с format: 'product_group' — загружает товары выбранной сущности из БД
 *    и кладёт массив карточек товаров в $params['products'].
 *
 * Максимальная вложенность = 1 (у дочерних виджетов нет своих детей).
 */
final readonly class WidgetDataEnricherService
{
    public function __construct(
        private WidgetInstanceRepositoryInterface $instanceRepository,
        private WidgetRepositoryInterface $widgetRepository,
        private ProductIndexQueryRepository $productIndexQueryRepository,
        private WidgetImageResolverService $imageResolver,
        private GetImageThumbByRowUseCase $imageThumbUseCase,
    ) {}

    /**
     * Обогатить массив ContentBlockPageData.
     *
     * @param WidgetPageData $widget
     * @return WidgetPageData
     */
    public function enrich(WidgetPageData $widget): WidgetPageData
    {
        // Загружаем тип виджета, чтобы получить схему
        $widgetEntity = $this->widgetRepository->getById($widget->id);
        $schema = $widgetEntity->schema->toArray();
        $properties = $schema['properties'] ?? [];

        // Резолвим src изображений через текущий драйвер хранилища (local/s3).
        // В params изображения хранятся как {id, alt, title, description},
        // а src/url вычисляются на лету, чтобы смена хранилища не ломала виджеты.
        $params = $this->imageResolver->resolve($widget->params, $schema);

        foreach ($properties as $propName => $prop) {
            $format = $prop['format'] ?? null;

            if ($format === 'widget') {
                $childId = $params[$propName] ?? null;
                if ($childId === null) {
                    continue;
                }

                $childInstance = $this->instanceRepository->getById((int) $childId);
                if ($childInstance === null) {
                    continue;
                }

                $childWidget = $this->widgetRepository->getById($childInstance->widgetId);

                $params[$propName] = new WidgetPageData(
                    id: $childInstance->id,
                    category: $childWidget->category->getValue(),
                    slug: $childWidget->slug,
                    params: $this->imageResolver->resolve(
                        $childInstance->params,
                        $childWidget->schema->toArray(),
                    ),
                );

                continue;
            }

            if ($format === 'product_group') {
                $params['products'] = $this->loadGroupProducts($params[$propName] ?? null);
            }

            if ($format === 'brand') {
                $params[$propName] = $this->loadBrand($params[$propName] ?? null);
            }

            if ($format === 'brand_products') {
                $params[$propName] = $this->loadBrandProducts($params[$propName] ?? null);
            }

            if ($format === 'category') {
                $params[$propName] = $this->loadCategoryCard($params[$propName] ?? null);
            }

            // Массив брендов: поле type=array, элементы которого имеют format: 'brand'.
            // Обогащаем каждый элемент через loadBrand(), чтобы в шаблоне были доступны
            // url, country, tag_line, color и count.
            if (($prop['type'] ?? null) === 'array' && ($prop['items']['format'] ?? null) === 'brand') {
                $rawItems = $params[$propName] ?? [];
                $params[$propName] = is_array($rawItems)
                    ? array_map(fn (mixed $item): array => is_array($item) ? $this->loadBrand($item) : [], $rawItems)
                    : [];
            }

            // Массив карточек сущностей (категории/группы/акции и т.п.): обогащаем каждый элемент.
            if (($prop['type'] ?? null) === 'array' && ($prop['items']['format'] ?? null) === 'category') {
                $rawItems = $params[$propName] ?? [];
                $params[$propName] = is_array($rawItems)
                    ? array_map(fn (mixed $item): array => is_array($item) ? $this->loadCategoryCard($item) : [], $rawItems)
                    : [];
            }

            // Массив брендов с товарами (format: 'brand_products'): обогащаем каждый элемент,
            // чтобы в шаблоне был доступен массив 'categories' с товарами по категориям.
            if (($prop['type'] ?? null) === 'array' && ($prop['items']['format'] ?? null) === 'brand_products') {
                $rawItems = $params[$propName] ?? [];
                $params[$propName] = is_array($rawItems)
                    ? array_map(fn (mixed $item): array => is_array($item) ? $this->loadBrandProducts($item) : [], $rawItems)
                    : [];
            }
        }


        return new WidgetPageData(
            id: $widget->id,
            category: $widget->category,
            slug: $widget->slug,
            params: $params,
        );
    }

    /**
     * Загружает товары сущности «Группа товаров» (category, room, group, promotion, series).
     *
     * @param array|null $group Параметры группы: entity_type, entity_id, title, limit
     * @return array<int, array<string, mixed>> Массив карточек товаров
     */
    private function loadGroupProducts(?array $group): array
    {
        if (!$group || empty($group['entity_type']) || empty($group['entity_id'])) {
            return [];
        }

        $modelClass = ProductGroupType::modelClass((string) $group['entity_type']);
        if ($modelClass === null) {
            return [];
        }

        $entity = $modelClass::find((int) $group['entity_id']);
        if ($entity === null) {
            return [];
        }

        $limit = max(0, (int) ($group['limit'] ?? 0));

        $products = $entity->products()
            ->where('products.published', true)
            ->when($limit > 0, fn ($query) => $query->limit($limit))
            ->get();

        $ids = $products->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($ids)) {
            return [];
        }

        return $this->productIndexQueryRepository->loadSimpleProductCards($ids);
    }

    /**
     * Загружает данные выбранного бренда для виджета формата 'brand'.
     * Параметры url, name, country, tag_line, color, count заполняются автоматически.
     *
     * @param array|null $brandValue Параметры бренда: id
     * @return array<string, mixed>
     */
    private function loadBrand(?array $brandValue): array
    {
        $brandId = (int) ($brandValue['id'] ?? 0);
        if ($brandId <= 0) {
            return $brandValue ?? [];
        }

        $key = str_replace('{id}', (string) $brandId, CacheInvalidationRegistry::BRAND_WIDGET_DATA);

        return Cache::remember(
            $key,
            now()->addDay(),
            function () use ($brandId): array {
                $brand = DB::table('brands')->where('id', $brandId)->first();
                if ($brand === null) {
                    return [];
                }

                $count = DB::table('products')
                    ->where('brand_id', $brandId)
                    ->where('published', true)
                    ->whereNull('deleted_at')
                    ->count();

                return [
                    'id' => (int) $brand->id,
                    'url' => route('shop.brand.view', ['slug' => $brand->slug]),
                    'name' => $brand->name,
                    'country' => $brand->country ?? '',
                    'tag_line' => $brand->tag_line ?? '',
                    'color' => $brand->color ?? '',
                    'count' => (int) $count,
                ];
            }
        );
    }

    /**
     * Загружает данные бренда и его товары по категориям для виджета формата 'brand_products'.
     *
     * @param array|null $brandValue Параметры бренда: id
     * @return array<string, mixed>
     */
    private function loadBrandProducts(?array $brandValue): array
    {
        $brandId = (int) ($brandValue['id'] ?? 0);
        if ($brandId <= 0) {
            return $brandValue ?? [];
        }

        $key = str_replace('{id}', (string) $brandId, CacheInvalidationRegistry::BRAND_WIDGET_PRODUCTS_ID);

        return Cache::remember(
            $key,
            now()->addDay(),
            function () use ($brandId): array {
                $brand = DB::table('brands')->where('id', $brandId)->first();
                if ($brand === null) {
                    return [];
                }

                return [
                    'id' => (int) $brand->id,
                    'url' => route('shop.brand.view', ['slug' => $brand->slug]),
                    'name' => $brand->name,
                    'country' => $brand->country ?? '',
                    'tag_line' => $brand->tag_line ?? '',
                    'color' => $brand->color ?? '',
                    'categories' => $this->loadBrandCategories($brandId),
                ];
            }
        );
    }

    /**
     * Категории верхнего уровня (parent_id = null).
     * Для каждой категории — последние 5 товаров бренда (включая товары дочерних категорий).
     * Пустые категории возвращаются с products = [], чтобы на фронте можно было
     * показать все категории и отключить те, где нет товаров.
     *
     * @return array<int, array{id: int, name: string, slug: string, url: string, products: array}>
     */
    private function loadBrandCategories(int $brandId): array
    {
        $categories = DB::table('categories')
            ->whereNull('categories.parent_id')
            ->where('categories.published', true)
            ->orderBy('categories._lft')
            ->get(['id', 'name', 'slug', '_lft', '_rgt']);

        $result = [];

        foreach ($categories as $category) {
            $productIds = DB::table('products')
                ->where('products.brand_id', $brandId)
                ->where('products.published', true)
                ->whereNull('products.deleted_at')
                ->where(function ($query) use ($category) {
                    $query->whereExists(function ($sub) use ($category) {
                        $sub->select(DB::raw(1))
                            ->from('categories as cat')
                            ->whereColumn('cat.id', 'products.main_category_id')
                            ->where('cat._lft', '>=', $category->_lft)
                            ->where('cat._rgt', '<=', $category->_rgt);
                    })->orWhereExists(function ($sub) use ($category) {
                        $sub->select(DB::raw(1))
                            ->from('categories_products as cp')
                            ->join('categories as cat', 'cat.id', '=', 'cp.category_id')
                            ->whereColumn('cp.product_id', 'products.id')
                            ->where('cat._lft', '>=', $category->_lft)
                            ->where('cat._rgt', '<=', $category->_rgt);
                    });
                })
                ->orderByDesc('products.id')
                ->limit(5)
                ->pluck('products.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $result[] = [
                'id' => (int) $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'url' => route('shop.category.view', ['slug' => $category->slug, 'brands[]' => $brandId]),
                'products' => empty($productIds)
                    ? []
                    : $this->productIndexQueryRepository->loadSimpleProductCards($productIds),
            ];
        }

        return $result;
    }

    /**
     * Загружает карточку сущности (категория, комната, группа, акция, серия) для формата 'category'.
     * Автоматически подставляются image, name, url; поле description остаётся пользовательским.
     *
     * @param array|null $card Параметры карточки: entity_type, entity_id, title, description
     * @return array<string, mixed>
     */
    private function loadCategoryCard(?array $card): array
    {
        if (!$card || empty($card['entity_type']) || empty($card['entity_id'])) {
            return $card ?? [];
        }

        $entityType = (string) $card['entity_type'];
        $entityId = (int) $card['entity_id'];

        $modelClass = ProductGroupType::modelClass($entityType);
        if ($modelClass === null) {
            return $card;
        }

        $entity = $modelClass::find($entityId);
        if ($entity === null) {
            return $card;
        }

        $slug = (string) ($entity->slug ?? '');

        // array_merge($card, ...) сохраняет пользовательские доп. поля карточки
        // (например, description), не перезаписывая их.
        return array_merge($card, [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'title' => $entity->name ?? ($card['title'] ?? ''),
            'name' => $entity->name ?? '',
            'url' => $this->buildCategoryUrl($entityType, $slug),
            'image' => $this->loadEntityImage($entityType, $entityId),
        ]);
    }

    /**
     * URL страницы сущности по её типу и slug.
     */
    private function buildCategoryUrl(string $entityType, string $slug): ?string
    {
        if ($slug === '') {
            return null;
        }

        return match ($entityType) {
            ProductGroupType::CATEGORY => route('shop.category.view', ['slug' => $slug]),
            ProductGroupType::ROOM => route('shop.room.view', ['slug' => $slug]),
            ProductGroupType::GROUP => route('shop.group.view', ['slug' => $slug]),
            ProductGroupType::PROMOTION => route('shop.promotion.view', ['slug' => $slug]),
            default => null,
        };
    }

    /**
     * URL изображения сущности (photos: model_type + imageable_id + type=image).
     */
    private function loadEntityImage(string $modelType, int $entityId): string
    {
        $photo = DB::table('photos')
            ->where('imageable_id', $entityId)
            ->where('model_type', $modelType)
            ->where('type', 'image')
            ->select('id', 'file', 'model_type', 'imageable_id')
            ->first();

        if ($photo === null || empty($photo->file) || empty($photo->id)) {
            return '';
        }

        $row = new \stdClass();
        $row->photo_id = $photo->id;
        $row->photo_file = $photo->file;
        $row->model_type = $photo->model_type;
        $row->id = $entityId;

        return $this->imageThumbUseCase->execute($row);
    }
}
