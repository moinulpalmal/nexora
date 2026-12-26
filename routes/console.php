<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The reminder for tender documents that still have no file (owner, 2026-12-23).
Schedule::command('tender-documents:send-reminders')->dailyAt('09:00')->withoutOverlapping();

// The reminder for project tasks that are still open (owner, 2026-12-26).
Schedule::command('project-tasks:send-reminders')->dailyAt('09:00')->withoutOverlapping();
