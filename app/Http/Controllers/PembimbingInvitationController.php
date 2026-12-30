<?php

namespace App\Http\Controllers;

use App\Http\Requests\DecidePembimbingInvitationRequest;
use App\Http\Requests\InvitePembimbing2Request;
use App\Http\Requests\RespondPembimbingInvitationRequest;
use App\Models\BatchDosenQuota;
use App\Models\DosenProfile;
use App\Models\PembimbingInvitation;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PembimbingInvitationController extends Controller
{
    /**
     * Tahap 1: Pembimbing 1 mengusulkan dosen lain sebagai calon Pembimbing 2.
     */
    public function store(InvitePembimbing2Request $request, TugasAkhir $tugasAkhir): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user?->dosenProfile;

        abort_unless(
            $user && $user->isDosen() && $dosen && (int) $tugasAkhir->dosen_pembimbing_1_id === (int) $dosen->id,
            403,
            'Hanya Dosen Pembimbing 1 kelompok ini yang dapat mengusulkan Pembimbing 2.'
        );

        $validated = $request->validated();
        $invitedDosenId = (int) $validated['invited_dosen_id'];

        if ($invitedDosenId === (int) $dosen->id) {
            return back()->with('error', 'Anda tidak dapat mengusulkan diri sendiri sebagai Pembimbing 2.');
        }

        $result = DB::transaction(function () use ($tugasAkhir, $dosen, $invitedDosenId, $validated) {
            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($lockedTa->dosen_pembimbing_2_id !== null) {
                return ['error' => 'Kelompok ini sudah memiliki Dosen Pembimbing 2 (maksimal 2 pembimbing).'];
            }

            $existingActive = PembimbingInvitation::where('tugas_akhir_id', $lockedTa->id)
                ->where('invited_dosen_id', $invitedDosenId)
                ->whereIn('status', [
                    PembimbingInvitation::STATUS_MENUNGGU,
                    PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR,
                ])
                ->lockForUpdate()
                ->exists();

            if ($existingActive) {
                return ['error' => 'Usulan untuk dosen tersebut masih menunggu konfirmasi atau penetapan Koordinator TA.'];
            }

            if ($lockedTa->batch_ta_id !== null) {
                $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                    ->where('dosen_id', $invitedDosenId)
                    ->lockForUpdate()
                    ->first();

                if ($quota && $quota->sisa_kuota < 1) {
                    return ['error' => 'Kuota bimbingan dosen yang diusulkan pada periode ini sudah habis.'];
                }
            }

            $invitation = PembimbingInvitation::create([
                'tugas_akhir_id' => $lockedTa->id,
                'invited_by_dosen_id' => $dosen->id,
                'invited_dosen_id' => $invitedDosenId,
                'status' => PembimbingInvitation::STATUS_MENUNGGU,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            return ['invitation' => $invitation];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $invitedDosen = DosenProfile::with('user')->find($invitedDosenId);
        $invitedDosen?->user?->notify(new AcademicStatusNotification(
            'Usulan Pembimbing 2',
            "{$user->name} mengusulkan Anda menjadi Pembimbing 2 untuk TA \"{$tugasAkhir->judul}\".",
            route('dosen.proposal.index')
        ));

        return back()->with('success', 'Usulan Pembimbing 2 berhasil dikirim untuk konfirmasi kesediaan dosen.');
    }

    /**
     * Tahap 2: Calon Pembimbing 2 mengonfirmasi kesediaan (bersedia -> menunggu penetapan Koordinator TA / menolak).
     */
    public function respond(RespondPembimbingInvitationRequest $request, PembimbingInvitation $invitation): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user?->dosenProfile;

        abort_unless(
            $user && $user->isDosen() && $dosen && (int) $invitation->invited_dosen_id === (int) $dosen->id,
            403,
            'Hanya dosen yang diusulkan yang dapat merespons usulan ini.'
        );

        $validated = $request->validated();
        $isAccept = $validated['keputusan'] === PembimbingInvitation::STATUS_DITERIMA;
        $catatan = $validated['catatan'] ?? null;

        $error = DB::transaction(function () use ($invitation, $dosen, $isAccept, $catatan) {
            $lockedInvite = PembimbingInvitation::lockForUpdate()->findOrFail($invitation->id);

            if (! $lockedInvite->isMenunggu()) {
                return 'Usulan ini sudah direspons sebelumnya.';
            }

            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($lockedInvite->tugas_akhir_id);

            if ($isAccept) {
                if ($lockedTa->dosen_pembimbing_2_id !== null) {
                    return 'Kelompok TA ini sudah memiliki Dosen Pembimbing 2.';
                }

                $quota = null;
                if ($lockedTa->batch_ta_id !== null) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $dosen->id)
                        ->lockForUpdate()
                        ->first();
                }

                if ($quota !== null && $quota->sisa_kuota < 1) {
                    return 'Kuota bimbingan Anda pada periode ini sudah habis.';
                }

                if ($quota === null) {
                    $lockedDosen = DosenProfile::lockForUpdate()->find($dosen->id);
                    if ($lockedDosen && $lockedDosen->sisa_kuota_bimbingan !== null && $lockedDosen->sisa_kuota_bimbingan < 1) {
                        return 'Kuota bimbingan Anda sudah habis.';
                    }
                }

                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR,
                    'catatan' => $catatan ?? $lockedInvite->catatan,
                    'responded_at' => now(),
                ]);
            } else {
                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_DITOLAK,
                    'catatan' => $catatan ?? $lockedInvite->catatan,
                    'responded_at' => now(),
                ]);
            }

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $invitation->loadMissing('invitedBy.user', 'tugasAkhir');
        $ta = $invitation->tugasAkhir;
        $statusLabel = $isAccept ? 'menyatakan bersedia atas' : 'menolak';
        $targetUrl = $ta?->batch_ta_id
            ? route('koordinator.batch-ta.monitoring.show', ['batchTa' => $ta->batch_ta_id, 'tugasAkhir' => $ta->id])
            : route('dosen.proposal.index');

        $invitation->invitedBy?->user?->notify(new AcademicStatusNotification(
            'Respons Usulan Pembimbing 2',
            $isAccept
                ? "{$user->name} {$statusLabel} usulan Pembimbing 2 untuk TA \"{$ta?->judul}\". Menunggu penetapan Koordinator TA."
                : "{$user->name} {$statusLabel} usulan Pembimbing 2 untuk TA \"{$ta?->judul}\".",
            $targetUrl
        ));

        if ($isAccept && $ta) {
            $koorTargetUrl = $ta->batch_ta_id
                ? route('koordinator.batch-ta.monitoring.index', $ta->batch_ta_id)
                : route('dosen.proposal.index');

            $koordinators = User::where('role', 'dosen')
                ->whereHas('dosenProfile', function ($q) use ($ta) {
                    $q->where('is_koordinator_ta', true)
                        ->when($ta->prodi, fn ($pq) => $pq->where('prodi', $ta->prodi));
                })
                ->get();

            foreach ($koordinators as $koor) {
                $koor->notify(new AcademicStatusNotification(
                    'Penetapan Usulan Pembimbing 2',
                    "{$user->name} bersedia menjadi Pembimbing 2 untuk TA \"{$ta->judul}\". Mohon tetapkan atau tolak usulan tersebut.",
                    $koorTargetUrl
                ));
            }
        }

        return back()->with(
            'success',
            $isAccept
                ? 'Kesediaan Anda tercatat. Menunggu penetapan resmi dari Koordinator TA.'
                : 'Usulan Pembimbing 2 telah ditolak.'
        );
    }

    /**
     * Tahap 3: Koordinator TA prodi terkait menetapkan atau menolak usulan Pembimbing 2.
     */
    public function decideByKoordinator(DecidePembimbingInvitationRequest $request, PembimbingInvitation $invitation): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->isKoordinator(), 403, 'Hanya Koordinator TA yang dapat menetapkan Pembimbing 2.');

        $invitation->loadMissing('tugasAkhir.batchTa', 'tugasAkhir.anggota.user', 'tugasAkhir.mahasiswa.user', 'invitedBy.user', 'invitedDosen.user');
        $ta = $invitation->tugasAkhir;
        abort_unless($ta !== null, 404);

        $koorProdi = $user->dosenProfile?->prodi;
        if ($koorProdi && $ta->prodi && $koorProdi !== $ta->prodi) {
            abort(403, 'Anda hanya dapat menetapkan Pembimbing 2 untuk kelompok di program studi Anda.');
        }

        if ($ta->batchTa && ! $ta->batchTa->isManagedBy($user)) {
            abort(403, 'Anda tidak berwenang mengelola penetapan Pembimbing 2 pada ruang TA ini.');
        }

        $validated = $request->validated();
        $isAccept = $validated['keputusan'] === PembimbingInvitation::STATUS_DITERIMA;
        $catatanKoordinator = $validated['catatan_koordinator'] ?? null;

        $error = DB::transaction(function () use ($invitation, $user, $isAccept, $catatanKoordinator) {
            $lockedInvite = PembimbingInvitation::lockForUpdate()->findOrFail($invitation->id);

            if (! $lockedInvite->isMenungguKoordinator()) {
                return 'Usulan ini tidak sedang menunggu penetapan Koordinator TA.';
            }

            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($lockedInvite->tugas_akhir_id);

            if ($isAccept) {
                if ($lockedTa->dosen_pembimbing_2_id !== null) {
                    return 'Kelompok TA ini sudah memiliki Dosen Pembimbing 2.';
                }

                $invitedDosenId = (int) $lockedInvite->invited_dosen_id;
                $quota = null;
                if ($lockedTa->batch_ta_id !== null) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $invitedDosenId)
                        ->lockForUpdate()
                        ->first();
                }

                if ($quota !== null) {
                    if ($quota->sisa_kuota < 1) {
                        return 'Kuota bimbingan calon Pembimbing 2 pada periode ini sudah habis.';
                    }
                    $quota->decrement('sisa_kuota');
                } else {
                    $lockedDosen = DosenProfile::lockForUpdate()->find($invitedDosenId);
                    if ($lockedDosen && $lockedDosen->sisa_kuota_bimbingan !== null) {
                        if ($lockedDosen->sisa_kuota_bimbingan < 1) {
                            return 'Kuota bimbingan calon Pembimbing 2 sudah habis.';
                        }
                        $lockedDosen->decrement('sisa_kuota_bimbingan');
                    }
                }

                $lockedTa->update([
                    'dosen_pembimbing_2_id' => $invitedDosenId,
                ]);

                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_DITERIMA,
                    'decided_by_user_id' => $user->id,
                    'catatan_koordinator' => $catatanKoordinator,
                    'decided_at' => now(),
                ]);

                // Tutup usulan lain yang masih menunggu untuk TA yang sama.
                PembimbingInvitation::where('tugas_akhir_id', $lockedTa->id)
                    ->where('id', '!=', $lockedInvite->id)
                    ->whereIn('status', [
                        PembimbingInvitation::STATUS_MENUNGGU,
                        PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR,
                    ])
                    ->update([
                        'status' => PembimbingInvitation::STATUS_DITOLAK,
                        'catatan_koordinator' => 'Posisi Pembimbing 2 sudah ditetapkan.',
                        'decided_by_user_id' => $user->id,
                        'decided_at' => now(),
                    ]);
            } else {
                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_DITOLAK,
                    'decided_by_user_id' => $user->id,
                    'catatan_koordinator' => $catatanKoordinator,
                    'decided_at' => now(),
                ]);
            }

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $dosenName = $invitation->invitedDosen?->user?->name ?? 'Dosen';
        $targetUrl = $ta->batch_ta_id
            ? route('koordinator.batch-ta.monitoring.show', ['batchTa' => $ta->batch_ta_id, 'tugasAkhir' => $ta->id])
            : route('dosen.proposal.index');

        $title = $isAccept ? 'Penetapan Pembimbing 2 Disetujui' : 'Usulan Pembimbing 2 Ditolak';
        $body = $isAccept
            ? "Koordinator TA menetapkan {$dosenName} sebagai Dosen Pembimbing 2 untuk TA \"{$ta->judul}\"."
            : "Koordinator TA menolak usulan {$dosenName} sebagai Pembimbing 2 untuk TA \"{$ta->judul}\".";

        collect([$invitation->invitedBy?->user, $invitation->invitedDosen?->user])
            ->filter()
            ->unique('id')
            ->each(fn (User $recipient) => $recipient->notify(new AcademicStatusNotification($title, $body, $targetUrl)));

        if ($isAccept) {
            $students = $ta->anggota->pluck('user')
                ->push($ta->mahasiswa?->user)
                ->filter()
                ->unique('id');

            foreach ($students as $student) {
                $student->notify(new AcademicStatusNotification(
                    'Pembimbing 2 Ditetapkan',
                    "{$dosenName} resmi ditetapkan Koordinator TA sebagai Dosen Pembimbing 2 kelompok Anda.",
                    route('topik.index')
                ));
            }
        }

        return back()->with(
            'success',
            $isAccept
                ? "{$dosenName} resmi ditetapkan sebagai Dosen Pembimbing 2."
                : "Usulan Pembimbing 2 untuk {$dosenName} telah ditolak."
        );
    }
}
