<?php

use App\Actions\Bookings\ExpireUnpaidBookings;
use App\Actions\Payments\ReconcileExpiredBookingPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire', function () {
    $count = app(ExpireUnpaidBookings::class)->handle();

    $this->info("Expired {$count} unpaid booking(s).");
})->purpose('Reconcile and expire past-due unpaid booking holds');

Artisan::command('payments:reconcile', function () {
    $summary = app(ReconcileExpiredBookingPayments::class)->handle();

    $this->info("Checked {$summary['checked']}; updated {$summary['updated']}.");
})->purpose('Reconcile outstanding payments for recently expired bookings');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();
