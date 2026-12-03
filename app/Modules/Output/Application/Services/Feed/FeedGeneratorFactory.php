<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed;

use App\Modules\Output\Application\Interfaces\FeedFormatGeneratorInterface;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use InvalidArgumentException;

/**
 * Возвращает генератор фида по формату.
 *
 * Реестр генераторов наполняется в OutputServiceProvider, что позволяет
 * добавлять новые площадки (например VK) без изменения кода сборки.
 */
final class FeedGeneratorFactory
{
    /**
     * @param array<string, FeedFormatGeneratorInterface> $generators
     */
    public function __construct(
        private readonly array $generators,
    ) {}

    public function make(FeedFormat $format): FeedFormatGeneratorInterface
    {
        return $this->generators[$format->value]
            ?? throw new InvalidArgumentException("Нет генератора для формата «{$format->value}».");
    }
}
