<?php

use App\Services\LiveClassService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('live-classes:close-overdue', function (LiveClassService $liveClasses) {
    $this->info($liveClasses->closeOverdue().' class(es) closed.');
})->purpose('Complete live classes left open and cancel classes that never started');

Schedule::command('live-classes:close-overdue')->everyFiveMinutes()->withoutOverlapping();
