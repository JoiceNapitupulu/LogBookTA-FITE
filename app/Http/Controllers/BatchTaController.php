<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchTaRequest;
use App\Http\Requests\UpdateBatchTaRequest;
use App\Models\BatchTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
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
        $search = trim((string) $request->query('search', ''));

        $query = BatchTa::with('creator')
            ->withCount(['tugasAkhirPeriode', 'topikTa', 'enrollments'])
            ->terbaru();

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
                    ->orWhere('enroll_key', 'like', "%{$search}%");
            });
        }

        $batches = $query->paginate(12)->withQueryString();

        $batches->getCollection()->each(function (BatchTa $batch): void {
            $batch->tugas_akhir_periode_count = TugasAkhir::aktif()->forBatch($batch)->count();
        });

        $statusCounts = [
            'semua' => BatchTa::count(),
            BatchTa::STATUS_BUKA => BatchTa::buka()->count(),
            BatchTa::STATUS_TUTUP => BatchTa::where(function ($q) {
                $q->whereNull('enroll_key')
                    ->orWhere('status', BatchTa::STATUS_TUTUP);
            })->count(),
        ];

        return view('batch-ta.index', compact('batches', 'selectedStatus', 'search', 'statusCounts'));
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

        $enrolledCount = $batchTa->enrollments()->count();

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

        return view('batch-ta.show', compact('batchTa', 'tugasAkhirList', 'topikList', 'enrolledCount'));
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
