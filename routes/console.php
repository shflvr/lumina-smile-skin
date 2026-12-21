<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan booking pending yang kunci slotnya sudah lewat (butuh cron: * * * * * php artisan schedule:run).
Schedule::command('appointments:expire-pending')->everyMinute()->withoutOverlapping();
