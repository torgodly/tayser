<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduler (ADR 0001 §8)
|--------------------------------------------------------------------------
|
| Deadlines run as idempotent scheduled actions. Later phases add order auto-reject,
| document timeouts, deduction days, transfers, invoicing and dunning here.
|
*/

Schedule::command('governance:expire-approvals')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('activation:expire-documents')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('activation:escalate-overdue')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('limit-increase:remind-customers')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('limit-increase:expire')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('onboarding:expire-drafts')->dailyAt('03:10')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('onboarding:purge-stale-applications')->dailyAt('03:20')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('orders:auto-reject-overdue')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('orders:remind-deadlines')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('orders:retry-bank-pinning')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('orders:continue-lapsed-partials')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('orders:place-awaiting-activation')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('sales:expire-sessions')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('sales:send-awaiting-activation')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('fulfilment:reschedule-unanswered')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('fulfilment:flag-lapsed-pickups')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('fulfilment:accrue-missing-cash-shares')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('billing:issue-invoices')->dailyAt('00:20')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('billing:run-dunning')->dailyAt('08:10')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('billing:collect-auto-debits')->dailyAt('09:10')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('plans:create-missing')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('deductions:run-days')->dailyAt('06:10')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('deductions:remind-batches')->dailyAt('09:20')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('transfers:run-transfer-day')->dailyAt('07:10')->timezone('Africa/Tripoli')->withoutOverlapping()->onOneServer();
Schedule::command('replacements:escalate-overdue')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
