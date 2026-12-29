<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Http::timeout(65)->get(rtrim((string) config('services.kyc.url'), '/').'/health');
})->everyTenMinutes();

Schedule::command('donations:expire-pending')->everyFiveMinutes()->withoutOverlapping();
