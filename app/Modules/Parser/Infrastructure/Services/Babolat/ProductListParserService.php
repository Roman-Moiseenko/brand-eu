<?php

namespace App\Modules\Parser\Infrastructure\Services\Babolat;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;

class ProductListParserService
{
    public function execute(string $categoryUrl): array
    {
        return $this->list(
            $categoryUrl,
            function(string $url) {
                $crawler = new Crawler($this->html($url));
                return [
                    $this->extractProductLinks($crawler, $url),
                    $this->extractNextPageUrl($crawler, $url),
                ];
            }
        );
    }

    private function html(string $url): string
    {
        return Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; Parser/1.0)',
        ])->get($url)->body();
    }
    /**
     * Собирает ссылки на товары со всех страниц категории.
     *
     * @param string $categoryUrl
     * @param callable(string):array{0: array, 1: ?string} $parsePage
     *        возвращает [ссылки текущей страницы, url следующей страницы]
     * @return array
     */
    private function list(string $categoryUrl, callable $parsePage): array
    {
        [$links, $nextUrl] = $parsePage($categoryUrl);

        if ($nextUrl !== null) {
            $links = array_merge($links, $this->list($nextUrl, $parsePage));
        }

        return $links;
    }



    private function extractProductLinks(Crawler $crawler, string $baseUrl): array
    {
        $groups = [];

        // 1. Карточки товаров
        $cards = $crawler->filter(
            'div#js-product-list article.product-miniature, ' .
            'div#js-product-list div.product-miniature, ' .
            'article.product-miniature, div.product-miniature'
        );

        if ($cards->count() > 0) {
            $cards->each(function (Crawler $card) use (&$groups, $baseUrl) {
                $productLinks = $this->extractProductLinksFromNode($card, $baseUrl);

                if (count($productLinks) === 0) {
                    return;
                }

                // КЛЮЧЕВОЕ: строка для одного товара, массив для товара с вариантами
                $groups[] = count($productLinks) === 1
                    ? $productLinks[0]
                    : $productLinks;
            });

            return $groups;
        }

        // 2. Fallback по прямым ссылкам — здесь вариантов не видно, каждый <a> = отдельный товар
        foreach ([
                     'div#js-product-list a.product-thumbnail',
                     'div#js-product-list a[href*=".html"]',
                     'div.product-miniature a.product-thumbnail',
                     'div.product-miniature a[href*=".html"]',
                 ] as $selector) {
            $nodes = $crawler->filter($selector);
            if ($nodes->count() > 0) {
                $nodes->each(function (Crawler $node) use (&$groups, $baseUrl) {
                    $href = $node->attr('href');
                    if ($href) {
                        $groups[] = $this->absoluteUrl($href, $baseUrl); // строка
                    }
                });
                return $groups;
            }
        }

        // 3. Fallback: JSON-LD ItemList — тоже плоские ссылки, по одной на товар
        $crawler->filter('script[type="application/ld+json"]')->each(
            function (Crawler $script) use (&$groups) {
                $json = json_decode($script->text(), true);
                if (!is_array($json) || ($json['@type'] ?? '') !== 'ItemList') {
                    return;
                }
                foreach ($json['itemListElement'] ?? [] as $item) {
                    if (!empty($item['url'])) {
                        $groups[] = $item['url'];
                    }
                }
            }
        );

        return $groups;
    }

    private function extractProductLinksFromNode(Crawler $product, string $baseUrl): array
    {
        // Основная ссылка: .product-thumbnail — стандарт PrestaShop.
        // Fallback: первая .html-ссылка в DOM (в PrestaShop она идёт до .variant-links).
        $main = $product->filter('a.product-thumbnail')->first();
        if ($main->count() === 0) {
            $main = $product->filter('a[href*=".html"]')->first();
        }
        if ($main->count() === 0) {
            return [];
        }

        $mainHref = $main->attr('href');
        if (!$mainHref) {
            return [];
        }
        $mainUrl = $this->absoluteUrl($mainHref, $baseUrl);

        // Варианты
        $variants = [];
        $product->filter('div.products-variants div.variant-links a')->each(
            function (Crawler $a) use (&$variants, $baseUrl) {
                $href = $a->attr('href');
                if ($href) {
                    $variants[] = $this->absoluteUrl($href, $baseUrl);
                }
            }
        );

        // 0 или 1 вариант → основная ссылка. 2+ → все варианты.
        return count($variants) > 1 ? $variants : [$mainUrl];
    }

    private function extractNextPageUrl(Crawler $crawler, string $baseUrl): ?string
    {
        $next = $crawler->filter('nav.pagination a[rel="next"]');
        if ($next->count() === 0) {
            $next = $crawler->filter('link[rel="next"]');
        }
        if ($next->count() === 0) {
            return null;
        }
        $href = $next->first()->attr('href');
        return $href ? $this->absoluteUrl($href, $baseUrl) : null;
    }

    private function absoluteUrl(string $href, string $baseUrl): string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';

        if (str_starts_with($href, '//')) {
            return $scheme . ':' . $href;
        }
        if (str_starts_with($href, '/')) {
            return $scheme . '://' . $host . $href;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');
        return $scheme . '://' . $host . $dir . '/' . $href;
    }
}
