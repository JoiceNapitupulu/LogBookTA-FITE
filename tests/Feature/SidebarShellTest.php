<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_baak_sidebar_shows_role_and_pending_schedule_badge(): void
    {
        $baak = User::factory()->create(['role' => 'baak']);
        [$ta, , $p1, $p2] = $this->createContext();

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/a.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $p1->id,
            'dosen_penguji_2_id' => $p2->id,
            'status_ujian' => 'diajukan',
        ]);

        $this->actingAs($baak)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('gh-nav-badge', false)
            ->assertSee('BAAK')
            ->assertSee('gh-account-card', false)
            ->assertSee('>1</span>', false);
    }

    public function test_teaching_assistant_sidebar_shows_pending_perpustakaan_clear_badge(): void
    {
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);
        [$ta] = $this->createContext();
        $ta->update([
            'status' => 'lulus_final',
            'fase' => 'selesai',
            'is_perpustakaan_clear' => false,
            'perpustakaan_clear_at' => null,
        ]);
        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'uploads/persyaratan/final.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
            'status_revisi' => 'tidak_ada',
            'is_hasil_terkunci' => true,
        ]);

        $this->actingAs($assistant)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee('Teaching Assistant')
            ->assertSee('gh-nav-badge', false)
            ->assertSee('>1</span>', false);
    }

    public function test_koordinator_sidebar_shows_pending_logbook_and_bimbingan_badges(): void
    {
        [$ta, $koordinator, , , $koorProfile] = $this->createContext();

        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => now()->toDateString(),
            'topik_progres' => 'Notula uji badge',
            'deskripsi_kegiatan' => 'Diskusi metodologi.',
            'notula_bimbingan' => 'Menunggu verifikasi.',
            'status_verifikasi' => 'pending',
        ]);

        JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $koorProfile->id,
            'inisiator' => 'mahasiswa',
            'topik_pembahasan' => 'Diskusi kesiapan bimbingan',
            'tanggal_waktu' => now()->addDays(2),
            'metode' => 'offline',
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($koordinator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Koordinator TA')
            ->assertSee('Seminar &amp; Sidang TA', false)
            ->assertSee('gh-nav-badge', false)
            ->assertDontSee('Persetujuan Seminar');
    }

    public function test_mahasiswa_sidebar_shows_mahasiswa_role_without_staff_menus(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S2388'.$student->id,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa')
            ->assertSee('Pustaka Arsip TA')
            ->assertDontSee('Kelola Koordinator');
    }

    public function test_baak_dashboard_shows_room_and_cetak_h2_summary_without_ta_verification_queue(): void
    {
        $baak = User::factory()->create(['role' => 'baak']);
        [$ta, , $p1, $p2] = $this->createContext();

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
            'file_persyaratan' => 'uploads/persyaratan/ta1.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $p1->id,
            'dosen_penguji_2_id' => $p2->id,
            'tanggal_ujian' => now()->addDays(4)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'ruangan' => 'Ruang Sidang FITE GD 514',
            'cetak_h2_status' => 'diminta',
            'status_ujian' => 'terjadwal',
        ]);

        $this->actingAs($baak)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Perlu Plot Ruangan')
            ->assertSee('Permintaan Cetak H-2')
            ->assertSee('Seminar Mendatang')
            ->assertSee('Total Terjadwal')
            ->assertSee('Jadwal Seminar &amp; Sidang Mendatang', false)
            ->assertSee('Antrean Tindakan BAAK')
            ->assertDontSee('Antrean Verifikasi Berkas (TA)');
    }

    public function test_ta_dashboard_shows_perpustakaan_clear_and_arsip_summary(): void
    {
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Clear Perpustakaan')
            ->assertSee('Siap Diarsipkan')
            ->assertSee('Total Arsip Digital')
            ->assertDontSee('Alokasi Ruangan Ujian (BAAK)');
    }

    private function createContext(): array
    {
        $koordinator = User::factory()->create(['role' => 'dosen']);
        $koorProfile = DosenProfile::create([
            'user_id' => $koordinator->id,
            'nidn' => 'SBK'.$koordinator->id,
            'kode_dosen' => 'SBK'.$koordinator->id,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
        ]);

        $p1User = User::factory()->create(['role' => 'dosen']);
        $p1 = DosenProfile::create([
            'user_id' => $p1User->id,
            'nidn' => 'SBP1'.$p1User->id,
            'kode_dosen' => 'SP1'.$p1User->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $p2User = User::factory()->create(['role' => 'dosen']);
        $p2 = DosenProfile::create([
            'user_id' => $p2User->id,
            'nidn' => 'SBP2'.$p2User->id,
            'kode_dosen' => 'SP2'.$p2User->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $batch = BatchTa::create([
            'nama' => 'TA Sidebar Uji',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'SBKEY1',
            'created_by' => $koordinator->id,
        ]);

        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S2377'.$student->id,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $koorProfile->id,
            'judul' => 'Uji Sidebar Shell',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'fase' => 'sempro',
        ]);
        $ta->anggota()->attach($profile->id);

        return [$ta, $koordinator, $p1, $p2, $koorProfile];
    }
}
