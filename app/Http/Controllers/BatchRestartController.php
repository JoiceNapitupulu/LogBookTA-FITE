<?php

namespace App\Http\Controllers;

use App\Models\BatchTa;
use App\Models\TugasAkhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchRestartController extends Controller
{
    /** Fase yang boleh ditolak formal (bukan 'selesai' dan bukan yang sudah gagal). */
    private const FASE_BISA_DITOLAK = ['pre_ta', 'sempro', 'ta_1', 'semhas', 'sidang_akhir'];

    public function index(Request $request): View
    {
        $selectedBatch = $request->filled('batch_ta_id')
            ? BatchTa::find($request->query('batch_ta_id'))
            : null;

        $kandidatQuery = TugasAkhir::with(['mahasiswa.user', 'anggota.user', 'batchTa.creator'])
            ->where('attempt', 1)
            ->whereIn('fase', self::FASE_BISA_DITOLAK);

        $riwayatQuery = TugasAkhir::with(['mahasiswa.user', 'anggota.user', 'batchTa.creator'])
            ->gagalBatch1();

        if ($selectedBatch) {
            $kandidatQuery->forBatch($selectedBatch);
            $riwayatQuery->forBatch($selectedBatch);
        }

        $kandidat = $kandidatQuery->orderBy('batch_ta_id')->orderBy('id')->get();
        $riwayat = $riwayatQuery->orderByDesc('batch_restart_at')->get();

        return view('koordinator.batch.restart', compact('kandidat', 'riwayat', 'selectedBatch'));
    }

    public function store(Request $request, TugasAkhir $tugasAkhir): RedirectResponse
    {
        $tugasAkhir->loadMissing('batchTa.creator');
        if ($tugasAkhir->batchTa !== null) {
            abort_unless(
                $tugasAkhir->batchTa->isManagedBy(Auth::user()),
                403,
                $tugasAkhir->batchTa->readOnlyMessage()
            );
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
            'anggota_lanjut' => ['sometimes', 'array', 'min:1'],
            'anggota_lanjut.*' => ['integer', 'distinct', 'exists:anggota_tugas_akhir,id'],
        ]);

        $error = DB::transaction(function () use ($tugasAkhir, $validated) {
            $ta = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($ta->isGagalBatch1()) {
                return 'TA ini sudah ditandai gagal Batch 1.';
            }

            if ((int) $ta->attempt !== 1) {
                return 'Batch 2 hanya dapat diberikan satu kali; TA ini sudah berada pada attempt '.$ta->attempt.'.';
            }

            if (! in_array($ta->fase, self::FASE_BISA_DITOLAK, true)) {
                return 'TA pada fase "'.($ta->fase ?? '-').'" tidak dapat ditolak formal.';
            }

            $members = $ta->anggotaKelompok()->lockForUpdate()->get();
            $selected = $validated['anggota_lanjut'] ?? $members->pluck('id')->all();
            if ($members->isNotEmpty() && collect($selected)->contains(fn ($id) => ! $members->contains('id', (int) $id))) {
                return 'Pilihan anggota Batch 2 tidak valid.';
            }
            if ($members->isNotEmpty() && ! $members->contains(fn ($member) => in_array($member->id, $selected) || in_array((string) $member->id, $selected, true))) {
                return 'Pilih minimal satu anggota untuk melanjutkan ke Batch 2.';
            }

            foreach ($members as $member) {
                $member->update([
                    'status_keanggotaan' => in_array($member->id, $selected) || in_array((string) $member->id, $selected, true) ? 'lanjut_batch_2' : 'gugur',
                    'batch2_diputuskan_at' => now(),
                ]);
            }

            // Tidak ada data yang dihapus: hanya fase dan catatan audit.
            $ta->update([
                'fase' => 'gagal_batch_1',
                'batch_restart_at' => now(),
                'batch_restart_catatan' => $validated['catatan'],
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'TA ditandai gagal Batch 1. Mahasiswa kini dapat mengulang dari pilih topik (Batch 2).');
    }
}
