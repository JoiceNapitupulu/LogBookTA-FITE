<?php

namespace App\Http\Controllers;

use App\Models\AnggotaTugasAkhir;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProposalTaController extends Controller
{
    public const MAX_KUOTA_DOSPEM_PER_BATCH = 2;

    /**
     * Mahasiswa TA mengajukan Proposal Topik untuk batch yang diikuti.
     */
    public function store(Request $request, TopikTa $topik): RedirectResponse
    {
        $user = Auth::user();

        // 1. Validasi hak akses mahasiswa TA.
        if (
            ! $user->isMahasiswa()
            || $user->isMahasiswaNonTa()
            || ! ($user->mahasiswaProfile?->is_ta ?? false)
        ) {
            abort(403, 'Hanya mahasiswa TA aktif yang dapat mengajukan Proposal Topik.');
        }

        $mahasiswa = $user->mahasiswaProfile;

        // 2. Pastikan topik dipublikasikan dan memiliki batch.
        if (! $topik->isDipublikasikan() || ! $topik->batch_ta_id) {
            return back()->with('error', 'Topik belum tersedia untuk pengajuan.');
        }

        // 3. Mahasiswa harus terdaftar pada batch topik.
        if (! $mahasiswa->batchTa()
            ->where('batch_ta.id', $topik->batch_ta_id)
            ->exists()) {
            return back()->with('error', 'Anda belum terdaftar pada batch topik ini.');
        }

        // 4. Periksa kuota topik.
        if ($topik->sisaKuota() <= 0) {
            return back()->with('error', 'Kuota topik sudah penuh.');
        }

        // 5. Mahasiswa yang sudah mempunyai TA tidak dapat mengajukan lagi.
        if (TugasAkhir::where('mahasiswa_id', $mahasiswa->id)->exists()) {
            return back()->with('error', 'Anda sudah memiliki Tugas Akhir resmi.');
        }

        // 6. Validasi formulir dan anggota kelompok.
        $validated = $request->validate([
            'judul_proposal' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'link_ecourse' => ['nullable', 'url', 'max:500'],
            'file_proposal' => ['nullable', 'file', 'mimes:pdf,docx', 'max:25600'],

            // Maksimal 2 anggota tambahan.
            'anggota_ids' => ['nullable', 'array', 'max:2'],
            'anggota_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:mahasiswa_profiles,id',
            ],
        ]);

        $anggotaIds = collect($validated['anggota_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Ketua tidak perlu dipilih kembali sebagai anggota tambahan.
        if ($anggotaIds->contains($mahasiswa->id)) {
            return back()->withInput()
                ->withErrors([
                    'anggota_ids' => 'Ketua kelompok tidak perlu dipilih kembali.',
                ]);
        }

        // Ketua + anggota tambahan.
        $seluruhAnggotaIds = $anggotaIds
            ->prepend($mahasiswa->id)
            ->unique()
            ->values();

        // 7. Pastikan semua anggota merupakan mahasiswa yang valid.
        $anggotaProfiles = MahasiswaProfile::whereIn('id', $seluruhAnggotaIds)
            ->get();

        if ($anggotaProfiles->count() !== $seluruhAnggotaIds->count()) {
            return back()->withInput()
                ->with('error', 'Data anggota kelompok tidak valid.');
        }

        foreach ($anggotaProfiles as $anggota) {
            if (! $anggota->is_ta) {
                return back()->withInput()
                    ->with('error', 'Semua anggota kelompok harus mahasiswa TA.');
            }

            if (! $anggota->batchTa()
                ->where('batch_ta.id', $topik->batch_ta_id)
                ->exists()) {
                return back()->withInput()
                    ->with('error', 'Semua anggota kelompok harus terdaftar pada batch yang sama.');
            }

            if (TugasAkhir::where('mahasiswa_id', $anggota->id)->exists()) {
                return back()->withInput()
                    ->with('error', 'Salah satu anggota kelompok sudah memiliki Tugas Akhir resmi.');
            }
        }

        // 8. Satu mahasiswa hanya boleh mengajukan satu Proposal Topik dalam batch.
        $sudahMengajukan = ProposalTa::where('batch_ta_id', $topik->batch_ta_id)
            ->where(function ($query) use ($seluruhAnggotaIds) {
                $query->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                    ->orWhereHas('anggota', function ($anggotaQuery) use ($seluruhAnggotaIds) {
                        $anggotaQuery->whereIn(
                            'mahasiswa_profiles.id',
                            $seluruhAnggotaIds
                        );
                    });
            })
            ->exists();

        if ($sudahMengajukan) {
            return back()->with('error', 'Salah satu anggota kelompok sudah mengajukan Proposal Topik pada batch ini.');
        }

        // 9. Cegah anggota yang sudah memiliki proposal diterima mengajukan lagi.
        $sudahDiterima = ProposalTa::whereIn('status', ['lolos', 'diterima'])
            ->where(function ($query) use ($seluruhAnggotaIds) {
                $query->whereIn('mahasiswa_id', $seluruhAnggotaIds)
                    ->orWhereHas('anggota', function ($anggotaQuery) use ($seluruhAnggotaIds) {
                        $anggotaQuery->whereIn(
                            'mahasiswa_profiles.id',
                            $seluruhAnggotaIds
                        );
                    });
            })
            ->exists();

        if ($sudahDiterima) {
            return back()->with('error', 'Salah satu anggota kelompok sudah memiliki proposal yang diterima.');
        }

        // 10. Simpan file proposal jika tersedia.
        $filePath = null;

        if ($request->hasFile('file_proposal')) {
            $filePath = $request->file('file_proposal')
                ->store('proposals', 'public');
        }

        // 11. Simpan proposal dan anggota kelompok dalam satu transaksi.
        DB::transaction(function () use (
            $validated,
            $topik,
            $mahasiswa,
            $seluruhAnggotaIds,
            $filePath
        ) {
            $proposal = ProposalTa::create([
                'batch_ta_id' => $topik->batch_ta_id,
                'topik_ta_id' => $topik->id,
                'mahasiswa_id' => $mahasiswa->id,
                'attempt' => 1,
                'judul_proposal' => $validated['judul_proposal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_proposal' => $filePath,
                'link_ecourse' => $validated['link_ecourse'] ?? null,
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]);

            $pivotData = [];

            foreach ($seluruhAnggotaIds as $index => $anggotaId) {
                $pivotData[$anggotaId] = [
                    'peran' => $index === 0 ? 'ketua' : 'anggota',
                ];
            }

            $proposal->anggota()->sync($pivotData);
        });

        return redirect()->route('topik.index')
            ->with('success', 'Proposal Topik berhasil diajukan. Pengajuan menunggu proses selanjutnya.');
    }

    /**
     * Dosen pemilik/calon pembimbing topik memberikan keputusan seleksi (Accept / Reject).
     */
    public function keputusan(Request $request, ProposalTa $proposal): RedirectResponse
    {
        $user = Auth::user();
        $dosen = $user->dosenProfile;
        $topik = $proposal->topik;

        // 1. Otorisasi: Dosen pemilik topik, calon pembimbing di topik_ta_dosen, atau Koordinator TA.
        $isOwner = $user->isDosen() && $dosen && (
            $dosen->id === $topik->dosen_id
            || $dosen->topikTaCalonPembimbing()->where('topik_ta.id', $topik->id)->exists()
        );

        $isKoor = $user->isKoordinator();

        if (! $isOwner && ! $isKoor) {
            abort(403, 'Akses ditolak: Hanya dosen pembimbing topik ini atau Koordinator TA yang dapat mengevaluasi proposal.');
        }

        // Mendukung nilai status baru (diterima/ditolak) dan legacy (lolos/tidak_lolos).
        $validated = $request->validate([
            'keputusan' => ['required', 'in:diterima,ditolak,lolos,tidak_lolos'],
            'catatan_dosen' => ['nullable', 'string', 'max:1000'],
            'catatan_review' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['keputusan'];
        $isAccept = in_array($status, [ProposalTa::STATUS_DITERIMA, 'lolos'], true);
        $catatan = $validated['catatan_review'] ?? $validated['catatan_dosen'] ?? null;
        $reviewerId = $dosen?->id ?? $topik->dosen_id;

        // 2. Validasi kuota dospem: maksimal 2 proposal accepted per dospem per batch.
        if ($isAccept && $reviewerId) {
            $kuotaTerpakai = ProposalTa::query()
                ->diterima()
                ->where('id', '!=', $proposal->id)
                ->when($proposal->batch_ta_id, fn ($q) => $q->where('batch_ta_id', $proposal->batch_ta_id))
                ->where(function ($q) use ($reviewerId) {
                    $q->where('reviewed_by', $reviewerId)
                        ->orWhere(function ($sub) use ($reviewerId) {
                            $sub->whereNull('reviewed_by')
                                ->whereHas('topik', fn ($tq) => $tq->where('dosen_id', $reviewerId));
                        });
                })
                ->count();

            if ($kuotaTerpakai >= self::MAX_KUOTA_DOSPEM_PER_BATCH) {
                return redirect()->back()->with(
                    'error',
                    'Kuota bimbingan Anda pada batch ini sudah penuh (maksimal ' . self::MAX_KUOTA_DOSPEM_PER_BATCH . ' proposal diterima).'
                );
            }
        }

        $mahasiswa = $proposal->mahasiswa;

        DB::transaction(function () use ($proposal, $mahasiswa, $status, $isAccept, $catatan, $reviewerId) {
            $proposal->update([
                'status' => $status,
                'reviewed_by' => $reviewerId,
                'catatan_dosen' => $catatan,
                'catatan_review' => $catatan,
                'tanggal_keputusan' => now(),
            ]);

            // Jika diterima: kaitkan ke tugas_akhir & seluruh anggota kelompok.
            if ($isAccept) {
                $ta = TugasAkhir::where('mahasiswa_id', $mahasiswa->id)->first();

                if ($ta) {
                    $ta->update([
                        'judul' => $proposal->judul_proposal,
                        'dosen_pembimbing_1_id' => $reviewerId,
                    ]);
                } else {
                    $ta = TugasAkhir::create([
                        'mahasiswa_id' => $mahasiswa->id,
                        'dosen_pembimbing_1_id' => $reviewerId,
                        'judul' => $proposal->judul_proposal,
                        'prodi' => $mahasiswa->prodi,
                        'tahun_ajaran' => $proposal->batchTa?->tahun_ajaran ?? '2025/2026',
                        'status' => 'proposal',
                    ]);
                }

                // Sinkronkan ketua & anggota kelompok dari proposal ke anggota_tugas_akhir.
                $anggotaProposal = $proposal->anggota()->get();

                if ($anggotaProposal->isNotEmpty()) {
                    foreach ($anggotaProposal as $anggota) {
                        AnggotaTugasAkhir::firstOrCreate(
                            [
                                'tugas_akhir_id' => $ta->id,
                                'mahasiswa_id' => $anggota->id,
                            ],
                            [
                                'peran' => $anggota->pivot->peran ?? ($anggota->id === $mahasiswa->id ? 'ketua' : 'anggota'),
                            ]
                        );
                    }
                } else {
                    AnggotaTugasAkhir::firstOrCreate(
                        [
                            'tugas_akhir_id' => $ta->id,
                            'mahasiswa_id' => $mahasiswa->id,
                        ],
                        [
                            'peran' => 'ketua',
                        ]
                    );
                }

                // Tandai proposal lain dari ketua yang belum diterima menjadi ditolak.
                ProposalTa::where('mahasiswa_id', $mahasiswa->id)
                    ->where('id', '!=', $proposal->id)
                    ->whereNotIn('status', [ProposalTa::STATUS_DITERIMA, 'lolos'])
                    ->update([
                        'status' => ProposalTa::STATUS_DITOLAK,
                        'catatan_dosen' => 'Mahasiswa telah diterima pada topik lain.',
                        'catatan_review' => 'Mahasiswa telah diterima pada topik lain.',
                        'tanggal_keputusan' => now(),
                    ]);
            }
        });

        $statusMsg = $isAccept
            ? "Proposal mahasiswa {$mahasiswa->user->name} berhasil DITERIMA. Pembimbing resmi telah ditetapkan."
            : "Proposal mahasiswa {$mahasiswa->user->name} dinyatakan DITOLAK.";

        return redirect()->back()->with('success', $statusMsg);
    }
}