<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Interfaces;

use App\Modules\Output\Application\DTOs\Feed\FeedCategoryData;
use App\Modules\Output\Application\DTOs\Feed\FeedInfoData;
use App\Modules\Output\Application\DTOs\Feed\FeedProductData;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;

/**
 * Стратегия генерации фида определённого формата (Yandex Market, Google Merchant, VK...).
 *
 * Генератор не накапливает состояние: методы возвращают строковые фрагменты,
 * которые пишутся в файл по мере поступления чанков товаров.
 */
interface FeedFormatGeneratorInterface
{
    public function format(): FeedFormat;

    /**
     * Открывающая часть документа: XML-пролог, корневой элемент, метаданные
     * и открытие секции категорий (если формат её поддерживает).
     */
    public function start(FeedInfoData $info, string $date): string;

    /**
     * Одна категория. Для форматов без категорий возвращает пустую строку.
     */
    public function category(FeedCategoryData $category): string;

    /**
     * Закрытие секции категорий и открытие секции товаров (если применимо).
     */
    public function afterCategories(): string;

    /**
     * Один товар (offer/item).
     */
    public function product(FeedProductData $product, string $date): string;

    /**
     * Закрывающая часть документа.
     */
    public function end(): string;
}
