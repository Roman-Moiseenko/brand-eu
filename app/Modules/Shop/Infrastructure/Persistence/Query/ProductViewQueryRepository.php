<?php

declare(strict_types=1);

namespace App\Modules\Shop\Infrastructure\Persistence\Query;

use App\Modules\Base\Entity\Dimensions;
use App\Modules\Catalog\Domain\ValueObjects\AttributeType;
use App\Modules\Discount\Domain\ValueObjects\PromotionStatus;
use App\Modules\Shared\Application\Actions\GetImageThumbByRowUseCase;
use App\Modules\Shop\Application\DTOs\ClientContext;
use App\Modules\Shop\Application\DTOs\Elements\DimensionsData;
use App\Modules\Shop\Application\DTOs\Elements\ImageInfoData;
use App\Modules\Shop\Application\DTOs\Elements\ProductSizeData;
use App\Modules\Shop\Application\DTOs\Elements\ProductSizeWidthData;
use App\Modules\Shop\Application\DTOs\Elements\PromotionProductData;
use App\Modules\Shop\Application\DTOs\Entities\ProductData;
use Illuminate\Support\Facades\DB;

class ProductViewQueryRepository
{
    private const string PHOTO_MODEL_TYPE = 'catalog.product';

    public function __construct(
        private readonly GetImageThumbByRowUseCase $imageThumbUseCase,
    )
    {
    }

    /**
     * Основной метод загрузки всех данных об одном товаре
     * @param string $slug
     * @param ClientContext $client
     * @return ProductData
     */
    public function getProductBySlug(string $slug, ClientContext $client, bool $published = true):? ProductData
    {
        $now = now();
        // Single comprehensive query with subqueries for:
        //   - current retail price
        //   - previous retail price
        //   - active promotion
        //   - published reviews count
        //   - brand logo (image)
        //   - wish and cart flags for the client
        $query = DB::table('products')
            ->where('products.slug', $slug)
            ->where('products.published', $published)
            ->join('categories', 'products.main_category_id', '=', 'categories.id')
            ->join('brands', 'products.brand_id', '=', 'brands.id')
            ->leftJoin('promotions_products', function ($join) use ($now) {
                $join->on('products.id', '=', 'promotions_products.product_id')
                    ->join('promotions', function ($join) use ($now) {
                        $join->on('promotions_products.promotion_id', '=', 'promotions.id')
                            ->where('promotions.status', PromotionStatus::STARTED);
                        //->where('promotions.start_at', '<=', $now)
                        //->where('promotions.finish_at', '>=', $now);
                    });
            });

        $isWishSelect = '0 as is_wish';
        $inCartSelect = '0 as in_cart';
        if ($client->id !== null) {
            $query->leftJoin('wishes', function ($join) use ($client) {
                $join->on('products.id', '=', 'wishes.product_id')
                    ->where('wishes.client_id', '=', $client->id);
            });
            $isWishSelect = 'CASE WHEN wishes.id IS NOT NULL THEN 1 ELSE 0 END as is_wish';

            $query->leftJoin('cart_storage', function ($join) use ($client) {
                $join->on('products.id', '=', 'cart_storage.product_id')
                    ->where('cart_storage.client_id', '=', $client->id);
            });
            $inCartSelect = 'CASE WHEN cart_storage.id IS NOT NULL THEN 1 ELSE 0 END as in_cart';
        } elseif ($client->uuid !== null) {
            $query->leftJoin('cart_cookie', function ($join) use ($client) {
                $join->on('products.id', '=', 'cart_cookie.product_id')
                    ->where('cart_cookie.user_ui', '=', $client->uuid);
            });
            $inCartSelect = 'CASE WHEN cart_cookie.id IS NOT NULL THEN 1 ELSE 0 END as in_cart';
        }

        $row = $query
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.code',
                'products.description',
                'products.short',
                'products.care',
                'products.current_rating',
                'products.not_sale',
                'products.price_reduced',
                'products.published_at',
                'products.updated_at',
                'products.local',
                'products.delivery',
                'products.dimensions',
                'products.packages',
                'products.brand_id',
                'products.only_on_order',
                'products.size_grid_id',
                // Category
                'categories.name as category_name',
                // Brand
                'brands.name as brand_name',
                'brands.slug as brand_slug',
                'brands.country as brand_country',
                // Current retail price (latest)
                DB::raw("(
                    SELECT pp.amount FROM product_prices pp
                    WHERE pp.product_id = products.id
                      AND pp.type = '" . $client->priceType . "'
                    ORDER BY pp.set_at DESC, pp.id DESC
                    LIMIT 1
                ) as price"),
                // Previous retail price
                DB::raw("(
                    SELECT pp.amount FROM product_prices pp
                    WHERE pp.product_id = products.id
                      AND pp.type = '" . $client->priceType . "'
                      AND pp.id < (
                          SELECT MAX(pp2.id) FROM product_prices pp2
                          WHERE pp2.product_id = products.id
                            AND pp2.type = '" . $client->priceType . "'
                      )
                    ORDER BY pp.set_at DESC, pp.id DESC
                    LIMIT 1
                ) as price_previous"),
                // Published reviews count
                DB::raw("(
                    SELECT COUNT(*) FROM product_reviews
                    WHERE product_reviews.product_id = products.id
                      AND product_reviews.status = '". \App\Modules\Catalog\Infrastructure\Models\Review::STATUS_PUBLISHED . "'
                ) as count_reviews"),

                // Promotion data
                'promotions_products.price as promotion_price',
                'promotions.name as promotion_name',

                'promotions.color_class as color_class',
                'promotions.position_class as position_class',
                'promotions.text_tag as text_tag',
                'promotions.show_tag as show_tag',
                'promotions.show_discount as show_discount',

                // Brand logo
                DB::raw("(
                    SELECT id FROM photos
                    WHERE imageable_id = brands.id
                      AND model_type = 'catalog.brand'
                      AND type = 'image'
                    LIMIT 1
                ) as brand_logo_id"),
                DB::raw("(
                    SELECT file FROM photos
                    WHERE imageable_id = brands.id
                      AND model_type = 'catalog.brand'
                      AND type = 'image'
                    LIMIT 1
                ) as brand_logo_file"),
                DB::raw($isWishSelect),
                DB::raw($inCartSelect),
            )
            ->first();

