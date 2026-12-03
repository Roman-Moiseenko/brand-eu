<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed\Generators;

use App\Modules\Output\Application\DTOs\Feed\FeedCategoryData;
use App\Modules\Output\Application\DTOs\Feed\FeedInfoData;
use App\Modules\Output\Application\DTOs\Feed\FeedProductData;
use App\Modules\Output\Application\Interfaces\FeedFormatGeneratorInterface;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;

/**
 * Генератор Google Merchant (RSS 2.0 + пространство имён g:).
 *
 * Портирует разметку resources/views/output/feed-google.blade.php
 * в пофрагментную запись без накопления всего документа в памяти.
 */
final class GoogleMerchantGenerator implements FeedFormatGeneratorInterface
{
    public function format(): FeedFormat
    {
        return FeedFormat::GOOGLE;
    }

    public function start(FeedInfoData $info, string $date): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">' . "\n"
            . '    <channel>' . "\n"
            . '        <title>' . $this->escape($info->name) . '</title>' . "\n"
            . '        <description>' . $this->escape($info->description) . '</description>' . "\n"
            . '        <link>' . $this->escape($info->url) . '</link>' . "\n";
    }

    public function category(FeedCategoryData $category): string
    {
        return '';
    }

    public function afterCategories(): string
    {
        return '';
    }

    public function product(FeedProductData $product, string $date): string
    {
        $xml = '        <item>' . "\n"
            . '            <g:id>' . $product->id . '</g:id>' . "\n"
            . '            <g:title>' . $this->escape($product->name) . '</g:title>' . "\n"
            . '            <g:description>' . $this->cdata($product->description) . '</g:description>' . "\n"
            . '            <g:link>' . $this->escape($product->url) . '</g:link>' . "\n";

        if ($product->images !== []) {
            $xml .= '            <g:image_link>' . $this->escape($product->images[0]) . '</g:image_link>' . "\n";
        }

        $xml .= '            <g:availability>' . ($product->store ? 'in_store' : 'preorder') . '</g:availability>' . "\n";

        if (!$product->store) {
            $xml .= '            <g:availability_date>' . $this->escape($date) . '</g:availability_date>' . "\n";
        }

        $xml .= '            <g:price>' . $this->number($product->price) . ' RUB</g:price>' . "\n"
            . '            <g:condition>new</g:condition>' . "\n"
            . '        </item>' . "\n";

        return $xml;
    }

    public function end(): string
    {
        return '    </channel>' . "\n"
            . '</rss>' . "\n";
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function cdata(string $value): string
    {
        return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $value) . ']]>';
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
