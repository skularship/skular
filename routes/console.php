<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:requeue-stuck')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('payments:reconcile-pending')->hourly()->withoutOverlapping();
Schedule::command('reminders:dispatch')->dailyAt('07:00')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('events:remind')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('subscriptions:remind-expiry')->dailyAt('07:10')->timezone('Asia/Jakarta')->withoutOverlapping();
// Data beasiswa 2026-12-08: the AI fills scholarships nobody opened yet, a few per night (cost stays small).
Schedule::command('scholarships:research')->dailyAt('02:40')->timezone('Asia/Jakarta')->withoutOverlapping();
// Keputusan Farhan 2026-12-08: rows that repeat another scholarship are hidden from mentees (never deleted).
Schedule::command('scholarships:dedupe')->dailyAt('03:50')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('behavior:prune')->dailyAt('03:20')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('tryout:close-expired')->everyMinute()->withoutOverlapping();
Schedule::command('iq:close-expired')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('dashboard:sync')->everyTenMinutes()->withoutOverlapping();
Schedule::command('support:triage')->everyFiveMinutes()->withoutOverlapping();
// P1 2026-12-08: completion per Daftar step, read by the Aqilah dashboard (langkah terburuk).
Schedule::command('steps:snapshot')->dailyAt('23:50')->timezone('Asia/Jakarta')->withoutOverlapping();
// Objektif 3 (keputusan Farhan 2026-12-08): "5 hal yang perlu diperbaiki hari ini" for the dashboard and the night agent.
Schedule::command('digest:daily')->dailyAt('05:40')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('dashboard:sync --snapshot')->dailyAt('23:55')->timezone('Asia/Jakarta')->withoutOverlapping();
