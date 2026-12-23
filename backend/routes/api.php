<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KalkulasiController;
use App\Http\Controllers\Api\KonfigurasiController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PengajuanDataController;
use App\Http\Controllers\Api\PersonelController;
use App\Http\Controllers\Api\UsulanKpController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes SIKP v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // 1. Autentikasi Publik
    Route::post('/auth/login', [AuthController::class, 'login'])->name('login');

    // Rute yang membutuhkan Autentikasi Sanctum Bearer Token
    Route::middleware('auth:sanctum')->group(function () {

        // Sesi Pengguna
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Dashboard Ringkasan (KPI & Metrik Antarmuka)
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        // Aturan unggah berkas (dibaca dari .env)
        Route::get('/konfigurasi/unggahan', [KonfigurasiController::class, 'unggahan']);

        // 2. Master Data
        Route::get('/master/pangkat', [MasterDataController::class, 'pangkat']);
        Route::get('/master/mddp-rules', [MasterDataController::class, 'mddpRules']);
        Route::get('/master/reduction-types', [MasterDataController::class, 'reductionTypes']);
        Route::get('/master/satuan-kerja', [MasterDataController::class, 'satuanKerja']);

        // 3. Manajemen Personel
        Route::get('/personel', [PersonelController::class, 'index']);
        Route::post('/personel', [PersonelController::class, 'store']);
        Route::get('/personel/{id}', [PersonelController::class, 'show']);
        Route::put('/personel/{id}', [PersonelController::class, 'update']);
        Route::post('/personel/import-excel/preview', [PersonelController::class, 'importPreview']);

        // 4. Mesin Kalkulasi MDDP & Simulasi
        Route::post('/kalkulasi/simulasi', [KalkulasiController::class, 'simulasi']);
        Route::get('/kalkulasi/jadwal', [KalkulasiController::class, 'jadwal']);

        // 5. Pengajuan Data Mandiri (Kejuruan & Gelar)
        Route::get('/pengajuan-data', [PengajuanDataController::class, 'index']);
        Route::get('/pengajuan-data/{id}/file', [PengajuanDataController::class, 'downloadLampiran']);
        Route::post('/pengajuan-data', [PengajuanDataController::class, 'store']);
        Route::post('/pengajuan-data/{id}/review', [PengajuanDataController::class, 'review']);

        // 6. Usulan Kenaikan Pangkat & Cetak PDF Dinas
        Route::get('/usulan-kp', [UsulanKpController::class, 'index']);
        Route::get('/usulan-kp/{id}', [UsulanKpController::class, 'show']);
        Route::get('/usulan-kp/dokumen/{dokumenId}/file', [UsulanKpController::class, 'viewDokumen']);
        Route::post('/usulan-kp', [UsulanKpController::class, 'store']);
        Route::post('/usulan-kp/{id}/dokumen', [UsulanKpController::class, 'uploadDokumen']);
        Route::patch('/usulan-kp/{id}/status', [UsulanKpController::class, 'updateStatus']);
        Route::get('/usulan-kp/{id}/pdf', [UsulanKpController::class, 'generatePdf']);

        // 7. Notifikasi
        Route::get('/notifikasi/saya', [NotifikasiController::class, 'saya']);
        Route::get('/notifikasi/logs', [NotifikasiController::class, 'logs']);

        // 8. Audit Trail
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
    });
});
