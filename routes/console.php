<?php

use App\Services\RegistrationService;
use App\Services\WaitlistService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    app(RegistrationService::class)->expireOrders();
    // Places freed by expired orders and expired offers go to the next people on the waiting list.
    app(WaitlistService::class)->process();
})->name('zawodozapis:expire-and-waitlist')->everyMinute()->withoutOverlapping();

// Monthly retention run; anonymizes only settled orders of events past the retention period.
Schedule::command('zawodozapis:anonymize --force')->monthlyOn(1, '03:30');
