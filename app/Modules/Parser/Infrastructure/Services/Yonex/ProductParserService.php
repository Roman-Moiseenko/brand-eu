<?php

declare(strict_types=1);

namespace App\Modules\Parser\Infrastructure\Services\Yonex;

use App\Modules\Base\Service\TranslateService;
use App\Modules\Catalog\Application\Services\AttachVariantAttributeService;
use App\Modules\Catalog\Domain\Entities\ProductEntity;
use App\Modules\Catalog\Domain\Interfaces\ProductRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\AttributeName;
use App\Modules\Catalog\Domain\ValueObjects\Code;
use App\Modules\Parser\Domain\Entities\ParserProductEntity;
use App\Modules\Parser\Domain\Interfaces\ParserCategoryRepositoryInterface;
use App\Modules\Parser\Domain\Interfaces\ParserProductRepositoryInterface;
use App\Modules\Parser\Infrastructure\Jobs\LoadPublishedProductJob;
use App\Modules\Parser\Infrastructure\Services\Common\CalculateParserPriceService;
use App\Modules\Parser\Infrastructure\Services\Common\PhotosProductService;
use App\Modules\Parser\Infrastructure\Services\Common\ProductSizesService;
use App\Modules\Parser\Infrastructure\Services\YonexParserService;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Парсер страницы товара Yonex (https://www.yonex.pl).
 *
 * В отличие от Babolat здесь нет JSON с данными товара — вся информация
 * извлекается из HTML. Из спецификации часть параметров уходит в атрибуты
 * (Цвет, Материал, Для кого), остальные — в описание, вместе с блоком Technologie.
 */
readonly class ProductParserService
{
    public function __construct(
        private ParserProductRepositoryInterface $parserProductRepository,
        private ParserCategoryRepositoryInterface $parserCategoryRepository,
        private ProductRepositoryInterface $productRepository,
        private TranslateService $translateService,
        private CalculateParserPriceService $calculate,
        private AttachVariantAttributeService $attachVariantAttributeService,
        private PhotosProductService $photosProductService,
        private ProductSizesService $productSizesService,
    ) {
    }


    /**
     * Распарсить страницу товара и создать ProductEntity + ParserProductEntity.
     */
    public function create(string $page, int $categoryId): ?ProductEntity
    {
        $parsed = $this->parsePage($page);

        if ($parsed === null) {
            \Log::warning('Пропуск товара Yonex: не удалось распарсить страницу', [
                'parser_category_id' => $categoryId,
            ]);

            return null;
        }

        $name = $parsed['name'];
        $code = $parsed['code'];
        $url = $parsed['url'];
        $price = $parsed['price'];
        $images = $parsed['images'];
        $sizes = $parsed['sizes'];
        $specification = $parsed['specification'];

        // По артикулу проверяем наличие товара в базе
        if (!is_null($prod = $this->productRepository->findByCode($code))) {
            return $prod;
        }

        $category = $this->parserCategoryRepository->getById($categoryId);

        if ($category->categoryId === null) {
            \Log::warning('Пропуск товара: категория парсера не привязана к категории каталога', [
                'parser_category_id' => $categoryId,
                'product_name' => $name,
            ]);

            return null;
        }

        // Атрибуты
        $color = [];
        if (!empty($specification['Kolor'])) {
            $color = [$this->translateService->translate($specification['Kolor'])];
        }

        $whom = $this->mapGender($specification['Płeć'] ?? '');

        $material = [];
        if (!empty($specification['Materiał'])) {
            $material = array_map(
                fn (string $value): string => $this->translateService->translate($value),
                array_values(array_filter(array_map(
                    'trim',
                    preg_split('/,\s*/u', $specification['Materiał']) ?: []
                )))
            );
        }

        // Описание: базовое описание + остальные параметры спецификации + технологии
        $description = $parsed['descriptionHtml'] !== ''
            ? $this->translateService->translate($parsed['descriptionHtml'])
            : '';

        $attributeLabels = ['Płeć', 'Materiał', 'Kolor'];
        foreach ($specification as $label => $value) {
            if (in_array($label, $attributeLabels, true)) {
                continue;
            }
            if ($value === '') {
                continue;
            }

            $labelRu = $this->translateService->translate($label);
            $valueRu = $this->translateService->translate($value);
            $description .= '<p><b>' . $labelRu . ':</b> ' . $valueRu . '</p>';
        }

        foreach ($parsed['technologies'] as $technology) {
            $nameRu = $this->translateService->translate($technology['name']);
            $bodyRu = $this->translateService->translate($technology['body']);
            $description .= '<p><b>' . $nameRu . ':</b></p>' . $bodyRu;
        }

        $nameRu = $this->translateService->translate($name);

        // Создаём товар каталога
        $product = new ProductEntity(
            name: $nameRu,
            code: new Code($code),
            slug: new Slug($nameRu),
            mainCategoryId: $category->categoryId,
            brandId: $category->brandId,
        );

        $product->description = $description;
        $product = $this->productRepository->save($product);

        // Атрибуты: цвет, материал, для кого
        if (!empty($color)) {
            $this->attachVariantAttributeService->execute($product->id, $color, AttributeName::color());
        }
        if (!empty($material)) {
            $this->attachVariantAttributeService->execute($product->id, $material, AttributeName::material());
        }
        if (!empty($whom)) {
            $this->attachVariantAttributeService->execute($product->id, $whom, AttributeName::whom());
        }

        // Размерная сетка (общий сервис, без задвоения размеров)
        $sizesForParser = $this->productSizesService->build($product->id, $category->sizeGridId, $sizes);

        // Устанавливаем цену розницы и закупку
        $this->calculate->execute($price, $product->id);

        // Загружаем фото для товара
        $this->photosProductService->execute($images, $product->id, $product->name);

        // После загрузки фото публикуем товар
        LoadPublishedProductJob::dispatch($product->id)->onQueue(QueueName::PHOTO);

        // Создаём parser-товар
        $parserProduct = new ParserProductEntity(
            name: $name,
            code: $code,
        );
        $parserProduct->brandId = $category->brandId;
        $parserProduct->url = $url;
        $parserProduct->categoryId = $categoryId;
        $parserProduct->priceSell = $price;
        $parserProduct->priceBase = $price;
        $parserProduct->data = json_encode($parsed, JSON_UNESCAPED_UNICODE);
        $parserProduct->productId = $product->id;
        $parserProduct->makerId = $parsed['makerId'];

        if (!is_null($category->sizeGridId)) {
            foreach ($sizesForParser as $sizeForParser) {
                $parserProduct->addSize($sizeForParser);
            }
        }

        $this->parserProductRepository->save($parserProduct);

        return $product;
    }

    /**
     * Актуализация доступности товара: вытаскиваем размеры со страницы
     * и обновляем их через общий сервис (reconcile).
     */
    public function availability(string $page, int $parserProductId): void
    {
        $parserProduct = $this->parserProductRepository->getById($parserProductId);
        $product = $this->productRepository->getById($parserProduct->productId);

        $sizes = $this->parseSizes(new Crawler($page));

        $category = $parserProduct->categoryId !== null
            ? $this->parserCategoryRepository->getById($parserProduct->categoryId)
            : null;

        if ($category !== null && !is_null($category->sizeGridId)) {
            $reconciled = $this->productSizesService->reconcile(
                productId: $product->id,
                sizeGridId: $category->sizeGridId,
                parserSizes: $parserProduct->sizes,
                sizes: $sizes,
            );

            $parserProduct->sizes = $reconciled['sizes'];
        }

        $this->parserProductRepository->save($parserProduct);
        $this->productRepository->save($product);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parsePage(?string $page): ?array
    {
        if ($page === null || $page === '') {
            return null;
        }

        $crawler = new Crawler($page);

        $nameNode = $crawler->filter('h1[itemprop="name"]')->first();
        if ($nameNode->count() === 0) {
            return null;
        }
        $name = $this->cleanText($nameNode->text());

        // Артикул товара: "Kod produktu:"
        $code = $this->cleanText($crawler->filter('dl.code-field dd .value')->first()->text(''));
        if ($code === '') {
            return null;
        }

        // id товара в магазине бренда (body.prodXXXXXXXX)
        $bodyClass = (string) $crawler->filter('body')->attr('class');
        preg_match('/\bprod(\d+)\b/', $bodyClass, $m);

        // Картинки: ссылки из <a class="DmsImageBox"> (не обрезанные <img>)
        $images = $crawler->filter('a.DmsImageBox')->each(function (Crawler $a) {
            $href = $a->attr('href');

            return $href !== null ? $this->absoluteUrl($href) : null;
        });

        return [
            'name' => $name,
            'code' => $code,
            'makerId' => $m[1] ?? '',
            'url' => (string) $crawler->filter('link[rel="canonical"]')->attr('href'),
            'price' => $this->parsePrice($crawler),
            'images' => array_values(array_filter($images)),
            'sizes' => $this->parseSizes($crawler),
            'specification' => $this->parseSpecification($crawler),
            'descriptionHtml' => $this->extractDescription($crawler),
            'technologies' => $this->extractTechnologies($crawler),
        ];
    }

    /**
     * Размеры из "Wybierz rozmiar:". Для select — только не disabled варианты
     * (disabled = нет в наличии). Для racket — radio-кнопки.
     *
     * @return array<int, array{size: string, sku: string, price: float, available: bool}>
     */
    private function parseSizes(Crawler $crawler): array
    {
        // Сопоставление id предложения (value select/radio) → название размера
        $sizeNames = [];

        $select = $crawler->filter('select[name="kup"]');
        if ($select->count() > 0) {
            $select->filter('option')->each(function (Crawler $option) use (&$sizeNames) {
                // disabled — нет в наличии, не включаем
                if ($option->attr('disabled') !== null) {
                    return;
                }
                $value = $option->attr('value');
                if ($value === null) {
                    return;
                }
                $sizeNames[$value] = $this->cleanText($option->attr('data-nazwa') ?? $option->text());
            });
        } else {
            $crawler->filter('input[type="radio"][name="kup"]')->each(function (Crawler $radio) use (&$sizeNames) {
                $value = $radio->attr('value');
                if ($value === null) {
                    return;
                }
                $sizeNames[$value] = $this->cleanText($radio->attr('data-nazwa') ?? '');
            });
        }

        // Данные предложений: sku и цена
        $offers = [];
        $crawler->filter('.offers-div .offers')->each(function (Crawler $offer) use (&$offers) {
            $id = $offer->attr('id');
            if ($id === null) {
                return;
            }

            $offers[ltrim($id, 'w')] = [
                'sku' => $this->cleanText($offer->filter('span.code')->text('')),
                'price' => (float) ($offer->filter('span[itemprop="price"]')->attr('content') ?? 0),
            ];
        });

        $sizes = [];
        foreach ($sizeNames as $offerId => $sizeName) {
            if ($sizeName === '') {
                continue;
            }

            $sizes[] = [
                'size' => $sizeName,
                'sku' => $offers[$offerId]['sku'] ?? '',
                'price' => $offers[$offerId]['price'] ?? 0,
                'available' => true,
            ];
        }

        return $sizes;
    }

    /**
     * Спецификация товара: ['Płeć' => 'damskie', 'Materiał' => '...', ...].
     *
     * @return array<string, string>
     */
    private function parseSpecification(Crawler $crawler): array
    {
        $result = [];

        $crawler->filter('#specification .specification-columns .item')->each(function (Crawler $item) use (&$result) {
            // Структура: .item > div (обёртка) > [div (название), div (strong значение)]
            $wrapper = $item->children()->first();
            if ($wrapper->count() === 0) {
                return;
            }

            $label = rtrim($this->cleanText($wrapper->children()->first()->text('')), ':');
            if ($label === '') {
                return;
            }

            $result[$label] = $this->cleanText($item->filter('strong')->first()->text(''));
        });

        return $result;
    }

    private function extractDescription(Crawler $crawler): string
    {
        $description = $crawler->filter('#description')->first();
        if ($description->count() === 0) {
            return '';
        }

        // Собираем только <p>, без заголовка "Opis produktu"
        $parts = $description->filter('p')->each(fn (Crawler $p) => $p->outerHtml());

        return implode('', $parts);
    }

    /**
     * @return array<int, array{name: string, body: string}>
     */
    private function extractTechnologies(Crawler $crawler): array
    {
        $result = [];

        $crawler->filter('.product-technologies-owl .swiper-slide.item')->each(function (Crawler $slide) use (&$result) {
            $nameNode = $slide->filter('.item-description-name .title')->first();
            if ($nameNode->count() === 0) {
                return;
            }

            $bodyNode = $slide->filter('.item-description-body')->first();
            $result[] = [
                'name' => $this->cleanText($nameNode->text()),
                'body' => $bodyNode->count() > 0 ? $bodyNode->html() : '',
            ];
        });

        return $result;
    }

    /**
     * Płeć → атрибут "Для кого".
     *
     * @return string[]
     */
    private function mapGender(string $gender): array
    {
        $gender = mb_strtolower(trim($gender), 'UTF-8');

        return match ($gender) {
            'męskie' => ['Для него'],
            'damskie' => ['Для нее'],
            default => [],
        };
    }

    private function parsePrice(Crawler $crawler): float
    {
        $node = $crawler->filter('.price-current .value span')->first();
        if ($node->count() === 0) {
            return 0;
        }

        return (float) str_replace(',', '.', trim($node->text()));
    }

    private function absoluteUrl(string $url): string
    {
        if (str_starts_with($url, 'http')) {
            return $url;
        }

        return rtrim(YonexParserService::URL_CATEGORIES, '/') . '/' . ltrim($url, '/');
    }

    private function cleanText(string $text): string
    {
        $text = str_replace("\xC2\xA0", ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
