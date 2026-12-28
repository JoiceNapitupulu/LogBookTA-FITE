<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarryOverTugasAkhirRequest;
use App\Models\BatchTa;
use App\Models\TugasAkhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchRestartController extends Controller
{
    /** Fase yang boleh ditandai gagal formal / mengulang lintas tahun ajaran. */
    private const FASE_BISA_DITOLAK = ['pre_ta', 'sempro', 'ta_1', 'semhas', 'sidang_akhir'];

    public function index(Request $request): View
    {
        $selectedBatch = $request->filled('batch_ta_id')
            ? BatchTa::find($request->query('batch_ta_id'))
            : null;

        $kandidatQuery = TugasAkhir::with(['mahasiswa.user', 'anggota.user', 'batchTa.creator'])
            ->where('attempt', 1)
            ->whereIn('fase', self::FASE_BISA_DITOLAK);

        $riwayatQuery = TugasAkhir::with([
            'mahasiswa.user',
            'anggota.user',
            'batchTa.creator',
            'carryOverChildren.batchTa',
        ])
            ->whereIn('fase', ['gagal_batch_1', TugasAkhir::FASE_MENGULANG]);

        if ($selectedBatch) {
            $kandidatQuery->forBatch($selectedBatch);
            $riwayatQuery->forBatch($selectedBatch);
        } elseif ($koorProdi = $request->user()?->dosenProfile?->prodi) {
            $kandidatQuery->where('prodi', $koorProdi);
            $riwayatQuery->where('prodi', $koorProdi);
        }

        $kandidat = $kandidatQuery->orderBy('batch_ta_id')->orderBy('id')->get();
        $riwayat = $riwayatQuery->orderByDesc('batch_restart_at')->get();

        return view('koordinator.batch.restart', compact('kandidat', 'riwayat', 'selectedBatch'));
    }

    public function store(CarryOverTugasAkhirRequest $request, TugasAkhir $tugasAkhir): RedirectResponse
    {
        $validated = $request->validated();
        $mode = $validated['mode'] ?? 'gagal_batch_1';

        return $this->processRestart($tugasAkhir, $validated, $mode);
    }

    /**
     * Menandai TA untuk Carry-Over Lintas Tahun Ajaran (status fase = 'mengulang').
     * Seluruh riwayat tahun ajaran lama (kode_ta, logbook, ujian) tetap utuh read-only.
     */
    public function carryOver(CarryOverTugasAkhirRequest $request, TugasAkhir $tugasAkhir): RedirectResponse
    {
        return $this->processRestart($tugasAkhir, $request->validated(), TugasAkhir::FASE_MENGULANG);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function processRestart(TugasAkhir $tugasAkhir, array $validated, string $targetFase): RedirectResponse
    {
        $tugasAkhir->loadMissing('batchTa.creator');
        if ($tugasAkhir->batchTa !== null) {
            abort_unless(
                $tugasAkhir->batchTa->isManagedBy(Auth::user()),
                403,
                $tugasAkhir->batchTa->readOnlyMessage()
            );
        } elseif ($tugasAkhir->prodi && Auth::user()?->dosenProfile?->prodi) {
            abort_unless(
                $tugasAkhir->prodi === Auth::user()->dosenProfile->prodi,
                403,
                'Anda hanya berwenang memproses pengulangan TA untuk program studi Anda.'
            );
        }

        $error = DB::transaction(function () use ($tugasAkhir, $validated, $targetFase) {
            $ta = TugasAkhir::lockForUpdate()->findOrFail($tugasAkhir->id);

            if ($ta->isGagalBatch1() || $ta->isMengulang()) {
                return 'TA ini sudah ditandai gagal / mengulang.';
            }

            if ($targetFase === 'gagal_batch_1' && (int) $ta->attempt !== 1) {
                return 'Batch 2 hanya dapat diberikan satu kali; TA ini sudah berada pada attempt '.$ta->attempt.'.';
            }

            if (! in_array($ta->fase, self::FASE_BISA_DITOLAK, true)) {
                return 'TA pada fase "'.($ta->fase ?? '-').'" tidak dapat ditandai mengulang.';
            }

            $members = $ta->anggotaKelompok()->lockForUpdate()->get();
            $selected = $validated['anggota_lanjut'] ?? $members->pluck('id')->all();
            if ($members->isNotEmpty() && collect($selected)->contains(fn ($id) => ! $members->contains('id', (int) $id))) {
                return 'Pilihan anggota tidak valid.';
            }
            if ($members->isNotEmpty() && ! $members->contains(fn ($member) => in_array($member->id, $selected) || in_array((string) $member->id, $selected, true))) {
                return 'Pilih minimal satu anggota yang akan melanjutkan.';
            }

            foreach ($members as $member) {
                $isLanjut = in_array($member->id, $selected) || in_array((string) $member->id, $selected, true);
                $member->update([
                    'status_keanggotaan' => $isLanjut ? ($targetFase === TugasAkhir::FASE_MENGULANG ? 'carry_over' : 'lanjut_batch_2') : 'gugur',
                    'batch2_diputuskan_at' => now(),
                ]);
            }

            $updateData = [
                'fase' => $targetFase,
                'batch_restart_at' => now(),
                'batch_restart_catatan' => $validated['catatan'],
            ];
            if (! $ta->kode_ta) {
                $updateData['kode_ta'] = TugasAkhir::generateKodeTa($ta->tahun_ajaran ?? '2025/2026', $ta->prodi);
            }

            // Tidak ada data yang dihapus: riwayat tahun ajaran lama tetap utuh.
            $ta->update($updateData);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $msg = $targetFase === TugasAkhir::FASE_MENGULANG
            ? 'TA ditandai mengulang (Carry-Over). Riwayat lama tetap utuh dan mahasiswa dapat mendaftar pada Tahun Ajaran baru.'
            : 'TA ditandai gagal Batch 1. Mahasiswa kini dapat mengulang dari pilih topik (Batch 2).';

        return back()->with('success', $msg);
    }
}
