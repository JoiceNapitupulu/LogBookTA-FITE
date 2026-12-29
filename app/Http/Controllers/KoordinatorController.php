<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTugasAkhirChangeRequest;
use App\Http\Requests\UpdateTugasAkhirPembimbingRequest;
use App\Models\AnggotaTugasAkhir;
use App\Models\BatchDosenQuota;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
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
        $query = \App\Models\TugasAkhirChangeRequest::with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'tugasAkhir.batchTa.creator',
            'tugasAkhir.pembimbing1.user',
            'tugasAkhir.pembimbing2.user',
            'pembimbingBaru.user',
            'koordinator',
        ]);
        if ($user->isMahasiswaTa()) {
            $ta = $user->tugasAkhir();
            $query->where('tugas_akhir_id', $ta?->id ?? 0);
        } elseif (! $user->isKoordinator()) {
            $profileId = (int) $user->dosenProfile?->id;
            $query->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $profileId)->orWhere('dosen_pembimbing_2_id', $profileId))
                ->orWhere('dosen_pembimbing_baru_id', $profileId);
        } else {
            $profileId = (int) $user->dosenProfile?->id;
            $koorProdi = $user->dosenProfile?->prodi;
            if ($koorProdi) {
                $query->where(function ($outer) use ($koorProdi, $profileId): void {
                    $outer->whereHas('tugasAkhir', function ($q) use ($koorProdi, $profileId): void {
                        $q->where('prodi', $koorProdi)
                            ->orWhere('dosen_pembimbing_1_id', $profileId)
                            ->orWhere('dosen_pembimbing_2_id', $profileId);
                    })->orWhere('dosen_pembimbing_baru_id', $profileId);
                });
            }
        }

        return view('tugas-akhir.change-requests', ['changeRequests' => $query->latest()->get(), 'tugasAkhir' => $user->isMahasiswaTa() ? $user->tugasAkhir() : null]);
    }

    public function storeChangeRequest(StoreTugasAkhirChangeRequest $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validated();
        $ta = TugasAkhir::aktif()->whereKey($data['tugas_akhir_id'])->firstOrFail();
        abort_unless($ta->isAnggota($request->user()), 403);

        if ($ta->isLulusFinal()) {
            return back()->with('error', 'Tugas Akhir yang sudah lulus final tidak dapat diubah judulnya.');
        }

        $ta->changeRequests()->create([
            'jenis_perubahan' => 'judul',
            'judul_lama' => $ta->judul,
            'judul_baru' => $data['judul_baru'],
            'alasan' => $data['alasan'],
            'status' => 'menunggu_persetujuan',
        ]);

        return back()->with('success', 'Permohonan ganti judul TA telah dikirim untuk persetujuan Koordinator TA.');
    }

    public function decideChangeRequest(\Illuminate\Http\Request $request, TugasAkhirChangeRequest $changeRequest): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isKoordinator(), 403, 'Hanya Koordinator TA yang berwenang memutuskan permohonan perubahan ini.');
        $decision = $request->validate(['keputusan' => ['required', 'in:setuju,tolak']]);

        DB::transaction(function () use ($user, $changeRequest, $decision): void {
            $item = TugasAkhirChangeRequest::with('tugasAkhir.batchTa.creator')->lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless(in_array($item->status, ['menunggu', 'menunggu_persetujuan'], true), 409);
            $ta = $item->tugasAkhir;

            if ($ta->batchTa !== null) {
                abort_unless($ta->batchTa->isManagedBy($user), 403, $ta->batchTa->readOnlyMessage());
            } elseif ($ta->prodi && $user->dosenProfile?->prodi) {
                abort_unless(
                    $ta->prodi === $user->dosenProfile->prodi,
                    403,
                    'Anda hanya berwenang memproses permohonan ganti judul untuk program studi Anda.'
                );
            }

            if ($decision['keputusan'] === 'tolak') {
                $item->update([
                    'status' => 'ditolak',
                    'disetujui_koordinator_id' => $user->id,
                    'diputuskan_at' => now(),
                ]);

                return;
            }

            if ($item->judul_baru) {
                $ta->update(['judul' => $item->judul_baru]);
            }
            $item->update([
                'status' => 'disetujui',
                'disetujui_koordinator_id' => $user->id,
                'diputuskan_at' => now(),
            ]);
        });

        return back()->with('success', 'Keputusan permohonan ganti judul TA telah disimpan.');
    }

    /**
     * Penggantian dosen pembimbing khusus wewenang Koordinator TA:
     * cek tidak bentrok dengan penguji + sinkronisasi kuota Tahun Ajaran.
     */
    public function updatePembimbing(UpdateTugasAkhirPembimbingRequest $request, TugasAkhir $tugasAkhir): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        $tugasAkhir->loadMissing('batchTa.creator');
        if ($tugasAkhir->batchTa !== null) {
            abort_unless($tugasAkhir->batchTa->isManagedBy($user), 403, $tugasAkhir->batchTa->readOnlyMessage());
        } elseif ($tugasAkhir->prodi && $user->dosenProfile?->prodi) {
            abort_unless(
                $tugasAkhir->prodi === $user->dosenProfile->prodi,
                403,
                'Anda hanya berwenang mengubah pembimbing untuk program studi Anda.'
            );
        }

        if ($tugasAkhir->isLulusFinal()) {
            return back()->with('error', 'Pembimbing tidak dapat diubah untuk TA yang sudah lulus final.');
        }

        $validated = $request->validated();
        $newP1 = (int) $validated['dosen_pembimbing_1_id'];
        $newP2 = isset($validated['dosen_pembimbing_2_id']) && $validated['dosen_pembimbing_2_id'] !== ''
            ? (int) $validated['dosen_pembimbing_2_id']
            : null;
        $newSupervisors = array_values(array_filter([$newP1, $newP2]));

        // Pastikan pembimbing baru tidak bentrok dengan dosen penguji yang sudah ditunjuk.
        $hasExaminerConflict = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
            ->where(function ($q) use ($newSupervisors) {
                $q->whereIn('dosen_penguji_1_id', $newSupervisors)
                    ->orWhereIn('dosen_penguji_2_id', $newSupervisors);
            })
            ->exists();

        if ($hasExaminerConflict) {
            return back()->with('error', 'Dosen pembimbing baru tidak boleh sama dengan Dosen Penguji yang sudah ditunjuk pada kelompok ini.');
        }

        $error = DB::transaction(function () use ($tugasAkhir, $user, $newP1, $newP2, $newSupervisors, $validated) {
            $lockedTa = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);
            $oldSupervisors = array_values(array_filter([
                $lockedTa->dosen_pembimbing_1_id ? (int) $lockedTa->dosen_pembimbing_1_id : null,
                $lockedTa->dosen_pembimbing_2_id ? (int) $lockedTa->dosen_pembimbing_2_id : null,
            ]));

            $removed = array_diff($oldSupervisors, $newSupervisors);
            $added = array_diff($newSupervisors, $oldSupervisors);

            if ($lockedTa->batch_ta_id !== null) {
                foreach ($added as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $dosenId)
                        ->lockForUpdate()
                        ->first();
                    if ($quota && $quota->sisa_kuota < 1) {
                        return 'Kuota bimbingan dosen pembimbing baru pada periode ini sudah habis.';
                    }
                }

                foreach ($removed as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $dosenId)
                        ->lockForUpdate()
                        ->first();
                    if ($quota && $quota->sisa_kuota < $quota->kuota_maks) {
                        $quota->increment('sisa_kuota');
                    }
                }

                foreach ($added as $dosenId) {
                    $quota = BatchDosenQuota::where('batch_ta_id', $lockedTa->batch_ta_id)
                        ->where('dosen_id', $dosenId)
                        ->lockForUpdate()
                        ->first();
                    if ($quota) {
                        $quota->decrement('sisa_kuota');
                    }
                }
            }

            $lockedTa->update([
                'dosen_pembimbing_1_id' => $newP1,
                'dosen_pembimbing_2_id' => $newP2,
            ]);

            $lockedTa->changeRequests()->create([
                'jenis_perubahan' => 'pembimbing',
                'dosen_pembimbing_baru_id' => $newP1,
                'alasan' => $validated['alasan'] ?? 'Penyesuaian pembimbing oleh Koordinator TA.',
                'status' => 'disetujui',
                'disetujui_koordinator_id' => $user->id,
                'diputuskan_at' => now(),
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Dosen pembimbing berhasil diperbarui dan kuota Tahun Ajaran telah disinkronkan.');
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        if (! $user || ! $user->isKoordinator()) {
            abort(403, 'Akses ditolak: Hanya Koordinator TA yang berwenang mengakses panel ini.');
        }

        $koorProdi = $user->dosenProfile?->prodi;
        $selectedProdi = $request->filled('prodi') ? (string) $request->prodi : $koorProdi;

        $query = TugasAkhir::aktif()->with([
            'mahasiswa.user',
            'anggota.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'logbooks',
            'ujianTa',
        ]);

        if ($selectedProdi) {
            $query->where('prodi', $selectedProdi);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tugasAkhirList = $query->paginate(20)->withQueryString();

        $activeTaBase = TugasAkhir::aktif();
        if ($koorProdi) {
            $activeTaBase->where('prodi', $koorProdi);
        }
        $activeTaIds = (clone $activeTaBase)->pluck('id');
        $activeTaMhsIds = (clone $activeTaBase)->pluck('mahasiswa_id')
            ->merge(AnggotaTugasAkhir::whereIn('tugas_akhir_id', $activeTaIds)->pluck('mahasiswa_id'))
            ->filter()
            ->unique()
            ->values();

        $pendingProposalQuery = ProposalTa::whereIn('status', [
            ProposalTa::STATUS_DIAJUKAN,
            ProposalTa::STATUS_TAHAP1_DIREVIEW,
        ]);
        if ($koorProdi) {
            $pendingProposalQuery->whereHas('mahasiswa', fn ($q) => $q->where('prodi', $koorProdi));
        }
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
            ->when($koorProdi, fn ($q) => $q->where('prodi', $koorProdi))
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        $belumEntryMhs = MahasiswaProfile::with('user')
            ->where('is_ta', true)
            ->when($koorProdi, fn ($q) => $q->where('prodi', $koorProdi))
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereNotIn('id', $pendingProposalMhsIds)
            ->orderBy('nim')
            ->get();

        // Metrik Ringkasan Khusus Koordinator TA (scoped per prodi)
        $totalTaAktif = (clone $activeTaBase)->count();
        $belumEntryCount = $belumEntryMhs->count();
        $menungguReviewCount = $menungguReviewMhs->count();
        $siapJadwalCount = UjianTa::siapJadwal()
            ->when($koorProdi, fn ($q) => $q->whereHas('tugasAkhir', fn ($tq) => $tq->where('prodi', $koorProdi)))
            ->count();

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
