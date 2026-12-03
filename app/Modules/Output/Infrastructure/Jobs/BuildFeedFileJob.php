<?php

declare(strict_types=1);

namespace App\Modules\Output\Infrastructure\Jobs;

use App\Modules\Output\Application\Services\Feed\FeedFileBuilderService;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Генерация файла фида.
 *
 * - feedId === null — фид yandex-market (все опубликованные товары);
 * - format === null — для фида генерируются оба формата (google + yandex);
 * - format задан — генерируется один конкретный формат.
 */
class BuildFeedFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly ?int $feedId = null,
        public readonly ?FeedFormat $format = null,
    ) {}

    public function handle(FeedFileBuilderService $builder): void
    {
        if ($this->feedId === null) {
            $builder->build(FeedFormat::YANDEX_MARKET);

            return;
        }

        if ($this->format !== null) {
            $builder->build($this->format, $this->feedId);

            return;
        }

        $builder->build(FeedFormat::GOOGLE, $this->feedId);
        $builder->build(FeedFormat::YANDEX, $this->feedId);
    }
}
