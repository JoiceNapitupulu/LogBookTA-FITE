<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchUjianVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createDosen(string $name, string $kode, string $nidn, bool $isKoordinator = false): array
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'dosen',
        ]);

        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => $isKoordinator,
            'is_kaprodi' => false,
        ]);

        return [$user, $profile];
    }

    private function createStudentTaInBatch(
        BatchTa $batch,
        DosenProfile $pembimbing1,
        string $name,
        string $nim,
        string $judul
    ): array {
        $studentUser = User::factory()->create([
            'name' => $name,
            'role' => 'mahasiswa',
        ]);

        $profile = MahasiswaProfile::create([
            'user_id' => $studentUser->id,
            'nim' => $nim,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $pembimbing1->id,
            'judul' => $judul,
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => $batch->tahun_ajaran,
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $profile->id,
        ]);

        $ujian = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'uploads/persyaratan/test.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'batch_pengajuan' => 1,
            'status_ujian' => 'diajukan',
        ]);

        return [$studentUser, $ta, $ujian];
    }

    public function test_batch_ujian_page_isolates_exams_per_batch_and_blocks_cross_batch_verification_with_404(): void
    {
        $this->withoutVite();
        [$koor, $koorProfile] = $this->createDosen('Koordinator Aktif', 'KTA', '0199006001', true);
        [, $dosenLain] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006002', false);

        $batchA = BatchTa::create([
            'nama' => 'Ruang Ujian A',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-UJA1',
            'created_by' => $koor->id,
        ]);

        $batchB = BatchTa::create([
            'nama' => 'Ruang Ujian B',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-UJB1',
            'created_by' => $koor->id,
        ]);

        [, , $ujianA] = $this->createStudentTaInBatch($batchA, $dosenLain, 'Mhs Ruang A', '12S23101', 'Judul Ujian A');
        [, , $ujianB] = $this->createStudentTaInBatch($batchB, $koorProfile, 'Mhs Ruang B', '12S23102', 'Judul Ujian B');

        $this->actingAs($koor)
            ->get(route('koordinator.batch-ta.ujian.index', $batchA))
            ->assertOk()
            ->assertSee('Mhs Ruang A')
            ->assertDontSee('Mhs Ruang B');

        // Anti-IDOR lintas batch: PATCH ujian milik Batch B via URL Batch A -> 404
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batchA->id, 'ujian' => $ujianB->id]), [
                'status_dokumen' => 'berkas_lengkap',
                'catatan_verifikasi_ta' => 'Coba lintas batch',
            ])
            ->assertNotFound();

        $this->assertSame('menunggu_verifikasi', $ujianB->fresh()->status_dokumen);
        $this->assertSame('menunggu_verifikasi', $ujianA->fresh()->status_dokumen);
    }

    public function test_managing_coordinator_verifies_documents_only_without_modifying_supervisor_approval(): void
    {
        [$koor, $koorProfile] = $this->createDosen('Koordinator Pembimbing', 'KPB', '0199006101', true);
        [, $penguji1] = $this->createDosen('Penguji Satu', 'PG1', '0199006102', false);
        [, $penguji2] = $this->createDosen('Penguji Dua', 'PG2', '0199006103', false);
        $batch = BatchTa::create([
            'nama' => 'Ruang TA 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-VRF1',
            'created_by' => $koor->id,
        ]);

        // Koordinator sekaligus Pembimbing 1 tim ini
        [, , $ujian] = $this->createStudentTaInBatch($batch, $koorProfile, 'Mhs Bimbingan Koor', '12S23111', 'Judul Tim Koor');
        $ujian->update(['status_persetujuan_pembimbing' => 'diizinkan']);

        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'status_dokumen' => 'berkas_lengkap',
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
                'catatan_verifikasi_ta' => 'Berkas fisik & digital lengkap.',
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertRedirect(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('berkas_lengkap', $ujian->status_dokumen);
        $this->assertSame('Berkas fisik & digital lengkap.', $ujian->catatan_verifikasi_ta);
        $this->assertSame($koor->id, $ujian->verified_by_ta_id);
        $this->assertSame($penguji1->id, $ujian->dosen_penguji_1_id);
        $this->assertSame($penguji2->id, $ujian->dosen_penguji_2_id);
        // Persetujuan pembimbing tetap tidak berubah karena diproses terpisah di /ujian
        $this->assertSame('diizinkan', $ujian->status_persetujuan_pembimbing);
    }

    public function test_non_manager_koordinator_sees_read_only_batch_ujian_and_gets_403_on_verification_while_retaining_supervisor_role_on_ujian(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $activeKoor = User::where('email', 'dosen1@del.ac.id')->firstOrFail(); // Chandro: pengelola TA 2026/2027, pembimbing Samuel dkk di TA 25/26
        $ta2526 = BatchTa::where('nama', 'TA 25/26')->firstOrFail();
        $ujianSamuel = UjianTa::where('jenis_ujian', UjianTa::JENIS_UJIAN_TA_1)
            ->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $activeKoor->dosenProfile->id))
            ->firstOrFail();
        $ujianSamuel->update([
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'persetujuan_pembimbing_1' => 'menunggu_verifikasi',
            'persetujuan_pembimbing_2' => 'menunggu_verifikasi',
        ]);

        // 1. Pada TA 25/26 (pengelola: Samuel Indra Gunawan), Chandro melihat halaman ujian dalam mode Read-Only
        $this->actingAs($activeKoor)
            ->get(route('koordinator.batch-ta.ujian.index', $ta2526))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertSee('Daftar Ujian TA')
            ->assertDontSee('Simpan Verifikasi Berkas')
            ->assertDontSee('Aksi Koordinator');

        // 2. Mutasi verifikasi berkas pada TA 25/26 ditolak 403
        $this->actingAs($activeKoor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $ta2526->id, 'ujian' => $ujianSamuel->id]), [
                'status_dokumen' => 'berkas_lengkap',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_verifikasi', $ujianSamuel->fresh()->status_dokumen);

        // 3. Pada /ujian, koordinator tetap dapat melihat seluruh antrean, termasuk Andreas,
        //    sekaligus mempertahankan daftar bimbingan Samuel untuk keputusan Form Siap Maju.
        $this->actingAs($activeKoor)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Persetujuan Pembimbing')
            ->assertSee('Samuel Siahaan')
            ->assertSee('Buka Ruang &amp; Periode TA', false)
            ->assertSee('Andreas Nababan');

        $this->actingAs($activeKoor)
            ->patch(route('ujian.verifikasi', $ujianSamuel), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'catatan_persetujuan_pembimbing' => 'Siap maju seminar TA 1.',
                'status_dokumen' => 'berkas_lengkap', // harus diabaikan
            ])
            ->assertSessionHas('success');

        $ujianSamuel->refresh();
        $this->assertSame('menunggu_verifikasi', $ujianSamuel->status_persetujuan_pembimbing);
        $this->assertSame('diizinkan', $ujianSamuel->persetujuan_pembimbing_1);
        $this->assertSame('Siap maju seminar TA 1.', $ujianSamuel->catatan_persetujuan_pembimbing);
        $this->assertSame('menunggu_verifikasi', $ujianSamuel->status_dokumen);
    }

    public function test_separated_supervisor_and_coordinator_approvals_allow_baak_to_schedule_exam(): void
    {
        [$koor] = $this->createDosen('Koordinator TA', 'KTA', '0199006201', true);
        [$pembimbingUser, $pembimbingProfile] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006202', false);
        [, $penguji1] = $this->createDosen('Dosen Penguji 1', 'PJ1', '0199006203', false);
        [, $penguji2] = $this->createDosen('Dosen Penguji 2', 'PJ2', '0199006204', false);
        $baak = User::factory()->create(['role' => 'baak']);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Alur Lengkap',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-FULL',
            'created_by' => $koor->id,
        ]);

        [, , $ujian] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Alur Lengkap', '12S23120', 'Judul Alur Lengkap');

        // Langkah 1: Pembimbing menyetujui Form Siap Maju di /ujian
        $this->actingAs($pembimbingUser)
            ->patch(route('ujian.verifikasi', $ujian), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'catatan_persetujuan_pembimbing' => 'Layak maju seminar proposal.',
            ])
            ->assertSessionHas('success');

        // Langkah 2: Koordinator pengelola ruang memverifikasi berkas dan menetapkan 2 penguji
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'status_dokumen' => 'berkas_lengkap',
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
                'catatan_verifikasi_ta' => 'Bundel persyaratan lengkap.',
            ])
            ->assertSessionHas('success');

        // Langkah 3: BAAK menetapkan tanggal, ruangan, jam, dan Zoom (tidak dapat menimpa penguji dari Koordinator)
        [, $pengujiLain] = $this->createDosen('Dosen Penguji Lain', 'PJL', '0199006205', false);
        $this->actingAs($baak)
            ->patch(route('ujian.jadwal', $ujian), [
                'tanggal_ujian' => now()->addDays(7)->toDateString(),
                'dosen_penguji_1_id' => $pengujiLain->id, // harus diabaikan
                'ruangan' => 'Ruang Sidang FITE GD 514',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'link_zoom' => 'https://zoom.us/j/test-sidang-fite',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ujian_ta', [
            'id' => $ujian->id,
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $penguji1->id,
            'dosen_penguji_2_id' => $penguji2->id,
            'ruangan' => 'Ruang Sidang FITE GD 514',
            'status_ujian' => 'terjadwal',
        ]);
    }

    public function test_coordinator_cannot_mark_documents_complete_without_two_non_supervisor_examiners(): void
    {
        [$koor] = $this->createDosen('Koordinator TA', 'KTA', '0199006401', true);
        [, $pembimbingProfile] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006402', false);
        [, $penguji1] = $this->createDosen('Dosen Penguji 1', 'PJ1', '0199006403', false);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Validasi Penguji',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-VP01',
            'created_by' => $koor->id,
        ]);

        [, , $ujian] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Uji Penguji', '12S23140', 'Judul Uji Penguji');
        $ujian->update(['status_persetujuan_pembimbing' => 'diizinkan']);

        // Tanpa 2 penguji -> ditolak validasi
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'status_dokumen' => 'berkas_lengkap',
            ])
            ->assertSessionHasErrors(['dosen_penguji_1_id', 'dosen_penguji_2_id']);

        // Pembimbing ditunjuk sebagai penguji -> ditolak validasi
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'status_dokumen' => 'berkas_lengkap',
                'dosen_penguji_1_id' => $pembimbingProfile->id,
                'dosen_penguji_2_id' => $penguji1->id,
            ])
            ->assertSessionHasErrors(['dosen_penguji_1_id']);

        $this->assertSame('menunggu_verifikasi', $ujian->fresh()->status_dokumen);
    }

    public function test_baak_cannot_schedule_exam_before_coordinator_assigns_two_examiners(): void
    {
        [, $pembimbingProfile] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006501', false);
        [$koor] = $this->createDosen('Koordinator TA', 'KTA', '0199006502', true);
        $baak = User::factory()->create(['role' => 'baak']);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Belum Penguji',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-BP01',
            'created_by' => $koor->id,
        ]);

        [, , $ujian] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Tanpa Penguji', '12S23150', 'Judul Tanpa Penguji');
        $ujian->update([
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_dokumen' => 'berkas_lengkap',
        ]);

        $this->actingAs($baak)
            ->patch(route('ujian.jadwal', $ujian), [
                'tanggal_ujian' => now()->addDays(5)->toDateString(),
                'ruangan' => 'Ruang Sidang FITE GD 514',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ])
            ->assertSessionHas('error', 'Penetapan jadwal gagal: 2 Dosen Penguji belum ditetapkan oleh Koordinator TA.');

        $this->assertNull($ujian->fresh()->tanggal_ujian);
        $this->assertSame('diajukan', $ujian->fresh()->status_ujian);
    }

    public function test_lecturer_and_coordinator_sidebar_displays_seminar_dan_sidang_ta_label(): void
    {
        $this->withoutVite();
        [$koor] = $this->createDosen('Koordinator Sidebar', 'KSB', '0199006601', true);
        [$dosenBiasa] = $this->createDosen('Dosen Sidebar', 'DSB', '0199006602', false);

        foreach ([$koor, $dosenBiasa] as $actor) {
            $this->actingAs($actor)
                ->get(route('ujian.index'))
                ->assertOk()
                ->assertSee('Seminar &amp; Sidang TA', false)
                ->assertDontSee('Persetujuan Seminar');
        }
    }

    public function test_non_koordinator_roles_receive_403_on_batch_ujian_routes(): void
    {
        [$koor] = $this->createDosen('Koordinator TA', 'KTA', '0199006301', true);
        [$dosenBiasa, $dosenProfile] = $this->createDosen('Dosen Biasa', 'DSN', '0199006302', false);
        $baak = User::factory()->create(['role' => 'baak']);
        $taUser = User::factory()->create(['role' => 'teaching_assistant']);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Proteksi Ujian',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PRTU',
            'created_by' => $koor->id,
        ]);

        [$mhsUser, , $ujian] = $this->createStudentTaInBatch($batch, $dosenProfile, 'Mhs Proteksi', '12S23130', 'Judul Proteksi');

        // Dosen biasa dapat melihat daftar ujian dalam mode Hanya Lihat (200 OK), tapi dilarang memverifikasi berkas (403)
        $this->actingAs($dosenBiasa)
            ->get(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertOk()
            ->assertSee('Hanya Lihat');

        $this->actingAs($dosenBiasa)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'status_dokumen' => 'berkas_lengkap',
            ])
            ->assertForbidden();

        foreach ([$mhsUser, $baak, $taUser] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('koordinator.batch-ta.ujian.index', $batch))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                    'status_dokumen' => 'berkas_lengkap',
                ])
                ->assertForbidden();
        }
    }
}
