<?php

namespace App\Support;

use App\Models\UjianTa;

class UjianCalendarPresenter
{
    /**
     * Ubah koleksi UjianTa menjadi array event terstruktur untuk Kalender Agenda.
     *
     * @param  iterable<int, UjianTa>  $ujianCollection
     * @param  callable(UjianTa): array{type: string, label: string, payload: mixed}  $actionResolver
     * @return array<int, array<string, mixed>>
     */
    public static function buildEvents(iterable $ujianCollection, callable $actionResolver): array
    {
        $events = [];

        foreach ($ujianCollection as $item) {
            if (! $item->tanggal_ujian) {
                continue;
            }

            $ta = $item->tugasAkhir;
            $members = $ta && $ta->relationLoaded('anggota') && $ta->anggota->isNotEmpty()
                ? $ta->anggota
                : ($ta?->mahasiswa ? collect([$ta->mahasiswa]) : collect());

            $leadName = $members->first()?->user?->name ?? $ta?->mahasiswa?->user?->name ?? 'Mahasiswa';
            $anggotaCount = $members->count();
            $anggotaList = $members
                ->map(fn ($m) => trim(($m->user?->name ?? '-').($m->nim ? " ({$m->nim})" : '')))
                ->values()
                ->all();

            $mahasiswaNama = $anggotaCount > 1 ? "{$leadName} dkk" : $leadName;

            $pembimbing = collect([
                $ta?->pembimbing1?->user?->name,
                $ta?->pembimbing2?->user?->name,
            ])->filter()->values()->all();

            $penguji = [];
            if ($item->penguji1?->user?->name) {
                $penguji[] = 'P1: '.$item->penguji1->user->name;
            }
            if ($item->penguji2?->user?->name) {
                $penguji[] = 'P2: '.$item->penguji2->user->name;
            }

            $nilaiText = null;
            if ($item->nilai_angka !== null || $item->nilai_huruf) {
                $angka = $item->nilai_angka !== null ? number_format((float) $item->nilai_angka, 1) : '';
                $huruf = $item->nilai_huruf ? " ({$item->nilai_huruf})" : '';
                $nilaiText = trim($angka.$huruf);
            }

            $jamMulai = $item->jam_mulai ? substr((string) $item->jam_mulai, 0, 5) : null;
            $jamSelesai = $item->jam_selesai ? substr((string) $item->jam_selesai, 0, 5) : null;
            $jam = ($jamMulai && $jamSelesai)
                ? "{$jamMulai} - {$jamSelesai}"
                : ($jamMulai ?: 'Jam belum diatur');

            $events[] = [
                'id' => (int) $item->id,
                'date' => $item->tanggal_ujian->format('Y-m-d'),
                'year' => (int) $item->tanggal_ujian->year,
                'month' => (int) $item->tanggal_ujian->month,
                'day' => (int) $item->tanggal_ujian->day,
                'jenis_ujian' => (string) $item->jenis_ujian,
                'jenis_label' => (string) $item->jenis_ujian_label,
                'theme' => self::themeForStage((string) $item->jenis_ujian),
                'ruang_kode' => self::formatRoomCode($item->ruangan, $item->link_zoom),
                'ruang_nama' => $item->ruangan ?: ($item->link_zoom ? 'Online (Zoom)' : 'Ruangan belum ditetapkan'),
                'jam' => $jam,
                'mahasiswa_nama' => $mahasiswaNama,
                'anggota_list' => $anggotaList,
                'anggota_count' => $anggotaCount > 0 ? $anggotaCount : 1,
                'prodi' => (string) ($ta?->prodi ?? '-'),
                'judul' => (string) ($ta?->judul ?? '-'),
                'pembimbing' => $pembimbing,
                'penguji' => $penguji,
                'status_ujian' => (string) ($item->status_ujian ?? 'diajukan'),
                'status_label' => self::statusLabel((string) ($item->status_ujian ?? 'diajukan')),
                'cetak_h2_status' => (string) ($item->cetak_h2_status ?? 'belum_diminta'),
                'nilai_text' => $nilaiText,
                'is_hasil_terkunci' => (bool) $item->is_hasil_terkunci,
                'link_zoom' => $item->link_zoom,
                'action' => $actionResolver($item),
            ];
        }

        usort($events, fn (array $a, array $b) => [$a['date'], $a['jam'], $a['id']] <=> [$b['date'], $b['jam'], $b['id']]);

        return $events;
    }

    /**
     * Hitung jumlah pengajuan ujian yang belum memiliki tanggal pelaksanaan.
     *
     * @param  iterable<int, UjianTa>  $ujianCollection
     */
    public static function countUnscheduled(iterable $ujianCollection): int
    {
        $count = 0;
        foreach ($ujianCollection as $item) {
            if (! $item->tanggal_ujian) {
                $count++;
            }
        }

        return $count;
    }

    public static function themeForStage(string $jenisUjian): string
    {
        return match ($jenisUjian) {
            UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => 'blue',
            UjianTa::JENIS_UJIAN_TA_1 => 'amber',
            UjianTa::JENIS_UJIAN_SEMHAS => 'coral',
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR => 'mint',
            default => 'blue',
        };
    }

    public static function formatRoomCode(?string $ruangan, ?string $linkZoom = null): string
    {
        $trimmed = trim((string) $ruangan);
        if ($trimmed !== '') {
            if (preg_match('/\b(GD\s*\d+[A-Z]?|\d{3,4}[A-Z]?)\b/i', $trimmed, $matches)) {
                return strtoupper(preg_replace('/\s+/', ' ', trim($matches[1])) ?? $matches[1]);
            }

            return strtoupper(mb_substr($trimmed, 0, 6));
        }

        if (trim((string) $linkZoom) !== '') {
            return 'ZOOM';
        }

        return 'TBD';
    }

    public static function statusLabel(string $statusUjian): string
    {
        return match ($statusUjian) {
            'terjadwal' => 'Terjadwal',
            'lulus' => 'Lulus',
            'revisi' => 'Revisi',
            'tidak_lulus' => 'Tidak Lulus',
            'diajukan' => 'Diajukan',
            default => ucfirst(str_replace('_', ' ', $statusUjian)),
        };
    }
}
