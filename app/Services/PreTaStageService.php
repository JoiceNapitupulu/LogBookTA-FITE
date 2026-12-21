<?php

namespace App\Services;

use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\ProposalTa;

class PreTaStageService
{
    /**
     * Menentukan attempt proposal berikutnya setelah kegagalan formal atau
     * penolakan Proposal Topik. Riwayat Batch 1 tetap tersimpan.
     *
     * @param iterable<int> $mahasiswaIds
     */
    public function nextProposalAttempt(iterable $mahasiswaIds, ?int $batchTaId = null): int
    {
        $ids = collect($mahasiswaIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return 1;
        }

        $gagalFormal = TugasAkhir::query()
            ->melibatkan($ids)
            ->gagalBatch1()
            ->when($batchTaId !== null, fn ($query) => $query->where('batch_ta_id', $batchTaId))
            ->max('attempt');

        $ditolakTopik = ProposalTa::query()
            ->melibatkan($ids)
            ->ditolak()
            ->when($batchTaId !== null, fn ($query) => $query->where('batch_ta_id', $batchTaId))
            ->max('attempt');

        return max(1, (int) $gagalFormal + 1, (int) $ditolakTopik + 1);
    }

    /**
     * Definisi 4 tahap formal Pre-TA berurutan.
     */
    public const STAGES = [
        'sempro' => [
            'order' => 1,
            'title' => 'Sempro',
            'full_title' => 'Seminar Proposal',
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'fase_key' => 'sempro',
            'doc_label' => 'Proposal Formal',
            'bab_range_label' => 'Bab 1 - Bab 4',
            'icon' => 'bi-file-earmark-text',
            'description' => 'Penyusunan Proposal Formal (Bab 1 Pendahuluan s.d. Bab 4 Rancangan Penelitian) dan pelaksanaan Seminar Proposal.',
            'related_babs' => ['BAB 1', 'BAB 2', 'BAB 3', 'BAB 4'],
            'passed_statuses' => ['seminar_ta', 'seminar_ta_1', 'seminar_hasil', 'sidang_akhir', 'selesai'],
            'passed_fases' => ['ta_1', 'semhas', 'sidang_akhir', 'selesai'],
            'active_statuses' => ['sempro'],
        ],
        'ta-1' => [
            'order' => 2,
            'title' => 'TA 1',
            'full_title' => 'Seminar TA 1',
            'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
            'fase_key' => 'ta_1',
            'doc_label' => 'Laporan TA 1',
            'bab_range_label' => 'Bab 1 - Bab 4',
            'icon' => 'bi-journal-code',
            'description' => 'Pendalaman analisis, metodologi, dan desain penelitian pada Laporan TA 1 (Bab 1 - Bab 4) untuk Seminar TA 1.',
            'related_babs' => ['BAB 1', 'BAB 2', 'BAB 3', 'BAB 4'],
            'passed_statuses' => ['seminar_hasil', 'sidang_akhir', 'selesai'],
            'passed_fases' => ['semhas', 'sidang_akhir', 'selesai'],
            'active_statuses' => ['seminar_ta', 'seminar_ta_1'],
        ],
        'semhas' => [
            'order' => 3,
            'title' => 'Semhas',
            'full_title' => 'Seminar Hasil',
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMHAS,
            'fase_key' => 'semhas',
            'doc_label' => 'Naskah Seminar Hasil',
            'bab_range_label' => 'Bab 5 - Bab 6',
            'icon' => 'bi-easel2',
            'description' => 'Implementasi penelitian, pengujian, serta hasil dan pembahasan (Bab 5 - Bab 6) untuk Seminar Hasil.',
            'related_babs' => ['BAB 5', 'BAB 6'],
            'passed_statuses' => ['sidang_akhir', 'selesai'],
            'passed_fases' => ['sidang_akhir', 'selesai'],
            'active_statuses' => ['seminar_hasil'],
        ],
        'sidang-akhir' => [
            'order' => 4,
            'title' => 'Sidang Akhir',
            'full_title' => 'Sidang Akhir',
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'fase_key' => 'sidang_akhir',
            'doc_label' => 'Naskah Sidang Akhir',
            'bab_range_label' => 'Bab 7',
            'icon' => 'bi-mortarboard',
            'description' => 'Pendalaman hasil, kesimpulan dan saran (Bab 7), serta finalisasi naskah untuk Sidang Akhir.',
            'related_babs' => ['BAB 7'],
            'passed_statuses' => ['selesai'],
            'passed_fases' => ['selesai'],
            'active_statuses' => ['sidang_akhir'],
        ],
    ];

