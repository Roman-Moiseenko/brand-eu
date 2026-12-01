<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services;

use App\Modules\Accounting\Application\Actions\ProductPrice\GetLatestPricesQuery;
use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\ProductSize;
use App\Modules\Output\Infrastructure\Services\GoogleMerchantAuthenticator;
use App\Modules\Shared\Application\Actions\GetGalleryThumbUseCase;
use Google\Service\ShoppingContent;
use Google\Service\ShoppingContent\Price as GooglePrice;
use Google\Service\ShoppingContent\Product as GoogleProduct;
use Illuminate\Support\Facades\Log;

/**
 * Выгрузка товаров в Google Merchant через Content API.
 *
 * Товары без размерной сетки отправляются одной записью. Товары с размерной
 * сеткой — по одной записи на каждый активный вариант размера, объединённые
 * через item_group_id.
 */
readonly class GoogleMerchantUploadService
{
    private const string MODEL_TYPE = 'catalog.product';

    private const string TARGET_COUNTRY = 'RU';

    private const string CONTENT_LANGUAGE = 'ru';

    private const string CHANNEL = 'online';

    private const string CURRENCY = 'RUB';

    private const string CONDITION_NEW = 'new';

    private const string SIZE_SYSTEM = 'EU';

    public function __construct(
        private GoogleMerchantAuthenticator $authenticator,
        private GetLatestPricesQuery $latestPricesQuery,
        private GetGalleryThumbUseCase $galleryThumbUseCase,
    ) {}

    /**
     * Возвращает ID товаров для выгрузки (без удалённых).
     *
     * @param int|null $limit Количество товаров, null — все товары.
     * @return int[]
     */
    public function getProductIds(?int $limit = null): array
    {
        if ($limit !== null && $limit <= 0) {
            return [];
        }

        $query = Product::query()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->select('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Загружает товары по ID в Google Merchant.
     *
     * @param int[] $productIds
     * @return array<int, array{id: string, title: string, ok: bool, response: mixed}>
     */
    public function uploadByIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $service = new ShoppingContent($this->authenticator->getClient());

        $merchantId = (string) config('shop.google.merchant_id');
        $dataSourceId = (string) config('shop.google.data_sources_id');

        $query = Product::query()
            ->with([
                'productSizes' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
                'sizeGrid',
            ])
            ->whereIn('id', $productIds)
            ->whereNull('deleted_at')
            ->orderBy('id');

        $results = [];

        /** @var Product $product */
        foreach ($query->get() as $product) {
            foreach ($this->buildOffers($product) as $offer) {
                $offerId = (string) $offer->getId();

                try {
                    $response = $service->products->insert($merchantId, $offer, [
                        'dataSource' => $dataSourceId,
                    ]);

                    $results[] = [
                        'id' => $offerId,
                        'title' => (string) $offer->getTitle(),
                        'ok' => true,
                        'response' => $response->toSimpleObject(),
                    ];
                } catch (\Throwable $e) {
                    Log::error('Google Merchant upload failed', [
                        'offer_id' => $offerId,
                        'error' => $e->getMessage(),
                    ]);

                    $results[] = [
                        'id' => $offerId,
                        'title' => (string) $offer->getTitle(),
                        'ok' => false,
                        'response' => $e->getMessage(),
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * @return GoogleProduct[]
     */
    private function buildOffers(Product $product): array
    {
        $availability = $product->published && !$product->not_sale
            ? 'in stock'
            : 'out of stock';

        $price = (float) ($this->latestPricesQuery->execute($product->id)[PriceType::RETAIL] ?? 0);
        $images = $this->galleryThumbUseCase->execute($product->id, self::MODEL_TYPE);
        $link = route('shop.product.view', $product->slug);

        $sizes = $product->productSizes;

        if ($sizes->isEmpty()) {
            return [
                $this->makeProduct(
                    product: $product,
                    size: null,
                    sizeLabel: null,
                    link: $link,
                    price: $price,
                    images: $images,
                    availability: $availability,
                ),
            ];
        }

        $dimensions = $product->sizeGrid?->dimensions ?? [];
        $codes = array_values(array_filter(array_map(
            static fn (array $dimension) => $dimension['code'] ?? '',
            $dimensions,
        )));

        $offers = [];

        /** @var ProductSize $size */
        foreach ($sizes as $size) {
            $values = is_array($size->values) ? $size->values : [];

            $offers[] = $this->makeProduct(
                product: $product,
                size: $size,
                sizeLabel: $this->buildSizeLabel($values, $codes),
                link: $link,
                price: $price,
                images: $images,
                availability: $availability,
            );
        }

        return $offers;
    }

    /**
     * @param string[] $images
     */
    private function makeProduct(
        Product $product,
        ?ProductSize $size,
        ?string $sizeLabel,
        string $link,
        float $price,
        array $images,
        string $availability,
    ): GoogleProduct {
        $code = $product->code;

        $googleProduct = new GoogleProduct();
        $googleProduct->setTitle($sizeLabel !== null ? $product->name . '-' . $sizeLabel : $product->name);
        $googleProduct->setDescription($product->description ?: $product->name);
        $googleProduct->setContentLanguage(self::CONTENT_LANGUAGE);
        $googleProduct->setTargetCountry(self::TARGET_COUNTRY);
        $googleProduct->setChannel(self::CHANNEL);
        $googleProduct->setAvailability($availability);
        $googleProduct->setCondition(self::CONDITION_NEW);
        $googleProduct->setPrice(new GooglePrice([
            'value' => number_format($price, 2, '.', ''),
            'currency' => self::CURRENCY,
        ]));

        if ($images !== []) {
            $googleProduct->setImageLink($images[0]);
        }

        if (count($images) > 1) {
            $googleProduct->setAdditionalImageLinks(array_slice($images, 1));
        }

        $brand = $product->brand?->name;
        if (!empty($brand)) {
            $googleProduct->setBrand($brand);
        }

        if ($size === null) {
            $googleProduct->setId($code);
            $googleProduct->setOfferId($code);
            $googleProduct->setLink($link);

            return $googleProduct;
        }

        $values = is_array($size->values) ? $size->values : [];
        $variantId = $code . '-' . $size->id;

        $googleProduct->setId($variantId);
        $googleProduct->setOfferId($variantId);
        $googleProduct->setLink($link . '?size=' . $size->id);
        $googleProduct->setItemGroupId($code);
        $googleProduct->setSizeSystem(self::SIZE_SYSTEM);

        $sizeValue = $values['size'] ?? $sizeLabel;
        if (!empty($sizeValue)) {
            $googleProduct->setSizes([$sizeValue]);
        }

        return $googleProduct;
    }

    /**
     * Подпись варианта размера: одна ось — её значение, две и более —
     * "первое значение (остальные через запятую)".
     *
     * @param array<string, string> $values
     * @param string[] $codes Коды осей в порядке объявления в сетке
     */
    private function buildSizeLabel(array $values, array $codes): string
    {
        $parts = [];

        foreach ($codes as $code) {
            $value = $values[$code] ?? '';
            if ($value !== '') {
                $parts[] = $value;
            }
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        if (count($parts) >= 2) {
            return $parts[0] . ' (' . implode(', ', array_slice($parts, 1)) . ')';
        }

        return implode(' ', $parts);
    }
}
