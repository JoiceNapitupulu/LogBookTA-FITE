<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewProposalTaRequest;
use App\Http\Requests\StoreProposalTaRequest;
use App\Http\Requests\StoreRondeExtraRequest;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProposalTaController extends Controller
{
    /**
     * Mahasiswa TA mengajukan Proposal Topik berbasis topik dosen.
     * Kandidat 1 otomatis terkunci pada dosen pemilik topik.
     */
    public function store(StoreProposalTaRequest $request, TopikTa $topik, PreTaStageService $preTaStageService): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isMahasiswaTa()) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengajukan Proposal Topik.');
        }

        $mahasiswa = $user->mahasiswaProfile;

        if (! $topik->isDipublikasikan() || ! $topik->batch_ta_id) {
            return back()->with('error', 'Topik belum tersedia untuk pengajuan.');
        }

        if (! $topik->batchTa?->isBuka()) {
            return back()->with('error', 'Batch ini sudah ditutup, pengajuan tidak dapat dilakukan.');
        }

        $validated = $request->validated();

        $seluruhAnggotaIds = $this->resolveGroupMemberIds($mahasiswa, $validated['anggota_ids'] ?? []);
        if ($seluruhAnggotaIds instanceof RedirectResponse) {
            return $seluruhAnggotaIds;
        }

        $memberCheck = $this->validateGroupMembers($seluruhAnggotaIds, (int) $topik->batch_ta_id);
        if ($memberCheck !== null) {
            return $memberCheck;
        }

        $error = DB::transaction(function () use ($request, $validated, $topik, $mahasiswa, $seluruhAnggotaIds, $preTaStageService) {
            MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $topikTerkunci = TopikTa::with(['batchTa', 'dosens'])->lockForUpdate()->find($topik->id);
            if (! $topikTerkunci || ! $topikTerkunci->isDipublikasikan()) {
                return 'Topik belum tersedia untuk pengajuan.';
            }

            $batchTerkunci = BatchTa::query()->lockForUpdate()->find($topikTerkunci->batch_ta_id);
            if (! $batchTerkunci?->isBuka()) {
                return 'Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.';
            }

            if (! $batchTerkunci->isCompatibleWithProdi($mahasiswa->prodi)) {
                return 'Anda hanya dapat mengajukan proposal pada ruang TA sesuai program studi Anda.';
            }

            $enrolledMemberCount = BatchEnrollment::query()
                ->where('batch_ta_id', $batchTerkunci->id)
                ->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                ->lockForUpdate()
                ->count();
            if ($enrolledMemberCount !== $seluruhAnggotaIds->count()) {
                return 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.';
            }

            if ($topikTerkunci->jumlahLolos() >= (int) $topikTerkunci->kuota) {
                return 'Kuota kelompok topik ini sudah penuh.';
            }

            if (TugasAkhir::melibatkan($seluruhAnggotaIds)->aktif()->exists()) {
                return 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.';
            }

            $attempt = $preTaStageService->nextProposalAttempt($seluruhAnggotaIds, $batchTerkunci->id);
            if ($attempt > 2) {
                return 'Kesempatan Batch 2 sudah digunakan. Hubungi Koordinator TA untuk tindak lanjut.';
            }
            if ($attempt === 2) {
                $anggotaGugur = AnggotaTugasAkhir::query()
                    ->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                    ->where('status_keanggotaan', 'gugur')
                    ->whereHas('tugasAkhir', fn ($query) => $query->where('batch_ta_id', $batchTerkunci->id)->gagalBatch1())
                    ->exists();
                if ($anggotaGugur) {
                    return 'Salah satu anggota kelompok telah dinyatakan gugur oleh Koordinator dan tidak dapat mengikuti Batch 2.';
                }
            }

            $sudahAktif = ProposalTa::where('batch_ta_id', $batchTerkunci->id)
                ->where('attempt', $attempt)
                ->aktif()
                ->melibatkan($seluruhAnggotaIds)
                ->exists();

            if ($sudahAktif) {
                return 'Salah satu anggota kelompok masih memiliki Proposal Topik aktif pada batch ini.';
            }

            $filePath = $request->hasFile('file_proposal')
                ? $request->file('file_proposal')->store('proposals', 'public')
                : null;

            $proposal = ProposalTa::create([
                'batch_ta_id' => $batchTerkunci->id,
                'topik_ta_id' => $topikTerkunci->id,
                'sumber_topik' => ProposalTa::SUMBER_DOSEN,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => $attempt,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]);

            $this->syncAnggotaProposal($proposal, $seluruhAnggotaIds);

            $kandidatIds = ! empty($validated['kandidat_dosen_ids'])
                ? array_values(array_map('intval', $validated['kandidat_dosen_ids']))
                : $topikTerkunci->dosens
                    ->sortBy(fn ($d) => (int) ($d->pivot->urutan ?? 99))
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->whenEmpty(fn ($col) => $topikTerkunci->dosen_id ? collect([(int) $topikTerkunci->dosen_id]) : $col)
                    ->unique()
                    ->take(3)
                    ->values()
                    ->all();

            $this->syncKandidatDosen($proposal, $kandidatIds);

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('topik.index')
            ->with('success', 'Proposal Topik berhasil diajukan. Pengajuan menunggu proses seleksi.');
    }

    /**
     * Mahasiswa TA mengajukan Proposal Topik buatan sendiri (topik_ta_id = null)
     * dengan 3 kandidat dosen pembimbing berurutan.
     */
    public function storeMandiri(StoreProposalTaRequest $request, BatchTa $batchTa, PreTaStageService $preTaStageService): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isMahasiswaTa()) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengajukan Proposal Topik.');
        }

        $mahasiswa = $user->mahasiswaProfile;

        if (! $batchTa->isBuka()) {
            return back()->with('error', 'Batch ini sudah ditutup, pengajuan tidak dapat dilakukan.');
        }

        $validated = $request->validated();

        $seluruhAnggotaIds = $this->resolveGroupMemberIds($mahasiswa, $validated['anggota_ids'] ?? []);
        if ($seluruhAnggotaIds instanceof RedirectResponse) {
            return $seluruhAnggotaIds;
        }

        $memberCheck = $this->validateGroupMembers($seluruhAnggotaIds, (int) $batchTa->id);
        if ($memberCheck !== null) {
            return $memberCheck;
        }

        $error = DB::transaction(function () use ($request, $validated, $batchTa, $mahasiswa, $seluruhAnggotaIds, $preTaStageService) {
            MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $batchTerkunci = BatchTa::query()->lockForUpdate()->find($batchTa->id);
            if (! $batchTerkunci?->isBuka()) {
                return 'Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.';
            }

            if (! $batchTerkunci->isCompatibleWithProdi($mahasiswa->prodi)) {
                return 'Anda hanya dapat mengajukan proposal pada ruang TA sesuai program studi Anda.';
            }

            $enrolledMemberCount = BatchEnrollment::query()
                ->where('batch_ta_id', $batchTerkunci->id)
                ->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                ->lockForUpdate()
                ->count();
            if ($enrolledMemberCount !== $seluruhAnggotaIds->count()) {
                return 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.';
            }

            if (TugasAkhir::melibatkan($seluruhAnggotaIds)->aktif()->exists()) {
                return 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.';
            }

            $attempt = $preTaStageService->nextProposalAttempt($seluruhAnggotaIds, $batchTerkunci->id);
            if ($attempt > 2) {
                return 'Kesempatan Batch 2 sudah digunakan. Hubungi Koordinator TA untuk tindak lanjut.';
            }

            $sudahAktif = ProposalTa::where('batch_ta_id', $batchTerkunci->id)
                ->where('attempt', $attempt)
                ->aktif()
                ->melibatkan($seluruhAnggotaIds)
                ->exists();

            if ($sudahAktif) {
                return 'Salah satu anggota kelompok masih memiliki Proposal Topik aktif pada batch ini.';
            }

            $filePath = $request->hasFile('file_proposal')
                ? $request->file('file_proposal')->store('proposals', 'public')
                : null;

            $proposal = ProposalTa::create([
                'batch_ta_id' => $batchTerkunci->id,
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

            $this->syncAnggotaProposal($proposal, $seluruhAnggotaIds);
            $this->syncKandidatDosen($proposal, array_values(array_map('intval', $validated['kandidat_dosen_ids'])));

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('topik.index')
            ->with('success', 'Proposal Topik mandiri berhasil diajukan ke 3 kandidat dosen pilihan Anda.');
    }

    /**
     * Ronde Extra / Gelombang 4 (FIFO - siapa cepat dia dapat, durasi 1 jam).
     * Wajib dibungkus DB::transaction() + lockForUpdate() agar kuota tidak pernah negatif.
     */
    public function storeRondeExtra(StoreRondeExtraRequest $request, BatchTa $batchTa, PreTaStageService $preTaStageService): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isMahasiswaTa()) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengikuti Ronde Extra.');
        }

        $mahasiswa = $user->mahasiswaProfile;
        $validated = $request->validated();
        $dosenId = (int) $validated['dosen_id'];

        $seluruhAnggotaIds = $this->resolveGroupMemberIds($mahasiswa, $validated['anggota_ids'] ?? []);
        if ($seluruhAnggotaIds instanceof RedirectResponse) {
            return $seluruhAnggotaIds;
        }

        $memberCheck = $this->validateGroupMembers($seluruhAnggotaIds, (int) $batchTa->id);
        if ($memberCheck !== null) {
            return $memberCheck;
        }

        $error = DB::transaction(function () use ($request, $validated, $batchTa, $mahasiswa, $seluruhAnggotaIds, $dosenId, $preTaStageService) {
            $lockedBatch = BatchTa::query()->lockForUpdate()->findOrFail($batchTa->id);

            if (! $lockedBatch->isCompatibleWithProdi($mahasiswa->prodi)) {
                return 'Anda hanya dapat mendaftar pada ruang TA sesuai program studi Anda.';
            }

            if (! $lockedBatch->isRondeExtraOpen()) {
                return 'Ronde Extra (Gel. 4 FIFO) sedang tidak dibuka atau waktu sudah berakhir.';
            }

            MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $enrolledMemberCount = BatchEnrollment::query()
                ->where('batch_ta_id', $lockedBatch->id)
                ->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                ->lockForUpdate()
                ->count();
            if ($enrolledMemberCount !== $seluruhAnggotaIds->count()) {
                return 'Semua anggota kelompok harus terdaftar pada ruang TA yang sama.';
            }

            if (TugasAkhir::melibatkan($seluruhAnggotaIds)->aktif()->exists()) {
                return 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.';
            }

            $quota = BatchDosenQuota::where('batch_ta_id', $lockedBatch->id)
                ->where('dosen_id', $dosenId)
                ->lockForUpdate()
                ->first();

            if (! $quota || $quota->sisa_kuota < 1) {
                return 'Kuota dosen pembimbing yang dipilih sudah habis. Silakan pilih dosen lain yang masih tersedia.';
            }

            $attempt = $preTaStageService->nextProposalAttempt($seluruhAnggotaIds, $lockedBatch->id);

            $filePath = $request->hasFile('file_proposal')
                ? $request->file('file_proposal')->store('proposals', 'public')
                : null;

            $proposal = ProposalTa::create([
                'batch_ta_id' => $lockedBatch->id,
                'topik_ta_id' => null,
                'sumber_topik' => ProposalTa::SUMBER_RONDE_EXTRA,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => $attempt,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DITERIMA,
                'reviewed_by' => $dosenId,
                'catatan_review' => 'Ditetapkan melalui mekanisme FIFO Ronde Extra (Gel. 4).',
                'catatan_dosen' => 'Ditetapkan melalui mekanisme FIFO Ronde Extra (Gel. 4).',
                'tanggal_keputusan' => now(),
            ]);

            $this->syncAnggotaProposal($proposal, $seluruhAnggotaIds);

            ProposalKandidatDosen::create([
                'proposal_ta_id' => $proposal->id,
                'dosen_id' => $dosenId,
                'urutan' => 1,
                'status' => ProposalKandidatDosen::STATUS_DITERIMA,
                'catatan_review' => 'Dipilih melalui Ronde Extra (FIFO).',
                'reviewed_at' => now(),
            ]);

            $quota->decrement('sisa_kuota');

            $this->createOrUpdateTugasAkhir($proposal, $lockedBatch, $dosenId, null, $seluruhAnggotaIds);

            return null;
        });

        if ($error !== null) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('topik.index')
            ->with('success', 'Berhasil memilih dosen pembimbing melalui Ronde Extra (FIFO). Tugas Akhir Anda telah aktif.');
    }

    /**
     * Dosen kandidat pembimbing memberikan keputusan seleksi (Accept / Reject).
     * Mendukung mekanisme 3 ronde (kandidat #1 -> #2 -> #3) dan kuota per Tahun Ajaran.
     */
    public function keputusan(ReviewProposalTaRequest $request, ProposalTa $proposal): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user->dosenProfile;
        $proposal->loadMissing(['topik.dosens', 'kandidatDosen']);
        $topik = $proposal->topik;

        $isCandidate = $user->isDosen() && $dosen && (
            $proposal->kandidatDosen->contains('dosen_id', $dosen->id)
            || ($topik && (
                $dosen->id === $topik->dosen_id
                || $topik->dosens->contains('id', $dosen->id)
            ))
        );

        if (! $isCandidate) {
            abort(403, 'Akses ditolak: Anda bukan calon dosen pembimbing untuk proposal ini.');
        }

        $validated = $request->validated();
        $isAccept = in_array($validated['keputusan'], [ProposalTa::STATUS_DITERIMA, 'lolos'], true);
        $catatan = $validated['catatan_review'] ?? $validated['catatan_dosen'] ?? null;
        $reviewerId = (int) $dosen->id;
        $mahasiswa = $proposal->mahasiswa;

        $result = DB::transaction(function () use ($proposal, $isAccept, $catatan, $reviewerId) {
            $locked = ProposalTa::with(['anggota', 'batchTa', 'topik.dosens', 'kandidatDosen', 'mahasiswa.user'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            if ($locked->isDiterima() || $locked->isDitolak()) {
                return ['error' => 'Keputusan untuk proposal ini sudah dikunci dan tidak dapat diubah lagi.'];
            }

            $lockedBatch = $locked->batch_ta_id
                ? BatchTa::lockForUpdate()->find($locked->batch_ta_id)
                : null;

            $lockedTopik = $locked->topik_ta_id
                ? TopikTa::with('dosens')->lockForUpdate()->find($locked->topik_ta_id)
                : null;

            $kandidatRows = ProposalKandidatDosen::where('proposal_ta_id', $locked->id)
                ->orderBy('urutan')
                ->lockForUpdate()
                ->get();

            $currentCandidate = $kandidatRows->firstWhere('dosen_id', $reviewerId);

            // Verifikasi giliran ronde apabila manajemen ronde diaktifkan pada Ruang TA.
            if ($lockedBatch && $lockedBatch->ronde_aktif !== null) {
                $activeOrder = $lockedBatch->activeCandidateOrder();
                if ($activeOrder === null) {
                    return ['error' => 'Ronde seleksi dosen sedang tidak aktif.'];
                }
                if (! $lockedBatch->isRondeWindowActive()) {
                    return ['error' => 'Waktu ronde seleksi aktif telah berakhir.'];
                }
                if ($kandidatRows->isNotEmpty()) {
                    if (! $currentCandidate || (int) $currentCandidate->urutan !== $activeOrder || ! $currentCandidate->isMenunggu()) {
                        return ['error' => 'Proposal ini bukan giliran Anda pada ronde aktif saat ini.'];
                    }
                } elseif ($activeOrder !== 1) {
                    return ['error' => 'Proposal legacy ini hanya dapat direview pada Ronde 1.'];
                }
            }

            // Pastikan reviewer masih terdaftar sebagai kandidat atau pemilik topik.
            if ($kandidatRows->isNotEmpty() && ! $currentCandidate) {
                return ['error' => 'Dosen ini bukan kandidat pembimbing pada proposal tersebut.'];
            }

            if ($kandidatRows->isEmpty() && $lockedTopik) {
                $legacyIds = $lockedTopik->dosens->pluck('id')->map(fn ($id) => (int) $id);
                if ($legacyIds->isEmpty() && $lockedTopik->dosen_id) {
                    $legacyIds->push((int) $lockedTopik->dosen_id);
                }
                if (! $legacyIds->contains($reviewerId)) {
                    return ['error' => 'Dosen ini bukan lagi calon pembimbing pada topik tersebut.'];
                }
            }

            $memberIds = $locked->anggota->pluck('id')
                ->push($locked->mahasiswa_id)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            MahasiswaProfile::query()
                ->whereIn('id', $memberIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $batchId = $locked->batch_ta_id ?? $lockedTopik?->batch_ta_id;

            if ($isAccept) {
                if ($lockedTopik && $lockedTopik->jumlahLolos() >= (int) $lockedTopik->kuota) {
                    return ['error' => 'Kuota kelompok topik ini sudah penuh.'];
                }

                $reviewer = DosenProfile::lockForUpdate()->find($reviewerId);
                if (! $reviewer) {
                    return ['error' => 'Profil dosen reviewer tidak ditemukan.'];
                }

                // Cek kuota per Tahun Ajaran terlebih dahulu; fallback ke kolom global untuk kompatibilitas data legacy.
                $reviewerBatchQuota = $batchId
                    ? BatchDosenQuota::where('batch_ta_id', $batchId)
                        ->where('dosen_id', $reviewerId)
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($reviewerBatchQuota !== null) {
                    if ($reviewerBatchQuota->sisa_kuota < 1) {
                        return ['error' => 'Kuota bimbingan dosen ini sudah habis.'];
                    }
                } elseif ($reviewer->sisa_kuota_bimbingan !== null && $reviewer->sisa_kuota_bimbingan < 1) {
                    return ['error' => 'Kuota bimbingan dosen ini sudah habis.'];
                }

                if (TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
                    return ['error' => 'Salah satu anggota kelompok telah memiliki Tugas Akhir aktif.'];
                }

                // Pembimbing 2 hanya otomatis terisi jika topik dosen secara eksplisit memiliki 2 dosen pembimbing.
                $pembimbing2Id = null;
                $pembimbing2Quota = null;
                $pembimbing2Profile = null;

                if ($lockedTopik && $lockedTopik->dosens->count() === 2) {
                    $partnerId = $lockedTopik->dosens
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->first(fn ($id) => $id !== $reviewerId);

                    if ($partnerId) {
                        $partnerQuota = $batchId
                            ? BatchDosenQuota::where('batch_ta_id', $batchId)
                                ->where('dosen_id', $partnerId)
                                ->lockForUpdate()
                                ->first()
                            : null;
                        $partnerProfile = DosenProfile::lockForUpdate()->find($partnerId);

                        $partnerHasQuota = $partnerQuota !== null
                            ? $partnerQuota->sisa_kuota > 0
                            : ($partnerProfile && ($partnerProfile->sisa_kuota_bimbingan === null || $partnerProfile->sisa_kuota_bimbingan > 0));

                        if ($partnerHasQuota) {
                            $pembimbing2Id = $partnerId;
                            $pembimbing2Quota = $partnerQuota;
                            $pembimbing2Profile = $partnerProfile;
                        }
                    }
                }

                if ($currentCandidate) {
                    $currentCandidate->update([
                        'status' => ProposalKandidatDosen::STATUS_DITERIMA,
                        'catatan_review' => $catatan,
                        'reviewed_at' => now(),
                    ]);
                }

                $locked->update([
                    'status' => ProposalTa::STATUS_DITERIMA,
                    'reviewed_by' => $reviewerId,
                    'catatan_dosen' => $catatan,
                    'catatan_review' => $catatan,
                    'tanggal_keputusan' => now(),
                ]);

                if ($reviewerBatchQuota !== null) {
                    $reviewerBatchQuota->decrement('sisa_kuota');
                } elseif ($reviewer->sisa_kuota_bimbingan !== null) {
                    $reviewer->decrement('sisa_kuota_bimbingan');
                }

                if ($pembimbing2Id !== null) {
                    if ($pembimbing2Quota !== null) {
                        $pembimbing2Quota->decrement('sisa_kuota');
                    } elseif ($pembimbing2Profile && $pembimbing2Profile->sisa_kuota_bimbingan !== null) {
                        $pembimbing2Profile->decrement('sisa_kuota_bimbingan');
                    }
                }

                $this->createOrUpdateTugasAkhir($locked, $lockedBatch, $reviewerId, $pembimbing2Id, $memberIds);

                return ['outcome' => 'diterima'];
            }

            // Keputusan REJECT:
            if ($currentCandidate) {
                $currentCandidate->update([
                    'status' => ProposalKandidatDosen::STATUS_DITOLAK,
                    'catatan_review' => $catatan,
                    'reviewed_at' => now(),
                ]);

                $hasNextCandidate = $kandidatRows->contains(
                    fn ($row) => $row->id !== $currentCandidate->id
                        && $row->isMenunggu()
                        && (int) $row->urutan > (int) $currentCandidate->urutan
                );

                if ($hasNextCandidate) {
                    $locked->update([
                        'catatan_dosen' => $catatan,
                        'catatan_review' => $catatan,
                    ]);

                    return ['outcome' => 'lanjut_ronde'];
                }
            }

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
            return redirect()->back()->with('error', $result['error']);
        }

        $outcome = $result['outcome'] ?? 'ditolak';
        $proposal->loadMissing('mahasiswa.user', 'anggota.user');
        $recipients = $proposal->anggota->pluck('user')
            ->push($proposal->mahasiswa?->user)
            ->filter()
            ->unique('id');

        if ($outcome === 'diterima') {
            $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
                'Proposal TA disetujui',
                "Proposal TA {$proposal->judul_proposal} telah disetujui oleh dosen pembimbing.",
                route('topik.index')
            )));
            $msg = "Proposal mahasiswa {$mahasiswa->user->name} berhasil DITERIMA. Pembimbing resmi telah ditetapkan.";
        } elseif ($outcome === 'lanjut_ronde') {
            $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
                'Proposal TA diteruskan ke kandidat berikutnya',
                "Proposal TA {$proposal->judul_proposal} ditolak kandidat saat ini dan akan diteruskan ke ronde berikutnya.",
                route('topik.index')
            )));
            $msg = 'Proposal ditolak pada giliran Anda dan akan diteruskan ke kandidat dosen berikutnya.';
        } else {
            $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
                'Proposal TA ditolak',
                "Proposal TA {$proposal->judul_proposal} ditolak oleh seluruh kandidat. Anda dapat mengajukan ulang tanpa penalti.",
                route('topik.index')
            )));
            $msg = "Proposal mahasiswa {$mahasiswa->user->name} dinyatakan DITOLAK.";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * @param  array<int, int|string>  $rawAnggotaIds
     * @return Collection<int, int>|RedirectResponse
     */
    private function resolveGroupMemberIds(MahasiswaProfile $ketua, array $rawAnggotaIds): Collection|RedirectResponse
    {
        $anggotaIds = collect($rawAnggotaIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($anggotaIds->contains($ketua->id)) {
            return back()->withInput()->withErrors([
                'anggota_ids' => 'Ketua kelompok tidak perlu dipilih kembali.',
            ]);
        }

        return $anggotaIds->prepend($ketua->id)->unique()->values();
    }

    /**
     * @param  Collection<int, int>  $seluruhAnggotaIds
     */
    private function validateGroupMembers(Collection $seluruhAnggotaIds, int $batchTaId): ?RedirectResponse
    {
        $anggotaProfiles = MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)->get();

        if ($anggotaProfiles->count() !== $seluruhAnggotaIds->count()) {
            return back()->withInput()->with('error', 'Data anggota kelompok tidak valid.');
        }

        foreach ($anggotaProfiles as $anggota) {
            if (! $anggota->is_ta) {
                return back()->withInput()->with('error', 'Semua anggota kelompok harus mahasiswa TA.');
            }

            if (! $anggota->batchTa()->where('batch_ta.id', $batchTaId)->exists()) {
                return back()->withInput()->with('error', 'Semua anggota kelompok harus terdaftar pada batch yang sama.');
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, int>  $seluruhAnggotaIds
     */
    private function syncAnggotaProposal(ProposalTa $proposal, Collection $seluruhAnggotaIds): void
    {
        $pivotData = [];
        foreach ($seluruhAnggotaIds as $index => $anggotaId) {
            $pivotData[$anggotaId] = [
                'peran' => $index === 0 ? 'ketua' : 'anggota',
            ];
        }
        $proposal->anggota()->sync($pivotData);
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
     * Membuat atau memperbarui record TugasAkhir beserta kode_ta & tautan carry-over.
     *
     * @param  Collection<int, int>  $memberIds
     */
    private function createOrUpdateTugasAkhir(
        ProposalTa $proposal,
        ?BatchTa $batchTa,
        int $pembimbing1Id,
        ?int $pembimbing2Id,
        Collection $memberIds
    ): TugasAkhir {
        $lockedMahasiswa = $proposal->mahasiswa;
        $tahunAjaran = $batchTa?->tahun_ajaran ?? '2025/2026';
        $attempt = (int) ($proposal->attempt ?? 1);

        // Deteksi riwayat TA mengulang / gagal sebelumnya untuk carry-over lintas tahun ajaran.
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
            $updateData = $taData;
            if (! $ta->kode_ta) {
                $updateData['kode_ta'] = TugasAkhir::generateKodeTa($tahunAjaran, $lockedMahasiswa->prodi);
            }
            if (! $ta->previous_tugas_akhir_id && $previousTa && $previousTa->id !== $ta->id) {
                $updateData['previous_tugas_akhir_id'] = $previousTa->id;
            }
            $ta->update($updateData);
        } else {
            $ta = TugasAkhir::create(array_merge($taData, [
                'kode_ta' => TugasAkhir::generateKodeTa($tahunAjaran, $lockedMahasiswa->prodi),
                'previous_tugas_akhir_id' => $previousTa?->id,
                'mahasiswa_id' => $proposal->mahasiswa_id,
                'prodi' => $lockedMahasiswa->prodi,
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

        if ($proposal->batch_ta_id !== null) {
            ProposalTa::where('id', '!=', $proposal->id)
                ->where('batch_ta_id', $proposal->batch_ta_id)
                ->where('attempt', $attempt)
                ->whereIn('status', [ProposalTa::STATUS_DIAJUKAN, ProposalTa::STATUS_TAHAP1_DIREVIEW])
                ->melibatkan($memberIds)
                ->update([
                    'status' => ProposalTa::STATUS_DITOLAK,
                    'catatan_dosen' => 'Mahasiswa telah diterima pada topik lain.',
                    'catatan_review' => 'Mahasiswa telah diterima pada topik lain.',
                    'reviewed_by' => $pembimbing1Id,
                    'tanggal_keputusan' => now(),
                ]);
        }

        return $ta;
    }
}