        if (!$row) return null;

        // Get all photos sorted by sort (separate query for gallery)
        $photoRows = DB::table('photos')
            ->where('imageable_id', $row->id)
            ->where('model_type', self::PHOTO_MODEL_TYPE)
            ->where('type', 'gallery')
            ->orderBy('sort')
            ->get(['id', 'file', 'alt', 'title', 'description', 'model_type', 'format', 'width', 'height']);

        // Build ImageInfoData array
        $images = [];
        foreach ($photoRows as $photo) {

            // Подготавливаем stdClass для UseCase
            $photoRow = new \StdClass();
            $photoRow->id = (int)$row->id;        // ID товара
            $photoRow->photo_id = (int)$photo->id;
            $photoRow->photo_file = $photo->file;
            $photoRow->model_type = self::PHOTO_MODEL_TYPE;

            // Используем UseCase для получения трёх вариантов URL
            $src = $this->imageThumbUseCase->execute($photoRow, 'card');
            $mini = $this->imageThumbUseCase->execute($photoRow, 'mini');
            $full = $this->imageThumbUseCase->execute($photoRow, 'original');
            $list = $this->imageThumbUseCase->execute($photoRow, 'list');

            $images[] = ImageInfoData::fromArray([
                'full' => $full,
                'src' => $src,
                'alt' => $photo->alt ?? '',
                'title' => $photo->title ?? '',
                'description' => $photo->description ?? '',
                'mini' => $mini,
                'list' => $list,
                'format' => $photo->format ?? null,
                'width' => $photo->width !== null ? (int)$photo->width : null,
                'height' => $photo->height !== null ? (int)$photo->height : null,
            ]);
        }

        // Price
        $price = (float)($row->price ?? 0);

        // Promotion data
        $promotion = new PromotionProductData(
            has: $row->promotion_price !== null,
            name: $row->promotion_name ?? '',
            price: (float)($row->promotion_price ?? 0),
            color: $row->color_class ?? '',
            position: $row->position_class ?? '',
            text: $row->text_tag ?? '',
            showTag: (bool)$row->show_tag ?? false,
            showDiscount: (bool)$row->show_discount ?? false,
        );

        // Dimensions
        $dimensions = $this->parseDimensions($row->dimensions, $row->packages);

