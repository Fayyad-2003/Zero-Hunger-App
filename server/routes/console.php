<?php

use App\Actions\Donations\ExpireDonations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('donations:expire', function (ExpireDonations $expireDonations) {
    $this->info("Expired {$expireDonations->execute()} donation(s).");
})->purpose('Mark unclaimed donations past their expiry time as expired');

Schedule::command('donations:expire')->everyFiveMinutes()->withoutOverlapping();
