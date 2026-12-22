<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron di server: * * * * * php /path/ke/app/artisan schedule:run
Schedule::command('invoices:generate')
    ->dailyAt('06:00')
    ->withoutOverlapping();
