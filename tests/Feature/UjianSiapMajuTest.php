<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AcademicStatusNotification;
use Tests\TestCase;

class UjianSiapMajuTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_denial_records_feedback_and_blocks_scheduling(): void
    {
        [, $ta] = $this->createStudentWithTa();
        $coordinator = $this->createCoordinator();
        $ta->update(['dosen_pembimbing_1_id' => $coordinator->dosenProfile->id]);
        $baak = User::factory()->create(['role' => 'baak']);
        $ujian = $this->createExam($ta);

        $this->actingAs($coordinator)->patch(route('ujian.verifikasi', $ujian), [
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'tidak_diizinkan',
            'catatan_persetujuan_pembimbing' => 'Perbaiki bab pembahasan sesuai masukan pembimbing.',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('tidak_diizinkan', $ujian->status_persetujuan_pembimbing);
        $this->assertSame('Perbaiki bab pembahasan sesuai masukan pembimbing.', $ujian->catatan_persetujuan_pembimbing);
        $this->assertTrue($ujian->pengajuan_ulang_setelah->isFuture());

        $this->actingAs($baak)->patch(route('ujian.jadwal', $ujian))
            ->assertSessionHas('error');
    }

    public function test_reapplication_is_blocked_until_wait_period_ends_then_uses_batch_two(): void
    {
        Storage::fake('public');
        [$student, $ta] = $this->createStudentWithTa();
        $this->createApprovedLogbooks($ta, 8);
        $ujian = $this->createExam($ta, [
            'status_persetujuan_pembimbing' => 'tidak_diizinkan',
            'pengajuan_ulang_setelah' => now()->addWeek(),
        ]);
        $this->createExam($ta, [
            'jenis_ujian' => 'seminar_proposal',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
        ]);
        $payload = [
            'jenis_ujian' => 'seminar_ta_1',
            'file_persyaratan' => UploadedFile::fake()->create('persyaratan.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ];

        $this->actingAs($student)->post(route('ujian.store'), $payload)
            ->assertSessionHas('error');
        $this->assertDatabaseCount('ujian_ta', 2);

        $this->travel(8)->days();
        $this->actingAs($student)->post(route('ujian.store'), $payload)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ujian_ta', [
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_ta_1',
            'batch_pengajuan' => 2,
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
        ]);
    }

    public function test_coordinator_approval_allows_baak_to_schedule_exam(): void
    {
        Notification::fake();
        [$student, $ta] = $this->createStudentWithTa();
        $coordinator = $this->createCoordinator();
        $ta->update(['dosen_pembimbing_1_id' => $coordinator->dosenProfile->id]);
        $firstExaminer = $this->createLecturer();
        $secondExaminer = $this->createLecturer();
        $baak = User::factory()->create(['role' => 'baak']);
        $ujian = $this->createExam($ta);

        $this->actingAs($coordinator)->patch(route('ujian.verifikasi', $ujian), [
            'status_dokumen' => 'berkas_lengkap',
            'dosen_penguji_1_id' => $firstExaminer->id,
            'dosen_penguji_2_id' => $secondExaminer->id,
            'status_persetujuan_pembimbing' => 'diizinkan',
        ])->assertSessionHas('success');

        $this->actingAs($baak)->patch(route('ujian.jadwal', $ujian), [
            'tanggal_ujian' => now()->addDays(10)->toDateString(),
            'ruangan' => 'Ruang Seminar 1',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ])->assertSessionHas('success');

        Notification::assertSentTo($student, AcademicStatusNotification::class);

        $this->assertDatabaseHas('ujian_ta', [
            'id' => $ujian->id,
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $firstExaminer->id,
            'dosen_penguji_2_id' => $secondExaminer->id,
            'status_ujian' => 'terjadwal',
        ]);
    }

    public function test_baak_detects_examiner_schedule_conflict_using_coordinator_assigned_examiners(): void
    {
        [, $ta1] = $this->createStudentWithTa();
        [, $ta2] = $this->createStudentWithTa();
        $examiner1 = $this->createLecturer();
        $examiner2 = $this->createLecturer();
        $baak = User::factory()->create(['role' => 'baak']);
        $date = now()->addDays(10)->toDateString();

        $this->createExam($ta1, [
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $examiner1->id,
            'dosen_penguji_2_id' => $examiner2->id,
            'tanggal_ujian' => $date,
            'ruangan' => 'Ruang Sidang FITE GD 514',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'status_ujian' => 'terjadwal',
        ]);

        $ujian2 = $this->createExam($ta2, [
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $examiner1->id,
            'dosen_penguji_2_id' => $examiner2->id,
        ]);

        $this->actingAs($baak)->patch(route('ujian.jadwal', $ujian2), [
            'tanggal_ujian' => $date,
            'ruangan' => 'Lab Komputer GD 512',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
        ])->assertSessionHas('error');

        $this->assertNull($ujian2->fresh()->tanggal_ujian);
        $this->assertSame('diajukan', $ujian2->fresh()->status_ujian);
    }

    public function test_baak_cannot_schedule_when_supervisor_or_examiners_are_not_ready(): void
    {
        [, $ta] = $this->createStudentWithTa();
        $baak = User::factory()->create(['role' => 'baak']);
        $ujian = $this->createExam($ta, [
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($baak)->patch(route('ujian.jadwal', $ujian), [
            'tanggal_ujian' => now()->addDays(10)->toDateString(),
            'ruangan' => 'Ruang Seminar 1',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('ujian_ta', [
            'id' => $ujian->id,
            'status_ujian' => 'diajukan',
            'tanggal_ujian' => null,
        ]);
    }

    public function test_student_and_coordinator_can_view_readiness_status(): void
    {
        $this->withoutVite();
        [$student, $ta] = $this->createStudentWithTa();
        $coordinator = $this->createCoordinator();
        $batch = BatchTa::create([
            'nama' => 'TA Uji Siap Maju',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => 'TA2526-UJI1',
            'created_by' => $coordinator->id,
        ]);
        $ta->update(['batch_ta_id' => $batch->id]);
        $this->createExam($ta);

        $this->actingAs($student)->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Form Siap Maju')
            ->assertDontSee('Batch 1')
            ->assertDontSee('Tutup semua');

        $this->actingAs($coordinator)->get(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertOk()
            ->assertSee('Menunggu ACC Pembimbing')
            ->assertSee('Menunggu izin pembimbing')
            ->assertSee('Daftar Form Siap Maju');
    }

    public function test_coordinator_who_is_not_supervisor_cannot_modify_supervisor_approval(): void
    {
        $this->withoutVite();
        [, $ta] = $this->createStudentWithTa();
        $supervisor = $this->createLecturer();
        $coordinator = $this->createCoordinator();
        $batch = BatchTa::create([
            'nama' => 'TA Uji Non Pembimbing',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => 'TA2526-UJI2',
            'created_by' => $coordinator->id,
        ]);
        $ta->update([
            'batch_ta_id' => $batch->id,
            'dosen_pembimbing_1_id' => $supervisor->id,
        ]);
        $ujian = $this->createExam($ta);

        $this->actingAs($coordinator)->get(route('koordinator.batch-ta.ujian.index', $batch))
            ->assertOk()
            ->assertSee('Daftar Form Siap Maju')
            ->assertSee('Menunggu ACC Pembimbing');

        // Meskipun Koordinator TA mengirimkan field status_persetujuan_pembimbing,
        // backend hanya boleh memperbarui status_dokumen karena dia bukan pembimbing tim ini.
        $this->actingAs($coordinator)->patch(route('ujian.verifikasi', $ujian), [
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'catatan_persetujuan_pembimbing' => 'Percobaan bypass pembimbing',
            'catatan_verifikasi_ta' => 'Berkas fisik dan digital lengkap.',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('berkas_lengkap', $ujian->status_dokumen);
        $this->assertSame('Berkas fisik dan digital lengkap.', $ujian->catatan_verifikasi_ta);
        $this->assertSame('menunggu_verifikasi', $ujian->status_persetujuan_pembimbing);
        $this->assertNull($ujian->catatan_persetujuan_pembimbing);
    }

    public function test_supervisor_who_is_not_coordinator_can_approve_form_siap_maju_only(): void
    {
        [, $ta] = $this->createStudentWithTa();
        [, $otherTa] = $this->createStudentWithTa();
        $supervisor = $this->createLecturer();
        $otherSupervisor = $this->createLecturer();
        $ta->update(['dosen_pembimbing_1_id' => $supervisor->id]);
        $otherTa->update(['dosen_pembimbing_1_id' => $otherSupervisor->id]);

        $ujian = $this->createExam($ta);
        $otherUjian = $this->createExam($otherTa);

        // Dosen pembimbing tim ini menyetujui Form Siap Maju dan status_dokumen otomatis menjadi berkas_lengkap.
        $this->actingAs($supervisor->user)->patch(route('ujian.verifikasi', $ujian), [
            'status_persetujuan_pembimbing' => 'diizinkan',
            'catatan_persetujuan_pembimbing' => 'Siap maju seminar.',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('diizinkan', $ujian->status_persetujuan_pembimbing);
        $this->assertSame('Siap maju seminar.', $ujian->catatan_persetujuan_pembimbing);
        $this->assertSame('berkas_lengkap', $ujian->status_dokumen);

        // Ditolak 403 untuk tim lain yang bukan bimbingannya.
        $this->actingAs($supervisor->user)->patch(route('ujian.verifikasi', $otherUjian), [
            'status_persetujuan_pembimbing' => 'diizinkan',
        ])->assertForbidden();
    }

    public function test_exam_registration_is_rejected_when_approved_logbooks_are_below_batch_minimum(): void
    {
        Storage::fake('public');
        [$student, $ta] = $this->createStudentWithTa();
        $coordinator = $this->createCoordinator();
        $batch = BatchTa::create([
            'nama' => 'TA minimum logbook',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => 'TA2526-LOG8',
            'created_by' => $coordinator->id,
            'min_logbook_approved' => 2,
        ]);
        $ta->update(['batch_ta_id' => $batch->id]);
        $this->createApprovedLogbooks($ta, 1);

        $this->actingAs($student)->post(route('ujian.store'), [
            'jenis_ujian' => 'seminar_proposal',
            'file_persyaratan' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('error', 'Pendaftaran ujian gagal: Minimal 2 logbook harus disetujui Dosen Pembimbing (saat ini: 1).');

        $this->assertDatabaseCount('ujian_ta', 0);
    }

    public function test_final_exam_uses_stage_minimum_notula_instead_of_rigid_five_chapter_checkbox(): void
    {
        Storage::fake('public');
        [$student, $ta] = $this->createStudentWithTa();
        $coordinator = $this->createCoordinator();
        $batch = BatchTa::create([
            'nama' => 'TA syarat notula sidang', 'tahun_ajaran' => '2025/2026', 'enroll_key' => 'TA-BAB-5',
            'created_by' => $coordinator->id, 'min_notula_sidang' => 2,
        ]);
        $ta->update(['batch_ta_id' => $batch->id]);
        $ta->logbooks()->create([
            'tanggal' => now()->toDateString(),
            'topik_progres' => 'Notula 1',
            'deskripsi_kegiatan' => 'Progres bebas tanpa checkbox bab',
            'notula_bimbingan' => 'Progres bebas tanpa checkbox bab',
            'status_verifikasi' => 'disetujui',
        ]);
        UjianTa::create([
            'tugas_akhir_id' => $ta->id, 'jenis_ujian' => 'seminar_hasil', 'file_persyaratan' => 'semhas.pdf',
            'status_ujian' => 'lulus', 'status_dokumen' => 'berkas_lengkap', 'status_persetujuan_pembimbing' => 'diizinkan',
        ]);

        // Baru 1 notula disetujui (min 2) -> ditolak
        $this->actingAs($student)->post(route('ujian.store'), [
            'jenis_ujian' => 'seminar_skripsi',
            'file_persyaratan' => UploadedFile::fake()->create('sidang.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('error', 'Pendaftaran ujian gagal: Minimal 2 logbook harus disetujui Dosen Pembimbing (saat ini: 1).');

        // Tambah 1 notula disetujui tanpa checkbox bab -> berhasil!
        $ta->logbooks()->create([
            'tanggal' => now()->subDay()->toDateString(),
            'topik_progres' => 'Notula 2',
            'deskripsi_kegiatan' => 'Progres bebas kedua',
            'notula_bimbingan' => 'Progres bebas kedua',
            'status_verifikasi' => 'disetujui',
        ]);

        $this->actingAs($student)->post(route('ujian.store'), [
            'jenis_ujian' => 'seminar_skripsi',
            'file_persyaratan' => UploadedFile::fake()->create('sidang.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('ujian_ta', ['tugas_akhir_id' => $ta->id, 'jenis_ujian' => 'seminar_skripsi']);
    }

    public function test_both_supervisors_must_approve_before_form_siap_maju_is_allowed(): void
    {
        [, $ta] = $this->createStudentWithTa();
        $first = $this->createLecturer();
        $second = $this->createLecturer();
        $ta->update([
            'dosen_pembimbing_1_id' => $first->id,
            'dosen_pembimbing_2_id' => $second->id,
        ]);
        $ujian = $this->createExam($ta);

        $this->actingAs($first->user)->patch(route('ujian.verifikasi', $ujian), [
            'status_persetujuan_pembimbing' => 'diizinkan',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('diizinkan', $ujian->persetujuan_pembimbing_1);
        $this->assertNull($ujian->persetujuan_pembimbing_2);
        $this->assertSame('menunggu_verifikasi', $ujian->status_persetujuan_pembimbing);
        $this->assertFalse($ujian->allSupervisorsApproved());

        $this->actingAs($second->user)->patch(route('ujian.verifikasi', $ujian), [
            'status_persetujuan_pembimbing' => 'diizinkan',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('diizinkan', $ujian->status_persetujuan_pembimbing);
        $this->assertTrue($ujian->allSupervisorsApproved());
    }

    private function createStudentWithTa(): array
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'TEST'.$student->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2022,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Pengujian Alur Siap Maju',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'seminar_ta',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $profile->id,
        ]);

        return [$student, $ta];
    }

    private function createCoordinator(): User
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $this->createDosenProfile($user, true);

        return $user;
    }

    private function createLecturer(): DosenProfile
    {
        $user = User::factory()->create(['role' => 'dosen']);

        return $this->createDosenProfile($user);
    }

    public function test_supervisor_cannot_modify_already_approved_or_locked_form_siap_maju(): void
    {
        [, $ta] = $this->createStudentWithTa();
        $supervisor = $this->createLecturer();
        $ta->update(['dosen_pembimbing_1_id' => $supervisor->id]);

        $ujian = $this->createExam($ta, [
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_dokumen' => 'berkas_lengkap',
            'status_ujian' => 'lulus',
            'is_hasil_terkunci' => true,
        ]);

        // UI tidak menampilkan tombol Proses lagi, menampilkan badge Selesai
        $this->actingAs($supervisor->user)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertDontSee('openVerify({', false);

        // Backend menolak percobaan menolak ulang
        $this->actingAs($supervisor->user)
            ->patch(route('ujian.verifikasi', $ujian), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'tidak_diizinkan',
                'catatan_persetujuan_pembimbing' => 'Coba tolak setelah lulus',
            ])
            ->assertSessionHas('error');

        $this->assertSame('diizinkan', $ujian->fresh()->status_persetujuan_pembimbing);
    }

    public function test_dual_supervisor_requires_both_approvals_and_locks_each_approved_supervisor(): void
    {
        [, $ta] = $this->createStudentWithTa();
        $p1 = $this->createLecturer();
        $p2 = $this->createLecturer();
        $ta->update([
            'dosen_pembimbing_1_id' => $p1->id,
            'dosen_pembimbing_2_id' => $p2->id,
        ]);

        $ujian = $this->createExam($ta);

        // P1 menyetujui -> status keseluruhan masih menunggu_verifikasi
        $this->actingAs($p1->user)
            ->patch(route('ujian.verifikasi', $ujian), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('diizinkan', $ujian->persetujuan_pembimbing_1);
        $this->assertNull($ujian->persetujuan_pembimbing_2);
        $this->assertSame('menunggu_verifikasi', $ujian->status_persetujuan_pembimbing);

        // P1 melihat status Menunggu Pembimbing Lain & rincian P1/P2, tanpa tombol Proses
        $this->actingAs($p1->user)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('Menunggu Pembimbing Lain')
            ->assertSee('P1:')
            ->assertSee('P2:')
            ->assertDontSee('openVerify({', false);

        // P1 tidak bisa mengubah keputusannya sendiri menjadi tidak_diizinkan
        $this->actingAs($p1->user)
            ->patch(route('ujian.verifikasi', $ujian), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'tidak_diizinkan',
                'catatan_persetujuan_pembimbing' => 'Ubah setelah ACC',
            ])
            ->assertSessionHas('error');

        $this->assertSame('diizinkan', $ujian->fresh()->persetujuan_pembimbing_1);

        // P2 masih melihat tombol Proses dan setelah ACC status menjadi diizinkan penuh
        $this->actingAs($p2->user)
            ->get(route('ujian.index'))
            ->assertOk()
            ->assertSee('openVerify({', false);

        $this->actingAs($p2->user)
            ->patch(route('ujian.verifikasi', $ujian), [
                'action_role' => 'pembimbing',
                'status_persetujuan_pembimbing' => 'diizinkan',
            ])
            ->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('diizinkan', $ujian->persetujuan_pembimbing_2);
        $this->assertSame('diizinkan', $ujian->status_persetujuan_pembimbing);
        $this->assertSame('berkas_lengkap', $ujian->status_dokumen);
    }

    private function createDosenProfile(User $user, bool $isCoordinator = false): DosenProfile
    {
        return DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'N'.$user->id,
            'kode_dosen' => 'D'.$user->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => $isCoordinator,
        ]);
    }

    private function createExam(TugasAkhir $ta, array $attributes = []): UjianTa
    {
        return UjianTa::create(array_merge([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_ta_1',
            'file_persyaratan' => 'uploads/persyaratan/test.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'batch_pengajuan' => 1,
            'status_ujian' => 'diajukan',
        ], $attributes));
    }

    private function createApprovedLogbooks(TugasAkhir $ta, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $ta->logbooks()->create([
                'tanggal' => now()->subDays($i)->toDateString(),
                'bab_progress' => 'BAB 1',
                'bab_progresses' => ['BAB 1'],
                'deskripsi_kegiatan' => 'Logbook approved '.$i,
                'status_verifikasi' => 'disetujui',
            ]);
        }
    }
}