    /**
     * Menyusun 4 card tahap formal beserta status ringkas aktual dari database.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildStages(TugasAkhir $tugasAkhir): array
    {
        $tugasAkhir->loadMissing(['ujianTa', 'logbooks']);
        $ujianList = $tugasAkhir->ujianTa;
        $logbooks = $tugasAkhir->logbooks;

        $result = [];
        $previousCompleted = true;

        foreach (self::STAGES as $slug => $cfg) {
            $exams = $ujianList
                ->where('jenis_ujian', $cfg['jenis_ujian'])
                ->sortByDesc('id')
                ->values();
            $latestUjian = $exams->first();

            $status = $this->resolveStageStatus($tugasAkhir, $latestUjian, $cfg);

            if (! $previousCompleted && $status === 'selesai') {
                $status = $latestUjian === null ? 'belum' : 'proses';
            }

            $stepperState = match (true) {
                $status === 'selesai' => 'completed',
                $latestUjian?->status_ujian === 'tidak_lulus' => 'failed',
                $status === 'proses' => 'active',
                default => 'upcoming',
            };

            $previousCompleted = ($status === 'selesai');

            $stageLogs = $logbooks->filter(function ($log) use ($cfg): bool {
                $babs = is_array($log->bab_progresses) && $log->bab_progresses !== []
                    ? $log->bab_progresses
                    : array_filter([$log->bab_progress]);

                $normalized = array_map(function ($item): string {
                    $clean = strtoupper(trim((string) $item));
                    if (preg_match('/^(?:BAB\s*)?([1-7])$/', $clean, $m)) {
                        return 'BAB '.$m[1];
                    }

                    return $clean;
                }, $babs);

                return array_intersect($cfg['related_babs'], $normalized) !== [];
            });

            $result[$slug] = [
                'slug' => $slug,
                'order' => $cfg['order'],
                'title' => $cfg['title'],
                'full_title' => $cfg['full_title'],
                'jenis_ujian' => $cfg['jenis_ujian'],
                'fase_key' => $cfg['fase_key'],
                'doc_label' => $cfg['doc_label'],
                'bab_range_label' => $cfg['bab_range_label'],
                'icon' => $cfg['icon'],
                'description' => $cfg['description'],
                'related_babs' => $cfg['related_babs'],
                'status' => $status,
                'stepper_state' => $stepperState,
                'status_label' => match ($status) {
                    'selesai' => 'Selesai',
                    'proses' => 'Proses',
                    default => 'Belum',
                },
                'summary' => $this->resolveSummary($cfg, $status, $latestUjian),
                'url' => route('pre-ta.show', $slug),
                'latest_ujian' => $latestUjian,
                'ujian_count' => $exams->count(),
                'logbook_total' => $stageLogs->count(),
                'logbook_approved' => $stageLogs->where('status_verifikasi', 'disetujui')->count(),
            ];
        }

        return $result;
    }

    /**
     * Mengambil satu tahap formal berdasarkan slug atau null bila tidak valid.
     *
     * @return array<string, mixed>|null
     */
    public function findStage(TugasAkhir $tugasAkhir, string $slug): ?array
    {
        if (! array_key_exists($slug, self::STAGES)) {
            return null;
        }

        return $this->buildStages($tugasAkhir)[$slug] ?? null;
    }

    /**
     * Menentukan status ringkas (selesai / proses / belum) dari data aktual.
     *
     * @param  array<string, mixed>  $cfg
     */
    private function resolveStageStatus(TugasAkhir $tugasAkhir, ?UjianTa $latestUjian, array $cfg): string
    {
        if ($latestUjian !== null) {
            if ($latestUjian->hasPassedFormalStage()) {
                return 'selesai';
            }

            return 'proses';
        }

        if (
            in_array($tugasAkhir->status, $cfg['passed_statuses'], true)
            || in_array($tugasAkhir->fase, $cfg['passed_fases'], true)
        ) {
            return 'selesai';
        }

        if (
            $tugasAkhir->fase === $cfg['fase_key']
            || in_array($tugasAkhir->status, $cfg['active_statuses'], true)
        ) {
            return 'proses';
        }

        return 'belum';
    }

    /**
     * Menyusun ringkasan status kontekstual tanpa teks dummy.
     *
     * @param  array<string, mixed>  $cfg
     */
    private function resolveSummary(array $cfg, string $status, ?UjianTa $latestUjian): string
    {
        if ($status === 'selesai') {
            if ($latestUjian?->tanggal_ujian) {
                return "Lulus tahap {$cfg['title']} (" . $latestUjian->tanggal_ujian->format('d M Y') . ').';
            }

            return "Tahap {$cfg['title']} telah diselesaikan.";
        }

        if ($status === 'proses') {
            if ($latestUjian) {
                if ($latestUjian->status_ujian === 'revisi') {
                    return 'Perlu revisi dokumen atau perbaikan pasca-evaluasi.';
                }

                if ($latestUjian->status_ujian === 'tidak_lulus') {
                    return 'Belum lulus tahap ini; tindak lanjuti hasil evaluasi.';
                }

                if ($latestUjian->status_dokumen === 'berkas_kurang') {
                    return 'Berkas persyaratan perlu dilengkapi kembali.';
                }

                if ($latestUjian->status_persetujuan_pembimbing === 'tidak_diizinkan') {
                    return 'Menunggu persetujuan ulang dosen pembimbing.';
                }

                if ($latestUjian->status_dokumen !== 'berkas_lengkap') {
                    return 'Menunggu verifikasi berkas oleh Koordinator TA.';
                }

                if ($latestUjian->status_persetujuan_pembimbing !== 'diizinkan') {
                    return 'Berkas lengkap, menunggu persetujuan dosen pembimbing.';
                }

                if ($latestUjian->status_ujian === 'terjadwal') {
                    $jadwal = $latestUjian->tanggal_ujian
                        ? $latestUjian->tanggal_ujian->format('d M Y')
                        : 'Jadwal ditetapkan';
                    $ruangan = $latestUjian->ruangan ? " · {$latestUjian->ruangan}" : '';

                    return "Terjadwal {$jadwal}{$ruangan}";
                }

                if ($latestUjian->status_dokumen === 'berkas_lengkap') {
                    return 'Berkas lengkap, menunggu penjadwalan.';
                }

                return 'Pengajuan sedang dalam proses verifikasi.';
            }

            return "Sedang berada pada tahap {$cfg['title']}; siapkan {$cfg['doc_label']}.";
        }

        return "Belum ada pengajuan {$cfg['doc_label']}.";
    }
}
