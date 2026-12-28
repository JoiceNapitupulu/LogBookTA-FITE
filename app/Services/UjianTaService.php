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
        if ($tugasAkhir->isLulusFinal()) {
            return [
                'error' => 'Pendaftaran ujian gagal: Tugas Akhir Anda sudah berstatus Lulus Final.',
                'latest' => null,
            ];
        }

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

        // Izinkan daftar ulang jika berkas kurang, belum diizinkan pembimbing, atau hasil ujian terakhir tidak_lulus.
        if ($latest
            && $latest->status_dokumen !== 'berkas_kurang'
            && $latest->status_persetujuan_pembimbing !== 'tidak_diizinkan'
            && $latest->status_ujian !== 'tidak_lulus') {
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

        $approvedLogbookCount = $tugasAkhir->logbooks()
            ->where('status_verifikasi', 'disetujui')
            ->count();

        $minimum = $tugasAkhir->batchTa
            ? $tugasAkhir->batchTa->minNotulaForStage($jenisUjian)
            : ($jenisUjian === UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL ? 4 : 8);

        if ($approvedLogbookCount < $minimum) {
            return [
                'error' => "Pendaftaran ujian gagal: Minimal {$minimum} logbook harus disetujui Dosen Pembimbing (saat ini: {$approvedLogbookCount}).",
                'latest' => $latest,
            ];
        }

        return ['error' => null, 'latest' => $latest];
    }

    public function createRegistration(array $data): UjianTa
    {
        return DB::transaction(fn () => UjianTa::create($data));
    }

    /**
     * Koordinator TA menetapkan 2 Dosen Penguji tetap sekaligus Hari/Tanggal & Jam Seminar (Opsi 1a).
     */
    public function assignExaminersAndScheduleByKoordinator(UjianTa $ujian, array $data, int $verifiedByUserId): ?string
    {
        $examiner1 = (int) $data['dosen_penguji_1_id'];
        $examiner2 = (int) $data['dosen_penguji_2_id'];
        $date = $data['tanggal_ujian'] ?? null;
        $start = $data['jam_mulai'] ?? null;
        $end = $data['jam_selesai'] ?? null;

        if ($date && $start && $end) {
            $conflict = $this->scheduleConflict($ujian, $date, $start, $end, $ujian->ruangan, $examiner1, $examiner2);
            if ($conflict !== null) {
                return $conflict;
            }
        }

        DB::transaction(function () use ($ujian, $data, $verifiedByUserId, $examiner1, $examiner2, $date, $start, $end): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();

            $updates = [
                'dosen_penguji_1_id' => $examiner1,
                'dosen_penguji_2_id' => $examiner2,
                'status_dokumen' => 'berkas_lengkap',
                'verified_by_ta_id' => $verifiedByUserId,
            ];

            if (array_key_exists('catatan_verifikasi_ta', $data)) {
                $updates['catatan_verifikasi_ta'] = $data['catatan_verifikasi_ta'];
            }

            if ($date && $start && $end) {
                $updates['tanggal_ujian'] = $date;
                $updates['jam_mulai'] = $start;
                $updates['jam_selesai'] = $end;
            }

            $locked->update($updates);

            // Sinkronkan 2 penguji tetap ke tahap ujian lain yang belum lulus pada TA yang sama.
            UjianTa::where('tugas_akhir_id', $locked->tugas_akhir_id)
                ->where('id', '!=', $locked->id)
                ->where('status_ujian', '!=', 'lulus')
                ->update([
                    'dosen_penguji_1_id' => $examiner1,
                    'dosen_penguji_2_id' => $examiner2,
                ]);
        });

        return null;
    }

    /**
     * BAAK memplot Ruangan & Link Zoom (serta tanggal/jam bila belum ditetapkan Koordinator TA).
     */
    public function plotSchedule(UjianTa $ujian, array $data): ?string
    {
        $examiner1 = (int) $ujian->dosen_penguji_1_id;
        $examiner2 = (int) $ujian->dosen_penguji_2_id;
        if (! $examiner1 || ! $examiner2) {
            return '2 Dosen Penguji belum ditetapkan oleh Koordinator TA.';
        }

        $date = $data['tanggal_ujian'] ?? $ujian->tanggal_ujian?->toDateString();
        $start = $data['jam_mulai'] ?? ($ujian->jam_mulai ? substr((string) $ujian->jam_mulai, 0, 5) : null);
        $end = $data['jam_selesai'] ?? ($ujian->jam_selesai ? substr((string) $ujian->jam_selesai, 0, 5) : null);

        if (! $date || ! $start || ! $end) {
            return 'Tanggal dan jam pelaksanaan belum ditetapkan oleh Koordinator TA.';
        }

        $error = $this->scheduleConflict(
            $ujian,
            $date,
            $start,
            $end,
            $data['ruangan'],
            $examiner1,
            $examiner2
        );
        if ($error !== null) {
            return $error;
        }

        DB::transaction(function () use ($ujian, $data, $date, $start, $end): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'tanggal_ujian' => $date,
                'status_ujian' => 'terjadwal',
                'ruangan' => $data['ruangan'],
                'jam_mulai' => $start,
                'jam_selesai' => $end,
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

    public function recordResult(UjianTa $ujian, array $data): ?string
    {
        return DB::transaction(function () use ($ujian, $data): ?string {
            $locked = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_hasil_terkunci) {
                return 'Hasil ujian ini sudah dikunci permanen dan tidak dapat diubah lagi.';
            }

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

            if (array_key_exists('nilai_angka', $data) && $data['nilai_angka'] !== null && $data['nilai_angka'] !== '') {
                $nilaiAngka = round((float) $data['nilai_angka'], 2);
                $updates['nilai_angka'] = $nilaiAngka;
                $updates['nilai_huruf'] = ! empty($data['nilai_huruf'])
                    ? strtoupper((string) $data['nilai_huruf'])
                    : UjianTa::convertNilaiHuruf($nilaiAngka);
            } elseif (! empty($data['nilai_huruf'])) {
                $updates['nilai_huruf'] = strtoupper((string) $data['nilai_huruf']);
            }

            if ($result === 'revisi') {
                $updates['status_revisi'] = 'menunggu_revisi';
                $updates['tingkat_revisi'] = $tingkatRevisi;
                $updates['catatan_revisi_penguji'] = $data['catatan_hasil_ujian'] ?? null;
                $updates['catatan_revisi_penguji_1'] = null;
                $updates['catatan_revisi_penguji_2'] = null;
                $updates['catatan_revisi_pembimbing'] = null;
                $updates['acc_revisi_penguji_1'] = 'menunggu';
                $updates['acc_revisi_penguji_2'] = 'menunggu';
                $updates['acc_revisi_pembimbing'] = 'menunggu';
                $updates['file_revisi_mahasiswa'] = null;
                $updates['link_revisi_mahasiswa'] = null;
                $updates['is_hasil_terkunci'] = false;
            } elseif ($result === 'lulus') {
                $updates['status_revisi'] = 'tidak_ada';
                $updates['tingkat_revisi'] = null;
                $updates['catatan_revisi_penguji'] = null;
                $updates['is_hasil_terkunci'] = true;
            } elseif ($result === 'tidak_lulus') {
                $updates['status_revisi'] = 'tidak_ada';
                $updates['tingkat_revisi'] = null;
                $updates['is_hasil_terkunci'] = false;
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

            return null;
        });
    }

    public function submitRevision(UjianTa $ujian, ?string $filePath, ?string $link): void
    {
        DB::transaction(function () use ($ujian, $filePath, $link): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->is_hasil_terkunci, 409, 'Hasil ujian sudah dikunci permanen.');
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);

            $updates = [
                'file_revisi_mahasiswa' => $filePath ?? $locked->file_revisi_mahasiswa,
                'link_revisi_mahasiswa' => $link ?? $locked->link_revisi_mahasiswa,
            ];

            // Reset pihak yang sebelumnya meminta perbaikan ulang agar kembali memeriksa berkas terbaru.
            foreach (['acc_revisi_penguji_1', 'acc_revisi_penguji_2', 'acc_revisi_pembimbing'] as $col) {
                if ($locked->{$col} === 'perlu_perbaikan') {
                    $updates[$col] = 'menunggu';
                }
            }

            $locked->update($updates);
        });
    }

    /**
     * Review revisi pasca-ujian oleh 3 pihak (Penguji 1, Penguji 2, dan Pembimbing).
     *
     * @return array{finalized: bool, rejected: bool}
     */
    public function reviewRevision(UjianTa $ujian, int $dosenProfileId, string $keputusan, ?string $reviewNote): array
    {
        return DB::transaction(function () use ($ujian, $dosenProfileId, $keputusan, $reviewNote): array {
            $locked = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->is_hasil_terkunci, 409, 'Hasil ujian sudah dikunci permanen.');
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);
            abort_unless($locked->file_revisi_mahasiswa || $locked->link_revisi_mahasiswa, 422, 'Mahasiswa belum mengirim berkas perbaikan revisi.');

            $ta = $locked->tugasAkhir;
            $statusVal = $keputusan === 'perlu_perbaikan' ? 'perlu_perbaikan' : 'disetujui';
            $updates = [];

            if ((int) $locked->dosen_penguji_1_id === $dosenProfileId) {
                $updates['acc_revisi_penguji_1'] = $statusVal;
                if ($reviewNote !== null && $reviewNote !== '') {
                    $updates['catatan_revisi_penguji_1'] = $reviewNote;
                }
            }

            if ((int) $locked->dosen_penguji_2_id === $dosenProfileId) {
                $updates['acc_revisi_penguji_2'] = $statusVal;
                if ($reviewNote !== null && $reviewNote !== '') {
                    $updates['catatan_revisi_penguji_2'] = $reviewNote;
                }
            }

            if ($ta && in_array($dosenProfileId, array_filter([(int) $ta->dosen_pembimbing_1_id, (int) $ta->dosen_pembimbing_2_id]), true)) {
                $updates['acc_revisi_pembimbing'] = $statusVal;
                if ($reviewNote !== null && $reviewNote !== '') {
                    $updates['catatan_revisi_pembimbing'] = $reviewNote;
                }
            }

            abort_if($updates === [], 403, 'Anda tidak memiliki peran penguji atau pembimbing pada ujian ini.');

            if ($keputusan === 'perlu_perbaikan') {
                $updates['catatan_revisi_penguji'] = $reviewNote ?: $locked->catatan_revisi_penguji;
                $locked->update($updates);

                return ['finalized' => false, 'rejected' => true];
            }

            $locked->fill($updates);
            if ($locked->allRevisionPartiesApproved()) {
                $updates['status_ujian'] = 'lulus';
                $updates['status_revisi'] = 'revisi_disetujui';
                $updates['is_hasil_terkunci'] = true;
                if ($reviewNote) {
                    $updates['catatan_revisi_penguji'] = $reviewNote;
                }
                $locked->update($updates);

                $progression = $this->progressionForStage($locked->jenis_ujian);
                if ($progression && $ta) {
                    $ta->update($progression);
                }

                return ['finalized' => true, 'rejected' => false];
            }

            $locked->update($updates);

            return ['finalized' => false, 'rejected' => false];
        });
    }

    /** @deprecated Gunakan reviewRevision() untuk alur persetujuan 3 pihak. */
    public function approveRevision(UjianTa $ujian, ?string $reviewNote): void
    {
        $reviewerId = (int) ($ujian->dosen_penguji_1_id ?: $ujian->dosen_penguji_2_id);
        $this->reviewRevision($ujian, $reviewerId, 'revisi_disetujui', $reviewNote);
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

    /**
     * Cek bentrok jadwal menyeluruh: Ruangan + 2 Dosen Penguji + Dosen Pembimbing 1 & 2.
     */
    private function scheduleConflict(
        UjianTa $ujian,
        string $date,
        string $start,
        string $end,
        ?string $room,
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

        $activeStatuses = ['diajukan', 'terjadwal', 'selesai', 'lulus'];

        if ($room !== null && trim($room) !== '') {
            $roomConflict = UjianTa::where('id', '!=', $ujian->id)
                ->whereDate('tanggal_ujian', $date)
                ->where('ruangan', $room)
                ->whereNotNull('jam_mulai')
                ->whereNotNull('jam_selesai')
                ->whereIn('status_ujian', $activeStatuses)
                ->where('jam_mulai', '<', $end)
                ->where('jam_selesai', '>', $start)
                ->first();
            if ($roomConflict) {
                return "Bentrok ruangan: {$room} sudah digunakan pada tanggal tersebut pukul ".substr($roomConflict->jam_mulai, 0, 5)
                    .' - '.substr($roomConflict->jam_selesai, 0, 5).' WIB.';
            }
        }

        $involvedDosenIds = array_values(array_unique(array_filter(array_merge(
            [$examiner1, $examiner2],
            $supervisors
        ))));

        if ($involvedDosenIds !== []) {
            $dosenConflict = UjianTa::where('id', '!=', $ujian->id)
                ->whereDate('tanggal_ujian', $date)
                ->whereNotNull('jam_mulai')
                ->whereNotNull('jam_selesai')
                ->whereIn('status_ujian', $activeStatuses)
                ->where('jam_mulai', '<', $end)
                ->where('jam_selesai', '>', $start)
                ->where(function ($query) use ($involvedDosenIds): void {
                    $query->whereIn('dosen_penguji_1_id', $involvedDosenIds)
                        ->orWhereIn('dosen_penguji_2_id', $involvedDosenIds)
                        ->orWhereHas('tugasAkhir', function ($taQ) use ($involvedDosenIds): void {
                            $taQ->whereIn('dosen_pembimbing_1_id', $involvedDosenIds)
                                ->orWhereIn('dosen_pembimbing_2_id', $involvedDosenIds);
                        });
                })
                ->first();

            if ($dosenConflict) {
                return 'Bentrok jadwal dosen: Salah satu dosen penguji atau pembimbing sudah memiliki jadwal seminar/sidang lain pada rentang waktu yang sama ('
                    .substr($dosenConflict->jam_mulai, 0, 5).' - '.substr($dosenConflict->jam_selesai, 0, 5).' WIB).';
            }
        }

        return null;
    }
}
