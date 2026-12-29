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
use Illuminate\Support\Facades\Storage;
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
                'catatan_verifikasi_ta' => 'Coba lintas batch',
            ])
            ->assertNotFound();

        $this->assertNull($ujianB->fresh()->dosen_penguji_1_id);
        $this->assertNull($ujianA->fresh()->dosen_penguji_1_id);
    }

    public function test_managing_coordinator_assigns_two_examiners_without_modifying_supervisor_approval(): void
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
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
                'catatan_verifikasi_ta' => 'Dewan penguji tetap telah ditunjuk.',
            ])
            ->assertRedirect(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('berkas_lengkap', $ujian->status_dokumen);
        $this->assertSame('Dewan penguji tetap telah ditunjuk.', $ujian->catatan_verifikasi_ta);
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
            'status_ujian' => 'diajukan',
        ]);

        // 1. Pada TA 25/26 (pengelola: Samuel Indra Gunawan), Chandro melihat halaman ujian dalam mode Read-Only
        $this->actingAs($activeKoor)
            ->get(route('koordinator.batch-ta.ujian.index', $ta2526))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertSee('Seminar &amp; Sidang TA', false)
            ->assertDontSee('Tetapkan 2 Dosen Penguji')
            ->assertDontSee('Aksi Koordinator');

        // 2. Mutasi penetapan penguji pada TA 25/26 ditolak 403
        $this->actingAs($activeKoor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $ta2526->id, 'ujian' => $ujianSamuel->id]), [
                'dosen_penguji_1_id' => $activeKoor->dosenProfile->id,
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
            ->assertSee(route('koordinator.batch-ta.index'), false)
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

        // Langkah 2: Koordinator pengelola ruang menetapkan 2 penguji tetap
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
                'catatan_verifikasi_ta' => 'Penguji tetap ditunjuk.',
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

    public function test_coordinator_cannot_assign_examiners_without_supervisor_approval_or_with_supervisors(): void
    {
        [$koor] = $this->createDosen('Koordinator TA', 'KTA', '0199006401', true);
        [, $pembimbingProfile] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006402', false);
        [, $penguji1] = $this->createDosen('Dosen Penguji 1', 'PJ1', '0199006403', false);
        [, $penguji2] = $this->createDosen('Dosen Penguji 2', 'PJ2', '0199006404', false);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Validasi Penguji',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-VP01',
            'created_by' => $koor->id,
        ]);

        [, , $ujian] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Uji Penguji', '12S23140', 'Judul Uji Penguji');

        // Sebelum pembimbing ACC -> ditolak validasi
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
            ])
            ->assertSessionHasErrors(['dosen_penguji_1_id']);

        $ujian->update(['status_persetujuan_pembimbing' => 'diizinkan']);

        // Tanpa 2 penguji -> ditolak validasi
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [])
            ->assertSessionHasErrors(['dosen_penguji_1_id', 'dosen_penguji_2_id']);

        // Pembimbing ditunjuk sebagai penguji -> ditolak validasi
        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujian->id]), [
                'dosen_penguji_1_id' => $pembimbingProfile->id,
                'dosen_penguji_2_id' => $penguji1->id,
            ])
            ->assertSessionHasErrors(['dosen_penguji_1_id']);

        $this->assertNull($ujian->fresh()->dosen_penguji_1_id);
    }

    public function test_examiners_assigned_at_sempro_automatically_carry_over_to_subsequent_stages(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        [$koor] = $this->createDosen('Koordinator Tetap', 'KTT', '0199006701', true);
        [$pembimbingUser, $pembimbingProfile] = $this->createDosen('Pembimbing Tetap', 'PBT', '0199006702', false);
        [, $penguji1] = $this->createDosen('Penguji Tetap 1', 'PT1', '0199006703', false);
        [, $penguji2] = $this->createDosen('Penguji Tetap 2', 'PT2', '0199006704', false);
        $baak = User::factory()->create(['role' => 'baak']);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Penguji Tetap',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PT01',
            'created_by' => $koor->id,
            'min_logbook_approved' => 1,
        ]);

        [$mhsUser, $ta, $sempro] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Penguji Tetap', '12S23170', 'Judul Penguji Tetap');

        // 1. Sempro: Pembimbing ACC -> Koordinator tetapkan P1 & P2 -> BAAK jadwalkan -> Lulus
        $this->actingAs($pembimbingUser)
            ->patch(route('ujian.verifikasi', $sempro), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertSessionHas('success');

        $this->actingAs($koor)
            ->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $sempro->id]), [
                'dosen_penguji_1_id' => $penguji1->id,
                'dosen_penguji_2_id' => $penguji2->id,
            ])
            ->assertSessionHas('success');

        $sempro->update(['status_ujian' => 'lulus', 'tanggal_ujian' => now()->subDays(5)->toDateString()]);

        // Buat 3 logbook bab disetujui sebagai syarat TA 1
        foreach (['BAB 1', 'BAB 2', 'BAB 3'] as $idx => $bab) {
            $ta->logbooks()->create([
                'tanggal' => now()->subDays($idx + 1)->toDateString(),
                'bab_progress' => $bab,
                'bab_progresses' => [$bab],
                'deskripsi_kegiatan' => 'Progres '.$bab,
                'status_verifikasi' => 'disetujui',
            ]);
        }

        // 2. Mahasiswa daftar TA 1 -> otomatis mewarisi P1 & P2 dari Sempro
        $this->actingAs($mhsUser)
            ->post(route('ujian.store'), [
                'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
                'file_persyaratan' => \Illuminate\Http\UploadedFile::fake()->create('ta1.pdf', 100, 'application/pdf'),
                'link_artefak' => 'https://drive.google.com/drive/folders/ta1-test',
                'konfirmasi_persetujuan_pembimbing' => '1',
            ])
            ->assertSessionHas('success');

        $ta1 = UjianTa::where('tugas_akhir_id', $ta->id)
            ->where('jenis_ujian', UjianTa::JENIS_UJIAN_TA_1)
            ->firstOrFail();

        $this->assertSame($penguji1->id, $ta1->dosen_penguji_1_id);
        $this->assertSame($penguji2->id, $ta1->dosen_penguji_2_id);

        // 3. Pembimbing ACC TA 1 -> langsung siap dijadwalkan BAAK tanpa Koordinator menetapkan ulang!
        $this->actingAs($pembimbingUser)
            ->patch(route('ujian.verifikasi', $ta1), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertSessionHas('success');

        $this->actingAs($baak)
            ->patch(route('ujian.jadwal', $ta1), [
                'tanggal_ujian' => now()->addDays(10)->toDateString(),
                'ruangan' => 'Ruang Sidang FITE GD 514',
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
            ])
            ->assertSessionHas('success');

        $ta1->refresh();
        $this->assertSame('terjadwal', $ta1->status_ujian);
        $this->assertSame($penguji1->id, $ta1->dosen_penguji_1_id);
        $this->assertSame($penguji2->id, $ta1->dosen_penguji_2_id);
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

    public function test_ujian_berkas_endpoint_serves_inline_with_proper_rbac(): void
    {
        Storage::fake('public');

        [$koorSi] = $this->createDosen('Koordinator SI', 'KSI', '0199006501', true);
        [$pembimbingUser, $pembimbingProfile] = $this->createDosen('Dosen Pembimbing', 'DPB', '0199006502', false);
        [$pengujiUser, $pengujiProfile] = $this->createDosen('Dosen Penguji', 'DPJ', '0199006503', false);

        $koorIf = User::factory()->create(['name' => 'Koordinator IF', 'role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $koorIf->id,
            'nidn' => '0199006504',
            'kode_dosen' => 'KIF',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
            'is_kaprodi' => false,
        ]);

        $baak = User::factory()->create(['role' => 'baak']);

        $batch = BatchTa::create([
            'nama' => 'Ruang TA Berkas',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-BRK1',
            'created_by' => $koorSi->id,
        ]);

        [$mhsUser, , $ujian] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Pemilik', '12S23150', 'Judul Berkas');
        [$mhsLain] = $this->createStudentTaInBatch($batch, $pembimbingProfile, 'Mhs Lain', '12S23151', 'Judul Lain');

        $pdfPath = 'uploads/persyaratan/naskah-uji.pdf';
        Storage::disk('public')->put($pdfPath, '%PDF-1.4 sample content');
        $ujian->update([
            'file_persyaratan' => $pdfPath,
            'dosen_penguji_1_id' => $pengujiProfile->id,
        ]);

        $url = route('ujian.berkas', [$ujian, 'naskah']);

        // Halaman /ujian merender tautan endpoint terautentikasi (bukan /storage/...)
        $this->actingAs($mhsUser)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee($url, false);

        // Mahasiswa pemilik, Pembimbing, Penguji, Koordinator seprodi, dan BAAK dapat mengakses (200 inline)
        foreach ([$mhsUser, $pembimbingUser, $pengujiUser, $koorSi, $baak] as $authorized) {
            $resp = $this->actingAs($authorized)->get($url)->assertOk();
            $this->assertStringContainsString('inline', (string) $resp->headers->get('Content-Disposition'));
        }

        // Mahasiswa lain dan Koordinator prodi lain ditolak (403)
        $this->actingAs($mhsLain)->get($url)->assertForbidden();
        $this->actingAs($koorIf)->get($url)->assertForbidden();
    }
}
