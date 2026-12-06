<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Moduli Inventari: kontrolli ditor i skadimit (U1)
Illuminate\Support\Facades\Schedule::command('medishare:check-expiry')->dailyAt('06:00');
