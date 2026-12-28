<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use App\Support\UjianCalendarPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UjianCalendarViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_presenter_maps_all_four_stages_room_codes_and_unscheduled_count(): void
    {
        $ta = $this->createTugasAkhirWithBatch();
        $baseDate = now()->addDays(5)->toDateString();

        $sempro = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/s1.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'terjadwal',
            'tanggal_ujian' => $baseDate,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'ruangan' => 'Ruang Sidang FITE GD 514',
        ]);

        $ta1 = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
            'file_persyaratan' => 'uploads/persyaratan/s2.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'terjadwal',
            'tanggal_ujian' => $baseDate,
            'link_zoom' => 'https://zoom.us/j/123456',
        ]);

        $semhas = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMHAS,
            'file_persyaratan' => 'uploads/persyaratan/s3.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'revisi',
            'tanggal_ujian' => $baseDate,
        ]);

        $sidang = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'uploads/persyaratan/s4.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
            'nilai_angka' => 87.5,
            'nilai_huruf' => 'A',
            'tanggal_ujian' => $baseDate,
            'ruangan' => 'Auditorium Utama',
        ]);

        $unscheduled = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/s5.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'status_ujian' => 'diajukan',
        ]);

        $collection = collect([$sempro, $ta1, $semhas, $sidang, $unscheduled])->each->load([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'tugasAkhir.pembimbing1.user',
            'tugasAkhir.pembimbing2.user',
            'penguji1.user',
            'penguji2.user',
        ]);

        $events = UjianCalendarPresenter::buildEvents($collection, fn () => ['type' => 'none', 'label' => '', 'payload' => null]);

        $this->assertCount(4, $events);
        $this->assertSame(1, UjianCalendarPresenter::countUnscheduled($collection));

        $byJenis = collect($events)->keyBy('jenis_ujian');
        $this->assertSame('blue', $byJenis[UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL]['theme']);
        $this->assertSame('GD 514', $byJenis[UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL]['ruang_kode']);
        $this->assertSame('amber', $byJenis[UjianTa::JENIS_UJIAN_TA_1]['theme']);
        $this->assertSame('ZOOM', $byJenis[UjianTa::JENIS_UJIAN_TA_1]['ruang_kode']);
        $this->assertSame('coral', $byJenis[UjianTa::JENIS_UJIAN_SEMHAS]['theme']);
        $this->assertSame('TBD', $byJenis[UjianTa::JENIS_UJIAN_SEMHAS]['ruang_kode']);
        $this->assertSame('mint', $byJenis[UjianTa::JENIS_UJIAN_SIDANG_AKHIR]['theme']);
        $this->assertSame('87.5 (A)', $byJenis[UjianTa::JENIS_UJIAN_SIDANG_AKHIR]['nilai_text']);
    }

    public function test_baak_and_koordinator_see_table_and_calendar_switcher_on_ujian_page(): void
    {
        [$ta, $batch, $koordinator, $penguji1, $penguji2] = $this->createFullExamContext();

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/sempro.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $penguji1->id,
            'dosen_penguji_2_id' => $penguji2->id,
            'status_ujian' => 'terjadwal',
            'tanggal_ujian' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'ruangan' => 'Ruang Sidang FITE GD 514',
        ]);

        $baak = User::factory()->create(['role' => 'baak']);

        $baakResponse = $this->actingAs($baak)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Tabel')
            ->assertSee('Kalender')
            ->assertSee('application/json', false)
            ->assertSee('GD 514')
            ->assertSee('Kalender Penjadwalan BAAK')
            ->assertDontSee('Monitoring Jadwal &amp; Status', false);

        $baakHtmlWithoutScripts = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $baakResponse->getContent());
        $this->assertStringNotContainsString('get activeFilterCount()', (string) $baakHtmlWithoutScripts);
        $this->assertStringNotContainsString('this.todayStr', (string) $baakHtmlWithoutScripts);

        $koorResponse = $this->actingAs($koordinator)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Tabel')
            ->assertSee('Kalender')
            ->assertSee('application/json', false)
            ->assertSee('GD 514')
            ->assertSee('Kalender Seminar &amp; Sidang TA', false);

        $koorHtmlWithoutScripts = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $koorResponse->getContent());
        $this->assertStringNotContainsString('get activeFilterCount()', (string) $koorHtmlWithoutScripts);
        $this->assertStringNotContainsString('this.todayStr', (string) $koorHtmlWithoutScripts);

        $batchResponse = $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertOk()
            ->assertSee('Tabel')
            ->assertSee('Kalender')
            ->assertSee('application/json', false)
            ->assertSee('GD 514')
            ->assertSee('Kalender Seminar &amp; Sidang', false);

        $batchHtmlWithoutScripts = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $batchResponse->getContent());
        $this->assertStringNotContainsString('get activeFilterCount()', (string) $batchHtmlWithoutScripts);
    }

    private function createTugasAkhirWithBatch(): TugasAkhir
    {
        $koordinator = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $koordinator->id,
            'nidn' => 'KC'.$koordinator->id,
            'kode_dosen' => 'KC'.$koordinator->id,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
        ]);

        $batch = BatchTa::create([
            'nama' => 'TA Kalender Uji',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'CAL2627',
            'created_by' => $koordinator->id,
        ]);

        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S2390'.$student->id,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'judul' => 'Uji Kalender Agenda Seminar',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'fase' => 'sempro',
        ]);
        $ta->anggota()->attach($profile->id);

        return $ta;
    }

    private function createFullExamContext(): array
    {
        $koordinator = User::factory()->create(['role' => 'dosen']);
        $koorProfile = DosenProfile::create([
            'user_id' => $koordinator->id,
            'nidn' => 'KF'.$koordinator->id,
            'kode_dosen' => 'KF'.$koordinator->id,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
        ]);

        $p1User = User::factory()->create(['role' => 'dosen']);
        $p1 = DosenProfile::create([
            'user_id' => $p1User->id,
            'nidn' => 'P1'.$p1User->id,
            'kode_dosen' => 'P1'.$p1User->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $p2User = User::factory()->create(['role' => 'dosen']);
        $p2 = DosenProfile::create([
            'user_id' => $p2User->id,
            'nidn' => 'P2'.$p2User->id,
            'kode_dosen' => 'P2'.$p2User->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $batch = BatchTa::create([
            'nama' => 'TA 2026/2027 Kalender',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'KALD26',
            'created_by' => $koordinator->id,
        ]);

        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S2399'.$student->id,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $koorProfile->id,
            'judul' => 'Riset Kalender Agenda TA FITE',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'fase' => 'sempro',
        ]);
        $ta->anggota()->attach($profile->id);

        return [$ta, $batch, $koordinator, $p1, $p2];
    }
}
