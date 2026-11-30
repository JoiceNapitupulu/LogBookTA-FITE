<?php

namespace App\Http\Controllers;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TopikTaController extends Controller
{
    /**
     * Halaman katalog Topik dan Proposal TA.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // ==========================================
        // MAHASISWA
        // ==========================================
        if ($user->isMahasiswa()) {
            $tugasAkhir = $user->tugasAkhir();
            $hasTugasAkhir = $tugasAkhir !== null;

            $mahasiswa = $user->mahasiswaProfile;

            // Mahasiswa hanya melihat batch yang diikutinya.
            $batchIds = $mahasiswa
                ? $mahasiswa->batchTa()->pluck('batch_ta.id')
                : collect();

            // Katalog topik berdasarkan batch mahasiswa.
            $query = TopikTa::dipublikasikan()
                ->whereIn('batch_ta_id', $batchIds)
                ->with(['dosen.user', 'dosens.user', 'batchTa'])
                ->withCount('proposals');

            if ($request->filled('prodi') && $request->prodi !== 'semua') {
                $query->where(function ($q) use ($request) {
                    $q->where('prodi', $request->prodi)
                        ->orWhere('prodi', 'Semua Prodi');
                });
            }

            if ($request->filled('search')) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('judul_topik', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('bidang', 'like', "%{$search}%");
                });
            }

            $topikList = $query->latest()->paginate(12)->withQueryString();

            // Riwayat proposal mahasiswa.
            $myProposals = collect();

            if ($mahasiswa) {
                $myProposals = ProposalTa::where('mahasiswa_id', $mahasiswa->id)
                    ->with(['topik', 'anggota.user'])
                    ->latest()
                    ->get();
            }

            // Daftar calon anggota kelompok dari batch yang sama.
            $mahasiswaList = collect();

            if ($mahasiswa) {
                $mahasiswaList = MahasiswaProfile::with('user')
                    ->where('is_ta', true)
                    ->whereHas('batchTa', function ($query) use ($batchIds) {
                        $query->whereIn('batch_ta.id', $batchIds);
                    })
                    ->where('id', '!=', $mahasiswa->id)
                    ->orderBy('id')
                    ->get();
            }

            $hasAcceptedProposal = $hasTugasAkhir
                || $myProposals->contains(
                    fn ($proposal) => in_array(
                        $proposal->status,
                        ['diterima', 'lolos'],
                        true
                    )
                );

            return view('topik.index-mahasiswa', compact(
                'topikList',
                'myProposals',
                'mahasiswaList',
                'hasAcceptedProposal',
                'tugasAkhir',
                'hasTugasAkhir'
            ));
        }

        // ==========================================
        // DOSEN
        // ==========================================
        if ($user->isDosen() && ! $user->isKoordinator()) {
            $dosenProfile = $user->dosenProfile;

            $myTopik = collect();
            $incomingProposals = collect();
            $kuotaPerBatch = [];
            $pendingProposalsCount = 0;
            $maxKuotaDospem = ProposalTaController::MAX_KUOTA_DOSPEM_PER_BATCH;

            if ($dosenProfile) {
                $myTopik = TopikTa::where(function ($query) use ($dosenProfile) {
                    $query->where('dosen_id', $dosenProfile->id)
                        ->orWhereHas('dosens', function ($q) use ($dosenProfile) {
                            $q->where('dosen_profiles.id', $dosenProfile->id);
                        });
                })
                    ->with(['batchTa', 'dosens.user', 'dosen.user'])
                    ->withCount('proposals')
                    ->latest()
                    ->get();

                $topikIds = $myTopik->pluck('id');

                $incomingProposals = ProposalTa::whereIn('topik_ta_id', $topikIds)
                    ->with([
                        'topik.batchTa',
                        'batchTa',
                        'mahasiswa.user',
                        'anggota.user',
                        'reviewer.user',
                    ])
                    ->latest()
                    ->get();

                // Hitung jumlah proposal baru/pending untuk badge notifikasi.
                $pendingProposalsCount = $incomingProposals
                    ->filter(fn ($p) => $p->isDiajukan() || $p->isTahap1Direview())
                    ->count();

                // Hitung kuota terpakai dosen per batch (maksimal 2 per batch).
                $acceptedByDosen = ProposalTa::query()
                    ->diterima()
                    ->where(function ($q) use ($dosenProfile) {
                        $q->where('reviewed_by', $dosenProfile->id)
                            ->orWhere(function ($sub) use ($dosenProfile) {
                                $sub->whereNull('reviewed_by')
                                    ->whereHas('topik', fn ($tq) => $tq->where('dosen_id', $dosenProfile->id));
                            });
                    })
                    ->get(['id', 'batch_ta_id']);

                foreach ($acceptedByDosen as $accepted) {
                    $batchKey = $accepted->batch_ta_id ?? 0;
                    $kuotaPerBatch[$batchKey] = ($kuotaPerBatch[$batchKey] ?? 0) + 1;
                }
            }

            $allPublishedTopik = TopikTa::dipublikasikan()
                ->with(['dosen.user', 'dosens.user', 'batchTa'])
                ->latest()
                ->take(15)
                ->get();

            return view('topik.index-dosen', compact(
                'myTopik',
                'incomingProposals',
                'allPublishedTopik',
                'dosenProfile',
                'kuotaPerBatch',
                'pendingProposalsCount',
                'maxKuotaDospem'
            ));
        }

        // ==========================================
        // KOORDINATOR
        // ==========================================
        $allTopik = TopikTa::with([
            'dosen.user',
            'dosens.user',
            'batchTa',
        ])
            ->withCount('proposals')
            ->withCount([
                'proposals as lolos_count' => function ($query) {
                    $query->whereIn('status', ['diterima', 'lolos']);
                },
            ])
            ->latest()
            ->paginate(15);

        $rekapLolos = ProposalTa::whereIn('status', ['diterima', 'lolos'])
            ->with([
                'topik.dosen.user',
                'topik.dosens.user',
                'mahasiswa.user',
                'anggota.user',
            ])
            ->latest('tanggal_keputusan')
            ->get();

        $dosenList = DosenProfile::with('user')->get();

        $batchList = BatchTa::terbaru()->get();

        $totalTopikDipublikasikan = TopikTa::dipublikasikan()->count();

        $totalProposalMasuk = ProposalTa::count();

        $totalProposalLolos = ProposalTa::whereIn(
            'status',
            ['diterima', 'lolos']
        )->count();

        return view('topik.index-koordinator', compact(
            'allTopik',
            'rekapLolos',
            'dosenList',
            'batchList',
            'totalTopikDipublikasikan',
            'totalProposalMasuk',
            'totalProposalLolos'
        ));
    }

    /**
     * Dosen atau Koordinator membuat topik.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isKoordinator = $user->isKoordinator();

        abort_unless(
            $isKoordinator || ($user->isDosen() && $user->dosenProfile),
            403,
            'Hanya dosen atau Koordinator TA yang dapat membuat topik.'
        );

        // Validasi khusus Koordinator.
        if ($isKoordinator) {
            $validated = $request->validate([
                'judul_topik' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string'],
                'bidang' => ['nullable', 'string', 'max:100'],
                'prodi' => ['required', 'string', 'max:100'],
                'kuota' => ['required', 'integer', 'min:1', 'max:10'],
                'batch_ta_id' => ['required', 'exists:batch_ta,id'],
                'dosen_ids' => ['required', 'array', 'min:1'],
                'dosen_ids.*' => [
                    'required',
                    'integer',
                    'distinct',
                    'exists:dosen_profiles,id',
                ],
            ]);

            $dosenIds = $validated['dosen_ids'];

            $batch = BatchTa::findOrFail($validated['batch_ta_id']);

            $dosenIdUtama = $dosenIds[0];

            $status = 'dipublikasikan';
        } else {
            // Dosen membuat topik draft miliknya sendiri.
            $validated = $request->validate([
                'judul_topik' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string'],
                'bidang' => ['nullable', 'string', 'max:100'],
                'prodi' => ['required', 'string', 'max:100'],
                'kuota' => ['required', 'integer', 'min:1', 'max:10'],
            ]);

            $dosenIds = [$user->dosenProfile->id];

            $dosenIdUtama = $user->dosenProfile->id;

            $batch = null;

            $status = 'draft';
        }

        DB::transaction(function () use (
            $validated,
            $batch,
            $dosenIds,
            $dosenIdUtama,
            $status
        ) {
            $topik = TopikTa::create([
                'batch_ta_id' => $batch?->id,
                'dosen_id' => $dosenIdUtama,
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => $validated['bidang'] ?? null,
                'prodi' => $validated['prodi'],
                'kuota' => $validated['kuota'],
                'status' => $status,
            ]);

            $pivotData = [];

            foreach (array_values($dosenIds) as $index => $dosenId) {
                $pivotData[$dosenId] = [
                    'urutan' => $index + 1,
                ];
            }

            $topik->dosens()->sync($pivotData);
        });

        return redirect()->route('topik.index')
            ->with('success', 'Topik tugas akhir berhasil ditambahkan.');
    }

    /**
     * Dosen atau Koordinator memperbarui topik.
     */
    public function update(Request $request, TopikTa $topik): RedirectResponse
    {
        $user = Auth::user();
        $isKoordinator = $user->isKoordinator();

        if (
            ! $isKoordinator
            && (
                ! $user->isDosen()
                || (
                    $user->dosenProfile?->id !== $topik->dosen_id
                    && ! $topik->dosens()
                        ->where('dosen_profiles.id', $user->dosenProfile?->id)
                        ->exists()
                )
            )
        ) {
            abort(403, 'Anda tidak berwenang mengubah topik ini.');
        }

        $validated = $request->validate([
            'judul_topik' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'prodi' => ['required', 'string', 'max:100'],
            'kuota' => ['required', 'integer', 'min:1', 'max:10'],
            'batch_ta_id' => [
                $isKoordinator ? 'required' : 'nullable',
                'exists:batch_ta,id',
            ],
            'dosen_ids' => [
                $isKoordinator ? 'required' : 'nullable',
                'array',
                'min:1',
            ],
            'dosen_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:dosen_profiles,id',
            ],
            'status' => ['nullable', 'in:draft,dipublikasikan,ditutup'],
        ]);

