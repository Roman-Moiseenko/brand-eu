<?php

namespace App\Modules\Shop\Infrastructure\Persistence\Builders;

use App\Modules\Accounting\Application\Actions\Organization\GetSellerOrganizationQuery;
use App\Modules\Accounting\Application\DTOs\Organization\OrganizationSchemaData;
use App\Modules\Catalog\Domain\ValueObjects\AttributeName;
use App\Modules\Shop\Application\DTOs\Elements\ImageInfoData;
use App\Modules\Shop\Application\DTOs\Entities\CategoryRoomData;
use App\Modules\Shop\Application\DTOs\Entities\IkeaProductData;
use App\Modules\Shop\Application\DTOs\Entities\PageData;
use App\Modules\Shop\Application\DTOs\Entities\PostCardData;
use App\Modules\Shop\Application\DTOs\Entities\PostCategoryData;
use App\Modules\Shop\Application\DTOs\Entities\PostData;
use App\Modules\Shop\Application\DTOs\Entities\ProductCardData;
use App\Modules\Shop\Application\DTOs\Entities\ProductData;
use App\Modules\Shop\Application\DTOs\PageElements\SeoData;
use App\Modules\Shop\Application\Interfaces\BreadcrumbProviderInterface;
use App\Modules\Shop\Domain\Schema\ArticleSchema;
use App\Modules\Shop\Domain\Schema\BreadcrumbSchema;
use App\Modules\Shop\Domain\Schema\FAQSchema;
use App\Modules\Shop\Domain\Schema\ItemListSchema;
use App\Modules\Shop\Domain\Schema\OfferSchema;
use App\Modules\Shop\Domain\Schema\OrganizationSchema;
use App\Modules\Shop\Domain\Schema\ProductOfferSchema;
use App\Modules\Shop\Domain\Schema\ProductSchema;
use App\Modules\Shop\Domain\Schema\SchemaData;
use App\Modules\Shop\Domain\Schema\WebPageSchema;

class SchemaBuilder
{
    private ?OrganizationSchema $organization = null;
    private ?OrganizationSchemaData $organizationData = null;
    private bool $organizationResolved = false;

    public function __construct(
        private readonly BreadcrumbProviderInterface $breadcrumbProvider,
        private readonly GetSellerOrganizationQuery $sellerOrganizationQuery,
    ) {}

