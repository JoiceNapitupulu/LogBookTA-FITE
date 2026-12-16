<?php

namespace App\Http\Controllers;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Http\Requests\ReviewProposalTaRequest;
use App\Http\Requests\StoreProposalTaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\PreTaStageService;

class ProposalTaController extends Controller
{
    /**
     * Mahasiswa TA mengajukan Proposal Topik untuk batch yang diikuti.
     */
    public function store(StoreProposalTaRequest $request, TopikTa $topik, PreTaStageService $preTaStageService): RedirectResponse
    {
        $user = Auth::user();

        // 1. Validasi hak akses mahasiswa TA.
        if (
            ! $user->isMahasiswa()
            || ! ($user->mahasiswaProfile?->is_ta ?? false)
        ) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengajukan Proposal Topik.');
        }

        $mahasiswa = $user->mahasiswaProfile;

        // 2. Pastikan topik dipublikasikan, memiliki batch, dan batch masih dibuka.
        if (! $topik->isDipublikasikan() || ! $topik->batch_ta_id) {
            return back()->with('error', 'Topik belum tersedia untuk pengajuan.');
        }

        if (! $topik->batchTa?->isBuka()) {
            return back()->with('error', 'Batch ini sudah ditutup, pengajuan tidak dapat dilakukan.');
        }

        // 3. Mahasiswa harus terdaftar pada batch topik.
        if (! $mahasiswa->batchTa()
            ->where('batch_ta.id', $topik->batch_ta_id)
            ->exists()) {
            return back()->with('error', 'Anda belum terdaftar pada batch topik ini.');
        }

        // 4. Mahasiswa yang sudah mempunyai TA AKTIF (ketua/anggota) tidak dapat mengajukan lagi.
        //    TA 'gagal_batch_1' tidak memblokir: itu jalur Batch 2.
        if (TugasAkhir::melibatkan($mahasiswa->id)->aktif()->exists()) {
            return back()->with('error', 'Anda sudah memiliki Tugas Akhir resmi.');
        }

        // 6. Validasi formulir dan anggota kelompok.
        $validated = $request->validated();

