<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Queries\Feed;

use App\Modules\Output\Application\DTOs\Feed\FeedExportData;
use App\Modules\Output\Application\DTOs\Feed\FeedInfoData;
use App\Modules\Output\Domain\Entities\FeedEntity;
use App\Modules\Output\Infrastructure\Persistence\Query\FeedExportQueryRepository;
use App\Modules\Shop\Infrastructure\Persistence\CacheInvalidationRegistry;
use Illuminate\Support\Facades\Cache;

readonly class GetFeedForYandexQuery
{
    public function __construct(
        private FeedExportQueryRepository $repository,
    ) {}

    public function execute(FeedEntity $feed): FeedExportData
    {
        $version = (int) Cache::get(CacheInvalidationRegistry::FEED_VERSION, 0);

        $key = str_replace(
            ['{id}', '{version}'],
            [(string) $feed->id, (string) $version],
            CacheInvalidationRegistry::FEED_EXPORT,
        );

        $export = Cache::remember(
            $key,
            now()->addDay(),
            fn () => $this->repository->compute($feed),
        );

        return new FeedExportData(
            info: $export['info'],
            products: $export['products'],
            categories: $export['categories'],
        );
    }
}
