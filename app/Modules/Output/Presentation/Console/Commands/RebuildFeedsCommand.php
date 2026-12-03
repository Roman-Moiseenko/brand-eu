<?php

declare(strict_types=1);

namespace App\Modules\Output\Presentation\Console\Commands;

use App\Modules\Output\Domain\Interfaces\FeedRepositoryInterface;
use App\Modules\Output\Infrastructure\Jobs\BuildFeedFileJob;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Illuminate\Console\Command;

/**
 * Ночное пересоздание фидов: по одной задаче на фид
 * и одна задача на общий фид yandex-market.
 */
class RebuildFeedsCommand extends Command
{
    protected $signature = 'output:feeds-rebuild';

    protected $description = 'Пересоздание всех фидов и yandex-market через очередь';

    public function __construct(
        private readonly FeedRepositoryInterface $feedRepository,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $feedIds = $this->feedRepository->getActiveIds();

        foreach ($feedIds as $feedId) {
            BuildFeedFileJob::dispatch($feedId)->onQueue(QueueName::FEED);
        }

        BuildFeedFileJob::dispatch(null)->onQueue(QueueName::FEED);

        $this->info(sprintf(
            'Поставлено задач в очередь "%s": %d (фиды) + 1 (yandex-market).',
            QueueName::FEED,
            count($feedIds),
        ));

        return self::SUCCESS;
    }
}
