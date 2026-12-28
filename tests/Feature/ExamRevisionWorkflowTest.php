<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExamRevisionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sempro_minor_revision_blocks_ta1_until_all_parties_approve_pdf_revision(): void
    {
        Storage::fake('public');
        Notification::fake();

        [$student, $ta, $supervisor, $examiner, $examiner2, $exam] = $this->createScheduledStage(UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL);
        $this->createApprovedLogbooks($ta, 8);

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'revisi_minor',
            'catatan_hasil_ujian' => 'Perbaiki rumusan masalah dan tambahkan referensi terbaru.',
        ])->assertSessionHas('success');

        $exam->refresh();
        $this->assertSame('revisi', $exam->status_ujian);
        $this->assertSame('minor', $exam->tingkat_revisi);
        $this->assertSame('menunggu_revisi', $exam->status_revisi);
        $this->assertSame('Lulus Perbaikan Minor', $exam->hasil_ujian_label);
        $this->assertSame('revisi', $ta->fresh()->status);

        // Belum bisa mendaftar Seminar TA 1 selama Sempro masih menunggu revisi
        $this->actingAs($student)->post(route('ujian.store'), [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
            'file_persyaratan' => UploadedFile::fake()->create('ta1.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('error');

        $this->actingAs($student)->get(route('ujian.index', ['jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL]))
            ->assertOk()
            ->assertSee('Revisi Pasca-Seminar Proposal')
            ->assertSee('Perbaikan Minor');

        $this->actingAs($student)->post(route('ujian.revisi.store', $exam), [
            'file_revisi_mahasiswa' => UploadedFile::fake()->create('revisi-sempro.pdf', 120, 'application/pdf'),
        ])->assertSessionHas('success');

        // Penguji 1 ACC saja belum meluluskan
        $this->actingAs($examiner->user)->patch(route('ujian.revisi.verify', $exam), [
            'keputusan' => 'revisi_disetujui',
            'catatan_revisi_penguji' => 'Perbaikan minor sudah sesuai.',
        ])->assertSessionHas('success');
        $this->assertSame('revisi', $exam->fresh()->status_ujian);

        // Penguji 2 & Pembimbing ikut ACC -> naik ke lulus & terkunci
        $this->actingAs($examiner2->user)->patch(route('ujian.revisi.verify', $exam), [
            'keputusan' => 'revisi_disetujui',
        ])->assertSessionHas('success');
        $this->assertSame('revisi', $exam->fresh()->status_ujian);

        $this->actingAs($supervisor->user)->patch(route('ujian.revisi.verify', $exam), [
            'keputusan' => 'revisi_disetujui',
        ])->assertSessionHas('success');

        $exam->refresh();
        $ta->refresh();
        $this->assertSame('lulus', $exam->status_ujian);
        $this->assertTrue($exam->is_hasil_terkunci);
        $this->assertSame('revisi_disetujui', $exam->status_revisi);
        $this->assertSame('ta_1', $ta->fase);
        $this->assertSame('pengerjaan', $ta->status);
        Notification::assertSentTo($student, AcademicStatusNotification::class);

        // Sekarang mahasiswa dapat mendaftar Seminar TA 1
        $this->actingAs($student)->post(route('ujian.store'), [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_TA_1,
            'file_persyaratan' => UploadedFile::fake()->create('ta1.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('success');
    }

    public function test_ta1_major_revision_requires_note_and_accepts_link_submission(): void
    {
        Notification::fake();

        [$student, $ta, $supervisor, $examiner, $examiner2, $exam] = $this->createScheduledStage(UjianTa::JENIS_UJIAN_TA_1);

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'revisi_mayor',
            'catatan_hasil_ujian' => '',
        ])->assertSessionHas('error');

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'revisi_mayor',
            'catatan_hasil_ujian' => 'Rombak desain arsitektur dan lengkapi skenario pengujian.',
        ])->assertSessionHas('success');

        $exam->refresh();
        $this->assertSame('mayor', $exam->tingkat_revisi);
        $this->assertSame('Lulus Perbaikan Mayor', $exam->hasil_ujian_label);

        $this->actingAs($student)->post(route('ujian.revisi.store', $exam), [
            'link_revisi_mahasiswa' => 'https://drive.google.com/drive/folders/revisi-ta1-contoh',
        ])->assertSessionHas('success');

        foreach ([$examiner, $examiner2, $supervisor] as $actor) {
            $this->actingAs($actor->user)->patch(route('ujian.revisi.verify', $exam), [
                'keputusan' => 'revisi_disetujui',
            ])->assertSessionHas('success');
        }

        $this->assertSame('lulus', $exam->fresh()->status_ujian);
        $this->assertSame('revisi_disetujui', $exam->fresh()->status_revisi);
        $this->assertSame('semhas', $ta->fresh()->fase);
    }

    public function test_semhas_minor_revision_advances_to_sidang_akhir_when_all_parties_approve(): void
    {
        Storage::fake('public');
        Notification::fake();

        [$student, $ta, $supervisor, $examiner, $examiner2, $exam] = $this->createScheduledStage(UjianTa::JENIS_UJIAN_SEMHAS);

        $this->actingAs($examiner->user)->patch(route('ujian.hasil', $exam), [
            'status_ujian' => 'revisi_minor',
            'catatan_hasil_ujian' => 'Rapikan tabel evaluasi dan analisis hasil.',
        ])->assertSessionHas('success');

        $this->actingAs($student)->post(route('ujian.revisi.store', $exam), [
            'file_revisi_mahasiswa' => UploadedFile::fake()->create('revisi-semhas.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        foreach ([$examiner, $examiner2, $supervisor] as $actor) {
            $this->actingAs($actor->user)->patch(route('ujian.revisi.verify', $exam), [
                'keputusan' => 'revisi_disetujui',
            ])->assertSessionHas('success');
        }

        $this->assertSame('lulus', $exam->fresh()->status_ujian);
        $this->assertSame('revisi_disetujui', $exam->fresh()->status_revisi);
        $this->assertSame('sidang_akhir', $ta->fresh()->fase);
        $this->assertSame('sidang_akhir', $ta->fresh()->status);
    }

    private function createScheduledStage(string $jenisUjian): array
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'REV'.$student->id,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $supervisorUser = User::factory()->create(['role' => 'dosen']);
        $supervisor = DosenProfile::create([
            'user_id' => $supervisorUser->id,
            'nidn' => 'SUP'.$supervisorUser->id,
            'kode_dosen' => 'S'.$supervisorUser->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $examinerUser = User::factory()->create(['role' => 'dosen']);
        $examiner = DosenProfile::create([
            'user_id' => $examinerUser->id,
            'nidn' => 'EXM'.$examinerUser->id,
            'kode_dosen' => 'E'.$examinerUser->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $examiner2User = User::factory()->create(['role' => 'dosen']);
        $examiner2 = DosenProfile::create([
            'user_id' => $examiner2User->id,
            'nidn' => 'EX2'.$examiner2User->id,
            'kode_dosen' => 'F'.$examiner2User->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $supervisor->id,
            'judul' => 'TA Uji Revisi '.$jenisUjian,
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'fase' => 'pre_ta',
        ]);
        $ta->anggota()->attach($profile->id);

        $exam = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => $jenisUjian,
            'file_persyaratan' => 'uploads/persyaratan/dummy.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'terjadwal',
            'tanggal_ujian' => now()->toDateString(),
            'dosen_penguji_1_id' => $examiner->id,
            'dosen_penguji_2_id' => $examiner2->id,
        ]);

        return [$student, $ta, $supervisor, $examiner, $examiner2, $exam];
    }

    private function createApprovedLogbooks(TugasAkhir $ta, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $bab = 'BAB '.min($i, 7);
            $ta->logbooks()->create([
                'tanggal' => now()->subDays($count - $i)->toDateString(),
                'bab_progress' => $bab,
                'bab_progresses' => [$bab],
                'deskripsi_kegiatan' => 'Logbook bimbingan '.$i,
                'status_verifikasi' => 'disetujui',
            ]);
        }
    }
}
