<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services;

use App\Modules\Accounting\Application\Actions\ProductPrice\GetLatestPricesQuery;
use App\Modules\Accounting\Domain\ValueObjects\PriceType;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\ProductSize;
use App\Modules\Output\Infrastructure\Services\GoogleMerchantAuthenticator;
use App\Modules\Shared\Application\Actions\GetGalleryThumbUseCase;
use Google\Shopping\Merchant\Products\V1\Availability;
use Google\Shopping\Merchant\Products\V1\Client\ProductInputsServiceClient;
use Google\Shopping\Merchant\Products\V1\Condition;
use Google\Shopping\Merchant\Products\V1\InsertProductInputRequest;
use Google\Shopping\Merchant\Products\V1\ProductAttributes;
use Google\Shopping\Merchant\Products\V1\ProductInput;
use Google\Shopping\Merchant\Products\V1\SizeSystem;
use Google\Shopping\Type\Destination\DestinationEnum;
use Google\Shopping\Type\Price as GooglePrice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Выгрузка товаров в Google Merchant через новый Merchant API
 * (ProductInputsServiceClient).
 *
 * Товары без размерной сетки отправляются одной записью. Товары с размерной
 * сеткой — по одной записи на каждый активный вариант размера, объединённые
 * через item_group_id.
 */
readonly class GoogleMerchantUploadService
{
    private const string MODEL_TYPE = 'catalog.product';

    private const string CONTENT_LANGUAGE = 'ru';

    private const string FEED_LABEL = 'RU';

    private const string CURRENCY = 'RUB';

    private const string TRANSPORT = 'rest';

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
     * @return array<int, array{id: string, title: string, ok: bool, response: string}>
     */
    public function uploadByIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $client = new ProductInputsServiceClient([
            'credentials' => $this->authenticator->getCredentials(),
            'transport' => self::TRANSPORT,
        ]);

        $merchantId = (string) config('shop.google.merchant_id');
        $parent = 'accounts/' . $merchantId;
        $dataSource = $parent . '/dataSources/' . config('shop.google.data_sources_id');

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
            foreach ($this->buildProductInputs($product) as [$offerId, $title, $productInput]) {
                try {
                    $request = new InsertProductInputRequest();
                    $request->setParent($parent);
                    $request->setDataSource($dataSource);
                    $request->setProductInput($productInput);

                    $response = $client->insertProductInput($request);

                    $results[] = [
                        'id' => $offerId,
                        'title' => $title,
                        'ok' => true,
                        'response' => $response->serializeToJsonString(),
                    ];
                } catch (\Throwable $e) {
                    Log::error('Google Merchant upload failed', [
                        'offer_id' => $offerId,
                        'error' => $e->getMessage(),
                    ]);

                    $results[] = [
                        'id' => $offerId,
                        'title' => $title,
                        'ok' => false,
                        'response' => $e->getMessage(),
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Регистрирует GCP-проект сервисного аккаунта в Merchant Center.
     *
     * Одноразовый вызов developerRegistration:registerGcp. Должен выполняться
     * от аккаунта с правами ADMIN в Merchant Center.
     *
     * @return array<string, mixed>
     */
    public function registerGcp(): array
    {
        $merchantId = (string) config('shop.google.merchant_id');
        $developerEmail = (string) config('shop.google.developer_email');

        $response = Http::withToken($this->authenticator->getAccessToken())
            ->acceptJson()
            ->asJson()
            ->post(
                'https://merchantapi.googleapis.com/accounts/v1/accounts/'
                    . $merchantId . '/developerRegistration:registerGcp',
                ['developerEmail' => $developerEmail],
            );

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json() ?? $response->body(),
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: ProductInput}> offerId, title, ProductInput
     */
    private function buildProductInputs(Product $product): array
    {
        $availability = $product->published && !$product->not_sale
            ? Availability::IN_STOCK
            : Availability::OUT_OF_STOCK;

        $price = (float) ($this->latestPricesQuery->execute($product->id)[PriceType::RETAIL] ?? 0);
        $images = $this->galleryThumbUseCase->execute($product->id, self::MODEL_TYPE);
        $link = route('shop.product.view', $product->slug);

        $sizes = $product->productSizes;

        if ($sizes->isEmpty()) {
            $attributes = $this->buildAttributes(
                product: $product,
                size: null,
                sizeLabel: null,
                link: $link,
                price: $price,
                images: $images,
                availability: $availability,
            );

            return [[
                $product->code,
                $product->name,
                $this->buildProductInput($product->code, $attributes),
            ]];
        }

        $dimensions = $product->sizeGrid?->dimensions ?? [];
        $codes = array_values(array_filter(array_map(
            static fn (array $dimension) => $dimension['code'] ?? '',
            $dimensions,
        )));

        $result = [];

        /** @var ProductSize $size */
        foreach ($sizes as $size) {
            $values = is_array($size->values) ? $size->values : [];
            $label = $this->buildSizeLabel($values, $codes);

            $offerId = $product->code . '-' . $size->id;
            $title = $product->name . '-' . $label;

            $attributes = $this->buildAttributes(
                product: $product,
                size: $size,
                sizeLabel: $label,
                link: $link . '?size=' . $size->id,
                price: $price,
                images: $images,
                availability: $availability,
            );

            $result[] = [$offerId, $title, $this->buildProductInput($offerId, $attributes)];
        }

        return $result;
    }

    private function buildProductInput(string $offerId, ProductAttributes $attributes): ProductInput
    {
        $productInput = new ProductInput();
        $productInput->setOfferId($offerId);
        $productInput->setContentLanguage(self::CONTENT_LANGUAGE);
        $productInput->setFeedLabel(self::FEED_LABEL);
        $productInput->setProductAttributes($attributes);

        return $productInput;
    }

    /**
     * @param string[] $images
     */
    private function buildAttributes(
        Product $product,
        ?ProductSize $size,
        ?string $sizeLabel,
        string $link,
        float $price,
        array $images,
        int $availability,
    ): ProductAttributes {
        $attributes = new ProductAttributes();
        $attributes->setTitle($sizeLabel !== null ? $product->name . '-' . $sizeLabel : $product->name);
        $attributes->setDescription($product->description ?: $product->name);
        $attributes->setLink($link);
        $attributes->setAvailability($availability);
        $attributes->setCondition(Condition::PBNEW);
        $attributes->setExcludedDestinations([DestinationEnum::SHOPPING_ADS]);

        $googlePrice = new GooglePrice();
        $googlePrice->setAmountMicros((int) round($price * 1_000_000));
        $googlePrice->setCurrencyCode(self::CURRENCY);
        $attributes->setPrice($googlePrice);

        if ($images !== []) {
            $attributes->setImageLink($images[0]);
        }

        if (count($images) > 1) {
            $attributes->setAdditionalImageLinks(array_slice($images, 1));
        }

        $brand = $product->brand?->name;
        if (!empty($brand)) {
            $attributes->setBrand($brand);
        }

        if ($size !== null) {
            $values = is_array($size->values) ? $size->values : [];

            $attributes->setItemGroupId($product->code);
            $attributes->setSizeSystem(SizeSystem::EU);

            $sizeValue = $values['size'] ?? $sizeLabel;
            if (!empty($sizeValue)) {
                $attributes->setSize($sizeValue);
            }
        }

        return $attributes;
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
