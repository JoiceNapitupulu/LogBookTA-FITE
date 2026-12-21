<?php

namespace App\Services;

use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Support\Facades\DB;

class UjianTaService
{
    /** @return array{error: ?string, latest: ?UjianTa} */
    public function checkRegistrationEligibility(TugasAkhir $tugasAkhir, string $jenisUjian): array
    {
        $latest = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
            ->where('jenis_ujian', $jenisUjian)
            ->orderByDesc('id')
            ->first();

        if ($latest?->status_persetujuan_pembimbing === 'tidak_diizinkan'
            && $latest->pengajuan_ulang_setelah?->isFuture()) {
            return [
                'error' => 'Pengajuan ulang belum dapat dikirim. Silakan tindak lanjuti feedback pembimbing dan ajukan kembali setelah '
                    .$latest->pengajuan_ulang_setelah->format('d M Y H:i').'.',
                'latest' => $latest,
            ];
        }

        if ($latest
            && $latest->status_dokumen !== 'berkas_kurang'
            && $latest->status_persetujuan_pembimbing !== 'tidak_diizinkan') {
            return ['error' => 'Pengajuan untuk tahap ujian ini masih diproses atau sudah disetujui.', 'latest' => $latest];
        }

        $prerequisites = [
            UjianTa::JENIS_UJIAN_TA_1 => [UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL, 'Seminar TA 1', 'Seminar Proposal'],
            UjianTa::JENIS_UJIAN_SEMHAS => [UjianTa::JENIS_UJIAN_TA_1, 'Seminar Hasil', 'Seminar TA 1'],
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR => [UjianTa::JENIS_UJIAN_SEMHAS, 'Seminar Tugas Akhir / Skripsi', 'Seminar Hasil'],
        ];
        if (isset($prerequisites[$jenisUjian])) {
            [$previousType, $label, $previousLabel] = $prerequisites[$jenisUjian];
            $passed = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
                ->where('jenis_ujian', $previousType)
                ->where('status_ujian', 'lulus')
                ->exists();
            if (! $passed) {
                return ['error' => "Pendaftaran {$label} gagal: Anda harus dinyatakan LULUS pada tahap {$previousLabel} terlebih dahulu.", 'latest' => $latest];
            }
        }

        $approved = $tugasAkhir->logbooks()->where('status_verifikasi', 'disetujui');
        $approvedBabCount = (clone $approved)->get(['bab_progresses', 'bab_progress'])
            ->flatMap(fn ($logbook) => $logbook->bab_progresses ?: [$logbook->bab_progress])
            ->unique()
            ->count();
        $approvedLogbookCount = (clone $approved)->count();
        $minimum = $tugasAkhir->batchTa?->min_logbook_approved ?? 8;

        if ($approvedLogbookCount < $minimum) {
            return ['error' => "Pendaftaran ujian gagal: Minimal {$minimum} logbook harus disetujui Dosen Pembimbing (saat ini: {$approvedLogbookCount}).", 'latest' => $latest];
        }

        $thresholds = [
            UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => [1, ['proposal', 'pengerjaan', 'sempro'], false, 'Seminar Proposal'],
            UjianTa::JENIS_UJIAN_TA_1 => [3, [], in_array($tugasAkhir->status, ['seminar_ta', 'sidang_akhir', 'selesai'], true), 'Seminar TA 1'],
            UjianTa::JENIS_UJIAN_SEMHAS => [4, [], in_array($tugasAkhir->status, ['sidang_akhir', 'selesai'], true), 'Seminar Hasil'],
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR => [5, [], in_array($tugasAkhir->status, ['sidang_akhir', 'selesai'], true), 'Seminar Tugas Akhir / Skripsi'],
        ];
        if (isset($thresholds[$jenisUjian])) {
            [$minimumBab, $allowedStatuses, $advanced, $label] = $thresholds[$jenisUjian];
            if ($allowedStatuses !== [] && ! in_array($tugasAkhir->status, $allowedStatuses, true)) {
                return ['error' => "Pendaftaran {$label} gagal: Status Tugas Akhir Anda saat ini belum memenuhi syarat untuk tahap ini.", 'latest' => $latest];
            }
            if (! $advanced && $approvedBabCount < $minimumBab) {
                return ['error' => "Pendaftaran {$label} gagal: Minimal {$minimumBab} bab logbook harus disetujui oleh Dosen Pembimbing (saat ini: {$approvedBabCount} bab disetujui).", 'latest' => $latest];
            }
        }

        if ($jenisUjian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR) {
            $latestLogbook = $tugasAkhir->logbooks()->latest('tanggal')->latest('id')->first();
            $progress = $latestLogbook?->bab_progresses ?: array_filter([$latestLogbook?->bab_progress]);
            $progress = array_map(fn ($bab) => strtoupper(str_replace('BAB', 'BAB', trim((string) $bab))), $progress);
            $missing = array_diff(['BAB 1', 'BAB 2', 'BAB 3', 'BAB 4', 'BAB 5'], $progress);
            if ($missing !== []) {
                return ['error' => 'Pendaftaran sidang akhir gagal: logbook terakhir yang disetujui harus mencatat progres BAB 1 sampai BAB 5.', 'latest' => $latest];
            }
        }

        return ['error' => null, 'latest' => $latest];
    }

