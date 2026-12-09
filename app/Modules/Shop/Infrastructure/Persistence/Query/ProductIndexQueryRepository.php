<?php

namespace App\Modules\Shop\Infrastructure\Persistence\Query;

use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Discount\Domain\ValueObjects\PromotionStatus;
use App\Modules\Shared\Application\Actions\GetImageThumbByRowUseCase;
use App\Modules\Shop\Application\DTOs\ClientContext;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductIndexQueryRepository
{
    private const string PHOTO_MODEL_TYPE = 'catalog.product';

    public function __construct(
        private readonly AttributeQueryRepository  $attributeQueryRepository,
        private readonly GetImageThumbByRowUseCase $imageThumbUseCase,

    )
    {
    }

    public function getFilterSortPaginationProducts(array $filters, $allIds, int $page, int $perPage): LengthAwarePaginator
    {

        if (empty($allIds)) {
            return new LengthAwarePaginator(
                items: collect([]),
                total: 0,
                perPage: $perPage,
                currentPage: $page,
                options: ['path' => request()->url(), 'query' => request()->query()],
            );
        }
        $query = Product::whereIn('id', $allIds);

        $this->attributeQueryRepository->applyFilters($query, $filters);
        $this->attributeQueryRepository->applySorting($query, $filters['order'] ?? '');

        // Пагинируем через Eloquent
        $paginator = $query->paginate($perPage, ['id'], 'page', $page);
        // Возвращаем пагинатор только с ID товаров
        $ids = $paginator->getCollection()->pluck('id')->toArray();

        return new LengthAwarePaginator(
            items: collect($ids),
            total: $paginator->total(),
            perPage: $perPage,
            currentPage: $page,
            options: [
                'path' => request()->url(),
                'query' => request()->query(),
            ],
        );
    }

    /**
     * Возвращает отфильтрованные и отсортированные ID товаров без пагинации.
     * Используется для последующего сворачивания модификаций до базового товара.
     *
     * @param array $filters
     * @param int[] $allIds
     * @return int[]
     */
    public function getFilteredSortedProductIds(array $filters, array $allIds): array
    {
        if (empty($allIds)) {
            return [];
        }

        $query = Product::whereIn('id', $allIds);

        $this->attributeQueryRepository->applyFilters($query, $filters);
        $this->attributeQueryRepository->applySorting($query, $filters['order'] ?? '');

        return $query->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();
    }


    /**
     * Основной метод загрузки товаров по id списком
     * @param array $ids
     * @param ClientContext $client
     * @return array
     */
    public function loadProductCards(array $ids, ClientContext $client): array
    {
        if (empty($ids)) return [];

        $orderedIds = implode(',', array_map('intval', $ids));
        $query = DB::table('products')
            ->whereIn('products.id', $ids)
            ->orderByRaw("FIELD(products.id, $orderedIds)")
            ->join('brands', 'products.brand_id', '=', 'brands.id')
            ->leftJoin('product_prices', function ($join) use ($client) {
                $join->on('products.id', '=', 'product_prices.product_id')
                    ->where('product_prices.type', '=', $client->priceType)
                    ->whereRaw('product_prices.id = (
                        SELECT MAX(pp2.id) FROM product_prices pp2
                        WHERE pp2.product_id = products.id AND pp2.type = \'' . $client->priceType . '\'
                    )');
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

        $products = $query
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.code',
                'products.current_rating',
                'products.priority',
                'products.published_at',
                'products.price_reduced',
                'products.only_on_order',
                'products.pre_order',
                'products.not_sale',
                'products.short',
                'brands.name as brand_name',
                'product_prices.amount as price',
                DB::raw("(SELECT id FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_id"),
                DB::raw("(SELECT file FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_file"),
                DB::raw("(SELECT model_type FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' LIMIT 1) as model_type"),
                DB::raw("(SELECT alt FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_alt"),
                DB::raw("(SELECT title FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_title"),
                DB::raw("(SELECT description FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_description"),
                DB::raw("(SELECT id FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_id"),
                DB::raw("(SELECT file FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_file"),
                DB::raw("(SELECT alt FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_alt"),
                DB::raw("(SELECT title FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_title"),
                DB::raw("(SELECT description FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_description"),
                DB::raw($isWishSelect),
                DB::raw($inCartSelect),
            )
            ->get();

        $reviewsCount = DB::table('product_reviews')
            ->whereIn('product_reviews.product_id', $ids)
            ->where('product_reviews.status', \App\Modules\Catalog\Infrastructure\Models\Review::STATUS_PUBLISHED)
            ->selectRaw('product_id, COUNT(*) as total')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $now = now();
        $promotions = DB::table('promotions_products')
            ->join('promotions', 'promotions_products.promotion_id', '=', 'promotions.id')
            ->whereIn('promotions_products.product_id', $ids)
            ->where('promotions.status', PromotionStatus::STARTED)
            ->where('promotions.start_at', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->where('promotions.finish_at', '>=', $now)
                    ->orWhereNull('promotions.finish_at');
            })
            ->select(
                'promotions_products.product_id',
                'promotions_products.price',
                'promotions.name',
                'promotions.color_class',
                'promotions.position_class',
                'promotions.text_tag',
                'promotions.show_tag',
                'promotions.show_discount',
            )
            ->get()
            ->keyBy('product_id');

        $quantities = DB::table('storage_items')
            ->whereIn('storage_items.product_id', $ids)
            ->selectRaw('product_id, SUM(quantity * 1) as total')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $previousPrices = DB::table('product_prices')
            ->whereIn('product_id', $ids)
            ->where('type', $client->priceType)
            ->whereRaw('product_prices.id IN (
                SELECT MAX(pp2.id) FROM product_prices pp2
                WHERE pp2.product_id = product_prices.product_id
                  AND pp2.type = \'' . $client->priceType . '\'
                  AND pp2.id < (
                      SELECT MAX(pp3.id) FROM product_prices pp3
                      WHERE pp3.product_id = product_prices.product_id
                        AND pp3.type = \'' . $client->priceType . '\'
                  )
                GROUP BY pp2.product_id
            )')
            ->select('product_id', 'amount')
            ->get()
            ->keyBy('product_id');

        // Активные размеры товаров (ось 'size' размерной сетки).
        $sizesByProduct = $this->loadActiveSizes($ids);

        $result = [];

        foreach ($products as $item) {
            $imageData = $this->buildImageDataFromRow($item, '1');
            $imageNextData = !empty($item->photo2_file)
                ? $this->buildImageDataFromRow($item, '2')
                : $imageData;

            $reviewTotal = $reviewsCount->get($item->id)?->total ?? 0;
            $promo = $promotions->get($item->id);
            $qty = $quantities->get($item->id)?->total ?? 0;
            $prevPrice = $previousPrices->get($item->id)?->amount ?? 0;

            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'code' => $item->code,
                'price' => (float)($item->price ?? 0),
                'price_previous' => (float)$prevPrice,
                'quantity' => (float)$qty,
                'rating' => (float)$item->current_rating,
                'brand' => $item->brand_name,
                'priority' => (bool)$item->priority,
                'is_new' => $item->published_at && \Carbon\Carbon::parse($item->published_at)->gte(now()->subMonths(2)),
                'reduced' => (bool)$item->price_reduced,
                'only_on_order' => (bool)$item->only_on_order,
                'is_sale' => !(bool)$item->not_sale,
                'count_reviews' => $this->formatReviewCount($reviewTotal),
                'image' => $imageData,
                'image_next' => $imageNextData,
                'promotion' => $promo
                    ? [
                        'has' => true, 'price' => (float)$promo->price, 'name' => $promo->name,
                        'color' => $promo->color_class, 'position' => $promo->position_class, 'text' => $promo->text_tag,
                        'show_tag' => $promo->show_tag, 'show_discount' => $promo->show_discount]
                    : ['has' => false, 'price' => 0.0, 'name' => '',
                        'color' => '', 'position' => '', 'text' => '',
                        'show_tag' => '', 'show_discount' => ''],
                'is_wish' => (bool)$item->is_wish,
                'in_cart' => (bool)$item->in_cart,
                'short' => $item->short,
                'sizes' => array_values($sizesByProduct[$item->id] ?? []),
            ];
        }
        return $result;
    }

    /**
     * Загрузка упрощённых карточек товаров для полнотекстового поиска.
     *
     * @param int[] $ids
     * @return array<int, array{id: int, name: string, url: string, code: string|null, image: string|null, price: float|null}>
     */
    public function loadProductSearchItems(array $ids, ClientContext $client): array
    {
        if (empty($ids)) {
            return [];
        }

        $orderedIds = implode(',', array_map('intval', $ids));

        $rows = DB::table('products')
            ->whereIn('products.id', $ids)
            ->orderByRaw("FIELD(products.id, $orderedIds)")
            ->leftJoin('product_prices', function ($join) use ($client) {
                $join->on('products.id', '=', 'product_prices.product_id')
                    ->where('product_prices.type', '=', $client->priceType)
                    ->whereRaw('product_prices.id = (
                        SELECT MAX(pp2.id) FROM product_prices pp2
                        WHERE pp2.product_id = products.id AND pp2.type = \'' . $client->priceType . '\'
                    )');
            })
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.code',
                'product_prices.amount as price',
                DB::raw("(SELECT id FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo_id"),
                DB::raw("(SELECT file FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo_file"),
                DB::raw("(SELECT model_type FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' LIMIT 1) as model_type"),
            )
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id' => (int)$row->id,
                'name' => $row->name,
                'url' => route('shop.product.view', $row->slug),
                'code' => $row->code,
                'image' => $this->imageThumbUseCase->execute($row, 'catalog'),
                'price' => $row->price !== null ? (float)$row->price : null,
            ];
        }

        return $result;
    }

    /**
     * Загрузка простых карточек товаров для виджета «Группа товаров».
     * Формат совпадает с enrichProductValue() из GetWidgetInstanceFormUseCase:
     * id, name, url, short, price, image_src, image_alt, image_next_src, image_next_alt.
     *
     * @param int[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function loadSimpleProductCards(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $orderedIds = implode(',', array_map('intval', $ids));

        $rows = DB::table('products')
            ->whereIn('products.id', $ids)
            ->orderByRaw("FIELD(products.id, $orderedIds)")
            ->leftJoin('product_prices', function ($join) {
                $join->on('products.id', '=', 'product_prices.product_id')
                    ->where('product_prices.type', '=', PriceType::RETAIL)
                    ->whereRaw('product_prices.id = (
                        SELECT MAX(pp2.id) FROM product_prices pp2
                        WHERE pp2.product_id = products.id AND pp2.type = \'' . PriceType::RETAIL . '\'
                    )');
            })
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.short',
                'products.brand_id',
                'products.published_at',
                'brands.name as brand_name',
                'product_prices.amount as price',
                DB::raw("(SELECT pp.price FROM promotions_products pp JOIN promotions pr ON pr.id = pp.promotion_id AND pr.status = '" . PromotionStatus::STARTED . "' WHERE pp.product_id = products.id LIMIT 1) as promotion_price"),
                DB::raw("(SELECT id FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_id"),
                DB::raw("(SELECT file FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_file"),
                DB::raw("(SELECT alt FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 0 LIMIT 1) as photo1_alt"),
                DB::raw("(SELECT id FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_id"),
                DB::raw("(SELECT file FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_file"),
                DB::raw("(SELECT alt FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' AND type = 'gallery' AND sort = 1 LIMIT 1) as photo2_alt"),
                DB::raw("(SELECT model_type FROM photos WHERE imageable_id = products.id AND model_type = '" . self::PHOTO_MODEL_TYPE . "' LIMIT 1) as model_type"),
            )
            ->get();

        $sizesByProduct = $this->loadActiveSizes($ids);

        $result = [];
        foreach ($rows as $row) {
            $discount = $row->promotion_price == null ? null : ceil((1 - (float)$row->promotion_price / (float)$row->price) * 100);
            $result[] = [
                'id' => (int)$row->id,
                'name' => $row->name,
                'url' => route('shop.product.view', $row->slug),
                'short' => $row->short,
                'price' => $row->price !== null ? (float)$row->price : null,
                'brand_name' => $row->brand_name ?? null,
                'promotion_price' => $row->promotion_price !== null ? (float)$row->promotion_price : null,
                'is_new' => $this->isNew($row->published_at ?? null),
                'image_src' => $this->thumbUrl($row, 1),
                'image_alt' => $row->photo1_alt ?? null,
                'image_next_src' => !empty($row->photo2_file) ? $this->thumbUrl($row, 2) : $this->thumbUrl($row, 1),
                'image_next_alt' => !empty($row->photo2_file) ? ($row->photo2_alt ?? null) : ($row->photo1_alt ?? null),
                'sizes' => array_values($sizesByProduct[$row->id] ?? []),
                //Резерв на будущее
                'is_hit' => null,
                'rating' => null,
                'reviews' => null, //кол-во отзывов
                'discount' => $discount,
                'is_wish' => null,
            ];
        }

        return $result;
    }

    /**
     * Товар считается новым, если дата публикации не старше 2 месяцев.
     */
    private function isNew(?string $publishedAt): bool
    {
        if ($publishedAt === null || $publishedAt === '') {
            return false;
        }

        try {
            $published = \Illuminate\Support\Carbon::parse($publishedAt);
        } catch (\Throwable) {
            return false;
        }

        return $published->greaterThanOrEqualTo(now()->subMonths(2));
    }

    private function thumbUrl(\stdClass $row, int $suffix): string
    {
        $photoRow = new \stdClass();
        $photoRow->photo_id = $row->{"photo{$suffix}_id"} ?? null;
        $photoRow->photo_file = $row->{"photo{$suffix}_file"} ?? '';
        $photoRow->model_type = $row->model_type ?? null;
        $photoRow->id = (int)$row->id;

        return $this->imageThumbUseCase->execute($photoRow, 'catalog');
    }

    private function buildImageDataFromRow(\stdClass $row, string $suffix = '1'): array
    {
        $id = $row->{"photo{$suffix}_id"} ?? null;
        $file = $row->{"photo{$suffix}_file"} ?? '';
        $alt = $row->{"photo{$suffix}_alt"} ?? '';
        $title = $row->{"photo{$suffix}_title"} ?? '';
        $description = $row->{"photo{$suffix}_description"} ?? '';

        $photoRow = new \stdClass();
        $photoRow->photo_id = $id;
        $photoRow->photo_file = $file;
        $photoRow->model_type = $row->model_type;
        $photoRow->id = (int)$row->id;

        $src = $this->imageThumbUseCase->execute($photoRow, 'catalog');

        return [
            'src' => $src,
            'alt' => $alt,
            'title' => $title,
            'description' => $description,
        ];
    }

    /**
     * Активные размеры товаров (ось 'size' размерной сетки).
     *
     * Для двухосевой сетки (size + width) возвращаются только уникальные
     * значения оси 'size', присутствующие хотя бы в одной полноте.
     *
     * @param int[] $ids
     * @return array<int, array<int, string>>
     */
    private function loadActiveSizes(array $ids): array
    {
        $rows = DB::table('products_sizes')
            ->whereIn('product_id', $ids)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['product_id', 'values']);

        $sizesByProduct = [];

        foreach ($rows as $row) {
            $values = is_array($row->values)
                ? $row->values
                : json_decode($row->values, true);

            $size = $values['size'] ?? null;
            if ($size === null || $size === '') {
                continue;
            }

            $productId = (int) $row->product_id;
            $sizesByProduct[$productId] ??= [];

            if (!in_array($size, $sizesByProduct[$productId], true)) {
                $sizesByProduct[$productId][] = $size;
            }
        }

        return $sizesByProduct;
    }

    private function formatReviewCount(int $count): string
    {
        if ($count === 0) return '0 отзывов';

        $text = $count . ' отзыв';
        if ($count === 1 || ($count > 20 && $count % 10 === 1)) {
            return $text;
        }

        if (in_array($count, [2, 3, 4]) || (in_array($count % 10, [2, 3, 4]) && $count % 100 > 20)) {
            return $text . 'а';
        }

        return $text . 'ов';
    }

}
