<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
use App\Models\UjianTa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdiIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createDosen(string $prodi, string $kode, string $nidn, bool $isKoordinator = false): User
    {
        $user = User::factory()->create([
            'name' => 'Dosen '.$kode,
            'role' => 'dosen',
        ]);

        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => $kode,
            'prodi' => $prodi,
            'is_koordinator_ta' => $isKoordinator,
        ]);

        return $user;
    }

    private function createMahasiswa(string $prodi, string $nim, bool $isTa = true, int $angkatan = 2023): User
    {
        $user = User::factory()->create([
            'name' => 'Mahasiswa '.$nim,
            'role' => 'mahasiswa',
        ]);

        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => $prodi,
            'angkatan' => $angkatan,
            'is_ta' => $isTa,
        ]);

        return $user;
    }

    public function test_batch_ta_prodi_is_auto_filled_from_koordinator_and_seeded_correctly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA 25/26',
            'prodi' => 'S1 Sistem Informasi',
        ]);
        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $koorIf = $this->createDosen('S1 Informatika', 'KIF', '0188000001', true);
        $koorTe = $this->createDosen('S1 Teknik Elektro', 'KTE', '0188000002', true);

        $this->actingAs($koorIf)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'TA IF 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-IF01',
                'prodi' => 'S1 Sistem Informasi', // harus diabaikan & diambil dari prodi Koordinator IF
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $this->actingAs($koorTe)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'TA TE 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-TE01',
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA IF 2026/2027',
            'prodi' => 'S1 Informatika',
        ]);
        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA TE 2026/2027',
            'prodi' => 'S1 Teknik Elektro',
        ]);
    }

    public function test_students_only_see_and_can_enroll_in_their_own_prodi_room(): void
    {
        $this->withoutVite();

        $koorSi = $this->createDosen('S1 Sistem Informasi', 'KSI', '0188000101', true);
        $koorIf = $this->createDosen('S1 Informatika', 'KIF', '0188000102', true);

        $batchSi = BatchTa::create([
            'nama' => 'TA SI 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SI11',
            'created_by' => $koorSi->id,
        ]);

        $batchIf = BatchTa::create([
            'nama' => 'TA IF 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Informatika',
            'enroll_key' => 'TA2627-IF11',
            'created_by' => $koorIf->id,
        ]);

        $mhsSi = $this->createMahasiswa('S1 Sistem Informasi', '12S23001', true);

        $this->actingAs($mhsSi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('TA SI 2026/2027')
            ->assertDontSee('TA IF 2026/2027');

        $this->actingAs($mhsSi)
            ->get(route('batch.enroll.form', $batchIf))
            ->assertForbidden();

        $this->actingAs($mhsSi)
            ->post(route('batch.enroll', $batchIf), [
                'enroll_key' => 'TA2627-IF11',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('batch_enrollments', 0);

        $this->actingAs($mhsSi)
            ->post(route('batch.enroll', $batchSi), [
                'enroll_key' => 'TA2627-SI11',
            ])
            ->assertRedirect(route('batch.enroll.form', $batchSi));

        $this->assertDatabaseHas('batch_enrollments', [
            'batch_ta_id' => $batchSi->id,
            'mahasiswa_id' => $mhsSi->mahasiswaProfile->id,
        ]);
    }

    public function test_non_eligible_student_cannot_see_or_enroll_in_any_ta_room(): void
    {
        $this->withoutVite();

        $koorSi = $this->createDosen('S1 Sistem Informasi', 'KSI', '0188000201', true);
        $batchSi = BatchTa::create([
            'nama' => 'TA SI Terbuka',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SI22',
            'created_by' => $koorSi->id,
        ]);

        $mhsTingkat3 = $this->createMahasiswa('S1 Sistem Informasi', '12S24001', false, 2024);

        $this->actingAs($mhsTingkat3)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akses Ruang Tugas Akhir Belum Dibuka')
            ->assertDontSee('TA SI Terbuka')
            ->assertDontSee('Ruang yang dibuka');

        $this->actingAs($mhsTingkat3)
            ->get(route('batch.enroll.form', $batchSi))
            ->assertForbidden();

        $this->actingAs($mhsTingkat3)
            ->post(route('batch.enroll', $batchSi), [
                'enroll_key' => 'TA2627-SI22',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('batch_enrollments', 0);
    }

    public function test_koordinator_ownership_supports_same_prodi_handover_and_blocks_cross_prodi(): void
    {
        $koorSiLama = $this->createDosen('S1 Sistem Informasi', 'KS1', '0188000301', false);
        $koorSiBaru = $this->createDosen('S1 Sistem Informasi', 'KS2', '0188000302', true);
        $koorIf = $this->createDosen('S1 Informatika', 'KIF', '0188000303', true);

        $batchAktifSi = BatchTa::create([
            'nama' => 'TA SI Aktif',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SI33',
            'created_by' => $koorSiLama->id,
        ]);

        $batchArsipSi = BatchTa::create([
            'nama' => 'TA SI Arsip',
            'tahun_ajaran' => '2025/2026',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => null,
            'created_by' => $koorSiLama->id,
        ]);

        $this->assertTrue($batchAktifSi->isManagedBy($koorSiBaru));
        $this->assertFalse($batchArsipSi->isManagedBy($koorSiBaru));
        $this->assertFalse($batchAktifSi->isManagedBy($koorIf));
        $this->assertFalse($batchArsipSi->isManagedBy($koorIf));

        $this->actingAs($koorSiBaru)
            ->get(route('koordinator.batch-ta.edit', $batchAktifSi))
            ->assertOk();

        $this->actingAs($koorIf)
            ->get(route('koordinator.batch-ta.edit', $batchAktifSi))
            ->assertForbidden();
    }

    public function test_cross_prodi_lecturer_can_filter_rooms_by_prodi_with_read_only_access(): void
    {
        $this->withoutVite();

        $koorSi = $this->createDosen('S1 Sistem Informasi', 'KSI', '0188000401', true);
        $koorIf = $this->createDosen('S1 Informatika', 'KIF', '0188000402', true);
        $koorTe = $this->createDosen('S1 Teknik Elektro', 'KTE', '0188000403', true);
        $dosenLintas = $this->createDosen('S1 Sistem Informasi', 'MES', '0188000404', false);

        BatchTa::create([
            'nama' => 'Ruang SI 2627',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SIFL',
            'created_by' => $koorSi->id,
        ]);
        $batchIf = BatchTa::create([
            'nama' => 'Ruang IF 2627',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Informatika',
            'enroll_key' => 'TA2627-IFFL',
            'created_by' => $koorIf->id,
        ]);
        BatchTa::create([
            'nama' => 'Ruang TE 2627',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Teknik Elektro',
            'enroll_key' => 'TA2627-TEFL',
            'created_by' => $koorTe->id,
        ]);

        $this->actingAs($dosenLintas)
            ->get(route('koordinator.batch-ta.index'))
            ->assertOk()
            ->assertSee('Ruang SI 2627')
            ->assertSee('Ruang IF 2627')
            ->assertSee('Ruang TE 2627')
            ->assertSee('S1 Sistem Informasi')
            ->assertSee('S1 Informatika')
            ->assertSee('S1 Teknik Elektro');

        $this->actingAs($dosenLintas)
            ->get(route('koordinator.batch-ta.index', ['prodi' => 'S1 Informatika']))
            ->assertOk()
            ->assertSee('Ruang IF 2627')
            ->assertDontSee('Ruang SI 2627')
            ->assertDontSee('Ruang TE 2627')
            ->assertDontSee(route('koordinator.batch-ta.edit', $batchIf), false);
    }

    public function test_koordinator_cannot_decide_change_request_or_verify_exam_for_other_prodi(): void
    {
        $koorSi = $this->createDosen('S1 Sistem Informasi', 'KSI', '0188000501', true);
        $koorIf = $this->createDosen('S1 Informatika', 'KIF', '0188000502', true);
        $dosenP1 = $this->createDosen('S1 Sistem Informasi', 'DP1', '0188000503', false);
        $mhsSi = $this->createMahasiswa('S1 Sistem Informasi', '12S23055', true);

        $batchSi = BatchTa::create([
            'nama' => 'TA SI 2627',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SI55',
            'created_by' => $koorSi->id,
        ]);

        $taSi = TugasAkhir::create([
            'batch_ta_id' => $batchSi->id,
            'mahasiswa_id' => $mhsSi->mahasiswaProfile->id,
            'dosen_pembimbing_1_id' => $dosenP1->dosenProfile->id,
            'judul' => 'TA Sistem Informasi',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);

        $taLegacySi = TugasAkhir::create([
            'batch_ta_id' => null,
            'mahasiswa_id' => $this->createMahasiswa('S1 Sistem Informasi', '12S23056', true)->mahasiswaProfile->id,
            'dosen_pembimbing_1_id' => $koorIf->dosenProfile->id, // Koordinator IF kebetulan jadi pembimbing TA SI
            'judul' => 'TA SI Legacy Dibimbing Dosen IF',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);

        $changeReq = TugasAkhirChangeRequest::create([
            'tugas_akhir_id' => $taSi->id,
            'jenis_perubahan' => 'judul',
            'judul_lama' => 'TA Sistem Informasi',
            'judul_baru' => 'TA Sistem Informasi Baru',
            'alasan' => 'Penyesuaian ruang lingkup penelitian.',
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($koorIf)
            ->patch(route('koordinator.perubahan-ta.decide', $changeReq), [
                'keputusan' => 'setuju',
            ])
            ->assertForbidden();

        $this->actingAs($koorIf)
            ->patch(route('koordinator.tugas-akhir.pembimbing.update', $taLegacySi), [
                'dosen_pembimbing_1_id' => $dosenP1->dosenProfile->id,
                'alasan' => 'Coba ubah lintas prodi.',
            ])
            ->assertForbidden();

        $ujianLegacySi = UjianTa::create([
            'tugas_akhir_id' => $taLegacySi->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/dummy-si.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'status_ujian' => 'diajukan',
        ]);

        // Sebagai Koordinator IF, tidak boleh verifikasi ujian SI
        $this->actingAs($koorIf)
            ->patch(route('ujian.verifikasi', $ujianLegacySi), [
                'action_role' => 'koordinator',
                'status_dokumen' => 'berkas_lengkap',
            ])
            ->assertForbidden();

        // Namun sebagai Dosen Pembimbing tim tsb, tetap boleh menyetujui Form Siap Maju
        $this->actingAs($koorIf)
            ->patch(route('ujian.verifikasi', $ujianLegacySi), [
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertRedirect();

        $this->assertSame('diizinkan', $ujianLegacySi->fresh()->status_persetujuan_pembimbing);
    }
}
