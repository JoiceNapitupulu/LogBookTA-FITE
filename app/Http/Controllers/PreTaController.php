<?php

namespace App\Http\Controllers;

use App\Services\PreTaStageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PreTaController extends Controller
{
    /**
     * Menampilkan halaman detail salah satu dari 4 tahap formal Pre-TA.
     */
    public function show(Request $request, string $tahap, PreTaStageService $stageService): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isMahasiswaTa()) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengakses halaman tahap Pre-TA.');
        }

        $tugasAkhir = $user->tugasAkhir();

        if (! $tugasAkhir) {
            $attempt = $stageService->nextProposalAttempt([$user->mahasiswaProfile->id]);
            if ($attempt > 1) {
                return redirect()->route('topik.index')
                    ->with('info', 'Proposal Topik ditolak. Anda dapat mengulang pemilihan topik pada Batch 2.');
            }

            return redirect()->route('dashboard')
                ->with('info', 'Anda belum memiliki Tugas Akhir aktif. Selesaikan pendaftaran ruang TA dan seleksi Proposal Topik terlebih dahulu.');
        }

        $tugasAkhir->loadMissing([
            'batchTa',
            'pembimbing1.user',
            'pembimbing2.user',
            'anggota.user',
            'ujianTa' => fn ($q) => $q->with(['verifiedByTa', 'penguji1.user', 'penguji2.user'])->latest(),
            'logbooks' => fn ($q) => $q->latest('tanggal'),
        ]);

        $stage = $stageService->findStage($tugasAkhir, $tahap);

        if (! $stage) {
            abort(404);
        }

        $formalStages = $stageService->buildStages($tugasAkhir);

        $previousStageCompleted = true;
        $previousStageTitle = null;
        if ($stage['order'] > 1) {
            $previousStage = collect($formalStages)->firstWhere('order', $stage['order'] - 1);
            if ($previousStage) {
                $previousStageCompleted = $previousStage['status'] === 'selesai';
                $previousStageTitle = $previousStage['full_title'];
            }
        }

        return view('pre-ta.show', compact(
            'user',
            'tugasAkhir',
            'stage',
            'formalStages',
            'previousStageCompleted',
            'previousStageTitle'
        ));
    }
}
