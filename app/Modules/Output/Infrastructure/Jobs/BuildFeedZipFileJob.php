<?php

declare(strict_types=1);

namespace App\Modules\Output\Infrastructure\Jobs;

use App\Modules\Output\Application\Services\Feed\FeedZipFileBuilderService;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Генерация zip-архива уже сформированного файла фида.
 *
 * - feedId === null — архив yandex-market;
 * - format === null — для фида архивируется формат yandex;
 * - format задан — архивируется один конкретный формат.
 *
 * Задача уникальна по паре (feedId, format).
 */
class BuildFeedZipFileJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const int UNIQUE_FOR = 1800;

    public function __construct(
        public readonly ?int $feedId = null,
        public readonly ?FeedFormat $format = null,
    ) {}

    public function uniqueId(): string
    {
        return 'zip:' . ($this->feedId ?? 'all') . ':' . ($this->format?->value ?? 'all');
    }

    public function uniqueFor(): int
    {
        return self::UNIQUE_FOR;
    }

    public function handle(FeedZipFileBuilderService $builder): void
    {
        if ($this->feedId === null) {
            $builder->build(FeedFormat::YANDEX_MARKET);

            return;
        }

        if ($this->format !== null) {
            $builder->build($this->format, $this->feedId);

            return;
        }

        $builder->build(FeedFormat::YANDEX, $this->feedId);
    }
}