    public function createRegistration(array $data): UjianTa
    {
        return DB::transaction(fn () => UjianTa::create($data));
    }

    /** Return a business validation message when the assigned examiners or room conflict. */
    public function plotSchedule(UjianTa $ujian, array $data): ?string
    {
        $examiner1 = (int) $ujian->dosen_penguji_1_id;
        $examiner2 = (int) $ujian->dosen_penguji_2_id;
        if (! $examiner1 || ! $examiner2) {
            return '2 Dosen Penguji belum ditetapkan oleh Koordinator TA.';
        }

        $error = $this->scheduleConflict(
            $ujian,
            $data['tanggal_ujian'],
            $data['jam_mulai'],
            $data['jam_selesai'],
            $data['ruangan'],
            $examiner1,
            $examiner2
        );
        if ($error !== null) {
            return $error;
        }

        DB::transaction(function () use ($ujian, $data): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'tanggal_ujian' => $data['tanggal_ujian'],
                'status_ujian' => 'terjadwal',
                'ruangan' => $data['ruangan'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'link_zoom' => $data['link_zoom'] ?? null,
            ]);
        });

        return null;
    }

    /** @deprecated Use plotSchedule(); examiners are assigned by Koordinator TA, never overwritten by BAAK. */
    public function plotExaminers(UjianTa $ujian, array $data): ?string
    {
        return $this->plotSchedule($ujian, $data);
    }

    public function updateFacilities(UjianTa $ujian, array $data): ?string
    {
        $error = $this->scheduleConflict(
            $ujian,
            $ujian->tanggal_ujian->toDateString(),
            $data['jam_mulai'],
            $data['jam_selesai'],
            $data['ruangan'],
            (int) $ujian->dosen_penguji_1_id,
            (int) $ujian->dosen_penguji_2_id
        );
        if ($error !== null) {
            return $error;
        }

        DB::transaction(function () use ($ujian, $data): void {
            UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail()->update([
                'ruangan' => $data['ruangan'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'link_zoom' => $data['link_zoom'] ?? null,
            ]);
        });

        return null;
    }

    public function recordResult(UjianTa $ujian, array $data): void
    {
        DB::transaction(function () use ($ujian, $data): void {
            $locked = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            $rawResult = $data['status_ujian'];
            $result = match ($rawResult) {
                'revisi_minor', 'revisi_mayor', 'revisi' => 'revisi',
                default => $rawResult,
            };
            $tingkatRevisi = match ($rawResult) {
                'revisi_mayor' => 'mayor',
                'revisi_minor', 'revisi' => 'minor',
                default => null,
            };
            $updates = ['status_ujian' => $result];

            if ($result === 'revisi') {
                $updates['status_revisi'] = 'menunggu_revisi';
                $updates['tingkat_revisi'] = $tingkatRevisi;
                $updates['catatan_revisi_penguji'] = $data['catatan_hasil_ujian'] ?? null;
                $updates['file_revisi_mahasiswa'] = null;
                $updates['link_revisi_mahasiswa'] = null;
            } elseif ($result === 'lulus') {
                $updates['status_revisi'] = 'tidak_ada';
                $updates['tingkat_revisi'] = null;
                $updates['catatan_revisi_penguji'] = null;
            } elseif ($result === 'tidak_lulus') {
                $updates['status_revisi'] = 'tidak_ada';
                $updates['tingkat_revisi'] = null;
            }

            if (! empty($data['catatan_hasil_ujian'])) {
                $prefixLabel = match ($rawResult) {
                    'revisi_mayor' => 'REVISI MAYOR',
                    'revisi_minor', 'revisi' => 'REVISI MINOR',
                    default => strtoupper($result),
                };
                $prefix = '[Hasil Sidang - '.$prefixLabel.'] ';
                $updates['catatan_verifikasi_ta'] = trim(
                    ($locked->catatan_verifikasi_ta ? $locked->catatan_verifikasi_ta."\n\n" : '').$prefix.$data['catatan_hasil_ujian']
                );
            }
            $locked->update($updates);

            if ($result === 'lulus' && $locked->tugasAkhir) {
                $progression = $this->progressionForStage($locked->jenis_ujian);
                if ($progression) {
                    $locked->tugasAkhir->update($progression);
                }
            } elseif ($result === 'revisi') {
                $locked->tugasAkhir?->update(['status' => 'revisi']);
            }
        });
    }

    public function submitRevision(UjianTa $ujian, ?string $filePath, ?string $link): void
    {
        DB::transaction(function () use ($ujian, $filePath, $link): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);
            $locked->update([
                'file_revisi_mahasiswa' => $filePath ?? $locked->file_revisi_mahasiswa,
                'link_revisi_mahasiswa' => $link,
            ]);
        });
    }

    public function approveRevision(UjianTa $ujian, ?string $reviewNote): void
    {
        DB::transaction(function () use ($ujian, $reviewNote): void {
            $locked = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);
            abort_unless($locked->file_revisi_mahasiswa || $locked->link_revisi_mahasiswa, 422, 'Mahasiswa belum mengirim berkas perbaikan revisi.');
            $locked->update([
                'status_ujian' => 'lulus',
                'status_revisi' => 'revisi_disetujui',
                'catatan_revisi_penguji' => $reviewNote ?: $locked->catatan_revisi_penguji,
            ]);

            $progression = $this->progressionForStage($locked->jenis_ujian);
            if ($progression && $locked->tugasAkhir) {
                $locked->tugasAkhir->update($progression);
            }
        });
    }

    private function progressionForStage(string $jenisUjian): ?array
    {
        return match ($jenisUjian) {
            UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => ['fase' => 'ta_1', 'status' => 'pengerjaan'],
            UjianTa::JENIS_UJIAN_TA_1 => ['fase' => 'semhas', 'status' => 'pengerjaan'],
            UjianTa::JENIS_UJIAN_SEMHAS => ['fase' => 'sidang_akhir', 'status' => 'sidang_akhir'],
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR => ['fase' => 'selesai', 'status' => 'lulus_final'],
            default => null,
        };
    }

    private function scheduleConflict(
        UjianTa $ujian,
        string $date,
        string $start,
        string $end,
        string $room,
        int $examiner1,
        int $examiner2
    ): ?string {
        $ujian->loadMissing('tugasAkhir');
        $supervisors = array_filter([
            (int) $ujian->tugasAkhir?->dosen_pembimbing_1_id,
            (int) $ujian->tugasAkhir?->dosen_pembimbing_2_id,
        ]);
        if (in_array($examiner1, $supervisors, true) || in_array($examiner2, $supervisors, true)) {
            return 'Dosen Pembimbing tim ini tidak dapat ditunjuk sebagai Dosen Penguji pada sidang yang sama.';
        }

        $activeStatuses = ['terjadwal', 'selesai', 'lulus'];
        $roomConflict = UjianTa::where('id', '!=', $ujian->id)
            ->whereDate('tanggal_ujian', $date)
            ->where('ruangan', $room)
            ->whereIn('status_ujian', $activeStatuses)
            ->where('jam_mulai', '<', $end)
            ->where('jam_selesai', '>', $start)
            ->first();
        if ($roomConflict) {
            return "Bentrok ruangan: {$room} sudah digunakan pada tanggal tersebut pukul ".substr($roomConflict->jam_mulai, 0, 5)
                .' - '.substr($roomConflict->jam_selesai, 0, 5).' WIB.';
        }

        $examinerConflict = UjianTa::where('id', '!=', $ujian->id)
            ->whereDate('tanggal_ujian', $date)
            ->whereIn('status_ujian', $activeStatuses)
            ->where('jam_mulai', '<', $end)
            ->where('jam_selesai', '>', $start)
            ->where(function ($query) use ($examiner1, $examiner2): void {
                $query->whereIn('dosen_penguji_1_id', [$examiner1, $examiner2])
                    ->orWhereIn('dosen_penguji_2_id', [$examiner1, $examiner2]);
            })
            ->first();
        if ($examinerConflict) {
            return 'Bentrok jadwal penguji: Salah satu dosen penguji sudah memiliki jadwal ujian lain pada rentang waktu yang sama ('
                .substr($examinerConflict->jam_mulai, 0, 5).' - '.substr($examinerConflict->jam_selesai, 0, 5).' WIB).';
        }

        return null;
    }
}
