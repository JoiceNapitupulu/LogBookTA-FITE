<?php

use App\Http\Controllers\Api\V1\ArsipApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\BatchTaApiController;
use App\Http\Controllers\Api\V1\JanjiBimbinganApiController;
use App\Http\Controllers\Api\V1\LogbookApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\PembimbingInvitationApiController;
use App\Http\Controllers\Api\V1\ProposalTaApiController;
use App\Http\Controllers\Api\V1\TopikTaApiController;
use App\Http\Controllers\Api\V1\TugasAkhirApiController;
use App\Http\Controllers\Api\V1\UjianTaApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - REST API v1 LogBookTA-FITE
|--------------------------------------------------------------------------
|
| Autentikasi menggunakan Laravel Sanctum (Bearer Token).
| Tidak ada endpoint Guest maupun Kaprodi.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public auth endpoint (tanpa guest view, hanya penerbitan token login)
    Route::post('/auth/login', [AuthApiController::class, 'login'])->name('auth.login');

    // Protected endpoints (wajib Bearer Token Sanctum)
    Route::middleware('auth:sanctum')->group(function (): void {
        // 1. Auth & Profil
        Route::get('/auth/me', [AuthApiController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('auth.logout');

        // 2. Notifikasi In-App
        Route::get('/notifications', [NotificationApiController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [NotificationApiController::class, 'markAsRead'])->name('notifications.read');

        // 3. Ruang & Periode TA (Batch TA) + Enrollment
        Route::get('/batches', [BatchTaApiController::class, 'index'])->name('batches.index');
        Route::get('/batches/{batchTa}', [BatchTaApiController::class, 'show'])->name('batches.show');
        Route::post('/batches/{batchTa}/enroll', [BatchTaApiController::class, 'enroll'])->name('batches.enroll');
        Route::get('/batches/{batchTa}/topics', [TopikTaApiController::class, 'index'])->name('batches.topics.index');
        Route::post('/batches/{batchTa}/proposals/mandiri', [ProposalTaApiController::class, 'storeMandiri'])->name('batches.proposals.mandiri');

        // Aksi pengelolaan Ruang TA & Topik khusus Koordinator TA
        Route::middleware(['ensure.staff', 'role:koordinator'])->group(function (): void {
            Route::post('/batches', [BatchTaApiController::class, 'store'])->name('batches.store');
            Route::put('/batches/{batchTa}', [BatchTaApiController::class, 'update'])->name('batches.update');
            Route::delete('/batches/{batchTa}', [BatchTaApiController::class, 'destroy'])->name('batches.destroy');
            Route::put('/batches/{batchTa}/quotas', [BatchTaApiController::class, 'updateQuotas'])->name('batches.quotas.update');

            Route::scopeBindings()->group(function (): void {
                Route::post('/batches/{batchTa}/topics', [TopikTaApiController::class, 'store'])->name('batches.topics.store');
                Route::put('/batches/{batchTa}/topics/{topik}', [TopikTaApiController::class, 'update'])->name('batches.topics.update');
                Route::delete('/batches/{batchTa}/topics/{topik}', [TopikTaApiController::class, 'destroy'])->name('batches.topics.destroy');
                Route::patch('/batches/{batchTa}/topics/{topik}/toggle-publish', [TopikTaApiController::class, 'togglePublish'])->name('batches.topics.toggle-publish');
            });

            // Penetapan Flow H Tahap 3, Penggantian Pembimbing, Carry-Over, Change Request, Penguji
            Route::patch('/pembimbing-invitations/{invitation}/decide', [PembimbingInvitationApiController::class, 'decide'])->name('pembimbing-invitations.decide');
            Route::patch('/tugas-akhir/{tugasAkhir}/pembimbing', [TugasAkhirApiController::class, 'updatePembimbing'])->name('tugas-akhir.pembimbing.update');
            Route::post('/tugas-akhir/{tugasAkhir}/carry-over', [TugasAkhirApiController::class, 'carryOver'])->name('tugas-akhir.carry-over');
            Route::patch('/change-requests/{changeRequest}/decide', [TugasAkhirApiController::class, 'decideChangeRequest'])->name('change-requests.decide');
            Route::patch('/exams/{ujian}/assign-examiners', [UjianTaApiController::class, 'tetapkanPenguji'])->name('exams.assign-examiners');
        });

        // 4. Proposal Topik & Flow H (Usulan Pembimbing 2)
        Route::post('/topics/{topik}/proposals', [ProposalTaApiController::class, 'store'])->name('topics.proposals.store');
        Route::get('/proposals', [ProposalTaApiController::class, 'index'])->name('proposals.index');
        Route::get('/proposals/{proposal}', [ProposalTaApiController::class, 'show'])->name('proposals.show');
        Route::patch('/proposals/{proposal}/decision', [ProposalTaApiController::class, 'decision'])->name('proposals.decision');

        Route::get('/pembimbing-invitations', [PembimbingInvitationApiController::class, 'index'])->name('pembimbing-invitations.index');
        Route::post('/tugas-akhir/{tugasAkhir}/invite-pembimbing-2', [PembimbingInvitationApiController::class, 'store'])->name('pembimbing-invitations.store');
        Route::patch('/pembimbing-invitations/{invitation}/respond', [PembimbingInvitationApiController::class, 'respond'])->name('pembimbing-invitations.respond');

        // 5. Tugas Akhir & Permohonan Ganti Judul
        Route::get('/tugas-akhir', [TugasAkhirApiController::class, 'index'])->name('tugas-akhir.index');
        Route::get('/tugas-akhir/{tugasAkhir}', [TugasAkhirApiController::class, 'show'])->name('tugas-akhir.show');
        Route::get('/change-requests', [TugasAkhirApiController::class, 'changeRequests'])->name('change-requests.index');
        Route::post('/change-requests', [TugasAkhirApiController::class, 'storeChangeRequest'])->name('change-requests.store');

        // 6. Janji Bimbingan
        Route::get('/appointments', [JanjiBimbinganApiController::class, 'index'])->name('appointments.index');
        Route::post('/appointments', [JanjiBimbinganApiController::class, 'store'])->name('appointments.store');
        Route::patch('/appointments/{janjiBimbingan}/location', [JanjiBimbinganApiController::class, 'updateLokasi'])->name('appointments.location');
        Route::patch('/appointments/{janjiBimbingan}/status', [JanjiBimbinganApiController::class, 'updateStatus'])->name('appointments.status');

        // 7. Notula & Logbook Bimbingan
        Route::get('/logbooks', [LogbookApiController::class, 'index'])->name('logbooks.index');
        Route::get('/logbooks/{logbook}', [LogbookApiController::class, 'show'])->name('logbooks.show');
        Route::post('/logbooks', [LogbookApiController::class, 'store'])->name('logbooks.store');
        Route::put('/logbooks/{logbook}', [LogbookApiController::class, 'update'])->name('logbooks.update');
        Route::patch('/logbooks/{logbook}/review', [LogbookApiController::class, 'review'])->name('logbooks.review');

        // 8. Seminar & Sidang TA
        Route::get('/exams', [UjianTaApiController::class, 'index'])->name('exams.index');
        Route::get('/exams/{ujian}', [UjianTaApiController::class, 'show'])->name('exams.show');
        Route::post('/exams', [UjianTaApiController::class, 'store'])->name('exams.store');
        Route::patch('/exams/{ujian}/verify', [UjianTaApiController::class, 'verifikasi'])->name('exams.verify');
        Route::patch('/exams/{ujian}/schedule', [UjianTaApiController::class, 'alokasiFasilitas'])
            ->middleware(['ensure.staff', 'role:baak'])
            ->name('exams.schedule');
        Route::patch('/exams/{ujian}/result', [UjianTaApiController::class, 'simpanHasil'])->name('exams.result');
        Route::post('/exams/{ujian}/revision', [UjianTaApiController::class, 'submitRevisi'])->name('exams.revision.store');
        Route::patch('/exams/{ujian}/revision/review', [UjianTaApiController::class, 'reviewRevisi'])->name('exams.revision.review');

        // 9. Clear Perpustakaan & Pustaka Arsip TA (GET terbuka untuk seluruh role terautentikasi)
        Route::get('/archives', [ArsipApiController::class, 'index'])->name('archives.index');
        Route::get('/archives/{arsip}', [ArsipApiController::class, 'show'])->name('archives.show');
        Route::get('/archives/{arsip}/download', [ArsipApiController::class, 'download'])->name('archives.download');
        Route::patch('/tugas-akhir/{tugasAkhir}/library-clear', [ArsipApiController::class, 'verifyPerpustakaanClear'])
            ->middleware(['ensure.staff', 'role:teaching_assistant,koordinator'])
            ->name('tugas-akhir.library-clear');
        Route::post('/archives', [ArsipApiController::class, 'store'])
            ->middleware(['ensure.staff', 'role:teaching_assistant'])
            ->name('archives.store');
    });
});
