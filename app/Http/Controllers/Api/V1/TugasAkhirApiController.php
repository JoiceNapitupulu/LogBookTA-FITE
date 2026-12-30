<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CarryOverTugasAkhirRequest;
use App\Http\Requests\StoreTugasAkhirChangeRequest;
use App\Http\Requests\UpdateTugasAkhirPembimbingRequest;
use App\Http\Resources\TugasAkhirChangeRequestResource;
use App\Http\Resources\TugasAkhirResource;
use App\Models\BatchDosenQuota;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
use App\Models\UjianTa;
use App\Services\PreTaStageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TugasAkhirApiController extends Controller
{
    use ApiResponse;

    private const FASE_BISA_MENGULANG = ['pre_ta', 'sempro', 'ta_1', 'semhas', 'sidang_akhir'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = TugasAkhir::with([
            'mahasiswa.user',
            'anggota.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'batchTa',
        ])->withCount(['logbooks', 'ujianTa']);

        if ($user->isMahasiswa()) {
            $mhsId = (int) ($user->mahasiswaProfile?->id ?? 0);
            if (! $mhsId) {
                return $this->ok([], 'OK', 200, ['current_page' => 1, 'per_page' => $perPage, 'total' => 0, 'last_page' => 1]);
            }
            $query->melibatkan($mhsId);
        } elseif ($user->isDosen() && ! $user->isKoordinator()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            $query->where(function ($q) use ($dosenId): void {
                $q->where('dosen_pembimbing_1_id', $dosenId)
                    ->orWhere('dosen_pembimbing_2_id', $dosenId)
                    ->orWhereHas('ujianTa', fn ($uq) => $uq->where('dosen_penguji_1_id', $dosenId)->orWhere('dosen_penguji_2_id', $dosenId));
            });
        } elseif ($user->isKoordinator()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            $koorProdi = $user->dosenProfile?->prodi;
            if ($koorProdi) {
                $query->where(function ($q) use ($dosenId, $koorProdi): void {
                    $q->where('prodi', $koorProdi)
                        ->orWhere('dosen_pembimbing_1_id', $dosenId)
                        ->orWhere('dosen_pembimbing_2_id', $dosenId);
                });
            }
        }

        if ($request->filled('fase')) {
            $query->where('fase', (string) $request->query('fase'));
        }
        if ($request->filled('batch_ta_id')) {
            $query->where('batch_ta_id', (int) $request->query('batch_ta_id'));
        }

        return $this->paginated($query->latest('id')->paginate($perPage), TugasAkhirResource::class);
    }

    public function show(Request $request, TugasAkhir $tugasAkhir, PreTaStageService $preTaStageService): JsonResponse
    {
        $user = $request->user();
        $tugasAkhir->load([
            'mahasiswa.user',
            'anggota.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'batchTa',
            'ujianTa',
        ])->loadCount(['logbooks', 'ujianTa']);

        abort_unless($this->canView($user, $tugasAkhir), 403, 'Akses ditolak: Anda tidak berwenang melihat data TA ini.');

        $data = (new TugasAkhirResource($tugasAkhir))->resolve($request);
        $data['stages'] = collect($preTaStageService->buildStages($tugasAkhir))
            ->map(fn (array $stage) => [
                'slug' => $stage['slug'],
                'order' => $stage['order'],
                'title' => $stage['title'],
                'full_title' => $stage['full_title'],
                'jenis_ujian' => $stage['jenis_ujian'],
                'status' => $stage['status'],
                'status_label' => $stage['status_label'],
                'stepper_state' => $stage['stepper_state'],
                'summary' => $stage['summary'],
                'ujian_count' => $stage['ujian_count'],
                'logbook_total' => $stage['logbook_total'],
                'logbook_approved' => $stage['logbook_approved'],
            ])
            ->values()
            ->all();

        return $this->ok($data);
    }

    public function updatePembimbing(UpdateTugasAkhirPembimbingRequest $request, TugasAkhir $tugasAkhir): JsonResponse
    {
        $user = $request->user();
        $tugasAkhir->loadMissing('batchTa.creator');

        if ($tugasAkhir->batchTa !== null) {
            abort_unless($tugasAkhir->batchTa->isManagedBy($user), 403, $tugasAkhir->batchTa->readOnlyMessage());
        } elseif ($tugasAkhir->prodi && $user->dosenProfile?->prodi) {
            abort_unless($tugasAkhir->prodi === $user->dosenProfile->prodi, 403, 'Anda hanya berwenang mengubah pembimbing untuk program studi Anda.');
        }

        if ($tugasAkhir->isLulusFinal()) {
            return $this->fail('Pembimbing tidak dapat diubah untuk TA yang sudah lulus final.', 409);
        }

        $validated = $request->validated();
        $newP1 = (int) $validated['dosen_pembimbing_1_id'];
        $newP2 = isset($validated['dosen_pembimbing_2_id']) && $validated['dosen_pembimbing_2_id'] !== ''
            ? (int) $validated['dosen_pembimbing_2_id']
            : null;
        $newSupervisors = array_values(array_filter([$newP1, $newP2]));

        $hasConflict = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
            ->where(fn ($q) => $q->whereIn('dosen_penguji_1_id', $newSupervisors)->orWhereIn('dosen_penguji_2_id', $newSupervisors))
            ->exists();
        if ($hasConflict) {
            return $this->fail('Dosen pembimbing baru tidak boleh sama dengan Dosen Penguji kelompok ini.', 422);
        }

        $error = DB::transaction(function () use ($tugasAkhir, $newP1, $newP2, $newSupervisors) {
            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);
            $oldSupervisors = array_values(array_filter([
                $lockedTa->dosen_pembimbing_1_id ? (int) $lockedTa->dosen_pembimbing_1_id : null,
                $lockedTa->dosen_pembimbing_2_id ? (int) $lockedTa->dosen_pembimbing_2_id : null,
            ]));

            $removed = array_diff($oldSupervisors, $newSupervisors);
            $added = array_diff($newSupervisors, $oldSupervisors);

            if ($lockedTa->batch_ta_id !== null) {
                foreach ($added as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)->where('dosen_id', $dosenId)->lockForUpdate()->first();
                    if ($quota && $quota->sisa_kuota < 1) {
                        return 'Kuota bimbingan dosen pembimbing baru pada periode ini sudah habis.';
                    }
                }
                foreach ($removed as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)->where('dosen_id', $dosenId)->lockForUpdate()->first();
                    if ($quota && $quota->sisa_kuota < $quota->kuota_maks) {
                        $quota->increment('sisa_kuota');
                    }
                }
                foreach ($added as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)->where('dosen_id', $dosenId)->lockForUpdate()->first();
                    $quota?->decrement('sisa_kuota');
                }
            }

            $lockedTa->update([
                'dosen_pembimbing_1_id' => $newP1,
                'dosen_pembimbing_2_id' => $newP2,
            ]);

            return null;
        });

        if ($error !== null) {
            return $this->fail($error, 422);
        }

        $tugasAkhir->refresh()->load(['mahasiswa.user', 'anggota.user', 'pembimbing1.user', 'pembimbing2.user', 'batchTa']);

        return $this->ok(new TugasAkhirResource($tugasAkhir), 'Dosen pembimbing berhasil diperbarui.');
    }

    public function carryOver(CarryOverTugasAkhirRequest $request, TugasAkhir $tugasAkhir): JsonResponse
    {
        $user = $request->user();
        $tugasAkhir->loadMissing('batchTa.creator');

        if ($tugasAkhir->batchTa !== null) {
            abort_unless($tugasAkhir->batchTa->isManagedBy($user), 403, $tugasAkhir->batchTa->readOnlyMessage());
        } elseif ($tugasAkhir->prodi && $user->dosenProfile?->prodi) {
            abort_unless($tugasAkhir->prodi === $user->dosenProfile->prodi, 403, 'Anda hanya berwenang memproses pengulangan TA untuk program studi Anda.');
        }

        $validated = $request->validated();

        $error = DB::transaction(function () use ($tugasAkhir, $validated) {
            $ta = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($ta->isGagalBatch1() || $ta->isMengulang()) {
                return ['msg' => 'TA ini sudah ditandai gagal / mengulang.', 'status' => 409];
            }
            if (! in_array($ta->fase, self::FASE_BISA_MENGULANG, true)) {
                return ['msg' => 'TA pada fase ini tidak dapat ditandai mengulang.', 'status' => 422];
            }

            $members = $ta->anggotaKelompok()->lockForUpdate()->get();
            $selected = $validated['anggota_lanjut'] ?? $members->pluck('id')->all();

            foreach ($members as $member) {
                $isLanjut = in_array($member->id, $selected) || in_array((string) $member->id, $selected, true);
                $member->update([
                    'status_keanggotaan' => $isLanjut ? 'carry_over' : 'gugur',
                    'batch2_diputuskan_at' => now(),
                ]);
            }

            $ta->update([
                'fase' => TugasAkhir::FASE_MENGULANG,
                'batch_restart_at' => now(),
                'batch_restart_catatan' => $validated['catatan'] ?? null,
            ]);

            return null;
        });

        if ($error !== null) {
            return $this->fail($error['msg'], $error['status']);
        }

        $tugasAkhir->refresh()->load(['mahasiswa.user', 'anggota.user', 'pembimbing1.user', 'pembimbing2.user', 'batchTa']);

        return $this->ok(new TugasAkhirResource($tugasAkhir), 'TA ditandai mengulang (Carry-Over) dengan histori tetap utuh.');
    }

    public function changeRequests(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isMahasiswaTa() || $user->isDosen()), 403);
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = TugasAkhirChangeRequest::with(['tugasAkhir', 'koordinator']);

        if ($user->isMahasiswaTa()) {
            $ta = $user->tugasAkhir();
            $query->where('tugas_akhir_id', $ta?->id ?? 0);
        } elseif (! $user->isKoordinator()) {
            $profileId = (int) $user->dosenProfile?->id;
            $query->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $profileId)->orWhere('dosen_pembimbing_2_id', $profileId));
        } else {
            $profileId = (int) $user->dosenProfile?->id;
            $koorProdi = $user->dosenProfile?->prodi;
            if ($koorProdi) {
                $query->whereHas('tugasAkhir', fn ($q) => $q->where('prodi', $koorProdi)
                    ->orWhere('dosen_pembimbing_1_id', $profileId)
                    ->orWhere('dosen_pembimbing_2_id', $profileId));
            }
        }

        return $this->paginated($query->latest()->paginate($perPage), TugasAkhirChangeRequestResource::class);
    }

    public function storeChangeRequest(StoreTugasAkhirChangeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $ta = TugasAkhir::aktif()->whereKey($data['tugas_akhir_id'])->firstOrFail();
        abort_unless($ta->isAnggota($request->user()), 403);

        if ($ta->isLulusFinal()) {
            return $this->fail('Tugas Akhir yang sudah lulus final tidak dapat diubah judulnya.', 409);
        }

        $cr = $ta->changeRequests()->create([
            'jenis_perubahan' => 'judul',
            'judul_lama' => $ta->judul,
            'judul_baru' => $data['judul_baru'],
            'alasan' => $data['alasan'],
            'status' => 'menunggu_persetujuan',
        ]);

        $cr->load('tugasAkhir');

        return $this->created(new TugasAkhirChangeRequestResource($cr), 'Permohonan ganti judul TA berhasil dikirim.');
    }

    public function decideChangeRequest(Request $request, TugasAkhirChangeRequest $changeRequest): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isKoordinator(), 403, 'Hanya Koordinator TA yang berwenang memutuskan permohonan perubahan ini.');
        $decision = $request->validate(['keputusan' => ['required', 'in:setuju,tolak']]);

        $result = DB::transaction(function () use ($user, $changeRequest, $decision) {
            $item = TugasAkhirChangeRequest::with('tugasAkhir.batchTa.creator')->lockForUpdate()->findOrFail($changeRequest->id);

            if (! in_array($item->status, ['menunggu', 'menunggu_persetujuan'], true)) {
                return ['error' => 'Permohonan ini sudah diputuskan sebelumnya.', 'status' => 409];
            }

            $ta = $item->tugasAkhir;
            if ($ta->batchTa !== null) {
                abort_unless($ta->batchTa->isManagedBy($user), 403, $ta->batchTa->readOnlyMessage());
            } elseif ($ta->prodi && $user->dosenProfile?->prodi) {
                abort_unless($ta->prodi === $user->dosenProfile->prodi, 403, 'Anda hanya berwenang memproses permohonan ganti judul untuk program studi Anda.');
            }

            if ($decision['keputusan'] === 'tolak') {
                $item->update([
                    'status' => 'ditolak',
                    'disetujui_koordinator_id' => $user->id,
                    'diputuskan_at' => now(),
                ]);
            } else {
                if ($item->judul_baru) {
                    $ta->update(['judul' => $item->judul_baru]);
                }
                $item->update([
                    'status' => 'disetujui',
                    'disetujui_koordinator_id' => $user->id,
                    'diputuskan_at' => now(),
                ]);
            }

            return ['item' => $item];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error'], $result['status']);
        }

        $item = $result['item']->load(['tugasAkhir', 'koordinator']);

        return $this->ok(new TugasAkhirChangeRequestResource($item), 'Keputusan permohonan ganti judul TA telah disimpan.');
    }

    private function canView($user, TugasAkhir $ta): bool
    {
        if ($user->isMahasiswa()) {
            return $ta->isAnggota($user);
        }
        if ($user->isTA() || $user->isBaak()) {
            return true;
        }
        if ($user->isDosen()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            if ($user->isKoordinator() && (! $user->dosenProfile?->prodi || $user->dosenProfile->prodi === $ta->prodi)) {
                return true;
            }

            return $dosenId > 0 && (
                (int) $ta->dosen_pembimbing_1_id === $dosenId
                || (int) $ta->dosen_pembimbing_2_id === $dosenId
                || $ta->ujianTa->contains(fn ($u) => (int) $u->dosen_penguji_1_id === $dosenId || (int) $u->dosen_penguji_2_id === $dosenId)
            );
        }

        return false;
    }
}
