<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewProposalTaRequest;
use App\Http\Requests\StoreProposalTaRequest;
use App\Http\Resources\ProposalTaResource;
use App\Models\AnggotaTugasAkhir;
use App\Models\BatchDosenQuota;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalKandidatDosen;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Notifications\AcademicStatusNotification;
use App\Services\PreTaStageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProposalTaApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = ProposalTa::query()->with([
            'topik',
            'mahasiswa.user',
            'anggota.user',
            'kandidatDosen.dosen.user',
            'reviewer.user',
        ]);

        if ($user->isMahasiswa()) {
            $mhs = $user->mahasiswaProfile;
            if (! $mhs) {
                return $this->ok([], 'OK', 200, ['current_page' => 1, 'per_page' => $perPage, 'total' => 0, 'last_page' => 1]);
            }
            $query->melibatkan($mhs->id);
        } elseif ($user->isDosen()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            if ($user->isKoordinator()) {
                $koorProdi = $user->dosenProfile?->prodi;
                $query->where(function ($outer) use ($dosenId, $koorProdi): void {
                    $outer->whereHas('kandidatDosen', fn ($q) => $q->where('dosen_id', $dosenId))
                        ->orWhereHas('topik.dosens', fn ($q) => $q->where('dosen_profiles.id', $dosenId));
                    if ($koorProdi) {
                        $outer->orWhereHas('batchTa', fn ($q) => $q->where('prodi', $koorProdi));
                    }
                });
            } else {
                $query->where(function ($outer) use ($dosenId): void {
                    $outer->whereHas('kandidatDosen', fn ($q) => $q->where('dosen_id', $dosenId))
                        ->orWhereHas('topik.dosens', fn ($q) => $q->where('dosen_profiles.id', $dosenId));
                });
            }
        } else {
            abort(403, 'Daftar proposal topik hanya tersedia untuk Mahasiswa TA dan Dosen.');
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('batch_ta_id')) {
            $query->where('batch_ta_id', (int) $request->query('batch_ta_id'));
        }

        $paginator = $query->latest()->paginate($perPage);

        return $this->paginated($paginator, ProposalTaResource::class);
    }

    public function show(Request $request, ProposalTa $proposal): JsonResponse
    {
        $user = $request->user();
        $proposal->load([
            'batchTa',
            'topik.dosens',
            'mahasiswa.user',
            'anggota.user',
            'kandidatDosen.dosen.user',
            'reviewer.user',
        ]);

        abort_unless($this->canView($user, $proposal), 403, 'Akses ditolak: Anda tidak berwenang melihat proposal ini.');

        return $this->ok(new ProposalTaResource($proposal));
    }

    public function store(
        StoreProposalTaRequest $request,
        TopikTa $topik,
        PreTaStageService $preTaStageService
    ): JsonResponse {
        $user = $request->user();
        $mahasiswa = $user->mahasiswaProfile;

        if (! $topik->isDipublikasikan() || ! $topik->batch_ta_id) {
            return $this->fail('Topik belum tersedia untuk pengajuan.', 422);
        }

        if (! $topik->batchTa?->isBuka()) {
            return $this->fail('Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.', 422);
        }

        $validated = $request->validated();
        $memberIds = $this->resolveGroupMemberIds($mahasiswa, $validated['anggota_ids'] ?? []);
        if (is_string($memberIds)) {
            return $this->fail($memberIds, 422);
        }

        $memberError = $this->validateGroupMembers($memberIds, (int) $topik->batch_ta_id);
        if ($memberError !== null) {
            return $this->fail($memberError, 422);
        }

        $result = DB::transaction(function () use ($request, $validated, $topik, $mahasiswa, $memberIds, $preTaStageService) {
            MahasiswaProfile::whereIn('id', $memberIds)->orderBy('id')->lockForUpdate()->get();

            $lockedTopik = TopikTa::with(['batchTa', 'dosens'])->lockForUpdate()->find($topik->id);
            if (! $lockedTopik || ! $lockedTopik->isDipublikasikan()) {
                return ['error' => 'Topik belum tersedia untuk pengajuan.'];
            }

            $lockedBatch = BatchTa::lockForUpdate()->find($lockedTopik->batch_ta_id);
            if (! $lockedBatch?->isBuka()) {
                return ['error' => 'Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.'];
            }

            if (! $lockedBatch->isCompatibleWithProdi($mahasiswa->prodi)) {
                return ['error' => 'Anda hanya dapat mengajukan proposal pada ruang TA sesuai program studi Anda.', 'status' => 403];
            }

            $enrolledCount = BatchEnrollment::where('batch_ta_id', $lockedBatch->id)
                ->whereIn('mahasiswa_id', $memberIds)
                ->lockForUpdate()
                ->count();
            if ($enrolledCount !== $memberIds->count()) {
                return ['error' => 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.'];
            }

            if ($lockedTopik->jumlahLolos() >= (int) $lockedTopik->kuota) {
                return ['error' => 'Kuota kelompok topik ini sudah penuh.'];
            }

            if (TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
                return ['error' => 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.'];
            }

            $attempt = $preTaStageService->nextProposalAttempt($memberIds, $lockedBatch->id);
            if ($attempt > 2) {
                return ['error' => 'Kesempatan mengulang sudah digunakan. Hubungi Koordinator TA.'];
            }

            $sudahAktif = ProposalTa::where('batch_ta_id', $lockedBatch->id)
                ->where('attempt', $attempt)
                ->aktif()
                ->melibatkan($memberIds)
                ->exists();
            if ($sudahAktif) {
                return ['error' => 'Salah satu anggota kelompok masih memiliki Proposal Topik aktif pada ruang TA ini.'];
            }

            $filePath = $request->file('file_proposal')->store('proposals', 'public');

            $proposal = ProposalTa::create([
                'batch_ta_id' => $lockedBatch->id,
                'topik_ta_id' => $lockedTopik->id,
                'sumber_topik' => ProposalTa::SUMBER_DOSEN,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => $attempt,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]);

            $this->syncAnggotaProposal($proposal, $memberIds);

            $kandidatIds = $lockedTopik->dosens
                ->sortBy(fn ($d) => (int) ($d->pivot->urutan ?? 99))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->whenEmpty(fn ($col) => $lockedTopik->dosen_id ? collect([(int) $lockedTopik->dosen_id]) : $col)
                ->unique()
                ->take(2)
                ->values()
                ->all();

            $this->syncKandidatDosen($proposal, $kandidatIds);

            return ['proposal' => $proposal];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error'], $result['status'] ?? 422);
        }

        $proposal = $result['proposal']->load([
            'topik', 'mahasiswa.user', 'anggota.user', 'kandidatDosen.dosen.user',
        ]);

        return $this->created(new ProposalTaResource($proposal), 'Proposal Topik berhasil diajukan.');
    }

    public function storeMandiri(
        StoreProposalTaRequest $request,
        BatchTa $batchTa,
        PreTaStageService $preTaStageService
    ): JsonResponse {
        $user = $request->user();
        $mahasiswa = $user->mahasiswaProfile;

        if (! $batchTa->isBuka()) {
            return $this->fail('Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.', 422);
        }

        $validated = $request->validated();
        $memberIds = $this->resolveGroupMemberIds($mahasiswa, $validated['anggota_ids'] ?? []);
        if (is_string($memberIds)) {
            return $this->fail($memberIds, 422);
        }

        $memberError = $this->validateGroupMembers($memberIds, (int) $batchTa->id);
        if ($memberError !== null) {
            return $this->fail($memberError, 422);
        }

        $result = DB::transaction(function () use ($request, $validated, $batchTa, $mahasiswa, $memberIds, $preTaStageService) {
            MahasiswaProfile::whereIn('id', $memberIds)->orderBy('id')->lockForUpdate()->get();

            $lockedBatch = BatchTa::lockForUpdate()->find($batchTa->id);
            if (! $lockedBatch?->isBuka()) {
                return ['error' => 'Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.'];
            }

            if (! $lockedBatch->isCompatibleWithProdi($mahasiswa->prodi)) {
                return ['error' => 'Anda hanya dapat mengajukan proposal pada ruang TA sesuai program studi Anda.', 'status' => 403];
            }

            $enrolledCount = BatchEnrollment::where('batch_ta_id', $lockedBatch->id)
                ->whereIn('mahasiswa_id', $memberIds)
                ->lockForUpdate()
                ->count();
            if ($enrolledCount !== $memberIds->count()) {
                return ['error' => 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.'];
            }

            if (TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
                return ['error' => 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.'];
            }

            $attempt = $preTaStageService->nextProposalAttempt($memberIds, $lockedBatch->id);
            if ($attempt > 2) {
                return ['error' => 'Kesempatan mengulang sudah digunakan. Hubungi Koordinator TA.'];
            }

            $sudahAktif = ProposalTa::where('batch_ta_id', $lockedBatch->id)
                ->where('attempt', $attempt)
                ->aktif()
                ->melibatkan($memberIds)
                ->exists();
            if ($sudahAktif) {
                return ['error' => 'Salah satu anggota kelompok masih memiliki Proposal Topik aktif pada ruang TA ini.'];
            }

            $filePath = $request->file('file_proposal')->store('proposals', 'public');

            $proposal = ProposalTa::create([
                'batch_ta_id' => $lockedBatch->id,
                'topik_ta_id' => null,
                'sumber_topik' => ProposalTa::SUMBER_MANDIRI,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => $attempt,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]);

            $this->syncAnggotaProposal($proposal, $memberIds);
            $this->syncKandidatDosen($proposal, array_values(array_map('intval', $validated['kandidat_dosen_ids'])));

            return ['proposal' => $proposal];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error'], $result['status'] ?? 422);
        }

        $proposal = $result['proposal']->load([
            'mahasiswa.user', 'anggota.user', 'kandidatDosen.dosen.user',
        ]);

        return $this->created(new ProposalTaResource($proposal), 'Proposal Topik mandiri berhasil diajukan.');
    }

    public function decision(ReviewProposalTaRequest $request, ProposalTa $proposal): JsonResponse
    {
        $user = $request->user();
        $dosen = $user->dosenProfile;
        $proposal->loadMissing(['topik.dosens', 'kandidatDosen']);
        $topik = $proposal->topik;

        $isCandidate = $user->isDosen() && $dosen && (
            $proposal->kandidatDosen->contains('dosen_id', $dosen->id)
            || ($topik && ($dosen->id === $topik->dosen_id || $topik->dosens->contains('id', $dosen->id)))
        );

        abort_unless($isCandidate, 403, 'Akses ditolak: Anda bukan calon dosen pembimbing untuk proposal ini.');

        $validated = $request->validated();
        $isAccept = in_array($validated['keputusan'], [ProposalTa::STATUS_DITERIMA, 'lolos'], true);
        $catatan = $validated['catatan_review'] ?? $validated['catatan_dosen'] ?? null;
        $reviewerId = (int) $dosen->id;

        $result = DB::transaction(function () use ($proposal, $isAccept, $catatan, $reviewerId) {
            $locked = ProposalTa::with(['anggota', 'batchTa', 'topik.dosens', 'kandidatDosen', 'mahasiswa.user'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            if ($locked->isDiterima() || $locked->isDitolak()) {
                return ['error' => 'Keputusan untuk proposal ini sudah dikunci dan tidak dapat diubah lagi.', 'status' => 409];
            }

            $lockedBatch = $locked->batch_ta_id ? BatchTa::lockForUpdate()->find($locked->batch_ta_id) : null;
            $lockedTopik = $locked->topik_ta_id ? TopikTa::with('dosens')->lockForUpdate()->find($locked->topik_ta_id) : null;
            $kandidatRows = ProposalKandidatDosen::where('proposal_ta_id', $locked->id)
                ->orderBy('urutan')->lockForUpdate()->get();
            $currentCandidate = $kandidatRows->firstWhere('dosen_id', $reviewerId);

            if ($kandidatRows->isNotEmpty() && ! $currentCandidate) {
                return ['error' => 'Dosen ini bukan kandidat pembimbing pada proposal tersebut.', 'status' => 403];
            }

            $memberIds = $locked->anggota->pluck('id')->push($locked->mahasiswa_id)
                ->map(fn ($id) => (int) $id)->unique()->values();
            MahasiswaProfile::whereIn('id', $memberIds)->orderBy('id')->lockForUpdate()->get();

            $batchId = $locked->batch_ta_id ?? $lockedTopik?->batch_ta_id;

            if ($isAccept) {
                if ($lockedTopik && $lockedTopik->jumlahLolos() >= (int) $lockedTopik->kuota) {
                    return ['error' => 'Kuota kelompok topik ini sudah penuh.'];
                }

                $reviewer = DosenProfile::lockForUpdate()->find($reviewerId);
                $reviewerBatchQuota = $batchId
                    ? BatchDosenQuota::where('batch_ta_id', $batchId)->where('dosen_id', $reviewerId)->lockForUpdate()->first()
                    : null;

                if ($reviewerBatchQuota !== null && $reviewerBatchQuota->sisa_kuota < 1) {
                    return ['error' => 'Kuota bimbingan dosen ini sudah habis.'];
                }
                if ($reviewerBatchQuota === null && $reviewer?->sisa_kuota_bimbingan !== null && $reviewer->sisa_kuota_bimbingan < 1) {
                    return ['error' => 'Kuota bimbingan dosen ini sudah habis.'];
                }
                if (TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
                    return ['error' => 'Salah satu anggota kelompok telah memiliki Tugas Akhir aktif.'];
                }

                $pembimbing2Id = null;
                $pembimbing2Quota = null;
                $pembimbing2Profile = null;
                $partnerId = null;
                if ($lockedTopik && $lockedTopik->dosens->count() === 2) {
                    $partnerId = $lockedTopik->dosens->pluck('id')->map(fn ($id) => (int) $id)->first(fn ($id) => $id !== $reviewerId);
                } elseif (! $lockedTopik && $kandidatRows->count() === 2) {
                    $partnerId = $kandidatRows->pluck('dosen_id')->map(fn ($id) => (int) $id)->first(fn ($id) => $id !== $reviewerId);
                }

                if ($partnerId) {
                    $partnerQuota = $batchId
                        ? BatchDosenQuota::where('batch_ta_id', $batchId)->where('dosen_id', $partnerId)->lockForUpdate()->first()
                        : null;
                    $partnerProfile = DosenProfile::lockForUpdate()->find($partnerId);
                    $hasQuota = $partnerQuota !== null
                        ? $partnerQuota->sisa_kuota > 0
                        : ($partnerProfile && ($partnerProfile->sisa_kuota_bimbingan === null || $partnerProfile->sisa_kuota_bimbingan > 0));
                    if ($hasQuota) {
                        $pembimbing2Id = $partnerId;
                        $pembimbing2Quota = $partnerQuota;
                        $pembimbing2Profile = $partnerProfile;
                    }
                }

                $currentCandidate?->update([
                    'status' => ProposalKandidatDosen::STATUS_DITERIMA,
                    'catatan_review' => $catatan,
                    'reviewed_at' => now(),
                ]);

                $locked->update([
                    'status' => ProposalTa::STATUS_DITERIMA,
                    'reviewed_by' => $reviewerId,
                    'catatan_dosen' => $catatan,
                    'catatan_review' => $catatan,
                    'tanggal_keputusan' => now(),
                ]);

                if ($reviewerBatchQuota !== null) {
                    $reviewerBatchQuota->decrement('sisa_kuota');
                } elseif ($reviewer?->sisa_kuota_bimbingan !== null) {
                    $reviewer->decrement('sisa_kuota_bimbingan');
                }

                if ($pembimbing2Id !== null) {
                    if ($pembimbing2Quota !== null) {
                        $pembimbing2Quota->decrement('sisa_kuota');
                    } elseif ($pembimbing2Profile?->sisa_kuota_bimbingan !== null) {
                        $pembimbing2Profile->decrement('sisa_kuota_bimbingan');
                    }
                }

                $ta = $this->createOrUpdateTugasAkhir($locked, $lockedBatch, $reviewerId, $pembimbing2Id, $memberIds);

                return ['outcome' => 'diterima', 'tugas_akhir_id' => $ta->id, 'kode_ta' => $ta->kode_ta];
            }

            $currentCandidate?->update([
                'status' => ProposalKandidatDosen::STATUS_DITOLAK,
                'catatan_review' => $catatan,
                'reviewed_at' => now(),
            ]);
            $locked->update([
                'status' => ProposalTa::STATUS_DITOLAK,
                'reviewed_by' => $reviewerId,
                'catatan_dosen' => $catatan,
                'catatan_review' => $catatan,
                'tanggal_keputusan' => now(),
            ]);

            return ['outcome' => 'ditolak'];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error'], $result['status'] ?? 422);
        }

        $proposal->refresh()->load(['topik', 'mahasiswa.user', 'anggota.user', 'kandidatDosen.dosen.user', 'reviewer.user']);
        $recipients = $proposal->anggota->pluck('user')->push($proposal->mahasiswa?->user)->filter()->unique('id');
        if ($result['outcome'] === 'diterima') {
            $recipients->each(fn ($r) => $r->notify(new AcademicStatusNotification(
                'Proposal TA disetujui',
                "Proposal TA {$proposal->judul_proposal} telah disetujui oleh dosen pembimbing.",
                route('topik.index')
            )));
        } else {
            $recipients->each(fn ($r) => $r->notify(new AcademicStatusNotification(
                'Proposal TA ditolak',
                "Proposal TA {$proposal->judul_proposal} ditolak. Anda dapat memilih topik lain.",
                route('topik.index')
            )));
        }

        return $this->ok([
            'proposal' => new ProposalTaResource($proposal),
            'tugas_akhir_id' => $result['tugas_akhir_id'] ?? null,
            'kode_ta' => $result['kode_ta'] ?? null,
        ], $result['outcome'] === 'diterima' ? 'Proposal diterima dan kelompok TA berhasil dibentuk.' : 'Proposal ditolak dan dikunci.');
    }

    private function canView($user, ProposalTa $proposal): bool
    {
        if ($user->isMahasiswa()) {
            $mhsId = (int) ($user->mahasiswaProfile?->id ?? 0);

            return $mhsId > 0 && (
                (int) $proposal->mahasiswa_id === $mhsId
                || $proposal->anggota->contains('id', $mhsId)
            );
        }

        if ($user->isDosen()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            $isCandidate = $proposal->kandidatDosen->contains('dosen_id', $dosenId)
                || ($proposal->topik && $proposal->topik->dosens->contains('id', $dosenId));
            $isKoorProdi = $user->isKoordinator()
                && $proposal->batchTa
                && $proposal->batchTa->prodi === $user->dosenProfile?->prodi;

            return $isCandidate || $isKoorProdi;
        }

        return false;
    }

    /**
     * @param  array<int, int|string>  $rawAnggotaIds
     * @return Collection<int, int>|string
     */
    private function resolveGroupMemberIds(MahasiswaProfile $ketua, array $rawAnggotaIds): Collection|string
    {
        $anggotaIds = collect($rawAnggotaIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($anggotaIds->contains($ketua->id)) {
            return 'Ketua kelompok tidak perlu dipilih kembali.';
        }

        return $anggotaIds->prepend($ketua->id)->unique()->values();
    }

    /**
     * @param  Collection<int, int>  $memberIds
     */
    private function validateGroupMembers(Collection $memberIds, int $batchTaId): ?string
    {
        $profiles = MahasiswaProfile::whereIn('id', $memberIds)->get();
        if ($profiles->count() !== $memberIds->count()) {
            return 'Data anggota kelompok tidak valid.';
        }
        foreach ($profiles as $anggota) {
            if (! $anggota->isEligibleTa()) {
                return 'Semua anggota kelompok harus mahasiswa TA.';
            }
            if (! $anggota->batchTa()->where('batch_ta.id', $batchTaId)->exists()) {
                return 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.';
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, int>  $memberIds
     */
    private function syncAnggotaProposal(ProposalTa $proposal, Collection $memberIds): void
    {
        $pivot = [];
        foreach ($memberIds as $index => $id) {
            $pivot[$id] = ['peran' => $index === 0 ? 'ketua' : 'anggota'];
        }
        $proposal->anggota()->sync($pivot);
    }

    /**
     * @param  array<int, int>  $kandidatIds
     */
    private function syncKandidatDosen(ProposalTa $proposal, array $kandidatIds): void
    {
        foreach (array_values($kandidatIds) as $index => $dosenId) {
            ProposalKandidatDosen::create([
                'proposal_ta_id' => $proposal->id,
                'dosen_id' => (int) $dosenId,
                'urutan' => $index + 1,
                'status' => ProposalKandidatDosen::STATUS_MENUNGGU,
            ]);
        }
    }

    /**
     * @param  Collection<int, int>  $memberIds
     */
    private function createOrUpdateTugasAkhir(
        ProposalTa $proposal,
        ?BatchTa $batchTa,
        int $pembimbing1Id,
        ?int $pembimbing2Id,
        Collection $memberIds
    ): TugasAkhir {
        $mhs = $proposal->mahasiswa;
        $tahunAjaran = $batchTa?->tahun_ajaran ?? '2026/2027';
        $attempt = (int) ($proposal->attempt ?? 1);

        $previousTa = TugasAkhir::melibatkan($memberIds)
            ->whereIn('fase', [TugasAkhir::FASE_MENGULANG, 'gagal_batch_1'])
            ->orderByDesc('id')
            ->first();

        $taData = [
            'dosen_pembimbing_1_id' => $pembimbing1Id,
            'dosen_pembimbing_2_id' => $pembimbing2Id,
            'batch_ta_id' => $proposal->batch_ta_id,
            'proposal_ta_id' => $proposal->id,
            'attempt' => $attempt,
            'fase' => 'pre_ta',
            'judul' => $proposal->judul_proposal,
        ];

        $ta = TugasAkhir::where('mahasiswa_id', $proposal->mahasiswa_id)
            ->where('batch_ta_id', $proposal->batch_ta_id)
            ->where('attempt', $attempt)
            ->first();

        if ($ta) {
            if (! $ta->kode_ta) {
                $taData['kode_ta'] = TugasAkhir::generateKodeTa($tahunAjaran, $mhs->prodi);
            }
            if (! $ta->previous_tugas_akhir_id && $previousTa && $previousTa->id !== $ta->id) {
                $taData['previous_tugas_akhir_id'] = $previousTa->id;
            }
            $ta->update($taData);
        } else {
            $ta = TugasAkhir::create(array_merge($taData, [
                'kode_ta' => TugasAkhir::generateKodeTa($tahunAjaran, $mhs->prodi),
                'previous_tugas_akhir_id' => $previousTa?->id,
                'mahasiswa_id' => $proposal->mahasiswa_id,
                'prodi' => $mhs->prodi,
                'tahun_ajaran' => $tahunAjaran,
                'status' => 'proposal',
            ]));
        }

        foreach ($memberIds as $anggotaId) {
            AnggotaTugasAkhir::firstOrCreate([
                'tugas_akhir_id' => $ta->id,
                'mahasiswa_id' => $anggotaId,
            ]);
        }

        return $ta;
    }
}
