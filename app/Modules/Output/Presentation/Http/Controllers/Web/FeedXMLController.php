<?php

namespace App\Modules\Output\Presentation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Output\Application\Services\Feed\FeedFileBuilderService;
use App\Modules\Output\Application\Services\Feed\FeedZipFileBuilderService;
use App\Modules\Output\Domain\ValueObjects\FeedFormat;
use App\Modules\Output\Infrastructure\Jobs\BuildFeedFileJob;
use App\Modules\Output\Infrastructure\Jobs\BuildFeedZipFileJob;
use App\Modules\Output\Infrastructure\Models\Feed;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Symfony\Component\HttpFoundation\Response;

class FeedXMLController extends Controller
{

    public function __construct(
        private readonly FeedFileBuilderService $feedBuilder,
        private readonly FeedZipFileBuilderService $zipBuilder,
    ) {}

    public function google(Feed $feed): Response
    {
        if (!$feed->active) {
            abort(404);
        }

        return $this->respond(FeedFormat::GOOGLE, $feed->id);
    }

    public function yandex(Feed $feed): Response
    {
        if (!$feed->active) {
            abort(404);
        }

        return $this->respond(FeedFormat::YANDEX, $feed->id);
    }

    public function yandexMarket(): Response
    {
        return $this->respond(FeedFormat::YANDEX_MARKET);
    }

    /**
     * Отдаёт готовый файл фида или запускает его генерацию через очередь.
     */
    private function respond(FeedFormat $format, ?int $feedId = null): Response
    {
        if ($this->feedBuilder->exists($format, $feedId)) {
            return response()->stream(
                fn () => $this->feedBuilder->stream($format, $feedId),
                200,
                ['Content-Type' => 'text/xml'],
            );
        }

        BuildFeedFileJob::dispatch($feedId, $format)->onQueue(QueueName::FEED);

        return response('Фид формируется. Повторите запрос через несколько секунд.', 202)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Retry-After', 30);
    }

    public function yandexZip(Feed $feed): Response
    {
        if (!$feed->active) {
            abort(404);
        }

        return $this->respondZip(FeedFormat::YANDEX, $feed->id);
    }

    public function yandexMarketZip(): Response
    {
        return $this->respondZip(FeedFormat::YANDEX_MARKET);
    }

    /**
     * Отдаёт готовый zip-архив фида или запускает его создание через очередь.
     */
    private function respondZip(FeedFormat $format, ?int $feedId = null): Response
    {
        if (!$this->feedBuilder->exists($format, $feedId)) {
            return response('Фид отсутствует.', 404)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        if ($this->zipBuilder->exists($format, $feedId)) {
            return response()->stream(
                fn () => $this->zipBuilder->stream($format, $feedId),
                200,
                [
                    'Content-Type' => 'application/zip',
                    'Content-Disposition' => 'attachment; filename="' . basename($this->zipBuilder->path($format, $feedId)) . '"',
                ],
            );
        }

        BuildFeedZipFileJob::dispatch($feedId, $format)->onQueue(QueueName::FEED);

        return response('Архив формируется. Повторите запрос через несколько секунд.', 202)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Retry-After', 30);
    }
}
