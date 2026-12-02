<?php

declare(strict_types=1);

namespace App\Modules\Output\Infrastructure\Persistence\Query;

use App\Modules\Accounting\Domain\Interfaces\TraderRepositoryInterface;
use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Catalog\Domain\ValueObjects\AttributeName;
use App\Modules\Catalog\Domain\ValueObjects\AttributeType;
use App\Modules\Catalog\Infrastructure\Models\Category;
use App\Modules\Discount\Domain\ValueObjects\PromotionStatus;
use App\Modules\Output\Application\DTOs\Feed\FeedCategoryData;
use App\Modules\Output\Application\DTOs\Feed\FeedInfoData;
use App\Modules\Output\Application\DTOs\Feed\FeedProductData;
use App\Modules\Output\Application\DTOs\Feed\FeedProductParamData;
use App\Modules\Output\Domain\Entities\FeedEntity;
use App\Modules\Shared\Domain\ValueObjects\PhotoType;
use App\Modules\Shared\Infrastructure\Services\PhotoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Репозиторий чтения данных для выгрузки фида.
 *
 * Собирает товары из всех связанных с фидом сущностей (товары, теги,
 * категории, комнаты, группы, акции) с минимизацией N+1 и кеширует
 * результат на сутки. Карточки товаров, цены, акции и файлы галереи
 * загружаются одним SQL-запросом.
 */
class FeedExportQueryRepository
{
    private const string PHOTO_MODEL_TYPE = 'catalog.product';

    public function __construct(
        private readonly PhotoService $photoService,
        private readonly TraderRepositoryInterface $traderRepository,
    ) {}

    /**
     * @return array{info: array, products: FeedProductData[], categories: array}
     */
    public function compute(FeedEntity $feed): array
    {
        $info = $this->getInfo($feed);

        $ins = $this->getProductIds($feed, true);
        $outs = $this->getProductIds($feed, false);
        $ids = array_values(array_diff($ins, $outs));

        $products = $this->productsToArray($ids, $feed->priceMin, $feed->priceMax);

        $categoryIds = array_values(array_unique(array_filter(array_map(
            static fn (FeedProductData $product) => $product->category,
            $products,
        ))));

        return [
            'info' => $info,
            'products' => $products,
            'categories' => $this->categoriesToArray($categoryIds),
        ];
    }

    /**
     * @return array{info: array, products: FeedProductData[], categories: array}
     */
    public function computeAllPublished(): array
    {
        set_time_limit(0);
        $info = $this->getInfo();

        $products = $this->productsToArray();
        $categoryIds = array_values(array_unique(array_filter(array_map(
            static fn (FeedProductData $product) => $product->category,
            $products,
        ))));

        return [
            'info' => $info,
            'products' => $products,
            'categories' => $this->categoriesToArray($categoryIds),
        ];
    }

