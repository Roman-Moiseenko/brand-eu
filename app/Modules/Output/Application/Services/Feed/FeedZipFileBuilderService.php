<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed;

use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use ZipArchive;

/**
 * Создаёт zip-архив уже сформированного файла фида.
 *
 * Архив не собирается на лету: сначала формируется сам фид, затем по аналогии
 * с ним ставится задача на упаковку готового yml-файла в zip. Запись идёт во
 * временный файл, после чего он атомарно переименовывается в целевой.
 */
final class FeedZipFileBuilderService
{
    private const int LOCK_TTL = 1800;

    public function __construct(
        private readonly FeedFileStorage $storage,
        private readonly FeedFileBuilderService $feeds,
    ) {}

    public function exists(FeedFormat $format, ?int $feedId = null): bool
    {
        return $this->storage->zipExists($format, $feedId);
    }

    public function path(FeedFormat $format, ?int $feedId = null): string
    {
        return $this->storage->zipPath($format, $feedId);
    }

    public function stream(FeedFormat $format, ?int $feedId = null): void
    {
        $this->storage->zipStream($format, $feedId);
    }

    public function build(FeedFormat $format, ?int $feedId = null): void
    {
        set_time_limit(0);

        $lockKey = 'feed-zip-build:' . $format->value . ':' . ($feedId ?? 'all');
        $lock = Cache::lock($lockKey, self::LOCK_TTL);

        if (!$lock->get()) {
            // Архив уже собирается другим процессом — пропускаем.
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
        $feedPath = $this->feeds->path($format, $feedId);

        if (!is_file($feedPath)) {
            throw new RuntimeException('Файл фида отсутствует: ' . $feedPath);
        }

        $temp = $this->storage->createZipTemp($format, $feedId);

        try {
            $zip = new ZipArchive();

            if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Не удалось создать архив: ' . $temp);
            }

            try {
                if (!$zip->addFile($feedPath, basename($feedPath))) {
                    throw new RuntimeException('Не удалось добавить файл фида в архив: ' . $feedPath);
                }
                $zip->setCompressionName(basename($feedPath), ZipArchive::CM_DEFLATE);
            } finally {
                $zip->close();
            }

            $this->storage->commitZip($temp, $format, $feedId);
        } catch (\Throwable $e) {
            if (is_file($temp)) {
                unlink($temp);
            }

            throw $e;
        }
    }
}
