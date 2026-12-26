<?php

namespace App\Modules\Parser\Infrastructure\Services\Babolat;

use App\Modules\Base\Service\TranslateService;
use App\Modules\Catalog\Application\Services\AttachVariantAttributeService;
use App\Modules\Catalog\Domain\Entities\AttributeVariantEntity;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use App\Modules\Catalog\Domain\Interfaces\AttributeRepositoryInterface;
use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\AttributeName;
use App\Modules\Catalog\Domain\ValueObjects\Code;
use App\Modules\Parser\Application\Actions\ParserLog\CreateParserLogUseCase;
use App\Modules\Parser\Application\DTOs\ParserLog\ParserLogCreateData;
use App\Modules\Parser\Domain\Entities\ParserProductEntity;
use App\Modules\Parser\Domain\Interfaces\ParserCategoryRepositoryInterface;
use App\Modules\Parser\Domain\Interfaces\ParserProductRepositoryInterface;
use App\Modules\Parser\Domain\ValueObjects\ParserStatus;
use App\Modules\Parser\Domain\ValueObjects\PriceChangePayload;
use App\Modules\Parser\Infrastructure\Jobs\LoadPublishedProductJob;
use App\Modules\Parser\Infrastructure\Services\Common\CalculateParserPriceService;
use App\Modules\Parser\Infrastructure\Services\Common\PhotosProductService;
use App\Modules\Parser\Infrastructure\Services\Common\ProductSizesService;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use App\Modules\Shared\Domain\ValueObjects\Slug;

