<?php

use App\Http\Controllers\Api\ArchiveApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CutiApiController;
use App\Http\Controllers\Api\HomeApiController;
use App\Http\Controllers\Api\KedinasanApiController;
use App\Http\Controllers\Api\KinerjaApiController;
use App\Http\Controllers\Api\MikApiController;
use App\Http\Controllers\Api\PresensiApiController;
use App\Http\Controllers\Api\ToolsApiController;
use Illuminate\Support\Facades\Route;

// Autentikasi Publik (mendukung NIP atau Email)
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Akun & Profil
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);

    // 01. HOME
    Route::prefix('home')->group(function () {
        Route::get('/dashboard', [HomeApiController::class, 'dashboard']);
        Route::get('/notifications', [HomeApiController::class, 'notifications']);
        Route::get('/announcements', [HomeApiController::class, 'announcements']);
        Route::post('/announcements', [HomeApiController::class, 'storeAnnouncement']);
        Route::delete('/announcements/{id}', [HomeApiController::class, 'destroyAnnouncement']);
    });

    // 02. ARSIP
    Route::prefix('arsip')->group(function () {
        Route::get('/pribadi', [ArchiveApiController::class, 'pribadi']);
        Route::get('/surat', [ArchiveApiController::class, 'surat']);
        Route::get('/kepegawaian', [ArchiveApiController::class, 'kepegawaian']);
        Route::get('/kedinasan', [ArchiveApiController::class, 'kedinasan']);
        Route::get('/pencarian', [ArchiveApiController::class, 'pencarian']);
    });

    // 03. KINERJA
    Route::prefix('kinerja')->group(function () {
        Route::get('/rhk', [KinerjaApiController::class, 'rhks']);
        Route::post('/rhk', [KinerjaApiController::class, 'storeRhk']);
        Route::delete('/rhk/{id}', [KinerjaApiController::class, 'destroyRhk']);

        Route::get('/agenda', [KinerjaApiController::class, 'agenda']);
        Route::post('/agenda/items', [KinerjaApiController::class, 'storeAgendaItem']);
        Route::put('/agenda/items/{id}', [KinerjaApiController::class, 'updateAgendaItem']);
        Route::post('/agenda/items/{id}', [KinerjaApiController::class, 'updateAgendaItem']);
        Route::post('/agenda/items/{id}/generate-pdf', [KinerjaApiController::class, 'regenerateItemPdf']);
        Route::delete('/agenda/items/{id}', [KinerjaApiController::class, 'destroyAgendaItem']);
        Route::delete('/agenda/attachments/{attachment}', [KinerjaApiController::class, 'destroyAttachment']);

        Route::get('/evidence', [KinerjaApiController::class, 'evidence']);

        Route::get('/schedules', [KinerjaApiController::class, 'schedules']);
        Route::post('/schedules', [KinerjaApiController::class, 'storeSchedule']);
        Route::delete('/schedules/{id}', [KinerjaApiController::class, 'destroySchedule']);
    });

    // 04. PRESENSI
    Route::prefix('presensi')->group(function () {
        Route::get('/harian', [PresensiApiController::class, 'daily']);
        Route::get('/log', [PresensiApiController::class, 'logs']);
        Route::get('/rapat', [PresensiApiController::class, 'meetings']);
        Route::post('/rapat/check-in', [PresensiApiController::class, 'checkInMeeting']);
        Route::post('/rapat/redeem', [PresensiApiController::class, 'redeemMeetingCode']);
        Route::get('/rekapitulasi', [PresensiApiController::class, 'summary']);
    });

    // 05. KEDINASAN
    Route::prefix('kedinasan')->group(function () {
        Route::get('/laporan-harian', [KedinasanApiController::class, 'dailyReport']);
        Route::get('/surat', [KedinasanApiController::class, 'letters']);
        Route::get('/surat/{id}', [KedinasanApiController::class, 'showLetter']);
        Route::get('/perjadin', [KedinasanApiController::class, 'travelReports']);
        Route::get('/perjadin/{id}', [KedinasanApiController::class, 'showTravelReport']);
        Route::post('/perjadin', [KedinasanApiController::class, 'storeTravelReport']);
        Route::delete('/perjadin/{id}', [KedinasanApiController::class, 'destroyTravelReport']);
    });

    // 07. TOOLS DIGITAL
    Route::prefix('tools')->group(function () {
        Route::get('/info', [ToolsApiController::class, 'info']);
        Route::get('/drive', [ToolsApiController::class, 'drive']);
        Route::get('/notulen', [ToolsApiController::class, 'notulenIndex']);
        Route::get('/notulen/{id}', [ToolsApiController::class, 'notulenShow']);
        Route::post('/notulen', [ToolsApiController::class, 'notulenStore']);
        Route::put('/notulen/{id}', [ToolsApiController::class, 'notulenUpdate']);
        Route::delete('/notulen/{id}', [ToolsApiController::class, 'notulenDestroy']);
    });

    // MIK (Monitoring Izin Karyawan)
    Route::prefix('mik')->group(function () {
        Route::get('/dashboard', [MikApiController::class, 'dashboard']);
        Route::get('/', [MikApiController::class, 'index']);
        Route::post('/', [MikApiController::class, 'store']);
        Route::post('/{id}/return', [MikApiController::class, 'markReturned']);
        Route::post('/{id}/cancel', [MikApiController::class, 'cancel']);
        Route::get('/approvals', [MikApiController::class, 'approvals']);
        Route::post('/{id}/approve', [MikApiController::class, 'processApproval']);
    });

    // CUTI (Administrasi Cuti ASN)
    Route::prefix('cuti')->group(function () {
        Route::get('/', [CutiApiController::class, 'index']);
        Route::get('/balances', [CutiApiController::class, 'balances']);
        Route::get('/approvals', [CutiApiController::class, 'approvals']);
        Route::get('/{id}', [CutiApiController::class, 'show']);
        Route::post('/', [CutiApiController::class, 'store']);
        Route::post('/{id}/process-approval', [CutiApiController::class, 'processApproval']);
    });
});
