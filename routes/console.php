<?php

use App\Services\Availability;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Tidy up holds that ran out without payment. Needs the cPanel cron:
//   * * * * * /opt/cpanel/ea-php85/root/usr/bin/php ~/repositories/studio-crm/artisan schedule:run
Artisan::command('bookings:expire-holds', function (Availability $availability) {
    $this->info($availability->expireHolds().' hold(s) expired.');
})->purpose('Mark unpaid slot holds as expired');

Schedule::command('bookings:expire-holds')->everyMinute();
