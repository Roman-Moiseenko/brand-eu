<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed\Generators;

use App\Modules\Output\Application\DTOs\Feed\FeedCategoryData;
use App\Modules\Output\Application\DTOs\Feed\FeedInfoData;
use App\Modules\Output\Application\DTOs\Feed\FeedProductData;
use App\Modules\Output\Application\Interfaces\FeedFormatGeneratorInterface;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;

/**
 * Генератор Yandex Market (yml_catalog).
 *
 * Портирует разметку resources/views/output/feed-yandex.blade.php
 * в пофрагментную запись без накопления всего документа в памяти.
 */
final class YandexMarketGenerator implements FeedFormatGeneratorInterface
{
    public function format(): FeedFormat
    {
        return FeedFormat::YANDEX;
    }

    public function start(FeedInfoData $info, string $date): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<yml_catalog date="' . $this->escape($date) . '">' . "\n"
            . '    <shop>' . "\n"
            . '        <name>' . $this->escape($info->name) . '</name>' . "\n"
            . '        <company>' . $this->escape($info->company) . '</company>' . "\n"
            . '        <url>' . $this->escape($info->url) . '</url>' . "\n"
            . '        <platform>CRM Web39</platform>' . "\n"
            . '        <version>0.9.09</version>' . "\n"
            . '        <currencies>' . "\n"
            . '            <currency id="RUR" rate="1"/>' . "\n"
            . '        </currencies>' . "\n"
            . '        <categories>' . "\n";
    }

    public function category(FeedCategoryData $category): string
    {
        if ($category->parent !== null) {
            return '            <category id="' . $category->id . '" parentId="' . $category->parent . '">'
                . $this->escape($category->name) . '</category>' . "\n";
        }

        return '            <category id="' . $category->id . '">'
            . $this->escape($category->name) . '</category>' . "\n";
    }

    public function afterCategories(): string
    {
        return '        </categories>' . "\n"
            . '        <offers>' . "\n";
    }

    public function product(FeedProductData $product, string $date): string
    {
        $xml = '            <offer id="' . $product->id . '" available="true">' . "\n"
            . '                <name>' . $this->escape($product->name) . '</name>' . "\n"
            . '                <description>' . $this->cdata($product->description) . '</description>' . "\n";

        foreach ($product->images as $image) {
            $xml .= '                <picture>' . $this->escape($image) . '</picture>' . "\n";
        }

        $xml .= '                <url>' . $this->escape($product->url) . '</url>' . "\n"
            . '                <price>' . $this->number($product->price) . '</price>' . "\n";

        if ($product->preprice > 0) {
            $xml .= '                <oldprice>' . $this->number($product->preprice) . '</oldprice>' . "\n";
        }

        $xml .= '                <currencyId>RUR</currencyId>' . "\n"
            . '                <vendorCode>' . $this->escape($product->code) . '</vendorCode>' . "\n"
            . '                <store>' . $this->bool($product->store) . '</store>' . "\n"
            . '                <pickup>' . $this->bool($product->pickup) . '</pickup>' . "\n"
            . '                <delivery>' . $this->bool($product->delivery) . '</delivery>' . "\n";

        if ($product->category !== null) {
            $xml .= '                <categoryId>' . $product->category . '</categoryId>' . "\n";
        }

        foreach ($product->params as $param) {
            $xml .= '                <param name="' . $this->escape($param->name) . '">'
                . $this->escape($param->value) . '</param>' . "\n";
        }

        return $xml . '            </offer>' . "\n";
    }

    public function end(): string
    {
        return '        </offers>' . "\n"
            . '    </shop>' . "\n"
            . '</yml_catalog>' . "\n";
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function cdata(string $value): string
    {
        return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $value) . ']]>';
    }

    private function bool(bool $value): string
    {
        return $value ? 'true' : 'false';
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
