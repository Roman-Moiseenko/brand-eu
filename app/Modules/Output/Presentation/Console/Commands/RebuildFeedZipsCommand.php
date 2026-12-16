<?php

declare(strict_types=1);

namespace App\Modules\Output\Presentation\Console\Commands;

use App\Modules\Output\Domain\Interfaces\FeedRepositoryInterface;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use App\Modules\Output\Infrastructure\Jobs\BuildFeedZipFileJob;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Illuminate\Console\Command;

/**
 * Ночное пересоздание архивов фидов: по одной задаче на архив yandex-фида
 * и одна задача на архив общего фида yandex-market.
 */
class RebuildFeedZipsCommand extends Command
{
    protected $signature = 'output:feeds-zip-rebuild';

    protected $description = 'Пересоздание всех архивов фидов (zip) через очередь';

    public function __construct(
        private readonly FeedRepositoryInterface $feedRepository,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $feedIds = $this->feedRepository->getActiveIds();

        foreach ($feedIds as $feedId) {
            BuildFeedZipFileJob::dispatch($feedId, FeedFormat::YANDEX)->onQueue(QueueName::FEED);
        }

        BuildFeedZipFileJob::dispatch(null, FeedFormat::YANDEX_MARKET)->onQueue(QueueName::FEED);

        $this->info(sprintf(
            'Поставлено задач в очередь "%s": %d (архивы фидов) + 1 (архив yandex-market).',
            QueueName::FEED,
            count($feedIds),
        ));

        return self::SUCCESS;
    }
}
