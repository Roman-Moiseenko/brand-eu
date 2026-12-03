<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed;

use App\Modules\Output\Domain\Entities\FeedEntity;
use App\Modules\Output\Domain\Interfaces\FeedRepositoryInterface;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use App\Modules\Output\Infrastructure\Persistence\Query\FeedExportQueryRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Собирает фид пофрагментно и пишет его сразу в файл.
 *
 * Товары выгружаются чанками по 100 штук, поэтому память расходуется
 * на один чанк, а не на весь каталог (7 000+ товаров).
 */
final class FeedFileBuilderService
{
    private const int CHUNK_SIZE = 100;

    private const int LOCK_TTL = 1800;

    public function __construct(
        private readonly FeedFileStorage $storage,
        private readonly FeedExportQueryRepository $exportRepository,
        private readonly FeedRepositoryInterface $feedRepository,
        private readonly FeedGeneratorFactory $generatorFactory,
    ) {}

    public function exists(FeedFormat $format, ?int $feedId = null): bool
    {
        return $this->storage->exists($format, $feedId);
    }

    public function path(FeedFormat $format, ?int $feedId = null): string
    {
        return $this->storage->path($format, $feedId);
    }

    public function stream(FeedFormat $format, ?int $feedId = null): void
    {
        $this->storage->stream($format, $feedId);
    }

    public function build(FeedFormat $format, ?int $feedId = null): void
    {
        set_time_limit(0);

        $lockKey = 'feed-build:' . $format->value . ':' . ($feedId ?? 'all');
        $lock = Cache::lock($lockKey, self::LOCK_TTL);

        if (!$lock->get()) {
            // Фид уже строится другим процессом — пропускаем.
            return;
        }

        try {
            $this->doBuild($format, $feedId);
        } finally {
            $lock->release();
        }
    }

    private function doBuild(FeedFormat $format, ?int $feedId = null): void
    {
        $generator = $this->generatorFactory->make($format);
        $feed = $feedId !== null ? $this->feedRepository->getById($feedId) : null;

        $ids = $feed !== null
            ? $this->exportRepository->getProductIds($feed)
            : $this->exportRepository->getAllPublishedProductIds();

        $info = $this->exportRepository->getInfo($feed);

        $categoryIds = $ids === []
            ? []
            : $this->exportRepository->categoryIdsForProductIds($ids);
        $categories = $this->exportRepository->categoriesToArray($categoryIds);

        $date = now()->format('Y-m-d\TH:i');
        $temp = $this->storage->createTemp($format, $feedId);

        try {
            $this->storage->append($temp, $generator->start($info, $date));

            foreach ($categories as $category) {
                $this->storage->append($temp, $generator->category($category));
            }

            $this->storage->append($temp, $generator->afterCategories());

            foreach (array_chunk($ids, self::CHUNK_SIZE) as $chunk) {
                $products = $this->exportRepository->productsToArray(
                    $chunk,
                    $feed?->priceMin,
                    $feed?->priceMax,
                );

                foreach ($products as $product) {
                    $this->storage->append($temp, $generator->product($product, $date));
                }
            }

            $this->storage->append($temp, $generator->end());
            $this->storage->commit($temp, $format, $feedId);
        } catch (\Throwable $e) {
            if (is_file($temp)) {
                unlink($temp);
            }

            throw $e;
        }
    }
}
