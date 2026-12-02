<?php

namespace App\Http\Controllers;

use App\Models\AnggotaTugasAkhir;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KoordinatorController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (! $user || ! $user->isKoordinator()) {
            abort(403, 'Akses ditolak: Hanya Koordinator TA yang berwenang mengakses panel ini.');
        }

        $query = TugasAkhir::aktif()->with([
            'mahasiswa.user',
            'anggota.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'logbooks',
            'ujianTa',
        ]);

        if ($request->filled('prodi')) {
            $query->where('prodi', $request->prodi);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tugasAkhirList = $query->paginate(20)->withQueryString();

        $activeTaIds = TugasAkhir::aktif()->pluck('id');
        $activeTaMhsIds = TugasAkhir::aktif()->pluck('mahasiswa_id')
            ->merge(AnggotaTugasAkhir::whereIn('tugas_akhir_id', $activeTaIds)->pluck('mahasiswa_id'))
            ->filter()
            ->unique()
            ->values();

        $pendingProposalQuery = ProposalTa::whereIn('status', [
            ProposalTa::STATUS_DIAJUKAN,
            ProposalTa::STATUS_TAHAP1_DIREVIEW,
        ]);
        $pendingProposalIds = (clone $pendingProposalQuery)->pluck('id');
        $pendingProposalMhsIds = (clone $pendingProposalQuery)->pluck('mahasiswa_id')
            ->merge(
                DB::table('anggota_proposal_ta')
                    ->whereIn('proposal_ta_id', $pendingProposalIds)
                    ->pluck('mahasiswa_id')
            )
            ->filter()
            ->unique()
            ->values();

        $menungguReviewMhs = MahasiswaProfile::with('user')
            ->where('is_ta', true)
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        $belumEntryMhs = MahasiswaProfile::with('user')
            ->where('is_ta', true)
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereNotIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        // Metrik Ringkasan Khusus Koordinator TA
        $totalTaAktif = TugasAkhir::aktif()->count();
        $belumEntryCount = $belumEntryMhs->count();
        $menungguReviewCount = $menungguReviewMhs->count();
        $siapJadwalCount = UjianTa::siapJadwal()->count();

        return view('koordinator.index', compact(
            'tugasAkhirList',
            'belumEntryMhs',
            'menungguReviewMhs',
            'totalTaAktif',
            'belumEntryCount',
            'menungguReviewCount',
            'siapJadwalCount'
        ));
    }
}
