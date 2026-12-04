<?php

use App\Services\Property\PropertyImageService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('storage:cleanup-pending {--limit=100}', function (PropertyImageService $images): void {
    $result = $images->retryPendingDeletions((int) $this->option('limit'));

    $this->info(sprintf(
        'Processed %d pending deletions: %d deleted, %d failed.',
        $result['processed'],
        $result['deleted'],
        $result['failed'],
    ));
})->purpose('Retry property image deletions that previously failed');

Schedule::command('storage:cleanup-pending --limit=200')
    ->hourly()
    ->withoutOverlapping();