        $data = [
            'judul_topik' => $validated['judul_topik'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'bidang' => $validated['bidang'] ?? null,
            'prodi' => $validated['prodi'],
            'kuota' => $validated['kuota'],
        ];

        if ($isKoordinator) {
            $data['batch_ta_id'] = $validated['batch_ta_id'];

            if (
                ($validated['status'] ?? $topik->status) === 'dipublikasikan'
                && ! $data['batch_ta_id']
            ) {
                return back()->with('error', 'Topik harus memiliki batch sebelum dipublikasikan.');
            }

            if (isset($validated['status'])) {
                $data['status'] = $validated['status'];
            }
        }

        DB::transaction(function () use ($topik, $data, $validated, $isKoordinator) {
            $topik->update($data);

            if ($isKoordinator) {
                $dosenIds = $validated['dosen_ids'];

                $topik->update([
                    'dosen_id' => $dosenIds[0],
                ]);

                $pivotData = [];

                foreach (array_values($dosenIds) as $index => $dosenId) {
                    $pivotData[$dosenId] = [
                        'urutan' => $index + 1,
                    ];
                }

                $topik->dosens()->sync($pivotData);
            }
        });

        return redirect()->route('topik.index')
            ->with('success', 'Perubahan topik berhasil disimpan.');
    }

