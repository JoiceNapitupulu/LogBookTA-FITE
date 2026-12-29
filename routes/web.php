<?php

use App\Http\Controllers\ArsipController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BatchEnrollmentController;
use App\Http\Controllers\BatchRestartController;
use App\Http\Controllers\BatchTaController;
use App\Http\Controllers\BatchTopikController;
use App\Http\Controllers\BatchUjianController;
use App\Http\Controllers\BatchMonitoringController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JanjiBimbinganController;
use App\Http\Controllers\KoordinatorController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PembimbingInvitationController;
use App\Http\Controllers\PreTaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProposalTaController;
use App\Http\Controllers\TopikTaController;
use App\Http\Controllers\UjianController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Manajemen & Logbook Tugas Akhir FITE IT Del
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.post');
Route::get('/demo-login/{role}', [AuthController::class, 'demoLogin'])->name('demo.login');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Notifikasi In-App
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Foto Profil Akun
    Route::get('/profil/avatar/{user}', [ProfileController::class, 'showAvatar'])->name('profile.avatar');
    Route::post('/profil/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profil/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    // Dashboard (Boleh diakses semua role)
    Route::get('/', [DashboardController::class, 'index'])->name('workspace');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pustaka Arsip Tugas Akhir FITE (Boleh diakses semua role)
    Route::get('/arsip', [ArsipController::class, 'index'])->name('arsip.index');
    Route::get('/arsip/create', [ArsipController::class, 'create'])->name('arsip.create');
    Route::post('/arsip', [ArsipController::class, 'store'])->name('arsip.store');
    Route::patch('/arsip/verifikasi-perpustakaan/{tugasAkhir}', [ArsipController::class, 'verifyPerpustakaanClear'])->name('arsip.perpustakaan.clear');
    Route::get('/arsip/{arsip}', [ArsipController::class, 'show'])->name('arsip.show');
    Route::get('/arsip/{arsip}/download', [ArsipController::class, 'download'])->name('arsip.download');

    // Pendaftaran Ruang TA
    Route::get('/batch/{batchTa}/enroll', [BatchEnrollmentController::class, 'show'])->name('batch.enroll.form');
    Route::post('/batch/{batchTa}/enroll', [BatchEnrollmentController::class, 'store'])->name('batch.enroll');

    // Modul pelaksanaan TA
    Route::group([], function () {
        // Logbook Aktivitas & Progres (Notula Bimbingan)
        Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook.index');
        Route::get('/logbook/export', [LogbookController::class, 'export'])->name('logbook.export');
        Route::post('/logbook', [LogbookController::class, 'store'])->name('logbook.store');
        Route::put('/logbook/{logbook}', [LogbookController::class, 'update'])->name('logbook.update');
        Route::post('/logbook/from-appointment/{janjiBimbingan}', [LogbookController::class, 'fromAppointment'])->name('logbook.from-appointment');
        Route::patch('/logbook/{logbook}/review', [LogbookController::class, 'updateReview'])->name('logbook.review');

        // Modul Janji Bimbingan Dua Arah
        Route::get('/bimbingan', [JanjiBimbinganController::class, 'index'])->name('bimbingan.index');
        Route::post('/bimbingan', [JanjiBimbinganController::class, 'store'])->name('bimbingan.store');
        Route::patch('/bimbingan/{janjiBimbingan}/lokasi', [JanjiBimbinganController::class, 'updateLokasi'])->name('bimbingan.lokasi.update');
        Route::patch('/bimbingan/{janjiBimbingan}/status', [JanjiBimbinganController::class, 'updateStatus'])->name('bimbingan.status');

        // Modul Topik & Proposal Tugas Akhir
        Route::get('/topik', [TopikTaController::class, 'index'])->name('topik.index');
        Route::post('/topik/{topik}/proposal', [ProposalTaController::class, 'store'])->name('proposal.store');
        Route::post('/batch/{batchTa}/proposal-mandiri', [ProposalTaController::class, 'storeMandiri'])->name('proposal.store-mandiri');
        Route::post('/batch/{batchTa}/ronde-extra', [ProposalTaController::class, 'storeRondeExtra'])->name('proposal.ronde-extra.store');

        // Aksi Pengelolaan Topik & Keputusan Proposal oleh Dosen (termasuk Koordinator sebagai Dospem)
        Route::get('/dosen/proposal-masuk', [TopikTaController::class, 'inboxDosen'])->name('dosen.proposal.index');
        Route::post('/topik', [TopikTaController::class, 'store'])->name('topik.store');
        Route::put('/topik/{topik}', [TopikTaController::class, 'update'])->name('topik.update');
        Route::delete('/topik/{topik}', [TopikTaController::class, 'destroy'])->name('topik.destroy');
        Route::patch('/proposal/{proposal}/keputusan', [ProposalTaController::class, 'keputusan'])->name('proposal.keputusan');
        Route::post('/tugas-akhir/{tugasAkhir}/invite-pembimbing-2', [PembimbingInvitationController::class, 'store'])->name('pembimbing-invitations.store');
        Route::patch('/pembimbing-invitations/{invitation}/respond', [PembimbingInvitationController::class, 'respond'])->name('pembimbing-invitations.respond');

        // Alur Pendaftaran & Manajemen Ujian TA
        Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
        Route::post('/ujian', [UjianController::class, 'store'])->name('ujian.store');
        Route::patch('/ujian/{ujian}/verifikasi', [UjianController::class, 'verifikasiDokumen'])->name('ujian.verifikasi');
        Route::patch('/ujian/{ujian}/jadwal', [UjianController::class, 'tetapkanJadwal'])->name('ujian.jadwal');
        Route::patch('/ujian/{ujian}/fasilitas', [UjianController::class, 'alokasiFasilitas'])->name('ujian.fasilitas');
        Route::patch('/ujian/{ujian}/hasil', [UjianController::class, 'simpanHasil'])->name('ujian.hasil');
        Route::post('/ujian/{ujian}/revisi', [UjianController::class, 'submitRevisi'])->name('ujian.revisi.store');
        Route::patch('/ujian/{ujian}/revisi/verify', [UjianController::class, 'reviewRevisi'])->name('ujian.revisi.verify');

        // === F6: Pre-TA Shell ===
        Route::get('/pre-ta/{tahap}', [PreTaController::class, 'show'])->name('pre-ta.show');
    });

    // Aksi Penulisan & Pengelolaan Koordinator TA (Hanya Koordinator TA, Dosen biasa / Mahasiswa dilarang)
    Route::middleware(['ensure.staff', 'role:koordinator'])->group(function () {
        Route::get('/koordinator', [KoordinatorController::class, 'index'])->name('koordinator.index');
        Route::patch('/koordinator/perubahan-ta/{changeRequest}', [KoordinatorController::class, 'decideChangeRequest'])->name('koordinator.perubahan-ta.decide');
        // Pengelolaan Publikasi Topik & Rekapitulasi Proposal Lolos
        Route::patch('/topik/{topik}/publikasi', [TopikTaController::class, 'togglePublikasi'])->name('topik.publikasi');
        Route::patch('/topik/{topik}/tahap1', [TopikTaController::class, 'tandaiTahap1'])->name('topik.tahap1');
        Route::get('/koordinator/rekap-proposal', [TopikTaController::class, 'rekapProposalLolos'])->name('koordinator.rekap-proposal');

        // === F1: Batch TA Core (Aksi Tulis — Khusus Koordinator TA) ===
        Route::prefix('koordinator/batch-ta')->name('koordinator.batch-ta.')->group(function () {
            Route::get('/create', [BatchTaController::class, 'create'])->name('create');
            Route::post('/', [BatchTaController::class, 'store'])->name('store');
            Route::get('/{batchTa}/edit', [BatchTaController::class, 'edit'])->name('edit');
            Route::put('/{batchTa}', [BatchTaController::class, 'update'])->name('update');
            Route::patch('/{batchTa}/status', [BatchTaController::class, 'updateStatus'])->name('update-status');
            Route::put('/{batchTa}/quotas', [BatchTaController::class, 'updateQuotas'])->name('quotas.update');
            Route::patch('/{batchTa}/ronde', [BatchTaController::class, 'updateRonde'])->name('ronde.update');
            Route::patch('/{batchTa}/min-notula', [BatchTaController::class, 'updateMinNotula'])->name('min-notula.update');
            Route::post('/{batchTa}/regenerate-key', [BatchTaController::class, 'regenerateKey'])->name('regenerate-key');
            Route::delete('/{batchTa}', [BatchTaController::class, 'destroy'])->name('destroy');

            Route::patch('/{batchTa}/ujian/{ujian}/verifikasi', [BatchUjianController::class, 'verifikasi'])->name('ujian.verifikasi');

            // Impor CSV Topik TA per Ruang TA
            Route::get('/{batchTa}/topik/import-template', [BatchTopikController::class, 'downloadImportTemplate'])->name('topik.import-template');
            Route::post('/{batchTa}/topik/import', [BatchTopikController::class, 'importCsv'])->name('topik.import');

            // Sub-modul Kelola Topik & Dospem per Ruang TA (Aksi Tulis — Khusus Koordinator Pengelola)
            Route::scopeBindings()->group(function () {
                Route::post('/{batchTa}/topik', [BatchTopikController::class, 'store'])->name('topik.store');
                Route::put('/{batchTa}/topik/{topik}', [BatchTopikController::class, 'update'])->name('topik.update');
                Route::delete('/{batchTa}/topik/{topik}', [BatchTopikController::class, 'destroy'])->name('topik.destroy');
                Route::patch('/{batchTa}/topik/{topik}/publikasi', [BatchTopikController::class, 'togglePublikasi'])->name('topik.publikasi');
                Route::patch('/{batchTa}/topik/{topik}/tahap1', [BatchTopikController::class, 'tandaiTahap1'])->name('topik.tahap1');
            });
        });

        // === F8: Batch 2 Restart & Carry-Over Lintas Tahun Ajaran ===
        Route::get('/koordinator/batch-2-restart', [BatchRestartController::class, 'index'])->name('koordinator.batch2.index');
        Route::post('/koordinator/batch-2-restart/{tugasAkhir}', [BatchRestartController::class, 'store'])->name('koordinator.batch2.store');
        Route::post('/koordinator/carry-over/{tugasAkhir}', [BatchRestartController::class, 'carryOver'])->name('koordinator.carry-over.store');
        Route::patch('/koordinator/tugas-akhir/{tugasAkhir}/pembimbing', [KoordinatorController::class, 'updatePembimbing'])->name('koordinator.tugas-akhir.pembimbing.update');
    });

    // Tampilan Ruang & Periode TA (GET Read-Only untuk seluruh Dosen Pembimbing & Full untuk Koordinator pengelola)
    Route::middleware(['ensure.staff', 'role:dosen'])
        ->prefix('koordinator/batch-ta')
        ->name('koordinator.batch-ta.')
        ->group(function () {
            Route::get('/', [BatchTaController::class, 'index'])->name('index');
            Route::get('/{batchTa}', [BatchTaController::class, 'show'])->name('show');
            Route::get('/{batchTa}/seleksi-proposal', [TopikTaController::class, 'seleksiBatch'])->name('seleksi.index');
            Route::get('/{batchTa}/monitoring', [BatchMonitoringController::class, 'index'])->name('monitoring.index');
            Route::get('/{batchTa}/monitoring/{tugasAkhir}', [BatchMonitoringController::class, 'show'])->name('monitoring.show');
            Route::get('/{batchTa}/ujian', [BatchUjianController::class, 'index'])->name('ujian.index');
            Route::scopeBindings()->group(function () {
                Route::get('/{batchTa}/topik', [BatchTopikController::class, 'index'])->name('topik.index');
            });
        });
    Route::post('/tugas-akhir/perubahan', [KoordinatorController::class, 'storeChangeRequest'])->name('tugas-akhir.perubahan.store');
    Route::patch('/tugas-akhir/perubahan/{changeRequest}/persetujuan', [KoordinatorController::class, 'decideChangeRequest'])->name('tugas-akhir.perubahan.decide');
    Route::get('/tugas-akhir/perubahan', [KoordinatorController::class, 'changeRequests'])->name('tugas-akhir.perubahan.index');
});
