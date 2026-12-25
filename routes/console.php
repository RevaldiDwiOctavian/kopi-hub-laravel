<?php

use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\OutletPaymentDeadlines;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('guest-sessions:expire', function (GuestTableSessions $sessions): void {
    $count = $sessions->expireIdle();
    $this->info("Expired {$count} guest sessions.");
})->purpose('End idle guest table sessions');

Schedule::command('guest-sessions:expire')->everyMinute();

Artisan::command('orders:expire-outlet-payments', function (OutletPaymentDeadlines $deadlines): void {
    $result = $deadlines->sweep();
    $this->info("Expired {$result['expired']}; review {$result['reviewed']}; restored {$result['restored']}.");
})->purpose('Enforce payment deadlines for orders payable at the outlet');

Schedule::command('orders:expire-outlet-payments')->everyMinute()->withoutOverlapping();
