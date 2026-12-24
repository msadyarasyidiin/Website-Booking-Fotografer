<?php

use App\Services\Iman\BookingFlow;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('iman:tenggat', function (BookingFlow $flow) {
    $flow->sweep();
    $this->info('Pemeriksaan tenggat selesai.');
})->purpose('Periksa tenggat DP dan persetujuan IMAN');
Schedule::command('iman:tenggat')->everyMinute()->withoutOverlapping();
