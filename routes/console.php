<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule coach withdrawals processing (daily at 2 AM)
Schedule::command('withdrawals:process')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30);

// Schedule Program Reminders (daily at 16:00 WIB) — paused while WA gateway is disabled
if (filter_var(env('WHATSAPP_GATEWAY_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
    Schedule::command('programs:schedule-reminders')
        ->dailyAt('16:00')
        ->timezone('Asia/Jakarta')
        ->withoutOverlapping(30);
}

// Dispatch staggered racepack reminder emails respecting hourly rate limits (max 70/hour)
Schedule::command('events:send-due-email-campaigns')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Process queue jobs automatically (Shared Hosting friendly, email tickets prioritized first)
// Hardened with strict time/job/memory bounds so worker never piles up or triggers HTTP 508.
Schedule::command('queue:work --queue=emails-tickets,default,emails-reports,emails-blast --stop-when-empty --max-time=50 --max-jobs=25 --memory=128 --tries=3 --timeout=45')
    ->everyMinute()
    ->withoutOverlapping(5);

// Fallback reconciliation for pending Midtrans transactions (protects against Cloudflare/webhook drops)
Schedule::command('events:sync-pending-midtrans --hours=72 --limit=40')
    ->everyTwoMinutes()
    ->withoutOverlapping(5);

// Re-verify paid Midtrans transactions missing settlement/capture confirmation (e.g. manually marked paid)
Schedule::command('events:sync-pending-midtrans --reverify-paid --hours=336 --limit=40')
    ->everyTenMinutes()
    ->withoutOverlapping(10);

// Auto-purge physical payment proofs H+7 after event ends (daily at 3 AM WIB)
Schedule::command('events:purge-payment-proofs --days=7')
    ->dailyAt('03:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30);

// Sync Strava activities, challenge status transitions, leaderboards, and eligible auto-refunds
Schedule::command('challenges:sync-strava --limit=150')
    ->dailyAt('04:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30);

Schedule::command('challenges:sync-strava --limit=80')
    ->everySixHours()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(20);

// Pacer Marketplace: auto-expire unaccepted bookings after 24 hours (refund 100% to runner)
Schedule::command('pacer:expire-pending-requests')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10);

// Pacer Marketplace: auto-complete & release 90/10 payout 3 days after race date when no dispute
Schedule::command('pacer:auto-complete')
    ->dailyAt('03:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30);

// RunLink Digital Products: auto-release matured escrow funds to creator wallets
Schedule::command('runlink:release-escrow')
    ->hourly()
    ->withoutOverlapping(10);

// RunLink Services: auto-complete & release escrow H+3 after marked ready
Schedule::command('runlink:release-service-escrow')
    ->hourly()
    ->withoutOverlapping(10);

// Event Reminders: dispatch registration-open, H-7, and H-1 notifications (in-app, email, Expo push)
Schedule::command('events:send-reminders')
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(15);

