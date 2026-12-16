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
    public function changeRequests(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && ($user->isMahasiswaTa() || $user->isDosen()), 403);
        $query = \App\Models\TugasAkhirChangeRequest::with(['tugasAkhir.mahasiswa.user', 'tugasAkhir.pembimbing1.user', 'tugasAkhir.pembimbing2.user', 'pembimbingBaru.user']);
        if ($user->isMahasiswaTa()) {
            $ta = $user->tugasAkhir();
            $query->where('tugas_akhir_id', $ta?->id ?? 0);
        } elseif (! $user->isKoordinator()) {
            $profileId = (int) $user->dosenProfile?->id;
            $query->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $profileId)->orWhere('dosen_pembimbing_2_id', $profileId))
                ->orWhere('dosen_pembimbing_baru_id', $profileId);
        }

        return view('tugas-akhir.change-requests', ['changeRequests' => $query->latest()->get(), 'tugasAkhir' => $user->isMahasiswaTa() ? $user->tugasAkhir() : null]);
    }

    public function storeChangeRequest(\App\Http\Requests\StoreTugasAkhirChangeRequest $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validated();
        $ta = TugasAkhir::aktif()->whereKey($data['tugas_akhir_id'])->firstOrFail();
        abort_unless($ta->isAnggota($request->user()), 403);
        $ta->changeRequests()->create($data);

        return back()->with('success', 'Permohonan perubahan TA telah dikirim untuk persetujuan pembimbing dan Koordinator.');
    }

    public function decideChangeRequest(\Illuminate\Http\Request $request, \App\Models\TugasAkhirChangeRequest $changeRequest): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isDosen(), 403);
        $decision = $request->validate(['keputusan' => ['required', 'in:setuju,tolak']]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $changeRequest, $decision): void {
            $item = \App\Models\TugasAkhirChangeRequest::with('tugasAkhir')->lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless($item->status === 'menunggu_persetujuan', 409);
            $ta = $item->tugasAkhir;
            $dosenId = $user->dosenProfile?->id;
            $isRelatedSupervisor = $dosenId && in_array((int) $dosenId, array_filter([
                (int) $ta->dosen_pembimbing_1_id,
                (int) $ta->dosen_pembimbing_2_id,
                (int) $item->dosen_pembimbing_baru_id,
            ]), true);
            $isCoordinator = $user->isKoordinator();
            abort_unless($isCoordinator || $isRelatedSupervisor, 403);

            if ($decision['keputusan'] === 'tolak') {
                $item->update(['status' => 'ditolak', 'diputuskan_at' => now()]);
                return;
            }
            if ($isCoordinator) {
                $item->disetujui_koordinator_id = $user->id;
            }
            if ($isRelatedSupervisor) {
                $item->persetujuan_pembimbing = true;
            }
            if ($item->disetujui_koordinator_id && $item->persetujuan_pembimbing) {
                $updates = [];
                if ($item->judul_baru) $updates['judul'] = $item->judul_baru;
                if ($item->dosen_pembimbing_baru_id) $updates['dosen_pembimbing_1_id'] = $item->dosen_pembimbing_baru_id;
                $ta->update($updates);
                $item->status = 'disetujui';
                $item->diputuskan_at = now();
            }
            $item->save();
        });

        return back()->with('success', 'Keputusan permohonan perubahan telah dicatat.');
    }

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
