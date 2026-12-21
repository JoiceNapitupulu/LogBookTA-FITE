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
     * Halaman Pantau Form Siap Maju & Penetapan 2 Penguji Tetap scoped per Ruang TA.
     */
    public function index(Request $request, BatchTa $batchTa): View
    {
        $batchTa->loadMissing('creator');

        $selectedJenis = trim((string) $request->query('jenis_ujian', ''));
        $selectedStatus = trim((string) $request->query('status_pembimbing', ''));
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

        if (in_array($selectedStatus, ['diizinkan', 'menunggu_verifikasi', 'tidak_diizinkan'], true)) {
            $query->where('status_persetujuan_pembimbing', $selectedStatus);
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
            ->orderByRaw("CASE WHEN status_persetujuan_pembimbing = 'diizinkan' AND (dosen_penguji_1_id IS NULL OR dosen_penguji_2_id IS NULL) THEN 0 WHEN status_persetujuan_pembimbing = 'diizinkan' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $disetujuiPembimbingCount = (clone $baseQuery)
            ->where('status_persetujuan_pembimbing', 'diizinkan')
            ->count();
        $perluPengujiCount = (clone $baseQuery)
            ->where('status_persetujuan_pembimbing', 'diizinkan')
            ->where(fn ($q) => $q->whereNull('dosen_penguji_1_id')->orWhereNull('dosen_penguji_2_id'))
            ->count();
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
            'disetujuiPembimbingCount',
            'perluPengujiCount',
            'siapJadwalCount',
            'terjadwalCount',
            'revisiPascaSidangMenungguCount'
        ));
    }

    /**
     * Penetapan 2 Dosen Penguji tetap (berlaku Sempro s/d Sidang Akhir) oleh Koordinator pengelola ruang TA.
     * Persetujuan berkas/artefak pada Form Siap Maju cukup dilakukan oleh Dosen Pembimbing.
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

        if (! $ujian->allSupervisorsApproved()) {
            return redirect()->back()->with('error', 'Dosen Penguji baru dapat ditetapkan setelah seluruh dosen pembimbing menyetujui Form Siap Maju.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($ujian, $validated) {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();

            $updates = [
                'dosen_penguji_1_id' => $validated['dosen_penguji_1_id'],
                'dosen_penguji_2_id' => $validated['dosen_penguji_2_id'],
                'status_dokumen' => 'berkas_lengkap',
                'verified_by_ta_id' => Auth::id(),
            ];

            if (array_key_exists('catatan_verifikasi_ta', $validated)) {
                $updates['catatan_verifikasi_ta'] = $validated['catatan_verifikasi_ta'];
            }

            $locked->update($updates);

            // Sinkronkan 2 penguji tetap ke tahap ujian lain yang belum lulus pada TA yang sama.
            UjianTa::where('tugas_akhir_id', $locked->tugas_akhir_id)
                ->where('id', '!=', $locked->id)
                ->where('status_ujian', '!=', 'lulus')
                ->update([
                    'dosen_penguji_1_id' => $validated['dosen_penguji_1_id'],
                    'dosen_penguji_2_id' => $validated['dosen_penguji_2_id'],
                ]);
        });

        return redirect()
            ->route('koordinator.batch-ta.ujian.index', $batchTa)
            ->with('success', '2 Dosen Penguji tetap berhasil ditetapkan oleh Koordinator TA (berlaku hingga Sidang Akhir). Pengajuan siap dijadwalkan oleh BAAK.');
    }
}
