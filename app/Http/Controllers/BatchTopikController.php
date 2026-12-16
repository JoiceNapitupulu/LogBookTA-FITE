<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchTopikRequest;
use App\Http\Requests\UpdateBatchTopikRequest;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchTopikController extends Controller
{
    /**
     * Halaman Kelola Topik & Calon Dospem scoped untuk satu Ruang & Periode TA.
     */
    public function index(Request $request, BatchTa $batchTa): View
    {
        $batchTa->loadMissing('creator');

        $selectedProdi = trim((string) $request->query('prodi', ''));
        $selectedStatus = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = $batchTa->topikTa()
            ->with(['dosen.user', 'dosens.user'])
            ->withCount('proposals')
            ->withCount([
                'proposals as lolos_count' => function ($q) {
                    $q->whereIn('status', ['diterima', 'lolos']);
                },
            ]);

        if ($selectedProdi !== '' && $selectedProdi !== 'all') {
            $query->where('prodi', $selectedProdi);
        }

        if (in_array($selectedStatus, ['dipublikasikan', 'draft', 'ditutup'], true)) {
            $query->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('judul_topik', 'like', "%{$search}%")
                    ->orWhere('bidang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('dosen', function ($dq) use ($search) {
                        $dq->where('kode_dosen', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('dosens', function ($dq) use ($search) {
                        $dq->where('kode_dosen', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $topikList = $query->latest()->get();

        // Statistik scoped penuh ke $batchTa
        $allBatchTopiks = $batchTa->topikTa()
            ->with('dosens:id')
            ->get(['id', 'dosen_id', 'status']);

        $totalTopik = $allBatchTopiks->count();
        $totalDipublikasikan = $allBatchTopiks->where('status', 'dipublikasikan')->count();

        $scopedProposalBase = ProposalTa::where(function ($q) use ($batchTa) {
            $q->where('batch_ta_id', $batchTa->id)
                ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
        });

        $totalProposalMasuk = (clone $scopedProposalBase)->count();
        $totalProposalDiterima = (clone $scopedProposalBase)
            ->whereIn('status', ['diterima', 'lolos'])
            ->count();

        $dospemIds = collect();
        foreach ($allBatchTopiks as $topik) {
            if ($topik->dosens->isNotEmpty()) {
                $dospemIds = $dospemIds->merge($topik->dosens->pluck('id'));
            } elseif ($topik->dosen_id) {
                $dospemIds->push($topik->dosen_id);
            }
        }
        $totalDospemTerlibat = $dospemIds->filter()->unique()->count();

        $dosenList = DosenProfile::with('user')
            ->orderBy('kode_dosen')
            ->get();

        $rekapLolos = ProposalTa::with([
            'topik.dosen.user',
            'topik.dosens.user',
            'mahasiswa.user',
            'anggota.user',
            'reviewer.user',
        ])
            ->whereIn('status', ['diterima', 'lolos'])
            ->where(function ($q) use ($batchTa) {
                $q->where('batch_ta_id', $batchTa->id)
                    ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
            })
            ->orderByDesc('tanggal_keputusan')
            ->get();

        return view('batch-ta.topik.index', compact(
            'batchTa',
            'topikList',
            'dosenList',
            'rekapLolos',
            'selectedProdi',
            'selectedStatus',
            'search',
            'totalTopik',
            'totalDipublikasikan',
            'totalProposalMasuk',
            'totalProposalDiterima',
            'totalDospemTerlibat'
        ));
    }

    /**
     * Tambah topik dan susunan calon dosen pembimbing ke dalam ruang TA terkait.
     */
    public function store(StoreBatchTopikRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        abort_unless($batchTa->isBuka(), 403, 'Topik baru hanya dapat dimasukkan ke ruang TA yang aktif.');
        $validated = $request->validated();
        $dosenIds = array_values($validated['dosen_ids']);
        $resolvedProdi = $validated['prodi']
            ?? $request->user()?->dosenProfile?->prodi
            ?? 'S1 Sistem Informasi';

        DB::transaction(function () use ($validated, $batchTa, $dosenIds, $resolvedProdi) {
            $topik = TopikTa::create([
                'batch_ta_id' => $batchTa->id,
                'dosen_id' => $dosenIds[0],
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => $validated['bidang'] ?? null,
                'prodi' => $resolvedProdi,
                'kuota' => $validated['kuota'] ?? 99,
                'status' => $validated['status'] ?? 'dipublikasikan',
            ]);

            $topik->dosens()->sync($this->buildPivotData($dosenIds));
        });

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', "Topik dan calon dosen pembimbing berhasil ditambahkan ke ruang {$batchTa->nama}.");
    }

    /**
     * Perbarui metadata topik, status publikasi, dan susunan calon dosen pembimbing.
     */
    public function update(UpdateBatchTopikRequest $request, BatchTa $batchTa, TopikTa $topik): RedirectResponse
    {
        $this->authorizeManager($batchTa);
        $validated = $request->validated();
        $dosenIds = array_values($validated['dosen_ids']);

        if (($validated['status'] ?? $topik->status) === 'dipublikasikan' && ! $batchTa->isBuka()) {
            return back()->withInput()->with('error', 'Topik hanya dapat dipublikasikan pada ruang TA yang aktif.');
        }

        DB::transaction(function () use ($request, $validated, $topik, $dosenIds) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'dosen_id' => $dosenIds[0],
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => array_key_exists('bidang', $validated) ? $validated['bidang'] : $locked->bidang,
                'kuota' => $validated['kuota'] ?? $locked->kuota,
                'prodi' => $validated['prodi'] ?? $locked->prodi ?? $request->user()?->dosenProfile?->prodi ?? 'S1 Sistem Informasi',
                'status' => $validated['status'] ?? $locked->status,
            ]);

            $locked->dosens()->sync($this->buildPivotData($dosenIds));
        });

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', 'Data topik dan susunan calon dosen pembimbing berhasil diperbarui.');
    }

    /**
     * Hapus topik yang belum memiliki pengajuan Proposal Topik.
     */
    public function destroy(BatchTa $batchTa, TopikTa $topik): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $deleted = DB::transaction(function () use ($topik) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();

            if ($locked->proposals()->exists()) {
                return false;
            }

            $locked->dosens()->detach();
            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('koordinator.batch-ta.topik.index', $batchTa)
                ->with('error', 'Topik yang sudah memiliki pengajuan Proposal Topik tidak dapat dihapus.');
        }

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', 'Topik berhasil dihapus dari ruang TA.');
    }

    /**
     * Toggle status publikasi (dipublikasikan <-> draft) pada ruang TA terkait.
     */
    public function togglePublikasi(BatchTa $batchTa, TopikTa $topik): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        if ($topik->status !== 'dipublikasikan' && ! $batchTa->isBuka()) {
            return back()->with('error', 'Topik hanya dapat dipublikasikan pada ruang TA yang aktif.');
        }

        $newStatus = DB::transaction(function () use ($topik) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();

            $targetStatus = $locked->status === 'dipublikasikan'
                ? 'draft'
                : 'dipublikasikan';

            $locked->update(['status' => $targetStatus]);

            return $targetStatus;
        });

        $msg = $newStatus === 'dipublikasikan'
            ? 'Topik berhasil dipublikasikan ke mahasiswa pada ruang TA ini.'
            : 'Topik dikembalikan ke status draft.';

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', $msg);
    }

    /**
     * Toggle batas pengumpulan proposal Tahap 1 scoped pada ruang TA terkait.
     */
    public function tandaiTahap1(BatchTa $batchTa, TopikTa $topik): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $newTahap = DB::transaction(function () use ($topik) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();
            $targetTahap = ! $locked->tahap1_selesai;

            $locked->update(['tahap1_selesai' => $targetTahap]);

            if ($targetTahap) {
                $locked->proposals()
                    ->where('status', 'diajukan')
                    ->update(['status' => 'tahap1_direview']);
            }

            return $targetTahap;
        });

        $msg = $newTahap
            ? 'Tahap 1 pengumpulan proposal ditutup dan siap direview.'
            : 'Status Tahap 1 dibuka kembali.';

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', $msg);
    }

    /**
     * Menyusun array pivot urutan calon dosen pembimbing (#1, #2, ...).
     *
     * @param  array<int, int|string>  $dosenIds
     * @return array<int, array{urutan: int}>
     */
    private function buildPivotData(array $dosenIds): array
    {
        $pivotData = [];

        foreach (array_values($dosenIds) as $index => $dosenId) {
            $pivotData[(int) $dosenId] = [
                'urutan' => $index + 1,
            ];
        }

        return $pivotData;
    }

    /**
     * Memastikan hanya Koordinator pengelola ruang TA yang dapat mengubah topik.
     */
    private function authorizeManager(BatchTa $batchTa): void
    {
        $batchTa->loadMissing('creator');
        abort_unless($batchTa->isManagedBy(Auth::user()), 403, $batchTa->readOnlyMessage());
        abort_unless($batchTa->isBuka(), 403, 'Pengelolaan bank topik hanya tersedia pada ruang TA aktif.');
    }
}