    /**
     * @param array<string, array<int, array{name: string, value: mixed}>> $attributes
     * @param array<int, array{name: string, slug: string, image: string}> $categories
     */
    public function buildForProduct(ProductData $product, SeoData $seo, array $attributes = [], array $categories = []): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo, $product->publishedAt, $product->updatedAt);
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.product.view', [$product->slug]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);
        $graph[] = new ProductSchema(
            name: $product->name,
            description: trim(strip_tags($product->description ?? '')),
            image: array_map(fn($image) => url($image->src), $product->images),
            sku: $product->code,
            offer: new ProductOfferSchema(
                price: $product->price,
                availability: $product->only_on_order ? 'PreOrder' : 'InStock',
                seller: $this->buildSeller(),
            ),
            url: route('shop.product.view', $product->slug),
            mpn: $product->code,
            id: $this->productSchemaId($product),
            category: $this->buildCategories($categories),
            color: $this->resolveColor($attributes),
            width: $product->dimensions->width > 0 ? $product->dimensions->width : null,
            height: $product->dimensions->height > 0 ? $product->dimensions->height : null,
            depth: $product->dimensions->depth > 0 ? $product->dimensions->depth : null,
            brand: $this->buildBrand($product),
        );

        return new SchemaData($graph);
    }

    public function buildForIkeaProduct(IkeaProductData $product, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo);
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.ikea.product', [$product->code]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);
        $graph[] = new ProductSchema(
            name: $product->name,
            description: trim(strip_tags($product->description ?? '')),
            image: array_map(fn($image) => url($image->src), $product->images),
            sku: $product->code,
            offer: new OfferSchema($product->price),
            url: route('shop.ikea.product', $product->code)
        );

        return new SchemaData($graph);
    }

    /**
     * @param CategoryRoomData[] $categories
     * @return SchemaData
     */
    public function buildForCategoryIndex(array $categories, string $entity, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo);
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.' . $entity . '.index');
        $graph[] = new BreadcrumbSchema($breadcrumbs);
        // Корневая категория – список дочерних
        $items = array_map(
            fn($child) => [
                'name' => $child->name,
                'url' => route('shop.' . $entity . '.view', $child->slug),
            ],
            $categories
        );
        $graph[] = new ItemListSchema($items);

        return new SchemaData($graph);
    }

    /**
     * @param ProductCardData[] $products
     * @param string $slug
     * @param string $entity
     * @param array $faq
     * @param SeoData $seo
     * @return SchemaData
     */
    public function buildForProductIndex(array $products, string $slug, string $entity, array $faq, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo);
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.' . $entity . '.view', [$slug]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);

        // Категория с товарами – список товаров
        $items = array_map(
            fn($product) => [
                'type' => 'Product',
                'name' => $product->name,
                'mainEntityOfPage' => route('shop.product.view', $product->slug),
                'url' => route('shop.product.view', $product->slug),
                'image' => $product->image->src,
                "Offers" => [
                    "@type" => "Offer",
                    "price" => number_format($product->price, 2, '.', ''),
                    "priceCurrency" => "RUB",
                    "availability" => $product->only_on_order ? 'https://schema.org/PreOrder' : "https://schema.org/InStock"
                ],
                'brand' => [
                    "@type" => "Brand",
                    "name" => $product->brand,
                ],
            ],
            $products
        );
        $graph[] = new ItemListSchema($items);
        if (!empty($faq)) $graph[] = new FAQSchema($faq);

        return new SchemaData($graph);
    }

    public function buildForPage(PageData $data, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage(
            $seo,
            $data->publishedAt !== '' ? $data->publishedAt : null,
            $data->updatedAt !== '' ? $data->updatedAt : null,
            $this->primaryImageOfPage($data->image, $data->name),
        );
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.page.view', [$data->slug]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);

        return new SchemaData($graph);
    }

    public function buildForPost(PostData $data, array $faq, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage(
            $seo,
            $data->publishedAt !== '' ? $data->publishedAt : null,
            $data->updatedAt !== '' ? $data->updatedAt : null,
            $this->primaryImageOfPage($data->image, $data->title),
        );
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.post.view', [$data->slug]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);
        $graph[] = new ArticleSchema(
            headline: $data->title,
            description: $data->fragment,
            image: $this->articleImage($data),
            datePublished: $data->publishedAt !== '' ? $data->publishedAt : null,
            dateModified: $data->updatedAt !== '' ? $data->updatedAt : null,
            author: $this->buildAuthor($data),
            publisher: $this->buildPublisher(),
        );
        if (!empty($faq)) $graph[] = new FAQSchema($faq);

        return new SchemaData($graph);
    }

    public function createSchema(SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo);
        $this->appendOrganization($graph);

        return new SchemaData($graph);
    }

    /**
     *
     * @param PostCategoryData $category
     * @param PostCardData[] $posts
     * @return SchemaData
     */
    public function buildForPosts(PostCategoryData $category, array $posts, SeoData $seo): SchemaData
    {
        $graph = [];
        $graph[] = $this->webPage($seo);
        $this->appendOrganization($graph);
        $breadcrumbs = $this->breadcrumbProvider->generate('shop.posts.view', [$category->slug]);
        $graph[] = new BreadcrumbSchema($breadcrumbs);
        $items = array_map(
            fn(PostCardData $post) => [
                'name' => $post->caption,
                'url' => route('shop.post.view', $post->slug),
            ],
            $posts
        );
        $graph[] = new ItemListSchema($items);

        return new SchemaData($graph);
    }

    /**
     * @param array{@type: string, url: string, width: int, height: int, caption: string}|null $primaryImageOfPage
     */
    private function webPage(SeoData $seo, ?string $datePublished = null, ?string $dateModified = null, ?array $primaryImageOfPage = null): WebPageSchema
    {
        return new WebPageSchema(
            name: $seo->title,
            description: trim(strip_tags($seo->description)),
            url: url()->current(),
            datePublished: $datePublished,
            dateModified: $dateModified,
            potentialAction: $this->searchAction(),
            primaryImageOfPage: $primaryImageOfPage,
        );
    }

    /**
     * @return array{@type: string, target: array{@type: string, urlTemplate: string}, 'query-input': string}
     */
    private function searchAction(): array
    {
        return [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'      => 'EntryPoint',
                'urlTemplate' => route('shop.product.search-index') . '?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ];
    }

    /**
     * @param array<int, mixed> $graph
     */
    private function appendOrganization(array &$graph): void
    {
        $organization = $this->organization();
        if ($organization !== null) {
            $graph[] = $organization;
        }
    }

    private function organization(): ?OrganizationSchema
    {
        if (!$this->organizationResolved) {
            $this->organizationResolved = true;

            $data = $this->sellerOrganizationQuery->execute();
            if ($data !== null) {
                $this->organizationData = $data;
                $this->organization = $this->buildOrganization($data);
            }
        }

        return $this->organization;
    }

    private function buildOrganization(OrganizationSchemaData $data): OrganizationSchema
    {
        return new OrganizationSchema(
            name: $data->name,
            url: $data->url !== '' ? $data->url : config('app.url'),
            logoUrl: $data->logoUrl,
            logoWidth: $data->logoWidth,
            logoHeight: $data->logoHeight,
            logoCaption: $data->logoCaption,
            phones: $data->phones,
            address: $this->buildAddress($data),
            sameAs: $data->sameAs,
        );
    }

    /**
     * @return array{postalCode: ?string, addressLocality: ?string, streetAddress: string}
     */
    private function buildAddress(OrganizationSchemaData $data): array
    {
        $address = $data->address;

        $streetAddress = trim(implode(' ', array_filter([
            $address->street,
            $address->house,
            $address->building ? 'корпус ' . $address->building : null,
        ])));

        return [
            'postalCode' => $address->postalCode,
            'addressLocality' => $address->city,
            'streetAddress' => $streetAddress,
        ];
    }

    private function productSchemaId(ProductData $product): string
    {
        $code = preg_replace('/[\s\-.]/', '', $product->code);

        return route('shop.product.view', $product->slug) . '#' . $code;
    }

    /**
     * @param array<int, array{name: string, slug: string, image: string}> $categories
     * @return array<int, array{@type: string, name: string, url: string, image?: string}>
     */
    private function buildCategories(array $categories): array
    {
        $result = [];

        foreach ($categories as $category) {
            $item = [
                '@type' => 'CategoryCode',
                'name'  => $category['name'],
                'url'   => route('shop.category.view', $category['slug']),
            ];

            if (!empty($category['image'])) {
                $item['image'] = $category['image'];
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * @return array{@type: string, name: string, logo?: string}
     */
    private function buildBrand(ProductData $product): array
    {
        $brand = [
            '@type' => 'Brand',
            'name'  => $product->brandName,
        ];

        if ($product->brandLogo !== '') {
            $brand['logo'] = $product->brandLogo;
        }

        return $brand;
    }

    /**
     * @return array{@type: string, name: string, url: string, brand?: array{@type: string, name: string}}
     */
    private function buildSeller(): array
    {
        $data = $this->organizationData;
        if ($data === null) {
            return [];
        }

        $seller = [
            '@type' => 'Organization',
            'name'  => $data->name,
            'url'   => $data->url !== '' ? $data->url : config('app.url'),
        ];

        if ($data->traderName !== '') {
            $seller['brand'] = [
                '@type' => 'Brand',
                'name'  => $data->traderName,
            ];
        }

        return $seller;
    }

    /**
     * @return string[]
     */
    private function articleImage(PostData $data): array
    {
        $src = $data->image->src;

        if ($src === '' || $src === '/images/no-image.jpg') {
            return [];
        }

        return [$src];
    }

    /**
     * @return array{@type: string, url: string, width: int, height: int, caption: string}|null
     */
    private function primaryImageOfPage(ImageInfoData $image, string $caption): ?array
    {
        $src = $image->src;

        if ($src === '' || $src === '/images/no-image.jpg') {
            return null;
        }

        return [
            '@type'   => 'ImageObject',
            'url'     => $src,
            'width'   => 1200,
            'height'  => 630,
            'caption' => $caption,
        ];
    }

    /**
     * @return array{@type: string, name: string, url?: string}
     */
    private function buildAuthor(PostData $data): array
    {
        if ($data->authorName === '') {
            return [];
        }

        $author = [
            '@type' => 'Person',
            'name'  => $data->authorName,
        ];

        if ($data->authorUrl !== '') {
            $author['url'] = $data->authorUrl;
        }

        return $author;
    }

    /**
     * @return array{@type: string, name: string, logo?: array{@type: string, url: string}}
     */
    private function buildPublisher(): array
    {
        $data = $this->organizationData;
        if ($data === null) {
            return [];
        }

        $publisher = [
            '@type' => 'Organization',
            'name'  => $data->name,
        ];

        if ($data->logoUrl !== '') {
            $publisher['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $data->logoUrl,
            ];
        }

        return $publisher;
    }

    /**
     * @param array<string, array<int, array{name: string, value: mixed}>> $attributes
     */
    private function resolveColor(array $attributes): string
    {
        foreach ($attributes as $group) {
            foreach ($group as $attribute) {
                if (($attribute['name'] ?? '') === AttributeName::COLOR) {
                    $value = $attribute['value'] ?? '';

                    return is_array($value) ? implode(', ', $value) : (string) $value;
                }
            }
        }

        return '';
    }
}
