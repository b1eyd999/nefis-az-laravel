<?php

use App\Models\Setting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/* Nothing below runs on its own: a cPanel cron has to call
   `artisan schedule:run` every minute. This first line is the only way to tell
   from the admin whether that cron exists — see "Avtomatik işlər" in
   Tənzimləmələr, which also prints the line to paste. */
Schedule::call(fn () => Setting::put(Setting::SCHEDULE_SEEN, now()->toDateTimeString()))
    ->everyMinute()
    ->name('scheduler-heartbeat');

/* One letter to somebody who left the payment page, well before the order
   expires below — so the reminder is an offer and not a condolence. One per
   order, ever. */
Schedule::command('orders:remind-unpaid')->hourly();

// An order that went to the bank and never came back: cancelled, and its
// paper, ribbon and card go back to the stock figures the owner reorders from.
/* Card payments whose signed callback has not arrived: ePoint is asked
   directly, so a paid order is confirmed (and reaches Telegram) even when the
   callback is lost, and is never cancelled as unpaid below. */
Schedule::command('orders:check-card-payments')->everyMinute()->withoutOverlapping();

Schedule::command('orders:expire-unpaid')->hourly();

/* A day after the handover: thank you, how was it, and a code off the next
   box. Once in the morning rather than every hour, because the exact minute
   does not matter and a letter at four in the morning reads as a machine. */
Schedule::command('orders:thank')->dailyAt('11:00');

/* The day, on the owner's telephone: what goes out today, what is already
   late, what is owed, what is waiting to be read. The hour is his, written
   in the admin — and read through Scheduler, which survives being asked
   before the settings table exists (the first `migrate` on a new database
   loads this file too). */
Schedule::command('shop:morning')->dailyAt(\App\Support\Scheduler::morningAt());

/* A copy of the database, before the day starts and after the night's own
   jobs have run. Everything the shop knows is in one database on a shared
   host, and there was no copy of it anywhere. */
Schedule::command('db:backup')->dailyAt('03:40');

/* The photographs of boxes nobody ordered. A customer uploads his picture,
   changes his mind and leaves, and nothing ever points at that file again —
   so it is swept, but only after a month and only when no order, basket or
   link mentions it anywhere. */
Schedule::command('uploads:sweep')->dailyAt('04:20');

/* Every printed box carries a code, and behind it a video on the owner's own
   Yandex Disk — which he tidies like any other folder, and a public link does
   not survive being moved or renamed. All six went at once and nobody knew
   until a customer pointed a telephone at a box. Asked daily now, and he is
   told on Telegram the moment one stops answering. */
Schedule::command('live:check')->dailyAt('05:10');
