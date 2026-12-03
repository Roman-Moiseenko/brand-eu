<?php

declare(strict_types=1);

namespace App\Modules\Output\Domain\ValueObjects;

/**
 * Формат файла фида (стратегия генерации).
 *
 * Расширяется при добавлении новых площадок (например VK).
 */
enum FeedFormat: string
{
    case GOOGLE = 'google';
    case YANDEX = 'yandex';
    case YANDEX_MARKET = 'yandex-market';
}
