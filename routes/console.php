<?php

use App\Models\Booking;
use App\Services\Payments;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('koslink:sync', function (Payments $payments) {
    Booking::whereStatus('pending')->chunkById(50, function ($bookings) use ($payments) {
        foreach ($bookings as $b) {
            if ($b->state() === 'expired') {
                $payments->finish($b, 'expired');
            } elseif ($b->payment_url) {
                $payments->synchronize($b);
            }
        }
    });
})->purpose('Periksa transaksi Midtrans Sandbox dan tutup pesanan kedaluwarsa');
Schedule::command('koslink:sync')->everyMinute()->withoutOverlapping();
