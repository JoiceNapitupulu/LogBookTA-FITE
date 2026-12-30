<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecidePembimbingInvitationRequest;
use App\Http\Requests\InvitePembimbing2Request;
use App\Http\Requests\RespondPembimbingInvitationRequest;
use App\Http\Resources\PembimbingInvitationResource;
use App\Models\BatchDosenQuota;
use App\Models\DosenProfile;
use App\Models\PembimbingInvitation;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembimbingInvitationApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isDosen(), 403, 'Akses ditolak: Khusus Dosen.');

        $dosenId = (int) ($user->dosenProfile?->id ?? 0);
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = PembimbingInvitation::with([
            'tugasAkhir',
            'invitedBy.user',
            'invitedDosen.user',
            'decidedBy',
        ]);

        if ($user->isKoordinator()) {
            $koorProdi = $user->dosenProfile?->prodi;
            $query->where(function ($q) use ($dosenId, $koorProdi): void {
                $q->where('invited_by_dosen_id', $dosenId)
                    ->orWhere('invited_dosen_id', $dosenId);
                if ($koorProdi) {
                    $q->orWhereHas('tugasAkhir', fn ($tq) => $tq->where('prodi', $koorProdi));
                }
            });
        } else {
            $query->where(fn ($q) => $q->where('invited_by_dosen_id', $dosenId)->orWhere('invited_dosen_id', $dosenId));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        return $this->paginated($query->latest()->paginate($perPage), PembimbingInvitationResource::class);
    }

    /**
     * Tahap 1 (Flow H): P1 mengusulkan calon Pembimbing 2.
     */
    public function store(InvitePembimbing2Request $request, TugasAkhir $tugasAkhir): JsonResponse
    {
        $user = $request->user();
        $dosen = $user?->dosenProfile;

        abort_unless(
            $user && $user->isDosen() && $dosen && (int) $tugasAkhir->dosen_pembimbing_1_id === (int) $dosen->id,
            403,
            'Hanya Dosen Pembimbing 1 kelompok ini yang dapat mengusulkan Pembimbing 2.'
        );

        $validated = $request->validated();
        $invitedDosenId = (int) $validated['invited_dosen_id'];

        if ($invitedDosenId === (int) $dosen->id) {
            return $this->fail('Anda tidak dapat mengusulkan diri sendiri sebagai Pembimbing 2.', 422);
        }

        $result = DB::transaction(function () use ($tugasAkhir, $dosen, $invitedDosenId, $validated) {
            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($lockedTa->dosen_pembimbing_2_id !== null) {
                return ['error' => 'Kelompok ini sudah memiliki Dosen Pembimbing 2 (maksimal 2 pembimbing).', 'status' => 409];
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
                return ['error' => 'Usulan untuk dosen tersebut masih menunggu konfirmasi atau penetapan Koordinator TA.', 'status' => 409];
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
            return $this->fail($result['error'], $result['status'] ?? 422);
        }

        $invitation = $result['invitation']->load(['tugasAkhir', 'invitedBy.user', 'invitedDosen.user']);
        $invitation->invitedDosen?->user?->notify(new AcademicStatusNotification(
            'Usulan Pembimbing 2',
            "{$user->name} mengusulkan Anda menjadi Pembimbing 2 untuk TA \"{$tugasAkhir->judul}\".",
            route('dosen.proposal.index')
        ));

        return $this->created(
            new PembimbingInvitationResource($invitation),
            'Usulan Pembimbing 2 berhasil dikirim untuk konfirmasi kesediaan dosen.'
        );
    }

    /**
     * Tahap 2 (Flow H): Calon P2 menyatakan bersedia (menunggu_koordinator) atau menolak.
     */
    public function respond(RespondPembimbingInvitationRequest $request, PembimbingInvitation $invitation): JsonResponse
    {
        $user = $request->user();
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
                return ['msg' => 'Usulan ini sudah direspons sebelumnya.', 'status' => 409];
            }

            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($lockedInvite->tugas_akhir_id);

            if ($isAccept) {
                if ($lockedTa->dosen_pembimbing_2_id !== null) {
                    return ['msg' => 'Kelompok TA ini sudah memiliki Dosen Pembimbing 2.', 'status' => 409];
                }

                $quota = $lockedTa->batch_ta_id !== null
                    ? BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $dosen->id)->lockForUpdate()->first()
                    : null;

                if ($quota !== null && $quota->sisa_kuota < 1) {
                    return ['msg' => 'Kuota bimbingan Anda pada periode ini sudah habis.', 'status' => 422];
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
            return $this->fail($error['msg'], $error['status']);
        }

        $invitation->refresh()->load(['tugasAkhir', 'invitedBy.user', 'invitedDosen.user']);
        $ta = $invitation->tugasAkhir;

        if ($isAccept && $ta) {
            $koordinators = User::where('role', 'dosen')
                ->whereHas('dosenProfile', fn ($q) => $q->where('is_koordinator_ta', true)
                    ->when($ta->prodi, fn ($pq) => $pq->where('prodi', $ta->prodi)))
                ->get();
            foreach ($koordinators as $koor) {
                $koor->notify(new AcademicStatusNotification(
                    'Penetapan Usulan Pembimbing 2',
                    "{$user->name} bersedia menjadi Pembimbing 2 untuk TA \"{$ta->judul}\". Mohon tetapkan atau tolak.",
                    $ta->batch_ta_id ? route('koordinator.batch-ta.monitoring.index', $ta->batch_ta_id) : route('dosen.proposal.index')
                ));
            }
        }

        return $this->ok(
            new PembimbingInvitationResource($invitation),
            $isAccept
                ? 'Kesediaan Anda tercatat. Menunggu penetapan resmi dari Koordinator TA.'
                : 'Usulan Pembimbing 2 telah ditolak.'
        );
    }

    /**
     * Tahap 3 (Flow H): Koordinator TA seprodi menetapkan resmi atau menolak usulan Pembimbing 2.
     */
    public function decide(DecidePembimbingInvitationRequest $request, PembimbingInvitation $invitation): JsonResponse
    {
        $user = $request->user();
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
                return ['msg' => 'Usulan ini tidak sedang menunggu penetapan Koordinator TA.', 'status' => 409];
            }

            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($lockedInvite->tugas_akhir_id);

            if ($isAccept) {
                if ($lockedTa->dosen_pembimbing_2_id !== null) {
                    return ['msg' => 'Kelompok TA ini sudah memiliki Dosen Pembimbing 2.', 'status' => 409];
                }

                $invitedDosenId = (int) $lockedInvite->invited_dosen_id;
                $quota = $lockedTa->batch_ta_id !== null
                    ? BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $invitedDosenId)->lockForUpdate()->first()
                    : null;

                if ($quota !== null) {
                    if ($quota->sisa_kuota < 1) {
                        return ['msg' => 'Kuota bimbingan calon Pembimbing 2 pada periode ini sudah habis.', 'status' => 422];
                    }
                    $quota->decrement('sisa_kuota');
                } else {
                    $lockedDosen = DosenProfile::lockForUpdate()->find($invitedDosenId);
                    if ($lockedDosen && $lockedDosen->sisa_kuota_bimbingan !== null) {
                        if ($lockedDosen->sisa_kuota_bimbingan < 1) {
                            return ['msg' => 'Kuota bimbingan calon Pembimbing 2 sudah habis.', 'status' => 422];
                        }
                        $lockedDosen->decrement('sisa_kuota_bimbingan');
                    }
                }

                $lockedTa->update(['dosen_pembimbing_2_id' => $invitedDosenId]);
                $lockedInvite->update([
                    'status' => PembimbingInvitation::STATUS_DITERIMA,
                    'decided_by_user_id' => $user->id,
                    'catatan_koordinator' => $catatanKoordinator,
                    'decided_at' => now(),
                ]);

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
            return $this->fail($error['msg'], $error['status']);
        }

        $invitation->refresh()->load(['tugasAkhir', 'invitedBy.user', 'invitedDosen.user', 'decidedBy']);
        $dosenName = $invitation->invitedDosen?->user?->name ?? 'Dosen';

        return $this->ok(
            new PembimbingInvitationResource($invitation),
            $isAccept
                ? "{$dosenName} resmi ditetapkan sebagai Dosen Pembimbing 2."
                : "Usulan Pembimbing 2 untuk {$dosenName} telah ditolak."
        );
    }
}
