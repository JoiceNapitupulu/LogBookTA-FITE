<?php

namespace App\Http\Controllers;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\PembimbingInvitation;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BatchMonitoringController extends Controller
{
    /**
     * Halaman Monitoring Kelompok TA, mahasiswa enrolled, belum entry topik,
     * dan pengajuan menunggu review dosen yang terisolasi per Ruang TA.
     */
    public function index(Request $request, BatchTa $batchTa): View
    {
        abort_unless(auth()->user()?->isDosen(), 403);

        $batchTa->loadMissing('creator');

        $selectedProdi = trim((string) $request->query('prodi', ''));
        $selectedStatus = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $taQuery = TugasAkhir::aktif()
            ->forBatch($batchTa)
            ->with([
                'mahasiswa.user',
                'anggota.user',
                'pembimbing1.user',
                'pembimbing2.user',
                'logbooks',
                'ujianTa',
            ]);

        if ($selectedProdi !== '' && $selectedProdi !== 'all') {
            $taQuery->where('prodi', $selectedProdi);
        }

        if ($selectedStatus !== '' && $selectedStatus !== 'all') {
            $taQuery->where(function ($q) use ($selectedStatus) {
                $q->where('status', $selectedStatus)
                    ->orWhere('fase', $selectedStatus);
            });
        }

        if ($search !== '') {
            $taQuery->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function ($mq) use ($search) {
                        $mq->where('nim', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('anggota', function ($aq) use ($search) {
                        $aq->where('nim', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('pembimbing1.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('pembimbing2.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $tugasAkhirList = $taQuery->latest()->paginate(20)->withQueryString();

        // Populasi mahasiswa TA yang enrolled di ruang ini
        $enrolledMhsIds = $batchTa->enrollments()
            ->whereHas('mahasiswa', fn ($q) => $q->where('is_ta', true))
            ->pluck('mahasiswa_id')
            ->unique()
            ->values();

        // Seluruh mahasiswa pada TA aktif di ruang ini (ketua maupun anggota)
        $activeTas = TugasAkhir::aktif()
            ->forBatch($batchTa)
            ->with('anggota:id')
            ->get(['id', 'mahasiswa_id']);

        $activeTaMhsIds = collect();
        foreach ($activeTas as $ta) {
            if ($ta->mahasiswa_id) {
                $activeTaMhsIds->push($ta->mahasiswa_id);
            }
            if ($ta->anggota->isNotEmpty()) {
                $activeTaMhsIds = $activeTaMhsIds->merge($ta->anggota->pluck('id'));
            }
        }
        $activeTaMhsIds = $activeTaMhsIds->filter()->unique()->values();

        // Proposal aktif yang masih menunggu keputusan calon dospem di ruang ini
        $pendingProposals = ProposalTa::with('anggota:id')
            ->whereIn('status', ['diajukan', 'tahap1_direview'])
            ->where(function ($q) use ($batchTa) {
                $q->where('batch_ta_id', $batchTa->id)
                    ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
            })
            ->get(['id', 'mahasiswa_id']);

        $pendingProposalMhsIds = collect();
        foreach ($pendingProposals as $proposal) {
            if ($proposal->mahasiswa_id) {
                $pendingProposalMhsIds->push($proposal->mahasiswa_id);
            }
            if ($proposal->anggota->isNotEmpty()) {
                $pendingProposalMhsIds = $pendingProposalMhsIds->merge($proposal->anggota->pluck('id'));
            }
        }
        $pendingProposalMhsIds = $pendingProposalMhsIds->filter()->unique()->values();

        $menungguReviewMhs = MahasiswaProfile::with('user')
            ->where('is_ta', true)
            ->whereIn('id', $enrolledMhsIds)
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        $belumEntryMhs = MahasiswaProfile::with('user')
            ->where('is_ta', true)
            ->whereIn('id', $enrolledMhsIds)
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereNotIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        // Metrik scoped ke ruang $batchTa
        $totalEnrolled = $enrolledMhsIds->count();
        $totalTaAktif = TugasAkhir::aktif()->forBatch($batchTa)->count();
        $belumEntryCount = $belumEntryMhs->count();
        $menungguReviewCount = $menungguReviewMhs->count();
        $siapJadwalCount = UjianTa::siapJadwal()
            ->whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa))
            ->count();
        $pendingUjianCount = UjianTa::menungguVerifikasi()
            ->whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa))
            ->count();
        $gagalBatch1Count = TugasAkhir::gagalBatch1()
            ->forBatch($batchTa)
            ->count();

        $pendingCoSupervisorApprovals = $batchTa->isManagedBy(auth()->user())
            ? PembimbingInvitation::with([
                'tugasAkhir.anggota.user',
                'tugasAkhir.mahasiswa.user',
                'invitedBy.user',
                'invitedDosen.user',
            ])
                ->where('status', PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR)
                ->whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa))
                ->latest()
                ->get()
            : collect();

        return view('batch-ta.monitoring.index', compact(
            'batchTa',
            'tugasAkhirList',
            'belumEntryMhs',
            'menungguReviewMhs',
            'selectedProdi',
            'selectedStatus',
            'search',
            'totalEnrolled',
            'totalTaAktif',
            'belumEntryCount',
            'menungguReviewCount',
            'siapJadwalCount',
            'pendingUjianCount',
            'gagalBatch1Count',
            'pendingCoSupervisorApprovals'
        ));
    }

    /**
     * Halaman detail Kelompok TA di dalam Ruang TA:
     * menampilkan progres tahap formal dan riwayat logbook kelompok.
     * Jika Koordinator bukan dosen pembimbing kelompok ini, tampilan strictly view-only.
     */
    public function show(BatchTa $batchTa, TugasAkhir $tugasAkhir): View
    {
        abort_unless(auth()->user()?->isDosen(), 403);

        $belongsToBatch = TugasAkhir::forBatch($batchTa)
            ->whereKey($tugasAkhir->id)
            ->exists();

        abort_unless($belongsToBatch, 404);

        $batchTa->loadMissing('creator');

        $dosenProfileId = auth()->user()->dosenProfile?->id;
        $isPembimbingKelompok = $dosenProfileId !== null && in_array(
            (int) $dosenProfileId,
            array_filter([
                $tugasAkhir->dosen_pembimbing_1_id ? (int) $tugasAkhir->dosen_pembimbing_1_id : null,
                $tugasAkhir->dosen_pembimbing_2_id ? (int) $tugasAkhir->dosen_pembimbing_2_id : null,
            ]),
            true
        );

        $relations = [
            'mahasiswa.user',
            'anggota.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'previousTugasAkhir.batchTa',
            'carryOverChildren.batchTa',
            'pembimbingInvitations.invitedDosen.user',
            'ujianTa' => fn ($q) => $q->with(['penguji1.user', 'penguji2.user'])->orderByDesc('id'),
        ];

        if ($isPembimbingKelompok) {
            $relations['logbooks'] = fn ($q) => $q->with('verifiedBy.user')->orderByDesc('tanggal')->orderByDesc('id');
        }

        $tugasAkhir->load($relations);

        if (! $isPembimbingKelompok) {
            $tugasAkhir->setRelation('logbooks', collect());
        }

        $members = $tugasAkhir->anggota && $tugasAkhir->anggota->isNotEmpty()
            ? $tugasAkhir->anggota
            : ($tugasAkhir->mahasiswa ? collect([$tugasAkhir->mahasiswa]) : collect());

        $formalStages = $this->buildFormalStages($tugasAkhir);

        $logbookStats = [
            'total' => $tugasAkhir->logbooks->count(),
            'disetujui' => $tugasAkhir->logbooks->where('status_verifikasi', 'disetujui')->count(),
            'menunggu' => $tugasAkhir->logbooks->whereIn('status_verifikasi', ['pending', 'menunggu'])->count(),
            'revisi' => $tugasAkhir->logbooks->where('status_verifikasi', 'revisi')->count(),
        ];

        $isPembimbing1 = $dosenProfileId !== null && (int) $tugasAkhir->dosen_pembimbing_1_id === (int) $dosenProfileId;
        $availableCoSupervisors = $this->buildAvailableCoSupervisors($batchTa, $tugasAkhir, $isPembimbing1);

        $allDosenOptions = DosenProfile::with('user')->orderBy('kode_dosen')->get();

        return view('batch-ta.monitoring.show', compact(
            'batchTa',
            'tugasAkhir',
            'members',
            'isPembimbingKelompok',
            'isPembimbing1',
            'availableCoSupervisors',
            'allDosenOptions',
            'formalStages',
            'logbookStats'
        ));
    }

    private function buildFormalStages(TugasAkhir $tugasAkhir): Collection
    {
        $stageDefinitions = [
            [
                'key' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
                'label' => 'Sempro',
                'subtitle' => 'Seminar Proposal',
            ],
            [
                'key' => UjianTa::JENIS_UJIAN_TA_1,
                'label' => 'TA 1',
                'subtitle' => 'Seminar Kemajuan TA 1',
            ],
            [
                'key' => UjianTa::JENIS_UJIAN_SEMHAS,
                'label' => 'Semhas',
                'subtitle' => 'Seminar Hasil',
            ],
            [
                'key' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
                'label' => 'Sidang Akhir',
                'subtitle' => 'Sidang Skripsi / TA Akhir',
            ],
        ];

        $previousCompleted = true;

        return collect($stageDefinitions)->map(function (array $stage) use ($tugasAkhir, &$previousCompleted) {
            $ujian = $tugasAkhir->ujianTa->firstWhere('jenis_ujian', $stage['key']);

            if ($ujian) {
                if ($ujian->hasPassedFormalStage() && $previousCompleted) {
                    $state = 'completed';
                    $statusLabel = 'Selesai / Lulus';
                    $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                } elseif ($ujian->status_ujian === 'tidak_lulus') {
                    $state = 'failed';
                    $statusLabel = 'Tidak Lulus';
                    $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                } else {
                    $state = 'active';
                    $statusLabel = 'Dalam Proses';
                    $badgeClass = 'bg-primary-subtle text-primary border border-primary-subtle';
                }
            } elseif (in_array($tugasAkhir->status, ['selesai', 'lulus_final'], true) && $previousCompleted) {
                $state = 'completed';
                $statusLabel = 'Selesai / Lulus';
                $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
            } else {
                $state = 'upcoming';
                $statusLabel = 'Belum Dimulai';
                $badgeClass = 'bg-light text-secondary border';
            }

            $previousCompleted = ($state === 'completed');

            if ($ujian && $ujian->tanggal_ujian) {
                $detailText = $statusLabel . ' · ' . $ujian->tanggal_ujian->translatedFormat('d M Y')
                    . ($ujian->ruangan ? ' · ' . $ujian->ruangan : '');
            } elseif ($ujian) {
                $detailText = $statusLabel . ' · ' . ucwords(str_replace('_', ' ', $ujian->status_dokumen ?? 'proses'));
            } elseif ($state === 'completed') {
                $detailText = 'Selesai / Lulus';
            } else {
                $detailText = $stage['subtitle'] . ' · Belum dimulai';
            }

            return (object) [
                'key' => $stage['key'],
                'label' => $stage['label'],
                'subtitle' => $stage['subtitle'],
                'ujian' => $ujian,
                'state' => $state,
                'status_label' => $statusLabel,
                'badge_class' => $badgeClass,
                'detail_text' => $detailText,
            ];
        });
    }

    private function buildAvailableCoSupervisors(BatchTa $batchTa, TugasAkhir $tugasAkhir, bool $isPembimbing1): Collection
    {
        if (! $isPembimbing1 || $tugasAkhir->dosen_pembimbing_2_id !== null) {
            return collect();
        }

        $batchQuotas = $tugasAkhir->batch_ta_id
            ? $batchTa->dosenQuotas()->get()->keyBy('dosen_id')
            : collect();

        $candidates = DosenProfile::with('user')
            ->where('id', '!=', $tugasAkhir->dosen_pembimbing_1_id)
            ->orderBy('kode_dosen')
            ->get();

        foreach ($candidates as $dosen) {
            $dosen->batch_sisa_kuota = $batchQuotas->get($dosen->id)?->sisa_kuota;
        }

        return $candidates;
    }
}
