<?php

namespace App\Modules\Parser\Presentation\Console\Commands;

use App\Console\CreatesApplication;
use App\Modules\Parser\Domain\Interfaces\ParserProductRepositoryInterface;
use App\Modules\Parser\Infrastructure\Jobs\AvailabilityParserProductJob;
use App\Modules\Shared\Domain\ValueObjects\QueueName;
use Illuminate\Console\Command;

class ParserProductAvailabilityCommand extends Command
{
    use CreatesApplication;

    protected $signature = 'parser:availability {--chunk=500 : Размер чанка при обходе товаров}';
    protected $description = 'Парсим товары на доступность и цену';
    public function handle(
        ParserProductRepositoryInterface $repository
    ): void
    {
        $this->info('Запуск');

        $chunkSize = max(1, (int) $this->option('chunk'));
        $total = $repository->countAvailable();

        $progress = $this->output->createProgressBar($total);
        $progress->start();

        $dispatched = 0;
        $repository->chunkAvailableIds($chunkSize, function (array $ids) use (&$dispatched, $progress) {
            foreach ($ids as $id) {
                AvailabilityParserProductJob::dispatch($id);
                $dispatched++;
            }
            $progress->advance(count($ids));
        });

        $progress->finish();
        $this->newLine();
        $this->info(sprintf(
            'В очередь "%s" поставлено задач: %d.',
            QueueName::DEFAULT,
            $dispatched,
        ));
    }
}
