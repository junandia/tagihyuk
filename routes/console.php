<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat jatuh tempo H-3/H-1/hari-H, setiap hari 08.00 WIB.
Schedule::command('tagihyuk:webhook-jatuh-tempo')->dailyAt('08:00')->timezone('Asia/Jakarta');
// Kirim ulang event pending (mis. sesudah N8N_WEBHOOK_URL baru terisi).
Schedule::command('tagihyuk:webhook-kirim-ulang')->hourly();
