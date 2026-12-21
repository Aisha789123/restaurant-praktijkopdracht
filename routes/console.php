<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Elke nacht de feestdagen bijwerken. Lokaal: php artisan schedule:work
Schedule::command('feestdagen:ophalen')->dailyAt('03:00')->timezone('Europe/Amsterdam');