    /**
     * Hapus topik yang belum memiliki proposal.
     */
    public function destroy(TopikTa $topik): RedirectResponse
    {
        $user = Auth::user();

        if (
            ! $user->isKoordinator()
            && (
                ! $user->isDosen()
                || (
                    $user->dosenProfile?->id !== $topik->dosen_id
                    && ! $topik->dosens()
                        ->where('dosen_profiles.id', $user->dosenProfile?->id)
                        ->exists()
                )
            )
        ) {
            abort(403, 'Anda tidak berwenang menghapus topik ini.');
        }

        if ($topik->proposals()->exists()) {
            return back()->with(
                'error',
                'Topik tidak dapat dihapus karena sudah memiliki proposal.'
            );
        }

        $topik->dosens()->detach();

        $topik->delete();

        return redirect()->route('topik.index')
            ->with('success', 'Topik berhasil dihapus.');
    }

    /**
     * Toggle status publikasi topik.
     */
    public function togglePublikasi(TopikTa $topik): RedirectResponse
    {
        abort_unless(Auth::user()->isKoordinator(), 403);

        $newStatus = $topik->status === 'dipublikasikan'
            ? 'draft'
            : 'dipublikasikan';

        if ($newStatus === 'dipublikasikan' && ! $topik->batch_ta_id) {
            return back()->with(
                'error',
                'Topik harus memiliki batch TA sebelum dipublikasikan.'
            );
        }

        $topik->update([
            'status' => $newStatus,
        ]);

        $statusMsg = $newStatus === 'dipublikasikan'
            ? 'Topik berhasil dipublikasikan ke mahasiswa.'
            : 'Topik dikembalikan ke status draft.';

        return redirect()->back()->with('success', $statusMsg);
    }

    /**
     * Menandai batas pengumpulan proposal Tahap 1.
     * Alur review F5 tetap dipertahankan.
     */
    public function tandaiTahap1(TopikTa $topik): RedirectResponse
    {
        abort_unless(Auth::user()->isKoordinator(), 403);

        $newTahap = ! $topik->tahap1_selesai;

        $topik->update([
            'tahap1_selesai' => $newTahap,
        ]);

        if ($newTahap) {
            $topik->proposals()
                ->where('status', 'diajukan')
                ->update([
                    'status' => 'tahap1_direview',
                ]);

            $msg = 'Tahap 1 pengumpulan proposal ditutup dan siap direview.';
        } else {
            $msg = 'Status Tahap 1 dibuka kembali.';
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Rekap proposal yang diterima.
     */
    public function rekapProposalLolos(): View
    {
        $rekapLolos = ProposalTa::whereIn('status', ['diterima', 'lolos'])
            ->with([
                'topik.dosen.user',
                'topik.dosens.user',
                'mahasiswa.user',
                'anggota.user',
            ])
            ->latest('tanggal_keputusan')
            ->get();

        return view('topik.rekap-lolos', compact('rekapLolos'));
    }
}
