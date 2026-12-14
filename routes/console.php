<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:process-sla')->hourly();
Schedule::command('inventory:reconcile')->daily();
Schedule::command('system:process-outbox-and-disputes')->everyFiveMinutes();
Schedule::command('db:sqlite-backup')->everySixHours()->when(fn (): bool => (bool) config('agritech.backup.enabled', false));
Schedule::command('db:sqlite-rpo-check')->hourly()->when(fn (): bool => (bool) config('agritech.backup.enabled', false));
Schedule::command('db:sqlite-restore-verify')->monthly()->when(fn (): bool => (bool) config('agritech.backup.enabled', false));