        // Brand logo URL
        $brandLogo = '';
        if (!empty($row->brand_logo_id) && !empty($row->brand_logo_file)) {
            $brandPhotoRow = new \stdClass();
            $brandPhotoRow->id = (int) $row->brand_id;
            $brandPhotoRow->photo_id = (int) $row->brand_logo_id;
            $brandPhotoRow->photo_file = $row->brand_logo_file;
            $brandPhotoRow->model_type = 'catalog.brand';

            $brandLogo = $this->imageThumbUseCase->execute($brandPhotoRow, 'mini');
        }
        // Размерный ряд товара (только активные варианты products_sizes)
        $sizeGridId = $row->size_grid_id !== null ? (int) $row->size_grid_id : null;
        $sizesResult = $this->buildSizes($sizeGridId, (int) $row->id);

        // Если у товара настроена размерная сетка, но нет ни одного активного размера,
        // товар недоступен к покупке.
        $isSale = !(bool) $row->not_sale;
        if ($sizeGridId !== null && $sizesResult['sizes'] === []) {
            $isSale = false;
        }

        return new ProductData(
            id: $row->id,
            name: $row->name,
            slug: $row->slug,
            code: $row->code,
            categoryName: $row->category_name,
            images: $images,
            isWish: (bool)$row->is_wish,
            inCart: (bool)$row->in_cart,
            count_reviews: (int)$row->count_reviews,
            rating: (float)($row->current_rating ?? 0),
            isSale: !(bool)$row->not_sale,
            promotion: $promotion,
            price: $price,
            price_previous: (float)($row->price_previous ?? 0),
            public: 0,
            isNew: $row->published_at && \Carbon\Carbon::parse($row->published_at)->gte(now()->subMonths(2)),
            brandLogo: $brandLogo,
            brandName: $row->brand_name ?? '',
            brandSlug: $row->brand_slug ?? '',
            brandCountry: $row->brand_country ?? '',
            description: $row->description ?? '',
            dimensions: $dimensions,
            isRegion: (bool)$row->local,
            isDelivery: (bool)$row->delivery, //TODO Кол-во товаров на складах
            short: $row->short,
            care: $row->care,
            onlyOnOrder: (bool)$row->only_on_order,
            sizes: $sizesResult['sizes'],
            twoAxes: $sizesResult['twoAxes'],
            publishedAt: $row->published_at ? \Carbon\Carbon::parse($row->published_at)->format('Y-m-d') : null,
            updatedAt: $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->format('Y-m-d') : null,
        );
    }

    private function parseDimensions(?string $dimensionsJson, ?string $packagesJson): DimensionsData
    {
        $dims = json_decode($dimensionsJson ?? '{}', true);
        $packs = json_decode($packagesJson ?? '[]', true);

        $width = (float)($dims['width'] ?? 0);
        $height = (float)($dims['height'] ?? 0);
        $depth = (float)($dims['depth'] ?? 0);
        $weight = (float)($dims['weight'] ?? 0);
        $measure = $dims['measure'] ?? 'г';
        $type = (int)($dims['type'] ?? Dimensions::TYPE_DEPTH);

        // Use package weight if available (matching Product model's weight() logic)
        if (!empty($packs) && isset($packs[0]['weight'])) {
            // packages.weight is in kg already
            $weight = (float)$packs[0]['weight'];
        } elseif ($measure === 'г' && $weight > 0) {
            $weight = $weight / 1000;
        }

        // Volume in m³
        $volume = ($height * $width * $depth) / 1_000_000;
        $volume = max(0, ceil($volume * 10000) / 10000);

        $captions = Dimensions::CAPTION_TYPES[$type] ?? ['Высота', 'Ширина', 'Глубина'];

        return new DimensionsData(
            height: $height,
            width: $width,
            depth: $depth,
            weight: ceil($weight * 1000) / 1000,
            volume: $volume,
            captions: $captions,
        );
    }

    /**
     * Собирает доступные размеры товара (products_sizes с is_active = true).
     *
     * Одна ось — плоский список ProductSizeData.
     * Две оси — список ProductSizeWidthData, сгруппированный по ширине.
     *
     * @return array{sizes: array, twoAxes: bool}
     */
    private function buildSizes(?int $sizeGridId, int $productId): array
    {
        if ($sizeGridId === null) {
            return ['sizes' => [], 'twoAxes' => false];
        }

        $dimensionCodes = [];
        $dimensionsRaw = DB::table('size_grids')->where('id', $sizeGridId)->value('dimensions');
        $decoded = is_string($dimensionsRaw) ? json_decode($dimensionsRaw, true) : $dimensionsRaw;
        if (is_array($decoded)) {
            $dimensionCodes = array_values(array_filter(
                array_map(
                    static fn($d) => is_array($d) ? (string) ($d['code'] ?? '') : '',
                    $decoded,
                ),
                static fn($c) => $c !== '',
            ));
        }

        $sizeRows = DB::table('products_sizes')
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'values']);

        if ($sizeRows->isEmpty()) {
            return ['sizes' => [], 'twoAxes' => false];
        }

        // Отображаемое значение оси (label ?? value) и порядок значений внутри оси.
        $gridValues = DB::table('size_grid_values')
            ->where('size_grid_id', $sizeGridId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['dimension_code', 'value', 'label']);

        $displayByAxis = [];
        $orderByAxis = [];
        foreach ($gridValues as $gv) {
            $code = $gv->dimension_code;
            $displayByAxis[$code][$gv->value] = ($gv->label !== null && $gv->label !== '')
                ? $gv->label
                : $gv->value;

            $orderByAxis[$code] ??= [];
            if (!isset($orderByAxis[$code][$gv->value])) {
                $orderByAxis[$code][$gv->value] = count($orderByAxis[$code]);
            }
        }

        $display = static function (string $code, string $value) use ($displayByAxis): string {
            return $displayByAxis[$code][$value] ?? $value;
        };

        // Одна ось — плоский список размеров.
        if (count($dimensionCodes) <= 1) {
            $code = $dimensionCodes[0] ?? 'size';
            $sizes = [];
            foreach ($sizeRows as $s) {
                $values = is_string($s->values) ? json_decode($s->values, true) : $s->values;
                if (!is_array($values)) {
                    $values = [];
                }
                $value = (string) ($values[$code] ?? '');
                $sizes[] = new ProductSizeData(
                    productSizeId: (int) $s->id,
                    value: $display($code, $value),
                );
            }

            return ['sizes' => $sizes, 'twoAxes' => false];
        }

        // Две оси — группируем по ширине (код 'width'), внутри — размеры.
        $sizeCode = in_array('size', $dimensionCodes, true) ? 'size' : $dimensionCodes[0];
        $widthCode = 'width';
        if (!in_array($widthCode, $dimensionCodes, true)) {
            foreach ($dimensionCodes as $c) {
                if ($c !== $sizeCode) {
                    $widthCode = $c;
                    break;
                }
            }
        }

        $groups = [];
        foreach ($sizeRows as $s) {
            $values = is_string($s->values) ? json_decode($s->values, true) : $s->values;
            if (!is_array($values)) {
                $values = [];
            }
            $sizeValue = (string) ($values[$sizeCode] ?? '');
            $widthValue = (string) ($values[$widthCode] ?? '');

            if (!isset($groups[$widthValue])) {
                $groups[$widthValue] = [
                    'value' => $widthValue,
                    'label' => $displayByAxis[$widthCode][$widthValue] ?? $widthValue,
                    'items' => [],
                ];
            }

            $groups[$widthValue]['items'][] = [
                'productSizeId' => (int) $s->id,
                'value' => $display($sizeCode, $sizeValue),
                'sort' => $orderByAxis[$sizeCode][$sizeValue] ?? PHP_INT_MAX,
            ];
        }

        // Порядок групп соответствует порядку значений ширины в сетке.
        $orderedWidths = array_keys($orderByAxis[$widthCode] ?? []);
        $widths = [];
        foreach ($orderedWidths as $wv) {
            if (isset($groups[$wv])) {
                $widths[] = $wv;
            }
        }
        foreach (array_keys($groups) as $wv) {
            if (!in_array($wv, $widths, true)) {
                $widths[] = $wv;
            }
        }

        $result = [];
        foreach ($widths as $wv) {
            $group = $groups[$wv];
            usort($group['items'], static fn($a, $b) => $a['sort'] <=> $b['sort']);
            $items = array_map(
                static fn($item) => new ProductSizeData(
                    productSizeId: $item['productSizeId'],
                    value: $item['value'],
                ),
                $group['items'],
            );
            $result[] = new ProductSizeWidthData(
                value: $group['value'],
                label: $group['label'],
                items: $items,
            );
        }

        return ['sizes' => $result, 'twoAxes' => true];
    }


    public function getAttributes(ProductData $product): array
    {
        $productId = $product->id;

        // Получаем все атрибуты товара с типом, группой и значением
        // и все варианты для variant-атрибутов
        $rows = DB::table('attributes')
            ->join('attributes_products', 'attributes.id', '=', 'attributes_products.attribute_id')
            ->leftJoin('attribute_groups', 'attributes.group_id', '=', 'attribute_groups.id')
            ->leftJoin('attribute_variants', function ($join) {
                $join->on('attributes.id', '=', 'attribute_variants.attribute_id')
                    ->where('attributes.type', '=', AttributeType::TYPE_VARIANT);
            })
            ->where('attributes_products.product_id', $productId)
            ->select(
                'attributes.id',
                'attributes.name',
                'attributes.type',
                'attribute_groups.name as group_name',
                'attributes_products.value',
                'attribute_variants.id as variant_id',
                'attribute_variants.name as variant_name',
            )
            ->orderBy('attribute_groups.id')
            ->orderBy('attributes.id')
            ->get();

        // Собираем в структуру [attribute_id => ['id', 'name', 'type', 'group', 'pivot_value', 'variants' => [id => name]]]
        $attrs = [];
        foreach ($rows as $row) {
            if (!isset($attrs[$row->id])) {
                $attrs[$row->id] = [
                    'id' => $row->id,
                    'name' => $row->name,
                    'type' => $row->type,
                    'group_name' => $row->group_name ?? 'Прочее',
                    'pivot_value' => $row->value,
                    'variants' => [],
                ];
            }
            if ($row->variant_id !== null) {
                $attrs[$row->id]['variants'][$row->variant_id] = $row->variant_name;
            }
        }

        $result = [];
        foreach ($attrs as $attr) {
            $value = json_decode($attr['pivot_value'], true);

            // Для variant-атрибутов преобразуем id в имена
            if ($attr['type'] == AttributeType::TYPE_VARIANT && !empty($attr['variants'])) {
                if (is_array($value)) {
                    $names = [];
                    foreach ($value as $vid) {
                        $names[] = $attr['variants'][(int)$vid] ?? (string)$vid;
                    }
                    $value = implode(', ', $names);
                } else {
                    $value = $attr['variants'][(int)$value] ?? (string)$value;
                }
            }

            // Для bool
            if ($attr['type'] == AttributeType::TYPE_BOOL) {
                $value = true;
            }

            $groupName = $attr['group_name'];
            if (!isset($result[$groupName])) {
                $result[$groupName] = [];
            }

            $result[$groupName][] = [
                'name' => $attr['name'],
                'value' => $value,
            ];
        }

        return $result;
    }

    /**
     * Возвращает категории товара: основную (main_category_id) и привязанные через pivot.
     *
     * @return array<int, array{name: string, slug: string, image: string}>
     */
    public function getCategories(int $productId): array
    {
        $mainCategoryId = DB::table('products')->where('id', $productId)->value('main_category_id');
        $pivotIds = DB::table('categories_products')->where('product_id', $productId)->pluck('category_id')->toArray();

        $ids = array_values(array_unique(array_merge(
            $mainCategoryId !== null ? [(int) $mainCategoryId] : [],
            array_map('intval', $pivotIds),
        )));

        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('categories')
            ->whereIn('categories.id', $ids)
            ->leftJoin('photos', function ($join) {
                $join->on('categories.id', '=', 'photos.imageable_id')
                    ->where('photos.model_type', '=', 'catalog.category')
                    ->where('photos.type', '=', 'image');
            })
            ->select(
                'categories.id',
                'categories.name',
                'categories.slug',
                'photos.id as photo_id',
                'photos.file as photo_file',
            )
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $image = '';
            if (!empty($row->photo_id) && !empty($row->photo_file)) {
                $photoRow = new \stdClass();
                $photoRow->id = (int) $row->id;
                $photoRow->photo_id = (int) $row->photo_id;
                $photoRow->photo_file = $row->photo_file;
                $photoRow->model_type = 'catalog.category';

                $image = $this->imageThumbUseCase->execute($photoRow, null);
            }

            $result[] = [
                'name' => $row->name,
                'slug' => $row->slug,
                'image' => $image,
            ];
        }

        return $result;
    }
}
