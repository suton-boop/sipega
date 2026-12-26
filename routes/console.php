<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
// Otomatisasi Penilaian Seluruh Pegawai saat Jam 24:00 / 00:00 WITA (Membantu Kasubag saat Kesibukan Tinggi)
$autoEvalTime = '23:59';
try {
    $configuredTime = trim((string) \App\Models\Setting::get('auto_evaluate_time', '24:00'));
    if ($configuredTime === '24:00' || $configuredTime === '00:00' || $configuredTime === '') {
        $autoEvalTime = '23:59';
    } elseif (preg_match('/^\d{2}:\d{2}$/', $configuredTime)) {
        $autoEvalTime = $configuredTime;
    }
} catch (\Throwable $e) {
    $autoEvalTime = '23:59';
}

Schedule::command('sipega:auto-evaluate')
    ->dailyAt($autoEvalTime)
    ->timezone('Asia/Makassar');

// Tahap 5: Eksekusi otomatis Perhitungan Performa SIPEGA Jam 00:01 WITA
Schedule::command('sipega:calculate-performance')
    ->dailyAt('00:01')
    ->timezone('Asia/Makassar');
