<?php

namespace Tests\Feature;

use App\Models\ArsipTugasAkhir;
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

class ArsipWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_is_forbidden_from_uploading_to_the_archive(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->post(route('arsip.store'), [])
            ->assertForbidden();
    }

    public function test_teaching_assistant_cannot_archive_a_task_with_pending_final_revisions(): void
    {
        Storage::fake('public');
        $ta = $this->createTaskWithFinalExam('menunggu_revisi');
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta))
            ->assertSessionHasErrors('tugas_akhir_id');

        $this->assertDatabaseCount('arsip_tugas_akhir', 0);
    }

    public function test_teaching_assistant_can_archive_after_final_revision_is_approved(): void
    {
        Storage::fake('public');
        $ta = $this->createTaskWithFinalExam('revisi_disetujui');
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee('Unggah Arsip');

        $this->actingAs($assistant)
            ->get(route('arsip.create'))
            ->assertOk();

        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta))
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('arsip_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'uploaded_by_user_id' => $assistant->id,
        ]);
    }

    public function test_non_ta_roles_including_coordinator_are_view_only_on_archive(): void
    {
        Storage::fake('public');
        $ta = $this->createTaskWithFinalExam('tidak_ada');

        $coordinator = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $coordinator->id,
            'nidn' => 'K'.$coordinator->id,
            'kode_dosen' => 'K'.$coordinator->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
        ]);

        $dosen = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $dosen->id,
            'nidn' => 'D'.$dosen->id,
            'kode_dosen' => 'D'.$dosen->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => false,
        ]);

        $baak = User::factory()->create(['role' => 'baak']);
        $student = User::factory()->create(['role' => 'mahasiswa']);

        foreach ([$coordinator, $dosen, $baak, $student] as $user) {
            $this->actingAs($user)
                ->get(route('arsip.index'))
                ->assertOk()
                ->assertDontSee('Unggah Arsip');

            $this->actingAs($user)
                ->get(route('arsip.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('arsip.store'), $this->archivePayload($ta))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('arsip_tugas_akhir', 0);
    }

    public function test_final_exam_revision_upload_and_examiner_approval_grant_final_status(): void
    {
        Storage::fake('public');
        Notification::fake();
        [$ta, $exam, $student, $examiner] = $this->createRevisionCase();

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'revisi',
            'catatan_hasil_ujian' => 'Perbaiki analisis dan format daftar pustaka.',
        ])->assertSessionHas('success');

        $exam->refresh();
        $this->assertSame('menunggu_revisi', $exam->status_revisi);
        $this->assertSame('revisi', $ta->fresh()->status);

        $this->actingAs($student)->post(route('ujian.revisi.store', $exam), [
            'file_revisi_mahasiswa' => UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->actingAs($examiner->user)->patch(route('ujian.revisi.verify', $exam), [
            'keputusan' => 'revisi_disetujui',
            'catatan_revisi_penguji' => 'Perbaikan telah sesuai.',
        ])->assertSessionHas('success');

        $this->assertSame('revisi_disetujui', $exam->fresh()->status_revisi);
        $this->assertSame('lulus_final', $ta->fresh()->status);
        $this->assertSame('selesai', $ta->fresh()->fase);
        Notification::assertSentTo($student, AcademicStatusNotification::class);
    }

    public function test_final_exam_without_revisions_is_marked_final_immediately(): void
    {
        [$ta, $exam, , $examiner] = $this->createRevisionCase();

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'lulus',
        ])->assertSessionHas('success');

        $this->assertSame('tidak_ada', $exam->fresh()->status_revisi);
        $this->assertSame('lulus_final', $ta->fresh()->status);
    }

    private function createTaskWithFinalExam(string $revisionStatus): TugasAkhir
    {
        [$ta] = $this->createRevisionCase();
        $ta->update([
            'status' => 'lulus_final',
            'is_perpustakaan_clear' => true,
            'perpustakaan_clear_at' => now(),
        ]);
        $ta->ujianSidangAkhir()->update([
            'status_ujian' => 'lulus',
            'status_revisi' => $revisionStatus,
        ]);

        return $ta->fresh();
    }

    private function createRevisionCase(): array
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'ARS'.$student->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2021,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Riset Arsip Final',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'sidang_akhir',
            'fase' => 'sidang_akhir',
        ]);
        $ta->anggota()->attach($profile->id);
        $examinerUser = User::factory()->create(['role' => 'dosen']);
        $examiner = DosenProfile::create([
            'user_id' => $examinerUser->id,
            'nidn' => 'N'.$examinerUser->id,
            'kode_dosen' => 'D'.$examinerUser->id,
            'prodi' => 'S1 Informatika',
        ]);
        $exam = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'uploads/persyaratan/final.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'terjadwal',
            'tanggal_ujian' => now()->toDateString(),
            'dosen_penguji_1_id' => $examiner->id,
        ]);

        return [$ta, $exam, $student, $examiner];
    }

    private function archivePayload(TugasAkhir $ta): array
    {
        return [
            'tugas_akhir_id' => $ta->id,
            'judul' => $ta->judul,
            'penulis' => 'Mahasiswa Uji',
            'nim' => 'ARS'.$ta->mahasiswa_id,
            'prodi' => 'S1 Informatika',
            'tahun_lulus' => 2026,
            'nama_dospem_1' => 'Dosen Pembimbing',
            'kata_kunci' => 'arsip, tugas akhir',
            'abstrak' => 'Abstrak Tugas Akhir untuk pengujian arsip.',
            'file_dokumen' => UploadedFile::fake()->create('naskah-final.pdf', 100, 'application/pdf'),
        ];
    }
}
