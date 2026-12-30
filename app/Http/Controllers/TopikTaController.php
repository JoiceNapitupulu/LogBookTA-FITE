<?php

namespace App\Http\Controllers;

use App\Models\BatchDosenQuota;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\PembimbingInvitation;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Services\PreTaStageService;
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
    public function index(Request $request, PreTaStageService $preTaStageService): View|RedirectResponse
    {
        $user = Auth::user();

        // ==========================================
        // MAHASISWA
        // ==========================================
        if ($user->isMahasiswa()) {
            // TA aktif (TA 'gagal_batch_1' tidak dihitung, lihat User::tugasAkhir()).
            $tugasAkhir = $user->tugasAkhir();
            $hasTugasAkhir = $tugasAkhir !== null;

            $mahasiswa = $user->mahasiswaProfile;

            // Mahasiswa hanya melihat batch yang diikutinya.
            $batchIds = $mahasiswa
                ? $mahasiswa->batchTa()->pluck('batch_ta.id')
                : collect();

            // Katalog topik berdasarkan batch mahasiswa.
            $query = TopikTa::query()
                ->when(
                    $hasTugasAkhir,
                    fn ($q) => $q->whereIn('status', ['dipublikasikan', 'ditutup']),
                    fn ($q) => $q->dipublikasikan()
                )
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

            // Riwayat proposal mahasiswa (sebagai ketua maupun anggota), semua attempt.
            $myProposals = collect();

            if ($mahasiswa) {
                $myProposals = ProposalTa::where(function ($q) use ($mahasiswa) {
                    $q->where('mahasiswa_id', $mahasiswa->id)
                        ->orWhereHas('anggota', fn ($a) => $a->where('mahasiswa_profiles.id', $mahasiswa->id));
                })
                    ->with(['topik', 'batchTa', 'mahasiswa.user', 'anggota.user', 'kandidatDosen.dosen.user'])
                    ->latest()
                    ->get();
            }

            // Penolakan Proposal Topik maupun kegagalan formal membuka attempt berikutnya.
            $attemptPerBatch = [];
            if ($mahasiswa) {
                foreach ($batchIds as $batchId) {
                    $attemptPerBatch[(int) $batchId] = $preTaStageService->nextProposalAttempt(
                        [$mahasiswa->id],
                        (int) $batchId
                    );
                }
            }
            $attemptSaatIni = $attemptPerBatch === [] ? 1 : max($attemptPerBatch);
            $kesempatanPengajuanTersedia = $attemptSaatIni <= 2;

            // Hanya proposal pada attempt saat ini yang dipakai untuk status tombol
            // "Ajukan" di katalog. Proposal attempt sebelumnya tetap tampil di Riwayat.
            $proposalsAttemptIni = $myProposals->filter(
                fn ($proposal) => (int) ($proposal->attempt ?? 1)
                    === ($attemptPerBatch[(int) $proposal->batch_ta_id] ?? 1)
            )->values();

            // Daftar calon anggota kelompok yang SUDAH ENROLL di batch yang sama (untuk pencarian Nama / NIM).
            $mahasiswaList = collect();

            if ($mahasiswa && $batchIds->isNotEmpty()) {
                $mahasiswaList = MahasiswaProfile::with([
                    'user:id,name',
                    'batchTa:id',
                ])
                    ->where('is_ta', true)
                    ->whereHas('batchTa', function ($query) use ($batchIds) {
                        $query->whereIn('batch_ta.id', $batchIds);
                    })
                    ->where('id', '!=', $mahasiswa->id)
                    ->orderBy('nim')
                    ->get();
            }

            $enrolledTeammatesPayload = $mahasiswaList->map(function (MahasiswaProfile $mhs) use ($batchIds) {
                return [
                    'id' => (int) $mhs->id,
                    'name' => (string) ($mhs->user->name ?? 'Mahasiswa'),
                    'nim' => (string) ($mhs->nim ?? '-'),
                    'prodi' => (string) ($mhs->prodi ?? ''),
                    'batch_ids' => $mhs->batchTa
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->intersect($batchIds->map(fn ($id) => (int) $id))
                        ->values()
                        ->all(),
                ];
            })->values()->all();

            $hasAcceptedProposal = $hasTugasAkhir
                || $proposalsAttemptIni->contains(
                    fn ($proposal) => in_array(
                        $proposal->status,
                        ['diterima', 'lolos'],
                        true
                    )
                );

            // Penolakan Proposal Topik tidak lagi membuka Batch 2.
            $proposalBatch2Ditolak = null;

            $allDosenList = DosenProfile::with('user:id,name')
                ->orderBy('kode_dosen')
                ->get();

            $enrolledBatches = $batchIds->isNotEmpty()
                ? BatchTa::whereIn('id', $batchIds)->buka()->terbaru()->get()
                : collect();

            return view('topik.index-mahasiswa', compact(
                'topikList',
                'myProposals',
                'proposalsAttemptIni',
                'attemptSaatIni',
                'kesempatanPengajuanTersedia',
                'mahasiswaList',
                'enrolledTeammatesPayload',
                'hasAcceptedProposal',
                'tugasAkhir',
                'hasTugasAkhir',
                'proposalBatch2Ditolak',
                'allDosenList',
                'enrolledBatches'
            ));
        }

        // ==========================================
        // DOSEN
        // ==========================================
        if ($user->isDosen() && ! $user->isKoordinator()) {
            return $this->inboxDosen($request);
        }

        // ==========================================
        // KOORDINATOR -> Arahkan ke Ruang & Periode TA
        // ==========================================
        if ($request->filled('batch_ta_id')) {
            $targetBatch = BatchTa::find($request->query('batch_ta_id'));
            if ($targetBatch) {
                return redirect()->route('koordinator.batch-ta.topik.index', $targetBatch);
            }
        }

        return redirect()
            ->route('koordinator.batch-ta.index')
            ->with('info', 'Pengelolaan Topik & Dospem dilakukan di dalam masing-masing Ruang & Periode TA.');
    }

    /**
     * Halaman Inbox Seleksi Proposal Topik untuk seluruh Dosen Pembimbing
     * (termasuk Koordinator TA ketika bertugas sebagai calon dosen pembimbing).
     */
    public function inboxDosen(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user && $user->isDosen(), 403);

        $dosenProfile = $user->dosenProfile;
        $selectedBatchId = $request->filled('batch_ta_id') ? (int) $request->query('batch_ta_id') : null;
        $selectedStatus = trim((string) $request->query('status', ''));

        $myTopik = collect();
        $incomingProposals = collect();
        $availableBatches = collect();
        $pendingProposalsCount = 0;
        $pendingPembimbingInvitations = collect();
        $pendingKoordinatorInvitations = collect();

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

            $allProposals = ProposalTa::where(function ($query) use ($dosenProfile, $topikIds) {
                $query->whereHas('kandidatDosen', fn ($q) => $q->where('dosen_id', $dosenProfile->id));
                if ($topikIds->isNotEmpty()) {
                    $query->orWhereIn('topik_ta_id', $topikIds);
                }
            })
                ->with([
                    'topik.batchTa',
                    'batchTa',
                    'mahasiswa.user',
                    'anggota.user',
                    'reviewer.user',
                    'kandidatDosen.dosen.user',
                ])
                ->latest()
                ->get()
                ->filter(fn (ProposalTa $p) => $this->isVisibleInDosenInbox($p, $dosenProfile->id))
                ->values();

            $availableBatches = $myTopik
                ->pluck('batchTa')
                ->merge($allProposals->pluck('batchTa'))
                ->filter()
                ->unique('id')
                ->sortByDesc('id')
                ->values();

            $pendingProposalsCount = $allProposals
                ->filter(fn ($p) => $p->isDiajukan() || $p->isTahap1Direview())
                ->count();

            $incomingProposals = $allProposals
                ->when($selectedBatchId, fn ($col) => $col->filter(
                    fn ($p) => (int) ($p->batch_ta_id ?? $p->topik?->batch_ta_id) === $selectedBatchId
                ))
                ->when($selectedStatus !== '', function ($col) use ($selectedStatus) {
                    return $col->filter(function ($p) use ($selectedStatus) {
                        return match ($selectedStatus) {
                            'menunggu' => $p->isDiajukan() || $p->isTahap1Direview(),
                            'diterima' => $p->isDiterima(),
                            'ditolak' => $p->isDitolak(),
                            default => true,
                        };
                    });
                })
                ->values();

            $pendingPembimbingInvitations = PembimbingInvitation::with([
                'tugasAkhir.batchTa',
                'tugasAkhir.anggota.user',
                'tugasAkhir.mahasiswa.user',
                'invitedBy.user',
            ])
                ->where('invited_dosen_id', $dosenProfile->id)
                ->where('status', PembimbingInvitation::STATUS_MENUNGGU)
                ->latest()
                ->get();

            if ($user->isKoordinator()) {
                $pendingKoordinatorInvitations = PembimbingInvitation::with([
                    'tugasAkhir.batchTa',
                    'tugasAkhir.anggota.user',
                    'tugasAkhir.mahasiswa.user',
                    'invitedBy.user',
                    'invitedDosen.user',
                ])
                    ->where('status', PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR)
                    ->whereHas('tugasAkhir', function ($q) use ($dosenProfile) {
                        $q->aktif()->when($dosenProfile->prodi, fn ($pq) => $pq->where('prodi', $dosenProfile->prodi));
                    })
                    ->latest()
                    ->get()
                    ->filter(fn (PembimbingInvitation $inv) => ! $inv->tugasAkhir?->batchTa || $inv->tugasAkhir->batchTa->isManagedBy($user))
                    ->values();
            }
        }

        return view('topik.index-dosen', compact(
            'myTopik',
            'incomingProposals',
            'dosenProfile',
            'pendingProposalsCount',
            'availableBatches',
            'selectedBatchId',
            'selectedStatus',
            'pendingPembimbingInvitations',
            'pendingKoordinatorInvitations'
        ));
    }

    /**
     * Tab Seleksi Proposal Topik yang terisolasi di dalam satu Ruang & Periode TA.
     * Dapat diakses seluruh Dosen Pembimbing & Koordinator TA (untuk topik yang ditugaskan kepadanya).
     */
    public function seleksiBatch(Request $request, BatchTa $batchTa): View
    {
        $user = Auth::user();
        abort_unless($user && $user->isDosen(), 403);

        $batchTa->loadMissing('creator');
        $dosenProfile = $user->dosenProfile;
        $selectedStatus = trim((string) $request->query('status', ''));

        $myTopik = collect();
        $incomingProposals = collect();
        $pendingProposalsCount = 0;
        $pendingPembimbingInvitations = collect();
        $pendingKoordinatorInvitations = collect();

        if ($dosenProfile) {
            $myTopik = TopikTa::where('batch_ta_id', $batchTa->id)
                ->where(function ($query) use ($dosenProfile) {
                    $query->where('dosen_id', $dosenProfile->id)
                        ->orWhereHas('dosens', function ($q) use ($dosenProfile) {
                            $q->where('dosen_profiles.id', $dosenProfile->id);
                        });
                })
                ->with(['dosens.user', 'dosen.user'])
                ->withCount('proposals')
                ->latest()
                ->get();

            $topikIds = $myTopik->pluck('id');

            $allProposals = ProposalTa::where(function ($q) use ($batchTa) {
                $q->where('batch_ta_id', $batchTa->id)
                    ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
            })
                ->where(function ($query) use ($dosenProfile, $topikIds) {
                    $query->whereHas('kandidatDosen', fn ($q) => $q->where('dosen_id', $dosenProfile->id));
                    if ($topikIds->isNotEmpty()) {
                        $query->orWhereIn('topik_ta_id', $topikIds);
                    }
                })
                ->with([
                    'topik.batchTa',
                    'batchTa',
                    'mahasiswa.user',
                    'anggota.user',
                    'reviewer.user',
                    'kandidatDosen.dosen.user',
                ])
                ->latest()
                ->get()
                ->filter(fn (ProposalTa $p) => $this->isVisibleInDosenInbox($p, $dosenProfile->id))
                ->values();

            $pendingProposalsCount = $allProposals
                ->filter(fn ($p) => $p->isDiajukan() || $p->isTahap1Direview())
                ->count();

            $incomingProposals = $allProposals
                ->when($selectedStatus !== '', function ($col) use ($selectedStatus) {
                    return $col->filter(function ($p) use ($selectedStatus) {
                        return match ($selectedStatus) {
                            'menunggu' => $p->isDiajukan() || $p->isTahap1Direview(),
                            'diterima' => $p->isDiterima(),
                            'ditolak' => $p->isDitolak(),
                            default => true,
                        };
                    });
                })
                ->values();

            $pendingPembimbingInvitations = PembimbingInvitation::with([
                'tugasAkhir.batchTa',
                'tugasAkhir.anggota.user',
                'tugasAkhir.mahasiswa.user',
                'invitedBy.user',
            ])
                ->where('invited_dosen_id', $dosenProfile->id)
                ->where('status', PembimbingInvitation::STATUS_MENUNGGU)
                ->whereHas('tugasAkhir', fn ($q) => $q->forBatch($batchTa))
                ->latest()
                ->get();

            if ($batchTa->isManagedBy($user)) {
                $pendingKoordinatorInvitations = PembimbingInvitation::with([
                    'tugasAkhir.batchTa',
                    'tugasAkhir.anggota.user',
                    'tugasAkhir.mahasiswa.user',
                    'invitedBy.user',
                    'invitedDosen.user',
                ])
                    ->where('status', PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR)
                    ->whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa))
                    ->latest()
                    ->get();
            }
        }

        return view('batch-ta.seleksi.index', compact(
            'batchTa',
            'myTopik',
            'incomingProposals',
            'dosenProfile',
            'pendingProposalsCount',
            'selectedStatus',
            'pendingPembimbingInvitations',
            'pendingKoordinatorInvitations'
        ));
    }

    /**
     * Filter visibilitas proposal di inbox calon dosen pembimbing (blind review langsung):
     * - Proposal yang sudah diputuskan tetap terlihat sebagai riwayat.
     * - Proposal berstatus diajukan langsung tampil selama anggota kelompok belum punya TA aktif.
     */
    private function isVisibleInDosenInbox(ProposalTa $proposal, int $dosenId): bool
    {
        if (! $proposal->isDiajukan() && ! $proposal->isTahap1Direview()) {
            return true;
        }

        $memberIds = $proposal->anggota->pluck('id')
            ->push($proposal->mahasiswa_id)
            ->filter()
            ->unique()
            ->values();

        if ($memberIds->isNotEmpty() && TugasAkhir::melibatkan($memberIds)->aktif()->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Hanya Koordinator TA yang membuat topik.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isKoordinator(), 403);

        $validated = $request->validate([
            'judul_topik' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'prodi' => ['required', 'string', 'max:100'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100'],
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
        $this->authorizeBatchManager($batch);
        abort_unless($batch->isBuka(), 403, 'Topik hanya dapat dimasukkan ke ruang TA yang aktif.');
        $dosenIdUtama = $dosenIds[0];

        DB::transaction(function () use (
            $validated,
            $batch,
            $dosenIds,
            $dosenIdUtama
        ) {
            $topik = TopikTa::create([
                'batch_ta_id' => $batch?->id,
                'dosen_id' => $dosenIdUtama,
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => $validated['bidang'] ?? null,
                'prodi' => $validated['prodi'],
                'kuota' => $validated['kuota'] ?? 99,
                'status' => 'dipublikasikan',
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
     * Hanya Koordinator TA yang memperbarui topik.
     */
    public function update(Request $request, TopikTa $topik): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isKoordinator(), 403);
        $this->authorizeBatchManager($topik->batchTa);

        $validated = $request->validate([
            'judul_topik' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'prodi' => ['required', 'string', 'max:100'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100'],
            'batch_ta_id' => ['required', 'exists:batch_ta,id'],
            'dosen_ids' => ['required', 'array', 'min:1'],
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
            'kuota' => $validated['kuota'] ?? $topik->kuota ?? 99,
        ];

        $data['batch_ta_id'] = $validated['batch_ta_id'];
        $targetBatch = BatchTa::findOrFail($data['batch_ta_id']);
        $this->authorizeBatchManager($targetBatch);

        if (
            ($validated['status'] ?? $topik->status) === 'dipublikasikan'
            && ! $data['batch_ta_id']
        ) {
            return back()->with('error', 'Topik harus memiliki batch sebelum dipublikasikan.');
        }

        if (($validated['status'] ?? $topik->status) === 'dipublikasikan' && ! $targetBatch->isBuka()) {
            return back()->with('error', 'Topik hanya dapat dipublikasikan pada ruang TA yang aktif.');
        }

        if (isset($validated['status'])) {
            $data['status'] = $validated['status'];
        }

        DB::transaction(function () use ($topik, $data, $validated) {
            $topik->update($data);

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
        });

        return redirect()->route('topik.index')
            ->with('success', 'Perubahan topik berhasil disimpan.');
    }

    /**
     * Hapus topik yang belum memiliki proposal.
     */
    public function destroy(TopikTa $topik): RedirectResponse
    {
        abort_unless(Auth::user()->isKoordinator(), 403);
        $this->authorizeBatchManager($topik->batchTa);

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
        $this->authorizeBatchManager($topik->batchTa);

        $newStatus = $topik->status === 'dipublikasikan'
            ? 'draft'
            : 'dipublikasikan';

        if ($newStatus === 'dipublikasikan' && ! $topik->batch_ta_id) {
            return back()->with(
                'error',
                'Topik harus memiliki batch TA sebelum dipublikasikan.'
            );
        }

        if ($newStatus === 'dipublikasikan' && ! $topik->batchTa?->isBuka()) {
            return back()->with('error', 'Topik hanya dapat dipublikasikan pada ruang TA yang aktif.');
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
        $this->authorizeBatchManager($topik->batchTa);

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
     * Rekap proposal yang diterima (mendukung filter opsional ?batch_ta_id).
     */
    public function rekapProposalLolos(Request $request): View
    {
        $selectedBatch = $request->filled('batch_ta_id')
            ? BatchTa::find($request->query('batch_ta_id'))
            : null;

        $query = ProposalTa::whereIn('status', ['diterima', 'lolos'])
            ->with([
                'topik.dosen.user',
                'topik.dosens.user',
                'mahasiswa.user',
                'anggota.user',
                'reviewer.user',
            ]);

        if ($selectedBatch) {
            $query->where(function ($q) use ($selectedBatch) {
                $q->where('batch_ta_id', $selectedBatch->id)
                    ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $selectedBatch->id));
            });
        }

        $rekapLolos = $query->latest('tanggal_keputusan')->get();

        return view('topik.rekap-lolos', compact('rekapLolos', 'selectedBatch'));
    }

    /**
     * Memastikan topik yang terikat ke suatu Ruang TA hanya diubah oleh pengelolanya.
     */
    private function authorizeBatchManager(?BatchTa $batchTa): void
    {
        if (! $batchTa) {
            return;
        }

        $batchTa->loadMissing('creator');
        abort_unless($batchTa->isManagedBy(Auth::user()), 403, $batchTa->readOnlyMessage());
        abort_unless($batchTa->isBuka(), 403, 'Pengelolaan bank topik hanya tersedia pada ruang TA aktif.');
    }
}
