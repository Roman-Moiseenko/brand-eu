<?php

//use Illuminate\Support\Facades\Artisan;

/*Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');*/


// Очередь Redis (аналитика)
use App\Modules\Shared\Domain\ValueObjects\QueueName;

// --memory: ограничение памяти воркера. При превышении воркер завершается с exit code 12,
// поэтому лимит задан явно (по умолчанию Laravel использует 128 МБ).
Schedule::command('queue:work redis --queue=' . QueueName::ANALYTICS . ' --max-time=50 --sleep=3 --tries=3 --memory=512')
    ->everyMinute()
    ->withoutOverlapping();

// Очередь базы данных (по умолчанию + фото)
Schedule::command('queue:work database --queue=' . QueueName::DEFAULT . ',' . QueueName::PHOTO .  ' --max-time=50 --sleep=3 --tries=3 --memory=512')
    ->everyMinute()
    ->withoutOverlapping();
