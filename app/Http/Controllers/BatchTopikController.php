<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportBatchTopikRequest;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Unduh template CSV impor daftar topik TA beserta 1-2 dosen pembimbing.
     */
    public function downloadImportTemplate(BatchTa $batchTa): StreamedResponse
    {
        $this->authorizeManagerReadOnlyCheck($batchTa);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-impor-topik-ta.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['judul_topik', 'deskripsi', 'prodi', 'kuota', 'kode_dosen_1', 'kode_dosen_2']);
            fputcsv($handle, [
                'Deteksi Anomali Jaringan Berbasis Deep Learning',
                'Penelitian analisis pola trafik jaringan kampus',
                'S1 Sistem Informasi',
                '3',
                'DS001',
                'DS002',
            ]);
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Impor daftar Topik TA (CSV) beserta assignment 1-2 dosen calon pembimbing secara atomik.
     */
    public function importCsv(ImportBatchTopikRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $this->authorizeManager($batchTa);

        $path = $request->file('file_csv')->getRealPath();
        $rawContent = $path ? file_get_contents($path) : false;

        if ($rawContent === false || trim($rawContent) === '') {
            return back()->with('error', 'File CSV kosong atau tidak dapat dibaca.');
        }

        // Hapus UTF-8 BOM jika ada.
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split("/\r\n|\n|\r/", trim($rawContent)) ?: [];
        if (count($lines) < 2) {
            return back()->with('error', 'File CSV harus memiliki baris header dan minimal 1 baris data topik.');
        }

        // Deteksi delimiter koma atau titik koma dari baris header.
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(
            fn ($col) => strtolower(trim((string) $col)),
            str_getcsv($lines[0], $delimiter)
        );

        $idxJudul = $this->findColumnIndex($header, ['judul_topik', 'judul']);
        $idxDeskripsi = $this->findColumnIndex($header, ['deskripsi', 'keterangan']);
        $idxProdi = $this->findColumnIndex($header, ['prodi', 'program_studi']);
        $idxKuota = $this->findColumnIndex($header, ['kuota']);
        $idxDosen1 = $this->findColumnIndex($header, ['kode_dosen_1', 'dosen_1', 'dospem_1']);
        $idxDosen2 = $this->findColumnIndex($header, ['kode_dosen_2', 'dosen_2', 'dospem_2']);

        if ($idxJudul === null || $idxDosen1 === null) {
            return back()->with('error', 'Header CSV wajib memuat kolom judul_topik dan kode_dosen_1.');
        }

        // Indeks lookup dosen berdasarkan kode_dosen, nidn, dan email user.
        $allDosens = DosenProfile::with('user:id,email')->get();
        $dosenLookup = [];
        foreach ($allDosens as $d) {
            if ($d->kode_dosen) {
                $dosenLookup[strtolower(trim($d->kode_dosen))] = $d;
            }
            if ($d->nidn) {
                $dosenLookup[strtolower(trim($d->nidn))] = $d;
            }
            if ($d->user?->email) {
                $dosenLookup[strtolower(trim($d->user->email))] = $d;
            }
        }

        $defaultProdi = $request->user()?->dosenProfile?->prodi ?? 'S1 Sistem Informasi';
        $parsedRows = [];
        $errors = [];

        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }

            $rowNum = $i + 1;
            $cols = str_getcsv($lines[$i], $delimiter);

            $judul = trim((string) ($cols[$idxJudul] ?? ''));
            $deskripsi = $idxDeskripsi !== null ? trim((string) ($cols[$idxDeskripsi] ?? '')) : null;
            $prodi = ($idxProdi !== null && trim((string) ($cols[$idxProdi] ?? '')) !== '')
                ? trim((string) $cols[$idxProdi])
                : $defaultProdi;
            $kuotaRaw = $idxKuota !== null ? trim((string) ($cols[$idxKuota] ?? '')) : '';
            $kuota = ($kuotaRaw !== '' && is_numeric($kuotaRaw) && (int) $kuotaRaw > 0) ? (int) $kuotaRaw : 99;

            $keyDosen1 = strtolower(trim((string) ($cols[$idxDosen1] ?? '')));
            $keyDosen2 = $idxDosen2 !== null ? strtolower(trim((string) ($cols[$idxDosen2] ?? ''))) : '';

            if ($judul === '') {
                $errors[] = "Baris {$rowNum}: judul_topik wajib diisi.";
                continue;
            }

            if ($keyDosen1 === '' || ! isset($dosenLookup[$keyDosen1])) {
                $errors[] = "Baris {$rowNum}: kode_dosen_1 '{$keyDosen1}' tidak ditemukan.";
                continue;
            }

            $dosenIds = [$dosenLookup[$keyDosen1]->id];

            if ($keyDosen2 !== '') {
                if (! isset($dosenLookup[$keyDosen2])) {
                    $errors[] = "Baris {$rowNum}: kode_dosen_2 '{$keyDosen2}' tidak ditemukan.";
                    continue;
                }
                if ($dosenLookup[$keyDosen2]->id === $dosenIds[0]) {
                    $errors[] = "Baris {$rowNum}: kode_dosen_2 tidak boleh sama dengan kode_dosen_1.";
                    continue;
                }
                $dosenIds[] = $dosenLookup[$keyDosen2]->id;
            }

            $parsedRows[] = [
                'judul_topik' => $judul,
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                'prodi' => $prodi,
                'kuota' => $kuota,
                'dosen_ids' => $dosenIds,
            ];
        }

        if ($errors !== []) {
            return back()->with('error', 'Impor CSV dibatalkan karena terdapat kesalahan: '.implode(' ', array_slice($errors, 0, 5)));
        }

        if ($parsedRows === []) {
            return back()->with('error', 'Tidak ada baris topik valid yang dapat diimpor dari file CSV.');
        }

        DB::transaction(function () use ($parsedRows, $batchTa) {
            foreach ($parsedRows as $row) {
                $topik = TopikTa::create([
                    'batch_ta_id' => $batchTa->id,
                    'dosen_id' => $row['dosen_ids'][0],
                    'judul_topik' => $row['judul_topik'],
                    'deskripsi' => $row['deskripsi'],
                    'prodi' => $row['prodi'],
                    'kuota' => $row['kuota'],
                    'status' => 'dipublikasikan',
                ]);

                $topik->dosens()->sync($this->buildPivotData($row['dosen_ids']));
            }
        });

        $count = count($parsedRows);

        return redirect()
            ->route('koordinator.batch-ta.topik.index', $batchTa)
            ->with('success', "Berhasil mengimpor {$count} topik TA beserta calon dosen pembimbing ke ruang {$batchTa->nama}.");
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string>  $candidates
     */
    private function findColumnIndex(array $header, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $pos = array_search($candidate, $header, true);
            if ($pos !== false) {
                return (int) $pos;
            }
        }

        return null;
    }

    private function authorizeManagerReadOnlyCheck(BatchTa $batchTa): void
    {
        $batchTa->loadMissing('creator');
        abort_unless($batchTa->isManagedBy(Auth::user()), 403, $batchTa->readOnlyMessage());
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