        $anggotaIds = collect($validated['anggota_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Ketua tidak perlu dipilih kembali sebagai anggota tambahan.
        if ($anggotaIds->contains($mahasiswa->id)) {
            return back()->withInput()
                ->withErrors([
                    'anggota_ids' => 'Ketua kelompok tidak perlu dipilih kembali.',
                ]);
        }

        // Ketua + anggota tambahan.
        $seluruhAnggotaIds = $anggotaIds
            ->prepend($mahasiswa->id)
            ->unique()
            ->values();

        // 7. Pastikan semua anggota merupakan mahasiswa TA yang valid di batch yang sama.
        $anggotaProfiles = MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)->get();

        if ($anggotaProfiles->count() !== $seluruhAnggotaIds->count()) {
            return back()->withInput()
                ->with('error', 'Data anggota kelompok tidak valid.');
        }

        foreach ($anggotaProfiles as $anggota) {
            if (! $anggota->is_ta) {
                return back()->withInput()
                    ->with('error', 'Semua anggota kelompok harus mahasiswa TA.');
            }

            if (! $anggota->batchTa()
                ->where('batch_ta.id', $topik->batch_ta_id)
                ->exists()) {
                return back()->withInput()
                    ->with('error', 'Semua anggota kelompok harus terdaftar pada batch yang sama.');
            }
        }

        // 8. Cek kritis + simpan dalam satu transaksi (lock mencegah race condition).
        $error = DB::transaction(function () use ($request, $validated, $topik, $mahasiswa, $seluruhAnggotaIds, $preTaStageService) {
            // Kunci baris anggota agar submit bersamaan terserialisasi.
            MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $topikTerkunci = TopikTa::with('batchTa')->lockForUpdate()->find($topik->id);
            if (! $topikTerkunci || ! $topikTerkunci->isDipublikasikan()) {
                return 'Topik belum tersedia untuk pengajuan.';
            }

            $batchTerkunci = BatchTa::query()->lockForUpdate()->find($topikTerkunci->batch_ta_id);
            if (! $batchTerkunci?->isBuka()) {
                return 'Ruang TA sudah ditutup, pengajuan tidak dapat dilakukan.';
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

            // Sudah punya TA aktif (termasuk anggota 2 & 3 yang hanya ada di pivot).
            // TA 'gagal_batch_1' tidak memblokir: itu justru jalur Batch 2.
            if (TugasAkhir::melibatkan($seluruhAnggotaIds)->aktif()->exists()) {
                return 'Anda atau salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.';
            }

            // Attempt = 1, atau 2 jika ada anggota yang TA-nya ditolak formal pada batch ini.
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

            // Hanya proposal AKTIF pada attempt yang sama yang memblokir
            // (ditolak/tidak_lolos boleh ajukan lagi; proposal attempt 1 tidak ikut memblokir).
            $sudahAktif = ProposalTa::where('batch_ta_id', $topik->batch_ta_id)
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
                'batch_ta_id' => $topik->batch_ta_id,
                'topik_ta_id' => $topik->id,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => $attempt,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]);

            $pivotData = [];
            foreach ($seluruhAnggotaIds as $index => $anggotaId) {
                $pivotData[$anggotaId] = [
                    'peran' => $index === 0 ? 'ketua' : 'anggota',
                ];
            }
            $proposal->anggota()->sync($pivotData);

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('topik.index')
            ->with('success', 'Proposal Topik berhasil diajukan. Pengajuan menunggu proses selanjutnya.');
    }

    /**
     * Dosen pemilik/calon pembimbing topik memberikan keputusan seleksi (Accept / Reject).
     */
    public function keputusan(ReviewProposalTaRequest $request, ProposalTa $proposal): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user->dosenProfile;
        $topik = $proposal->topik;

        // 1. Otorisasi: Hanya dosen calon pembimbing yang terkait dengan topik ini.
        $isOwner = $user->isDosen() && $dosen && (
            $dosen->id === $topik->dosen_id
            || $topik->dosens()->where('dosen_profiles.id', $dosen->id)->exists()
        );

        if (! $isOwner) {
            abort(403, 'Akses ditolak: Hanya dosen calon pembimbing pada topik ini yang dapat menerima atau menolak proposal.');
        }

        // Mendukung nilai status baru (diterima/ditolak) dan legacy (lolos/tidak_lolos).
        $validated = $request->validated();

        $isAccept = in_array($validated['keputusan'], [ProposalTa::STATUS_DITERIMA, 'lolos'], true);
        $status = $isAccept ? ProposalTa::STATUS_DITERIMA : ProposalTa::STATUS_DITOLAK;
        $catatan = $validated['catatan_review'] ?? $validated['catatan_dosen'] ?? null;
        $reviewerId = $dosen?->id ?? $topik->dosen_id;

        $mahasiswa = $proposal->mahasiswa;

        $error = DB::transaction(function () use ($proposal, $status, $isAccept, $catatan, $reviewerId) {
            // Kunci baris proposal agar keputusan pertama terserialisasi (single-decision lock).
            $locked = ProposalTa::with(['anggota', 'batchTa', 'topik.dosens', 'mahasiswa.user'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            if ($locked->isDiterima() || $locked->isDitolak()) {
                return 'Keputusan untuk proposal ini sudah dikunci dan tidak dapat diubah lagi.';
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

            $lockedTopik = TopikTa::with('dosens')
                ->lockForUpdate()
                ->findOrFail($locked->topik_ta_id);
            $candidateIds = $lockedTopik->dosens->pluck('id')->map(fn ($id) => (int) $id);
            if ($candidateIds->isEmpty() && $lockedTopik->dosen_id) {
                $candidateIds->push((int) $lockedTopik->dosen_id);
            }
            if (! $candidateIds->contains((int) $reviewerId)) {
                return 'Dosen ini bukan lagi calon pembimbing pada topik tersebut.';
            }

            $dosenProfiles = DosenProfile::query()
                ->whereIn('id', $candidateIds->push((int) $reviewerId)->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $reviewer = $dosenProfiles->get((int) $reviewerId);
            if (! $reviewer) {
                return 'Profil dosen reviewer tidak ditemukan.';
            }

            if ($isAccept) {
                if ($lockedTopik->jumlahLolos() >= (int) $lockedTopik->kuota) {
                    return 'Kuota kelompok topik ini sudah penuh.';
                }

                if ($reviewer->sisa_kuota_bimbingan !== null && $reviewer->sisa_kuota_bimbingan < 1) {
                    return 'Kuota bimbingan dosen ini sudah habis.';
                }

                if (TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
                    return 'Salah satu anggota kelompok telah memiliki Tugas Akhir aktif.';
                }
            }

            $pembimbing2 = $isAccept
                ? $candidateIds
                    ->reject(fn ($id) => (int) $id === (int) $reviewerId)
                    ->map(fn ($id) => $dosenProfiles->get((int) $id))
                    ->first(fn ($candidate) => $candidate && (
                        $candidate->sisa_kuota_bimbingan === null
                        || $candidate->sisa_kuota_bimbingan > 0
                    ))
                : null;

            $locked->update([
                'status' => $status,
                'reviewed_by' => $reviewerId,
                'catatan_dosen' => $catatan,
                'catatan_review' => $catatan,
                'tanggal_keputusan' => now(),
            ]);

            // Jika diterima: kaitkan ke tugas_akhir & seluruh anggota kelompok secara atomik.
            if ($isAccept) {
                $lockedMahasiswa = $locked->mahasiswa;
                $pembimbing2Id = $pembimbing2?->id;

                $taData = [
                    'dosen_pembimbing_1_id' => $reviewerId,
                    'dosen_pembimbing_2_id' => $pembimbing2Id,
                    'batch_ta_id' => $locked->batch_ta_id,
                    'proposal_ta_id' => $locked->id,
                    'attempt' => $locked->attempt ?? 1,
                    'fase' => 'pre_ta',
                    'judul' => $locked->judul_proposal,
                ];

                // Dicari per attempt: Batch 2 (attempt 2) selalu membuat TA BARU,
                // sehingga TA attempt 1 (gagal_batch_1) tidak pernah ditimpa.
                $ta = TugasAkhir::where('mahasiswa_id', $locked->mahasiswa_id)
                    ->where('attempt', $taData['attempt'])
                    ->first();

                if ($ta) {
                    $ta->update($taData);
                } else {
                    $ta = TugasAkhir::create(array_merge($taData, [
                        'mahasiswa_id' => $locked->mahasiswa_id,
                        'prodi' => $lockedMahasiswa->prodi,
                        'tahun_ajaran' => $locked->batchTa?->tahun_ajaran ?? '2025/2026',
                        'status' => 'proposal',
                    ]));
                }

                // Sinkronkan ketua & anggota kelompok ke anggota_tugas_akhir.
                $anggotaIds = $locked->anggota->pluck('id')
                    ->push($locked->mahasiswa_id)
                    ->unique()
                    ->values();

                foreach ($anggotaIds as $anggotaId) {
                    AnggotaTugasAkhir::firstOrCreate([
                        'tugas_akhir_id' => $ta->id,
                        'mahasiswa_id' => $anggotaId,
                    ]);
                }

                if ($reviewer->sisa_kuota_bimbingan !== null) {
                    $reviewer->decrement('sisa_kuota_bimbingan');
                }
                if ($pembimbing2?->sisa_kuota_bimbingan !== null) {
                    $pembimbing2->decrement('sisa_kuota_bimbingan');
                }

                // Batalkan proposal aktif lain milik anggota kelompok pada batch dan attempt yang sama.
                $batchId = $locked->batch_ta_id ?? $lockedTopik->batch_ta_id;
                if ($batchId !== null) {
                    ProposalTa::where('id', '!=', $locked->id)
                        ->where('batch_ta_id', $batchId)
                        ->where('attempt', $locked->attempt ?? 1)
                        ->whereIn('status', [ProposalTa::STATUS_DIAJUKAN, ProposalTa::STATUS_TAHAP1_DIREVIEW])
                        ->melibatkan($anggotaIds)
                        ->update([
                        'status' => ProposalTa::STATUS_DITOLAK,
                        'catatan_dosen' => 'Mahasiswa telah diterima pada topik lain.',
                        'catatan_review' => 'Mahasiswa telah diterima pada topik lain.',
                        'reviewed_by' => $reviewerId,
                        'tanggal_keputusan' => now(),
                    ]);
                }
            }

            return null;
        });

        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        $proposal->loadMissing('mahasiswa.user', 'anggota.user');
        $recipients = $proposal->anggota->pluck('user')
            ->push($proposal->mahasiswa?->user)
            ->filter()
            ->unique('id');
        $statusLabel = $isAccept ? 'disetujui' : 'ditolak';
        $recipients->each(fn ($recipient) => $recipient->notify(new \App\Notifications\AcademicStatusNotification(
            'Proposal TA '.$statusLabel,
            "Proposal TA {$proposal->judul_proposal} telah {$statusLabel} oleh dosen pemilik topik.",
            route('topik.index')
        )));

        $statusMsg = $isAccept
            ? "Proposal mahasiswa {$mahasiswa->user->name} berhasil DITERIMA. Pembimbing resmi telah ditetapkan."
            : "Proposal mahasiswa {$mahasiswa->user->name} dinyatakan DITOLAK.";

        return redirect()->back()->with('success', $statusMsg);
    }
}