readonly class ProductParserService
{
    public function __construct(
        private ParserProductRepositoryInterface  $parserProductRepository,
        private ParserCategoryRepositoryInterface $parserCategoryRepository,
        private ProductRepositoryInterface        $productRepository,
        private TranslateService                  $translateService,
        private CalculateParserPriceService       $calculate,
        private AttachVariantAttributeService     $attachVariantAttributeService,
        private AttributeRepositoryInterface      $attributeRepository,
        private PhotosProductService              $photosProductService,
        private ProductSizesService               $productSizesService,
        private CreateParserLogUseCase            $createParserLogUseCase,
    )
    {
    }

    /**
     * Создаёт ProductEntity и ParserProductEntity из спарсенных данных.
     */
    public function create(array $decoded, array $sizes, int $categoryId, $url): ?ProductEntity
    {
        //По артикулу проверяем наличие товара в базе и в размерной сетке
        $code = $decoded['attributes']['1']['reference']
            ?? $decoded['attributes']['2']['reference']
            ?? $decoded['reference']
            ?? null;

        if (!is_null($prod = $this->productRepository->findByCode($code))) return $prod;
        //Находим категорию парсера
        $category = $this->parserCategoryRepository->getById($categoryId);

        if ($category->categoryId === null) {
            \Log::warning('Пропуск товара: категория парсера не привязана к категории каталога', [
                'parser_category_id' => $categoryId,
                'product_name' => $decoded['name'] ?? null,
            ]);

            return null;
        }

        $name = $this->translateService->translate($decoded['name']);

        $color = '';
        //Получаем цвет
        if (isset($decoded['attributes']['2'])) {
            $attribute = $decoded['attributes']['2'];
            if ($attribute['group'] == 'Kolor') {
                $color = $this->translateService->translate($attribute['name']);
            }
        }
        //Проверяем цвет в названии товара, и по возможности добавляем
        $attributeColor = $this->attributeRepository->findByName(AttributeName::COLOR);
        $variants = array_values(array_unique(array_map(function (AttributeVariantEntity $entity) {
            return $entity->name;
        }, $attributeColor->variants)));
        if ($variants !== []) {
            $nameHasColor = false;
            // Паттерн собирается чанками: один большой регэксп может превысить лимит PCRE
            // (~64 КБ) и вызвать "regular expression is too large".
            foreach (array_chunk($variants, 200) as $chunk) {
                $pattern = '/' . implode('|', array_map(
                    fn (string $variant) => preg_quote($variant, '/'),
                    $chunk
                )) . '/iu';
                if (preg_match($pattern, $name, $m)) {
                    $nameHasColor = true;
                    break;
                }
            }
            if (!$nameHasColor) {
                $name = $name . ', ' . $color;
            }
        }
        //Создаем Товар
        $product = new ProductEntity(
            name: $name,
            code: new Code($code),
            slug: new Slug($name),
            mainCategoryId: $category->categoryId,
            brandId: $category->brandId,
        );
        $product->description = $this->translateService->translate($decoded['description_short']);
        $product = $this->productRepository->save($product);
        //Устанавливаем цвет, как атрибут, если есть
        if (!empty($color)) $this->attachVariantAttributeService->execute($product->id, [$color], AttributeName::color());

        //Размерная сетка (общий сервис)
        $sizesForParser = $this->productSizesService->build(
            $product->id,
            $category->sizeGridId,
            array_map(fn (string $size) => ['size' => $size], $sizes),
        );

        //Устанавливаем цену розницы и закупку
        $this->calculate->execute($decoded['price_without_reduction'], $product->id);

        //Загружаем Фото для товара
        $items = array_filter(array_map(function ($item) {
            if (isset($item['large']['url'])) return $item['large']['url'];
            return false;

        }, $decoded['images']));
        $this->photosProductService->execute($items, $product->id, $product->name);
        //После загрузки фото, публикуем товар
        LoadPublishedProductJob::dispatch($product->id)->onQueue(QueueName::PHOTO);

        //Создам Парсер-товар
        $parserProduct = new ParserProductEntity(
            name: $decoded['name'],
            code: $code
        );
        $parserProduct->brandId = $category->brandId;
        $parserProduct->url = $url;
        $parserProduct->categoryId = $categoryId;
        $parserProduct->priceSell = $decoded['price_without_reduction'] - $decoded['reduction'];
        $parserProduct->priceBase = $decoded['price_without_reduction'];
        $parserProduct->data = json_encode($decoded);
        $parserProduct->productId = $product->id;
        $parserProduct->makerId = $decoded['reference'];

        if (!is_null($category->sizeGridId)) {//Есть ли размерная сетка, добавляем $sizesForParser
            foreach ($sizesForParser as $sizeForParser) {
                $parserProduct->addSize($sizeForParser);
            }
        }
        $this->parserProductRepository->save($parserProduct);

        return $product;
    }

    public function availability(mixed $decoded, array $sizes, $parserProductId)
    {
        $parserProduct = $this->parserProductRepository->getById((int) $parserProductId);
        $product = $this->productRepository->getById($parserProduct->productId);

        //Товар больше не найден у бренда — снимаем доступность
        if ($decoded === null || $decoded === []) {
            $parserProduct->availability = false;
            $product->notSale = true;

            $this->parserProductRepository->save($parserProduct);
            $this->productRepository->save($product);

            return;
        }

        $priceBase = (float) ($decoded['price_without_reduction'] ?? 0);
        $priceSell = $priceBase - (float) ($decoded['reduction'] ?? 0);
        $oldPriceSell = $parserProduct->priceSell;

        $availabilityChanged = false;

        $category = $parserProduct->categoryId !== null
            ? $this->parserCategoryRepository->getById($parserProduct->categoryId)
            : null;

        if ($category !== null && !is_null($category->sizeGridId)) {
            $reconciled = $this->productSizesService->reconcile(
                productId: $product->id,
                sizeGridId: $category->sizeGridId,
                parserSizes: $parserProduct->sizes,
                sizes: array_map(fn (string $size) => ['size' => $size], $sizes),
            );

            $parserProduct->sizes = $reconciled['sizes'];
            $availabilityChanged = $reconciled['changed'];
        }

        //Проверить цену Base и Sell и если изменилась, то изменить в $parserProduct и пересчитать в $product
        $priceChanged = $parserProduct->priceBase != $priceBase || $parserProduct->priceSell != $priceSell;
        if ($priceChanged) {
            $parserProduct->priceBase = $priceBase;
            $parserProduct->priceSell = $priceSell;
            $this->calculate->execute($priceBase, $product->id);
        }

        //Сохранить $parserProduct и $product
        $this->parserProductRepository->save($parserProduct);
        $this->productRepository->save($product);

        //Логирование изменений
        if ($availabilityChanged) {
            $this->createParserLogUseCase->execute(new ParserLogCreateData(
                status: ParserStatus::sizeAvailble(),
                parserId: $parserProduct->id,
            ));
        }

        if ($priceChanged) {
            $this->createParserLogUseCase->execute(new ParserLogCreateData(
                status: ParserStatus::priceChanged(),
                parserId: $parserProduct->id,
                payload: new PriceChangePayload($oldPriceSell, $priceSell),
            ));
        }
    }

}
