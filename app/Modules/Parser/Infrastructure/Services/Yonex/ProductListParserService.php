<?php

namespace App\Modules\Parser\Infrastructure\Services\Yonex;

use App\Modules\Parser\Infrastructure\Services\YonexParserService;
use Symfony\Component\DomCrawler\Crawler;

class ProductListParserService
{
    /**
     * Возвращает массив ссылок на товары со страницы категории.
     *
     * @param string $html    HTML страницы категории
     * @param string $baseUrl домен без пути, напр. https://www.yonex.pl
     * @return array<int, array{name: string, url: string, path: string}>
     */
    public function execute(string $html): array
    {
        $crawler = new Crawler($html);
        $base = rtrim(YonexParserService::URL_CATEGORIES, '/');

        $result = [];

        $crawler
            ->filter('.produkt-list .produkt-item.has-link')
            ->each(function (Crawler $node) use (&$result, $base) {
                $colours = $node->filter('.colours-items a[href]');

                if ($colours->count() > 0) {
                    $links = [];
                    $colours->each(function (Crawler $a) use (&$links, $base) {
                        $href = $a->attr('href');
                        if ($href) {
                            $links[] = $base . $href;
                        }
                    });
                    $links = array_values(array_unique($links));

                    if ($links) {
                        $result[] = $links; // массив ссылок
                    }
                    return;
                }

                $link = $node->filter('.description .title a[href]');
                if ($link->count() === 0) {
                    return;
                }

                $href = $link->attr('href');
                if ($href) {
                    $result[] = $base . $href; // одна ссылка строкой
                }
            });

        return $result;
    }


}