    /**
     * @return int[]
     */
    private function getProductIds(FeedEntity $feed, bool $in): array
    {
        $products = $in ? $feed->productsIn : $feed->productsOut;
        $tags = $in ? $feed->tagsIn : $feed->tagsOut;
        $categories = $in ? $feed->categoriesIn : $feed->categoriesOut;
        $rooms = $in ? $feed->roomsIn : $feed->roomsOut;
        $groups = $in ? $feed->groupsIn : $feed->groupsOut;
        $promotions = $in ? $feed->promotionsIn : $feed->promotionsOut;

        if (!$products && !$tags && !$categories && !$rooms && !$groups && !$promotions) {
            return [];
        }

        return DB::table('products')
            ->select('products.id')
            ->whereNull('products.deleted_at')
            ->where(function ($query) use ($products, $tags, $categories, $rooms, $groups, $promotions) {
                if ($products) {
                    $query->whereIn('products.id', $products);
                }
                if ($tags) {
                    $query->orWhereExists(fn ($q) => $q
                        ->selectRaw('1')
                        ->from('tags_products')
                        ->whereColumn('tags_products.product_id', 'products.id')
                        ->whereIn('tags_products.tag_id', $tags));
                }
                if ($categories) {
                    $query->orWhereExists(fn ($q) => $q
                        ->selectRaw('1')
                        ->from('categories_products')
                        ->whereColumn('categories_products.product_id', 'products.id')
                        ->whereIn('categories_products.category_id', $categories));
                    $query->orWhereIn('products.main_category_id', $categories);
                }
                if ($rooms) {
                    $query->orWhereExists(fn ($q) => $q
                        ->selectRaw('1')
                        ->from('rooms_products')
                        ->whereColumn('rooms_products.product_id', 'products.id')
                        ->whereIn('rooms_products.room_id', $rooms));
                }
                if ($groups) {
                    $query->orWhereExists(fn ($q) => $q
                        ->selectRaw('1')
                        ->from('groups_products')
                        ->whereColumn('groups_products.product_id', 'products.id')
                        ->whereIn('groups_products.group_id', $groups));
                }
                if ($promotions) {
                    $query->orWhereExists(fn ($q) => $q
                        ->selectRaw('1')
                        ->from('promotions_products')
                        ->whereColumn('promotions_products.product_id', 'products.id')
                        ->whereIn('promotions_products.promotion_id', $promotions));
                }
            })
            ->pluck('products.id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param int[]|null $ids Если null — берём все опубликованные товары.
     * @return FeedProductData[]
     */
    private function productsToArray(?array $ids = null, ?int $priceMin = null, ?int $priceMax = null): array
    {
        if ($ids !== null && empty($ids)) {
            return [];
        }

        $rows = $this->loadFeedProducts($ids);

        $rowIds = array_map(static fn (object $row) => (int) $row->id, $rows);

        $attributeRows = $this->attributeRows($rowIds);
        $variantNames = $this->variantNames($attributeRows);
        $roomNames = $this->roomNames($rowIds);

        $result = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $isSale = !(bool) $row->not_sale;
            $regular = $isSale ? (float) ($row->price ?? 0) : 0.0;
            $previous = $isSale ? (float) ($row->price_previous ?? 0) : 0.0;

            $promoPrice = (float) ($row->promotion_price ?? 0);

            // При действующей акции цена по акции выводится как основная,
            // базовая цена уходит в oldprice.
            $price = $promoPrice > 0 ? $promoPrice : $regular;

            // Фильтр по цене, если задан.
            if ($priceMin !== null && $price < $priceMin) {
                continue;
            }
            if ($priceMax !== null && $price > $priceMax) {
                continue;
            }

            $result[] = new FeedProductData(
                id: $id,
                name: $row->name,
                description: $row->description ?? '',
                images: $this->galleryUrls($id, $row->gallery_files ?? []),
                url: route('shop.product.view', $row->slug),
                price: $price,
                preprice: $promoPrice > 0 ? $regular : $previous,
                category: $row->main_category_id !== null ? (int) $row->main_category_id : null,
                store: true,
                pickup: true,
                delivery: true,
                code: (string) $row->code,
                params: $this->buildParams($id, $row, $attributeRows, $variantNames, $roomNames),
            );
        }

        return $result;
    }

    /**
     * Загружает одной выборкой все данные товаров, необходимые для FeedProductData:
     * карточку, розничную цену, предыдущую цену, цену активной акции и файлы галереи.
     *
     * @param int[]|null $ids Если null — берём все опубликованные товары.
     * @return object[]
     */
    private function loadFeedProducts(?array $ids = null): array
    {
        $retail = PriceType::RETAIL;
        $started = PromotionStatus::STARTED;
        $gallery = PhotoType::GALLERY;

        $query = DB::table('products')
            ->leftJoin('photos as gallery_photo', function ($join) use ($gallery) {
                $join->on('gallery_photo.imageable_id', '=', 'products.id')
                    ->where('gallery_photo.model_type', '=', self::PHOTO_MODEL_TYPE)
                    ->where('gallery_photo.type', '=', $gallery);
            })
            ->whereNull('products.deleted_at');

        if ($ids !== null) {
            $query->whereIn('products.id', $ids);
        } else {
            $query->where('products.published', true);
        }

        $rows = $query
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.code',
                'products.description',
                'products.main_category_id',
                'products.dimensions',
                'products.not_sale',
                'gallery_photo.file as gallery_file',
                DB::raw("(SELECT pp.amount FROM product_prices pp WHERE pp.product_id = products.id AND pp.type = '{$retail}' ORDER BY pp.id DESC LIMIT 1) as price"),
                DB::raw("(SELECT pp2.amount FROM product_prices pp2 WHERE pp2.product_id = products.id AND pp2.type = '{$retail}' AND pp2.id < (SELECT MAX(pp3.id) FROM product_prices pp3 WHERE pp3.product_id = products.id AND pp3.type = '{$retail}') ORDER BY pp2.id DESC LIMIT 1) as price_previous"),
                DB::raw("(SELECT promotions_products.price FROM promotions_products JOIN promotions ON promotions.id = promotions_products.promotion_id WHERE promotions_products.product_id = products.id AND promotions.status = '{$started}' AND promotions.start_at <= NOW() AND (promotions.finish_at IS NULL OR promotions.finish_at >= NOW()) ORDER BY promotions_products.promotion_id DESC LIMIT 1) as promotion_price"),
            )
            ->orderBy('products.id')
            ->orderBy('gallery_photo.sort')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;

            if (!isset($result[$id])) {
                $row->gallery_files = [];
                $result[$id] = $row;
            }

            if ($row->gallery_file !== null && $row->gallery_file !== '') {
                $result[$id]->gallery_files[] = $row->gallery_file;
            }
        }

