<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyBatchUjianRequest;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchUjianController extends Controller
{
    /**
     * Halaman Verifikasi Berkas & Monitoring Ujian TA scoped per Ruang TA.
     */
    public function index(Request $request, BatchTa $batchTa): View
    {
        $batchTa->loadMissing('creator');

        $selectedJenis = trim((string) $request->query('jenis_ujian', ''));
        $selectedStatus = trim((string) $request->query('status_dokumen', ''));
        $selectedProdi = trim((string) $request->query('prodi', ''));
        $search = trim((string) $request->query('search', ''));

        $baseQuery = UjianTa::whereHas('tugasAkhir', fn ($q) => $q->aktif()->forBatch($batchTa));

        $query = (clone $baseQuery)->with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'tugasAkhir.pembimbing1.user',
            'tugasAkhir.pembimbing2.user',
            'penguji1.user',
            'penguji2.user',
            'verifiedByTa',
        ]);

        if (in_array($selectedJenis, [
            UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            UjianTa::JENIS_UJIAN_TA_1,
            UjianTa::JENIS_UJIAN_SEMHAS,
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
        ], true)) {
            $query->where('jenis_ujian', $selectedJenis);
        }

        if (in_array($selectedStatus, ['menunggu_verifikasi', 'berkas_lengkap', 'berkas_kurang'], true)) {
            $query->where('status_dokumen', $selectedStatus);
        }

        if ($selectedProdi !== '' && $selectedProdi !== 'all') {
            $query->whereHas('tugasAkhir', fn ($q) => $q->where('prodi', $selectedProdi));
        }

        if ($search !== '') {
            $query->whereHas('tugasAkhir', function ($q) use ($search) {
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

        $ujianList = $query
            ->orderByRaw("CASE WHEN status_dokumen = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $menungguVerifikasiCount = (clone $baseQuery)->menungguVerifikasi()->count();
        $berkasLengkapCount = (clone $baseQuery)->where('status_dokumen', 'berkas_lengkap')->count();
        $siapJadwalCount = (clone $baseQuery)->siapJadwal()->count();
        $terjadwalCount = (clone $baseQuery)->whereNotNull('tanggal_ujian')->count();
        $revisiPascaSidangMenungguCount = (clone $baseQuery)
            ->where('status_revisi', 'menunggu_revisi')
            ->count();

        $dosenList = DosenProfile::with('user')
            ->get()
            ->sortBy(fn ($d) => strtolower($d->user->name ?? ''))
            ->values();

        return view('batch-ta.ujian.index', compact(
            'batchTa',
            'ujianList',
            'dosenList',
            'selectedJenis',
            'selectedStatus',
            'selectedProdi',
            'search',
            'menungguVerifikasiCount',
            'berkasLengkapCount',
            'siapJadwalCount',
            'terjadwalCount',
            'revisiPascaSidangMenungguCount'
        ));
    }

    /**
     * Verifikasi kelengkapan berkas ujian oleh Koordinator pengelola ruang TA.
     * Hanya memperbarui status_dokumen & catatan_verifikasi_ta (tidak menyentuh persetujuan pembimbing).
     */
    public function verifikasi(VerifyBatchUjianRequest $request, BatchTa $batchTa, UjianTa $ujian): RedirectResponse
    {
        $batchTa->loadMissing('creator');
        abort_unless($batchTa->isManagedBy(Auth::user()), 403, $batchTa->readOnlyMessage());

        $belongsToBatch = TugasAkhir::aktif()
            ->forBatch($batchTa)
            ->whereKey($ujian->tugas_akhir_id)
            ->exists();

        abort_unless($belongsToBatch, 404);

        if ($request->status_dokumen === 'berkas_lengkap' && ! $ujian->allSupervisorsApproved()) {
            return redirect()->back()->with('error', 'Berkas belum dapat dinyatakan lengkap sebelum seluruh dosen pembimbing menyetujui Form Siap Maju.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($ujian, $validated) {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();

            $updates = [
                'status_dokumen' => $validated['status_dokumen'],
                'catatan_verifikasi_ta' => $validated['catatan_verifikasi_ta'] ?? null,
                'verified_by_ta_id' => Auth::id(),
            ];

            if ($validated['status_dokumen'] === 'berkas_lengkap') {
                $updates['dosen_penguji_1_id'] = $validated['dosen_penguji_1_id'];
                $updates['dosen_penguji_2_id'] = $validated['dosen_penguji_2_id'];
            }

            $locked->update($updates);
        });

        $msg = $validated['status_dokumen'] === 'berkas_lengkap'
            ? 'Berkas pendaftaran ujian dinyatakan LENGKAP & VALID serta 2 Dosen Penguji telah ditetapkan oleh Koordinator TA.'
            : 'Berkas ditandai KURANG LENGKAP. Catatan evaluasi telah diteruskan ke mahasiswa.';

        return redirect()
            ->route('koordinator.batch-ta.ujian.index', $batchTa)
            ->with('success', $msg);
    }
}
