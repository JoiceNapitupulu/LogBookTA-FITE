<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchTaRequest;
use App\Http\Requests\UpdateBatchTaRequest;
use App\Models\BatchTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BatchTaController extends Controller
{
    /**
     * Menampilkan daftar seluruh Batch TA dengan filter status & pencarian.
     */
    public function index(Request $request): View
    {
        $selectedStatus = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $query = BatchTa::with('creator')->terbaru();

        if ($selectedStatus && in_array($selectedStatus, BatchTa::STATUS_LIST, true)) {
            $query->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('tahun_ajaran', 'like', "%{$search}%")
                    ->orWhere('enroll_key', 'like', "%{$search}%");
            });
        }

        $batches = $query->paginate(12)->withQueryString();

        $statusCounts = [
            'semua' => BatchTa::count(),
            BatchTa::STATUS_BUKA => BatchTa::where('status', BatchTa::STATUS_BUKA)->count(),
            BatchTa::STATUS_DRAFT => BatchTa::where('status', BatchTa::STATUS_DRAFT)->count(),
            BatchTa::STATUS_TUTUP => BatchTa::where('status', BatchTa::STATUS_TUTUP)->count(),
        ];

        return view('batch-ta.index', compact('batches', 'selectedStatus', 'search', 'statusCounts'));
    }

    /**
     * Form pembuatan Batch TA baru.
     */
    public function create(): View
    {
        $defaultTahunAjaran = '2026/2027';

        return view('batch-ta.create', compact('defaultTahunAjaran'));
    }

    /**
     * Menyimpan Batch TA baru ke database.
     */
    public function store(StoreBatchTaRequest $request): RedirectResponse
    {
        $batchTa = DB::transaction(function () use ($request) {
            $data = $request->validated();

            if (empty($data['enroll_key'])) {
                $data['enroll_key'] = BatchTa::generateEnrollKey($data['tahun_ajaran']);
            }

            $data['created_by'] = Auth::id();

            return BatchTa::create($data);
        });

        return redirect()
            ->route('koordinator.batch-ta.show', $batchTa)
            ->with('success', "Batch {$batchTa->nama} berhasil dibuat dengan enroll key {$batchTa->enroll_key}.");
    }

    /**
     * Menampilkan halaman detail Batch TA bergaya course eCourse.
     */
    public function show(BatchTa $batchTa): View
    {
        $batchTa->loadMissing('creator');

        return view('batch-ta.show', compact('batchTa'));
    }

    /**
     * Form pengubahan metadata Batch TA.
     */
    public function edit(BatchTa $batchTa): View
    {
        return view('batch-ta.edit', compact('batchTa'));
    }

    /**
     * Memperbarui metadata Batch TA.
     */
    public function update(UpdateBatchTaRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $updated = DB::transaction(function () use ($request, $batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();
            $locked->update($request->validated());

            return $locked;
        });

        return redirect()
            ->route('koordinator.batch-ta.show', $updated)
            ->with('success', "Perubahan pada Batch {$updated->nama} berhasil disimpan.");
    }

    /**
     * Quick-action mengubah status Batch TA (draft / buka / tutup).
     */
    public function updateStatus(Request $request, BatchTa $batchTa): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(BatchTa::STATUS_LIST)],
        ], [
            'status.required' => 'Status batch wajib dipilih.',
            'status.in' => 'Status batch tidak valid.',
        ]);

        $updated = DB::transaction(function () use ($validated, $batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();
            $locked->update(['status' => $validated['status']]);

            return $locked;
        });

        return redirect()
            ->back()
            ->with('success', "Status Batch {$updated->nama} diubah menjadi {$updated->statusLabel()}.");
    }

    /**
     * Generate ulang enroll key baru secara aman dan unik.
     */
    public function regenerateKey(BatchTa $batchTa): RedirectResponse
    {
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
            ->with('success', "Enroll key baru berhasil dibuat: {$updated->enroll_key}.");
    }

    /**
     * Menghapus Batch TA (hanya diizinkan selama status masih draft).
     */
    public function destroy(BatchTa $batchTa): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($batchTa) {
            $locked = BatchTa::whereKey($batchTa->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isDraft()) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->back()
                ->with('error', 'Hanya batch berstatus Draft yang dapat dihapus. Batch yang sudah Dibuka atau Ditutup tidak boleh dihapus.');
        }

        return redirect()
            ->route('koordinator.batch-ta.index')
            ->with('success', "Batch {$batchTa->nama} berhasil dihapus.");
    }
}
