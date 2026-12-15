<?php

namespace App\Http\Controllers;

use App\Models\BatchTa;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchMonitoringController extends Controller
{
    /**
     * Halaman Monitoring Kelompok TA, mahasiswa enrolled, belum entry topik,
     * dan pengajuan menunggu review dosen yang terisolasi per Ruang TA.
     */
    public function index(Request $request, BatchTa $batchTa): View
    {
        abort_unless(auth()->user()?->isKoordinator(), 403);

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
            'gagalBatch1Count'
        ));
    }
}