        return array_values($result);
    }

    /**
     * @param string[] $files
     * @return string[]
     */
    private function galleryUrls(int $id, array $files): array
    {
        return array_values(array_filter(array_map(
            fn ($file) => $this->photoService->getUploadUrl(self::PHOTO_MODEL_TYPE, $id, (string) $file),
            $files,
        )));
    }

    /**
     * Атрибуты «Цвет» и «Материал» для списка товаров.
     *
     * @param int[] $ids
     * @return Collection<int, Collection<int, object>>
     */
    private function attributeRows(array $ids): Collection
    {
        return DB::table('attributes_products')
            ->join('attributes', 'attributes.id', '=', 'attributes_products.attribute_id')
            ->whereIn('attributes_products.product_id', $ids)
            ->whereIn('attributes.name', [AttributeName::COLOR, AttributeName::MATERIAL])
            ->select(
                'attributes_products.product_id',
                'attributes.id as attribute_id',
                'attributes.name',
                'attributes.type',
                'attributes_products.value',
            )
            ->get()
            ->groupBy('product_id');
    }

    /**
     * Имена вариантов атрибутов по id варианта.
     *
     * @param Collection<int, Collection<int, object>> $attributeRows
     * @return Collection<int, string>
     */
    private function variantNames(Collection $attributeRows): Collection
    {
        $variantIds = [];
        foreach ($attributeRows as $rows) {
            foreach ($rows as $row) {
                if ($row->type !== AttributeType::TYPE_VARIANT) {
                    continue;
                }

                $value = json_decode($row->value, true);
                foreach (is_array($value) ? $value : [$value] as $variantId) {
                    if ($variantId !== null && $variantId !== '') {
                        $variantIds[] = (int) $variantId;
                    }
                }
            }
        }

        if (empty($variantIds)) {
            return collect();
        }

        return DB::table('attribute_variants')
            ->whereIn('id', array_values(array_unique($variantIds)))
            ->pluck('name', 'id');
    }

    /**
     * Названия комнат для списка товаров.
     *
     * @param int[] $ids
     * @return Collection<int, Collection<int, string>>
     */
    private function roomNames(array $ids): Collection
    {
        return DB::table('rooms_products')
            ->join('rooms', 'rooms.id', '=', 'rooms_products.room_id')
            ->whereIn('rooms_products.product_id', $ids)
            ->select('rooms_products.product_id', 'rooms.name')
            ->orderBy('rooms.name')
            ->get()
            ->groupBy('product_id')
            ->map(fn (Collection $rooms) => $rooms->pluck('name')->values());
    }

    /**
     * @param Collection<int, Collection<int, object>> $attributeRows
     * @param Collection<int, string> $variantNames
     * @param Collection<int, Collection<int, string>> $roomNames
     * @return FeedProductParamData[]
     */
    private function buildParams(
        int $id,
        ?object $row,
        Collection $attributeRows,
        Collection $variantNames,
        Collection $roomNames,
    ): array {
        $params = [];

        $dimensions = json_decode($row?->dimensions ?? '{}', true) ?: [];

        $height = (float) ($dimensions['height'] ?? 0);
        $width = (float) ($dimensions['width'] ?? 0);
        $depth = (float) ($dimensions['depth'] ?? 0);

        if ($height > 0) {
            $params[] = new FeedProductParamData('Высота', (string) $height);
        }
        if ($width > 0) {
            $params[] = new FeedProductParamData('Ширина', (string) $width);
        }
        if ($depth > 0) {
            $params[] = new FeedProductParamData('Глубина', (string) $depth);
        }

        foreach ($attributeRows->get($id, collect()) as $attributeRow) {
            foreach ($this->attributeValues($attributeRow, $variantNames) as $value) {
                $params[] = new FeedProductParamData($attributeRow->name, $value);
            }
        }

        foreach ($roomNames->get($id, collect()) as $roomName) {
            $params[] = new FeedProductParamData('Комнаты', (string) $roomName);
        }

        return $params;
    }

    /**
     * @return string[]
     */
    private function attributeValues(object $row, Collection $variantNames): array
    {
        $value = json_decode($row->value, true);

        if ($row->type === AttributeType::TYPE_VARIANT) {
            $values = [];
            foreach (is_array($value) ? $value : [$value] as $variantId) {
                $name = $variantNames->get((int) $variantId);
                if ($name !== null) {
                    $values[] = (string) $name;
                }
            }

            return $values;
        }

        if (is_array($value)) {
            $value = implode(', ', $value);
        }

        $value = trim((string) ($value ?? ''));

        return $value === '' ? [] : [$value];
    }

    /**
     * @param int[] $ids
     * @return FeedCategoryData[]
     */
    private function categoriesToArray(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        // Загружаем все категории одной выборкой, чтобы обойти дерево в памяти без N+1.
        $map = Category::query()
            ->select(['id', 'name', 'parent_id'])
            ->get()
            ->keyBy('id');

        $result = [];
        foreach ($ids as $id) {
            $this->appendCategory($result, $map, $id);
        }

        return array_values($result);
    }

    /**
     * @param array<int, FeedCategoryData> $result
     * @param Collection<int, Category> $map
     */
    private function appendCategory(array &$result, Collection $map, ?int $id): void
    {
        if ($id === null) {
            return;
        }

        /** @var Category|null $category */
        $category = $map->get($id);
        if ($category === null) {
            return;
        }

        // Родитель добавляется раньше дочернего (требование Yandex Market).
        if ($category->parent_id !== null) {
            $this->appendCategory($result, $map, (int) $category->parent_id);
        }

        $result[$id] = new FeedCategoryData(
            id: $category->id,
            name: $category->name,
            parent: $category->parent_id !== null ? (int) $category->parent_id : null,
        );
    }

    /**
     * @return array{name: string, company: string, description: string, url: string, preprice: bool}
     */
    private function getInfo(?FeedEntity $feed = null): FeedInfoData
    {
        $trader = $this->traderRepository->getDefault();

        $name = $feed !== null && !empty($feed->setTitle)
            ? $feed->setTitle
            : ($trader->name ?? '');

        return new FeedInfoData(
            name: $name,
            company: $name,
            description: $feed !== null && !empty($feed->setDescription)
                ? $feed->setDescription
                : ($trader->description ?? ''),
            url: request()->host(),
            preprice: $feed?->setPreprice ?? false,
        );
        /*  return [
              'name' => $name,
              'company' => $name,
              'description' => $feed !== null && !empty($feed->setDescription)
                  ? $feed->setDescription
                  : ($trader->description ?? ''),
              'url' => request()->host(),
              'preprice' => $feed?->setPreprice ?? false,
          ];
          */
    }
}
