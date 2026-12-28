<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvitePembimbing2Request;
use App\Http\Requests\RespondPembimbingInvitationRequest;
use App\Models\BatchDosenQuota;
use App\Models\DosenProfile;
use App\Models\PembimbingInvitation;
use App\Models\TugasAkhir;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PembimbingInvitationController extends Controller
{
    /**
     * Pembimbing 1 mengundang dosen lain sebagai Pembimbing 2.
     */
    public function store(InvitePembimbing2Request $request, TugasAkhir $tugasAkhir): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user?->dosenProfile;

        abort_unless(
            $user && $user->isDosen() && $dosen && (int) $tugasAkhir->dosen_pembimbing_1_id === (int) $dosen->id,
            403,
            'Hanya Dosen Pembimbing 1 kelompok ini yang dapat mengundang Pembimbing 2.'
        );

        $validated = $request->validated();
        $invitedDosenId = (int) $validated['invited_dosen_id'];

        if ($invitedDosenId === (int) $dosen->id) {
            return back()->with('error', 'Anda tidak dapat mengundang diri sendiri sebagai Pembimbing 2.');
        }

        $result = DB::transaction(function () use ($tugasAkhir, $dosen, $invitedDosenId, $validated) {
            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($lockedTa->dosen_pembimbing_2_id !== null) {
                return ['error' => 'Kelompok ini sudah memiliki Dosen Pembimbing 2 (maksimal 2 pembimbing).'];
            }

            $existingPending = PembimbingInvitation::where('tugas_akhir_id', $lockedTa->id)
                ->where('invited_dosen_id', $invitedDosenId)
                ->where('status', PembimbingInvitation::STATUS_MENUNGGU)
                ->lockForUpdate()
                ->exists();

            if ($existingPending) {
                return ['error' => 'Undangan untuk dosen tersebut masih menunggu konfirmasi.'];
            }

            if ($lockedTa->batch_ta_id !== null) {
                $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                    ->where('dosen_id', $invitedDosenId)
                    ->lockForUpdate()
                    ->first();

                if ($quota && $quota->sisa_kuota < 1) {
                    return ['error' => 'Kuota bimbingan dosen yang diundang pada periode ini sudah habis.'];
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

        /** @var PembimbingInvitation $invitation */
        $invitation = $result['invitation'];
        $invitedDosen = DosenProfile::with('user')->find($invitedDosenId);
        $invitedDosen?->user?->notify(new AcademicStatusNotification(
            'Undangan Pembimbing 2',
            "{$user->name} mengundang Anda menjadi Pembimbing 2 untuk TA \"{$tugasAkhir->judul}\".",
            route('dosen.proposal.index')
        ));

        return back()->with('success', 'Undangan Pembimbing 2 berhasil dikirim.');
    }

    /**
     * Dosen yang diundang memberikan konfirmasi (diterima / ditolak).
     */
    public function respond(RespondPembimbingInvitationRequest $request, PembimbingInvitation $invitation): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user?->dosenProfile;

        abort_unless(
            $user && $user->isDosen() && $dosen && (int) $invitation->invited_dosen_id === (int) $dosen->id,
            403,
            'Hanya dosen yang diundang yang dapat merespons undangan ini.'
        );

        $validated = $request->validated();
        $isAccept = $validated['keputusan'] === PembimbingInvitation::STATUS_DITERIMA;
        $catatan = $validated['catatan'] ?? null;

        $error = DB::transaction(function () use ($invitation, $dosen, $isAccept, $catatan) {
            $lockedInvite = PembimbingInvitation::lockForUpdate()->findOrFail($invitation->id);

            if (! $lockedInvite->isMenunggu()) {
                return 'Undangan ini sudah direspons sebelumnya.';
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

                if ($quota !== null) {
                    if ($quota->sisa_kuota < 1) {
                        return 'Kuota bimbingan Anda pada periode ini sudah habis.';
                    }
                    $quota->decrement('sisa_kuota');
                } else {
                    $lockedDosen = DosenProfile::lockForUpdate()->find($dosen->id);
                    if ($lockedDosen && $lockedDosen->sisa_kuota_bimbingan !== null) {
                        if ($lockedDosen->sisa_kuota_bimbingan < 1) {
                            return 'Kuota bimbingan Anda sudah habis.';
                        }
                        $lockedDosen->decrement('sisa_kuota_bimbingan');
                    }
                }

                $lockedTa->update([
                    'dosen_pembimbing_2_id' => $dosen->id,
                ]);

                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_DITERIMA,
                    'catatan' => $catatan ?? $lockedInvite->catatan,
                    'responded_at' => now(),
                ]);

                // Tutup undangan menunggu lain untuk TA yang sama.
                PembimbingInvitation::where('tugas_akhir_id', $lockedTa->id)
                    ->where('id', '!=', $lockedInvite->id)
                    ->where('status', PembimbingInvitation::STATUS_MENUNGGU)
                    ->update([
                        'status' => PembimbingInvitation::STATUS_DITOLAK,
                        'catatan' => 'Posisi Pembimbing 2 sudah terisi.',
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
        $statusLabel = $isAccept ? 'menerima' : 'menolak';
        $invitation->invitedBy?->user?->notify(new AcademicStatusNotification(
            'Respons Undangan Pembimbing 2',
            "{$user->name} {$statusLabel} undangan Pembimbing 2 untuk TA \"{$invitation->tugasAkhir?->judul}\".",
            $invitation->tugasAkhir?->batch_ta_id
                ? route('koordinator.batch-ta.monitoring.show', ['batchTa' => $invitation->tugasAkhir->batch_ta_id, 'tugasAkhir' => $invitation->tugasAkhir->id])
                : route('dosen.proposal.index')
        ));

        return back()->with(
            'success',
            $isAccept
                ? 'Anda resmi ditetapkan sebagai Dosen Pembimbing 2.'
                : 'Undangan Pembimbing 2 telah ditolak.'
        );
    }
}
