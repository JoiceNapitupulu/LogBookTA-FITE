<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchTaRequest;
use App\Http\Requests\UpdateBatchMinNotulaRequest;
use App\Http\Requests\UpdateBatchQuotaRequest;
use App\Http\Requests\UpdateBatchRondeRequest;
use App\Http\Requests\UpdateBatchTaRequest;
use App\Models\BatchDosenQuota;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BatchTaController extends Controller
{
    /**
     * Menampilkan daftar card eCourse Tugas Akhir (TA) dengan filter & pencarian.
     */
    public function index(Request $request): View
    {
        $selectedStatus = $request->query('status');
        $rawProdi = trim((string) $request->query('prodi', ''));
        $selectedProdi = in_array($rawProdi, BatchTa::PRODI_LIST, true) ? $rawProdi : '';
        $search = trim((string) $request->query('search', ''));

        $query = BatchTa::with('creator')
            ->withCount(['tugasAkhirPeriode', 'topikTa', 'enrollments'])
            ->terbaru();

        if ($selectedProdi !== '') {
            $query->forProdi($selectedProdi);
        }

        if ($selectedStatus === BatchTa::STATUS_BUKA) {
            $query->buka();
        } elseif ($selectedStatus === BatchTa::STATUS_TUTUP) {
            $query->where(function ($q) {
                $q->whereNull('enroll_key')
                    ->orWhere('status', BatchTa::STATUS_TUTUP);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('tahun_ajaran', 'like', "%{$search}%")
                    ->orWhere('prodi', 'like', "%{$search}%")
                    ->orWhere('enroll_key', 'like', "%{$search}%");
            });
        }

        $batches = $query->paginate(12)->withQueryString();

        $batches->getCollection()->each(function (BatchTa $batch): void {
            $batch->tugas_akhir_periode_count = TugasAkhir::aktif()->forBatch($batch)->count();
        });

        $prodiCounts = ['semua' => BatchTa::count()];
        foreach (BatchTa::PRODI_LIST as $prodiOption) {
            $prodiCounts[$prodiOption] = BatchTa::forProdi($prodiOption)->count();
        }

        $statusBaseQuery = BatchTa::query();
        if ($selectedProdi !== '') {
            $statusBaseQuery->forProdi($selectedProdi);
        }

        $statusCounts = [
            'semua' => (clone $statusBaseQuery)->count(),
            BatchTa::STATUS_BUKA => (clone $statusBaseQuery)->buka()->count(),
            BatchTa::STATUS_TUTUP => (clone $statusBaseQuery)->where(function ($q) {
                $q->whereNull('enroll_key')
                    ->orWhere('status', BatchTa::STATUS_TUTUP);
            })->count(),
        ];

        return view('batch-ta.index', compact(
            'batches',
            'selectedStatus',
            'selectedProdi',
            'prodiCounts',
            'search',
            'statusCounts'
        ));
    }

    /**
     * Form pembuatan ruang eCourse Tugas Akhir baru.
     */
    public function create(): View
    {
        $defaultTahunAjaran = '2026/2027';
        $suggestedKey = BatchTa::generateEnrollKey($defaultTahunAjaran);

        return view('batch-ta.create', compact('defaultTahunAjaran', 'suggestedKey'));
    }

    /**
     * Menyimpan ruang Tugas Akhir baru ke database.
     * Jika enrollment key terisi -> status otomatis dibuka; jika kosong -> ditutup.
     */
    public function store(StoreBatchTaRequest $request): RedirectResponse
    {
        $batchTa = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['created_by'] = Auth::id();
            $data['prodi'] = Auth::user()?->dosenProfile?->prodi ?? 'S1 Sistem Informasi';

            return BatchTa::create($data);
        });

        $statusMsg = $batchTa->isBuka()
            ? "Ruang {$batchTa->nama} berhasil dibuat dan dibuka dengan enrollment key {$batchTa->enroll_key}."
            : "Ruang {$batchTa->nama} berhasil dibuat sebagai arsip (belum dibuka untuk enroll).";

        return redirect()
            ->route('koordinator.batch-ta.index')
            ->with('success', $statusMsg);
    }

    /**
     * Menampilkan isi ruang Tugas Akhir bergaya halaman dalam eCourse.
     */
    public function show(BatchTa $batchTa): View
    {
        $batchTa->loadMissing('creator');

        $tugasAkhirList = TugasAkhir::aktif()
            ->forBatch($batchTa)
            ->with([
                'mahasiswa.user',
                'anggota.user',
                'pembimbing1.user',
                'pembimbing2.user',
                'logbooks',
                'ujianTa',
            ])
            ->orderBy('prodi')
            ->orderBy('id')
            ->get();

        $enrollments = $batchTa->enrollments()
            ->with('mahasiswa.user')
            ->orderBy('enrolled_at')
            ->get();

        $enrolledCount = $enrollments->count();

        $activeTaByMhs = [];
        foreach ($tugasAkhirList as $ta) {
            if ($ta->mahasiswa_id) {
                $activeTaByMhs[$ta->mahasiswa_id] = $ta;
            }
            if ($ta->anggota && $ta->anggota->isNotEmpty()) {
                foreach ($ta->anggota as $member) {
                    $activeTaByMhs[$member->id] = $ta;
                }
            }
        }

        $proposalsInBatch = ProposalTa::with(['topik', 'anggota:id'])
            ->where(function ($q) use ($batchTa) {
                $q->where('batch_ta_id', $batchTa->id)
                    ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
            })
            ->latest()
            ->get();

        $pendingProposalByMhs = [];
        $rejectedProposalByMhs = [];

        foreach ($proposalsInBatch as $proposal) {
            $memberIds = collect([$proposal->mahasiswa_id])
                ->merge($proposal->anggota->pluck('id'))
                ->filter()
                ->unique();

            if (in_array($proposal->status, [ProposalTa::STATUS_DIAJUKAN, ProposalTa::STATUS_TAHAP1_DIREVIEW], true)) {
                foreach ($memberIds as $mhsId) {
                    $pendingProposalByMhs[$mhsId] ??= $proposal;
                }
            } elseif (in_array($proposal->status, [ProposalTa::STATUS_DITOLAK, 'tidak_lolos'], true)) {
                foreach ($memberIds as $mhsId) {
                    $rejectedProposalByMhs[$mhsId] ??= $proposal;
                }
            }
        }

        $enrolledSummary = [
            'belum_ajukan' => 0,
            'menunggu_review' => 0,
            'proposal_ditolak' => 0,
            'sudah_ta' => 0,
        ];

        $enrolledStudents = $enrollments
            ->filter(fn ($enrollment) => $enrollment->mahasiswa !== null)
            ->sortBy(fn ($enrollment) => (string) $enrollment->mahasiswa->nim)
            ->values()
            ->map(function ($enrollment) use ($activeTaByMhs, $pendingProposalByMhs, $rejectedProposalByMhs, &$enrolledSummary) {
                $mhs = $enrollment->mahasiswa;
                $mhsId = $mhs->id;

                if (isset($activeTaByMhs[$mhsId])) {
                    $ta = $activeTaByMhs[$mhsId];
                    $statusKey = 'sudah_ta';
                    $statusLabel = 'Sudah Memiliki Kelompok TA';
                    $statusBadgeClass = 'bg-success-subtle text-success border border-success-subtle';
                    $statusIcon = 'bi-check-circle-fill';
                    $keterangan = $ta->judul;
                } elseif (isset($pendingProposalByMhs[$mhsId])) {
                    $proposal = $pendingProposalByMhs[$mhsId];
                    $statusKey = 'menunggu_review';
                    $statusLabel = 'Menunggu Review Dosen';
                    $statusBadgeClass = 'bg-info-subtle text-info-emphasis border border-info-subtle';
                    $statusIcon = 'bi-hourglass-split';
                    $keterangan = $proposal->topik?->judul_topik ?? $proposal->judul_proposal;
                } elseif (isset($rejectedProposalByMhs[$mhsId])) {
                    $proposal = $rejectedProposalByMhs[$mhsId];
                    $statusKey = 'proposal_ditolak';
                    $statusLabel = 'Proposal Ditolak (Perlu Pilih Ulang)';
                    $statusBadgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                    $statusIcon = 'bi-x-circle';
                    $keterangan = $proposal->topik?->judul_topik ?? $proposal->judul_proposal;
                } else {
                    $statusKey = 'belum_ajukan';
                    $statusLabel = 'Belum Mengajukan Proposal Topik';
                    $statusBadgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                    $statusIcon = 'bi-exclamation-triangle';
                    $keterangan = 'Belum memilih topik';
                }

                $enrolledSummary[$statusKey]++;

                return (object) [
                    'mahasiswa' => $mhs,
                    'enrolled_at' => $enrollment->enrolled_at,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_badge_class' => $statusBadgeClass,
                    'status_icon' => $statusIcon,
                    'keterangan' => $keterangan,
                ];
            });

        $topikList = collect();
        if (Schema::hasColumn('topik_ta', 'batch_ta_id')) {
            $topikList = TopikTa::with(['dosen.user', 'dosens.user'])
                ->withCount('proposals')
                ->withCount([
                    'proposals as lolos_count' => function ($q) {
                        $q->whereIn('status', ['diterima', 'lolos']);
                    },
                ])
                ->where('batch_ta_id', $batchTa->id)
                ->latest()
                ->get();
        } elseif ($batchTa->tahun_ajaran === '2025/2026') {
            $topikList = TopikTa::with(['dosen.user', 'dosens.user'])
                ->withCount('proposals')
                ->withCount([
                    'proposals as lolos_count' => function ($q) {
                        $q->whereIn('status', ['diterima', 'lolos']);
                    },
                ])
                ->latest()
                ->get();
        }

        $pendingUjianCount = UjianTa::menungguVerifikasi()
            ->whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa))
            ->count();

        $dosenList = DosenProfile::with('user')
            ->orderBy('kode_dosen')
            ->get();

        $dosenQuotas = Schema::hasTable('batch_dosen_quotas')
            ? $batchTa->dosenQuotas()->get()->keyBy('dosen_id')
            : collect();

        return view('batch-ta.show', compact(
            'batchTa',
            'tugasAkhirList',
            'topikList',
            'enrolledCount',
            'enrolledStudents',
            'enrolledSummary',
            'pendingUjianCount',
            'dosenList',
            'dosenQuotas'
        ));
    }

    /**
     * Form pengubahan ruang Tugas Akhir.
     */
    public function edit(BatchTa $batchTa): View
    {
        $this->authorizeManager($batchTa);
        $hasTugasAkhir = $batchTa->tugasAkhirPeriode()->exists();

        return view('batch-ta.edit', compact('batchTa', 'hasTugasAkhir'));
    }

    /**
     * Memperbarui metadata dan enrollment key ruang Tugas Akhir.
     */
    public function update(UpdateBatchTaRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $updated = DB::transaction(function () use ($request, $batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();
            $locked->update($request->validated());

            return $locked;
        });

        return redirect()
            ->route('koordinator.batch-ta.show', $updated)
            ->with('success', "Perubahan pada ruang {$updated->nama} berhasil disimpan.");
    }

    /**
     * Buka (buat key jika kosong) atau tutup pendaftaran (hapus enrollment key).
     */
    public function updateStatus(Request $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        $target = $request->input('action') ?? $request->input('status');

        $updated = DB::transaction(function () use ($target, $batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();

            if (in_array($target, ['close', BatchTa::STATUS_TUTUP], true)) {
                $locked->update(['enroll_key' => null]);
            } elseif (in_array($target, ['open', BatchTa::STATUS_BUKA], true)) {
                $key = $locked->enroll_key ?: BatchTa::generateEnrollKey($locked->tahun_ajaran);
                $locked->update(['enroll_key' => $key]);
            }

            return $locked;
        });

        $message = $updated->isBuka()
            ? "Pendaftaran {$updated->nama} dibuka dengan enrollment key {$updated->enroll_key}."
            : "Pendaftaran {$updated->nama} ditutup (enrollment key dinonaktifkan).";

        return redirect()
            ->back()
            ->with('success', $message);
    }

    /**
     * Memperbarui kuota bimbingan dosen khusus untuk ruang / tahun ajaran ini.
     */
    public function updateQuotas(UpdateBatchQuotaRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        $quotas = $request->validated()['quotas'];

        DB::transaction(function () use ($batchTa, $quotas) {
            foreach ($quotas as $dosenId => $kuotaMaksRaw) {
                if ($kuotaMaksRaw === null || $kuotaMaksRaw === '') {
                    continue;
                }

                $dosenId = (int) $dosenId;
                $kuotaMaks = max(0, (int) $kuotaMaksRaw);

                $existing = BatchDosenQuota::where('batch_ta_id', $batchTa->id)
                    ->where('dosen_id', $dosenId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $terpakai = max(0, $existing->kuota_maks - $existing->sisa_kuota);
                    $existing->update([
                        'kuota_maks' => $kuotaMaks,
                        'sisa_kuota' => max(0, $kuotaMaks - $terpakai),
                    ]);
                } else {
                    $terpakai = TugasAkhir::aktif()
                        ->forBatch($batchTa)
                        ->where(function ($q) use ($dosenId) {
                            $q->where('dosen_pembimbing_1_id', $dosenId)
                                ->orWhere('dosen_pembimbing_2_id', $dosenId);
                        })
                        ->count();

                    BatchDosenQuota::create([
                        'batch_ta_id' => $batchTa->id,
                        'dosen_id' => $dosenId,
                        'kuota_maks' => $kuotaMaks,
                        'sisa_kuota' => max(0, $kuotaMaks - $terpakai),
                    ]);
                }
            }
        });

        return back()->with('success', "Kuota bimbingan dosen untuk ruang {$batchTa->nama} berhasil diperbarui.");
    }

    /**
     * Mengatur ronde seleksi aktif (Ronde 1-3 @ 1 hari, Ronde Extra FIFO @ 1 jam, atau Ditutup).
     */
    public function updateRonde(UpdateBatchRondeRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        $validated = $request->validated();
        $targetRonde = (string) $validated['ronde_aktif'];

        $updated = DB::transaction(function () use ($batchTa, $validated, $targetRonde) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();

            if ($targetRonde === BatchTa::RONDE_DITUTUP) {
                $locked->update([
                    'ronde_aktif' => BatchTa::RONDE_DITUTUP,
                    'ronde_mulai_at' => null,
                    'ronde_selesai_at' => null,
                ]);

                return $locked;
            }

            $defaultHours = $targetRonde === BatchTa::RONDE_EXTRA ? 1 : 24;
            $durationHours = isset($validated['durasi_jam']) ? (int) $validated['durasi_jam'] : $defaultHours;

            $mulai = ! empty($validated['ronde_mulai_at'])
                ? \Illuminate\Support\Carbon::parse($validated['ronde_mulai_at'])
                : now();
            $selesai = ! empty($validated['ronde_selesai_at'])
                ? \Illuminate\Support\Carbon::parse($validated['ronde_selesai_at'])
                : $mulai->copy()->addHours($durationHours);

            $locked->update([
                'ronde_aktif' => $targetRonde,
                'ronde_mulai_at' => $mulai,
                'ronde_selesai_at' => $selesai,
            ]);

            return $locked;
        });

        return back()->with('success', "Status ronde seleksi diperbarui menjadi: {$updated->rondeLabel()}.");
    }

    /**
     * Memperbarui ketentuan minimal notula bimbingan disetujui per tahap seminar.
     */
    public function updateMinNotula(UpdateBatchMinNotulaRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        $batchTa->update($request->validated());

        return back()->with('success', "Syarat minimal notula per tahap seminar untuk ruang {$batchTa->nama} berhasil diperbarui.");
    }

    /**
     * Generate ulang enrollment key baru secara aman dan otomatis membuka ruang TA.
     */
    public function regenerateKey(BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $updated = DB::transaction(function () use ($batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();

            do {
                $newKey = BatchTa::generateEnrollKey($locked->tahun_ajaran);
            } while ($newKey === $locked->enroll_key);

            $locked->update(['enroll_key' => $newKey]);

            return $locked;
        });

        return redirect()
            ->back()
            ->with('success', "Enrollment key baru berhasil dibuat: {$updated->enroll_key}.");
    }

    /**
     * Menghapus ruang TA yang masih kosong (belum memiliki data Tugas Akhir mahasiswa).
     */
    public function destroy(BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $deleted = DB::transaction(function () use ($batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();

            if ($locked->tugasAkhirPeriode()->exists()) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->back()
                ->with('error', 'Ruang TA yang sudah memiliki data Tugas Akhir mahasiswa tidak dapat dihapus.');
        }

        return redirect()
            ->route('koordinator.batch-ta.index')
            ->with('success', "Ruang {$batchTa->nama} berhasil dihapus.");
    }

    /**
     * Memastikan hanya Koordinator pengelola ruang TA yang dapat melakukan perubahan.
     */
    private function authorizeManager(BatchTa $batchTa): void
    {
        $batchTa->loadMissing('creator');
        abort_unless($batchTa->isManagedBy(Auth::user()), 403, $batchTa->readOnlyMessage());
    }
}
