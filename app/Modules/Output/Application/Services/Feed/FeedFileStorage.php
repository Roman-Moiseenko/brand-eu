<?php

declare(strict_types=1);

namespace App\Modules\Output\Application\Services\Feed;

use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use InvalidArgumentException;

/**
 * Низкоуровневая работа с файлами фидов в storage/app/feed.
 *
 * Генерация идёт во временный файл, после чего он атомарно переименовывается
 * в целевой — поэтому exists() видит только полностью сформированный фид.
 */
final class FeedFileStorage
{
    /**
     * Базовый каталог фидов.
     */
    public function root(): string
    {
        return storage_path('app/feed');
    }

    /**
     * Создаёт каталог фидов (и подкаталог фида), если его ещё нет.
     */
    public function ensureDirectory(FeedFormat $format, ?int $feedId = null): void
    {
        $directory = $this->directory($format, $feedId);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }

    /**
     * Абсолютный путь к целевому файлу фида.
     */
    public function path(FeedFormat $format, ?int $feedId = null): string
    {
        return $this->directory($format, $feedId) . DIRECTORY_SEPARATOR . $this->filename($format);
    }

    public function exists(FeedFormat $format, ?int $feedId = null): bool
    {
        return is_file($this->path($format, $feedId));
    }

    /**
     * Отдаёт содержимое файла в поток (память O(chunk), а не O(файл)).
     */
    public function stream(FeedFormat $format, ?int $feedId = null): void
    {
        $this->streamPath($this->path($format, $feedId));
    }

    /**
     * Абсолютный путь к целевому zip-архиву фида.
     */
    public function zipPath(FeedFormat $format, ?int $feedId = null): string
    {
        return $this->directory($format, $feedId) . DIRECTORY_SEPARATOR . $this->zipFilename($format);
    }

    public function zipExists(FeedFormat $format, ?int $feedId = null): bool
    {
        return is_file($this->zipPath($format, $feedId));
    }

    /**
     * Отдаёт содержимое zip-архива в поток.
     */
    public function zipStream(FeedFormat $format, ?int $feedId = null): void
    {
        $this->streamPath($this->zipPath($format, $feedId));
    }

    /**
     * Создаёт временный файл архива для записи и возвращает его путь.
     */
    public function createZipTemp(FeedFormat $format, ?int $feedId = null): string
    {
        $this->ensureDirectory($format, $feedId);

        return $this->directory($format, $feedId) . DIRECTORY_SEPARATOR
            . '.tmp-' . $this->zipFilename($format) . '-' . uniqid('', true);
    }

    /**
     * Атомарно перемещает временный архив на место целевого.
     */
    public function commitZip(string $tempPath, FeedFormat $format, ?int $feedId = null): void
    {
        $this->ensureDirectory($format, $feedId);

        rename($tempPath, $this->zipPath($format, $feedId));
    }

    /**
     * Создаёт временный файл для записи и возвращает его путь.
     */
    public function createTemp(FeedFormat $format, ?int $feedId = null): string
    {
        $this->ensureDirectory($format, $feedId);

        $temp = $this->directory($format, $feedId) . DIRECTORY_SEPARATOR
            . '.tmp-' . $this->filename($format) . '-' . uniqid('', true);

        touch($temp);

        return $temp;
    }

    /**
     * Дописывает фрагмент в файл.
     */
    public function append(string $path, string $content): void
    {
        if ($content === '') {
            return;
        }

        file_put_contents($path, $content, FILE_APPEND | LOCK_EX);
    }

    /**
     * Атомарно перемещает временный файл на место целевого.
     */
    public function commit(string $tempPath, FeedFormat $format, ?int $feedId = null): void
    {
        $this->ensureDirectory($format, $feedId);

        rename($tempPath, $this->path($format, $feedId));
    }

    /**
     * Удаляет файл фида, если он существует.
     */
    public function forget(FeedFormat $format, ?int $feedId = null): void
    {
        $path = $this->path($format, $feedId);

        if (is_file($path)) {
            unlink($path);
        }
    }

    private function streamPath(string $path): void
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return;
        }

        try {
            fpassthru($handle);
        } finally {
            fclose($handle);
        }
    }

    private function directory(FeedFormat $format, ?int $feedId = null): string
    {
        if ($format === FeedFormat::YANDEX_MARKET) {
            return $this->root();
        }

        if ($feedId === null) {
            throw new InvalidArgumentException('Для этого формата требуется id фида.');
        }

        return $this->root() . DIRECTORY_SEPARATOR . $feedId;
    }

    private function filename(FeedFormat $format): string
    {
        return match ($format) {
            FeedFormat::GOOGLE => 'feed-google.xml',
            FeedFormat::YANDEX => 'feed-yandex.yml',
            FeedFormat::YANDEX_MARKET => 'yandex-market.yml',
        };
    }

    private function zipFilename(FeedFormat $format): string
    {
        return match ($format) {
            FeedFormat::GOOGLE => 'feed-google.zip',
            FeedFormat::YANDEX => 'feed-yandex.zip',
            FeedFormat::YANDEX_MARKET => 'yandex-market.zip',
        };
    }
}
