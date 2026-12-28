<?php

namespace Tests\Feature;

use App\Models\ArsipTugasAkhir;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4ArsipPerpustakaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_teaching_assistant_cannot_archive_before_perpustakaan_clear_verification(): void
    {
        Storage::fake('public');
        $ta = $this->createLulusFinalTask('revisi_disetujui', false);
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee('Verifikasi Clear')
            ->assertSee('Tandai Clear');

        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta))
            ->assertSessionHasErrors('tugas_akhir_id');

        $this->assertDatabaseCount('arsip_tugas_akhir', 0);
    }

    public function test_perpustakaan_clear_verification_unlocks_archiving_and_prevents_duplicate_archives(): void
    {
        Storage::fake('public');
        $ta = $this->createLulusFinalTask('revisi_disetujui', false);
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->patch(route('arsip.perpustakaan.clear', $ta), [
                'catatan_perpustakaan' => 'Bebas pinjam dan naskah cetak diterima.',
            ])
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success');

        $ta->refresh();
        $this->assertTrue($ta->is_perpustakaan_clear);
        $this->assertNotNull($ta->perpustakaan_clear_at);
        $this->assertSame($assistant->id, $ta->perpustakaan_verified_by_user_id);

        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta))
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success');

        $archive = ArsipTugasAkhir::firstOrFail();
        $this->assertSame($ta->id, $archive->tugas_akhir_id);
        $this->assertNotNull($archive->perpustakaan_clear_at);

        // Percobaan kedua melalui HTTP harus ditolak validasi anti-duplikasi
        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta))
            ->assertSessionHasErrors('tugas_akhir_id');

        $this->assertDatabaseCount('arsip_tugas_akhir', 1);

        // Beberapa arsip legacy dengan tugas_akhir_id NULL tetap diizinkan
        ArsipTugasAkhir::create([
            'tugas_akhir_id' => null,
            'judul' => 'Arsip Legacy 1',
            'penulis' => 'Alumni Satu',
            'nim' => '12S19001',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_lulus' => 2023,
            'nama_dospem_1' => 'Dosen Satu',
            'kata_kunci' => 'legacy',
            'abstrak' => 'Abstrak legacy 1.',
            'file_dokumen' => 'uploads/arsip/legacy1.pdf',
            'uploaded_by_user_id' => $assistant->id,
        ]);
        ArsipTugasAkhir::create([
            'tugas_akhir_id' => null,
            'judul' => 'Arsip Legacy 2',
            'penulis' => 'Alumni Dua',
            'nim' => '12S19002',
            'prodi' => 'S1 Informatika',
            'tahun_lulus' => 2024,
            'nama_dospem_1' => 'Dosen Dua',
            'kata_kunci' => 'legacy',
            'abstrak' => 'Abstrak legacy 2.',
            'file_dokumen' => 'uploads/arsip/legacy2.pdf',
            'uploaded_by_user_id' => $assistant->id,
        ]);

        $this->assertDatabaseCount('arsip_tugas_akhir', 3);

        // Unique constraint DB menolak duplikasi tugas_akhir_id non-null
        $this->expectException(QueryException::class);
        ArsipTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'judul' => 'Duplikat DB',
            'penulis' => 'Alumni Duplikat',
            'nim' => '12S20999',
            'prodi' => 'S1 Informatika',
            'tahun_lulus' => 2026,
            'nama_dospem_1' => 'Dosen Satu',
            'kata_kunci' => 'duplikat',
            'abstrak' => 'Seharusnya gagal karena unique constraint.',
            'file_dokumen' => 'uploads/arsip/dup.pdf',
            'uploaded_by_user_id' => $assistant->id,
        ]);
    }

    public function test_legacy_selesai_tugas_akhir_without_sidang_row_can_be_cleared_and_archived(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S21099',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2021,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Arsip Legacy Status Selesai',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2025/2026',
            'status' => 'selesai',
            'fase' => 'selesai',
        ]);
        $ta->anggota()->attach($profile->id);

        $assistant = User::factory()->create(['role' => 'teaching_assistant']);

        $this->actingAs($assistant)
            ->patch(route('arsip.perpustakaan.clear', $ta), [
                'catatan_perpustakaan' => 'Data periode lalu terverifikasi.',
            ])
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success');

        $this->actingAs($assistant)
            ->post(route('arsip.store'), $this->archivePayload($ta, 'S1 Sistem Informasi'))
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('arsip_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'prodi' => 'S1 Sistem Informasi',
        ]);
    }

    public function test_unauthorized_roles_cannot_verify_perpustakaan_clear(): void
    {
        $ta = $this->createLulusFinalTask('tidak_ada', false);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $baak = User::factory()->create(['role' => 'baak']);
        $dosen = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $dosen->id,
            'nidn' => 'DSN'.$dosen->id,
            'kode_dosen' => 'DSN'.$dosen->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => false,
        ]);

        foreach ([$student, $dosen, $baak] as $user) {
            $this->actingAs($user)
                ->patch(route('arsip.perpustakaan.clear', $ta))
                ->assertForbidden();
        }

        $this->assertFalse($ta->fresh()->is_perpustakaan_clear);
    }

    public function test_both_unenrolled_and_enrolled_students_can_search_filter_view_and_download_archives(): void
    {
        Storage::fake('public');
        $pdfPath = 'uploads/arsip/sample-danau-toba.pdf';
        Storage::disk('public')->put($pdfPath, '%PDF-1.4 sample content');

        $assistant = User::factory()->create(['role' => 'teaching_assistant']);
        $archiveTarget = ArsipTugasAkhir::create([
            'tugas_akhir_id' => null,
            'judul' => 'Analitik Pariwisata Danau Toba',
            'penulis' => 'Grace Hutapea',
            'nim' => '12S20011',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_lulus' => 2025,
            'nama_dospem_1' => 'Dr. Pembimbing Satu',
            'kata_kunci' => 'Analitik, Danau Toba',
            'abstrak' => 'Abstrak riset pariwisata Danau Toba.',
            'file_dokumen' => $pdfPath,
            'perpustakaan_clear_at' => now(),
            'uploaded_by_user_id' => $assistant->id,
        ]);
        ArsipTugasAkhir::create([
            'tugas_akhir_id' => null,
            'judul' => 'Optimasi Jaringan Sensor Elektro',
            'penulis' => 'Budi Siregar',
            'nim' => '14S20002',
            'prodi' => 'S1 Teknik Elektro',
            'tahun_lulus' => 2024,
            'nama_dospem_1' => 'Dr. Pembimbing Dua',
            'kata_kunci' => 'IoT, Sensor',
            'abstrak' => 'Abstrak riset sensor.',
            'file_dokumen' => $pdfPath,
            'uploaded_by_user_id' => $assistant->id,
        ]);

        // (a) Mahasiswa belum enroll (is_ta = true tapi belum punya batch_enrollments)
        $unenrolledStudent = User::factory()->create(['role' => 'mahasiswa']);
        MahasiswaProfile::create([
            'user_id' => $unenrolledStudent->id,
            'nim' => '12S23050',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $this->assertFalse($unenrolledStudent->hasEnrolledBatch());

        // (b) Mahasiswa dengan flag legacy is_ta = false dan belum enroll
        $legacyFlagStudent = User::factory()->create(['role' => 'mahasiswa']);
        MahasiswaProfile::create([
            'user_id' => $legacyFlagStudent->id,
            'nim' => '12S24001',
            'prodi' => 'S1 Informatika',
            'angkatan' => 2024,
            'is_ta' => false,
        ]);
        $this->assertFalse($legacyFlagStudent->hasEnrolledBatch());

        // (c) Mahasiswa sudah enroll
        $batch = BatchTa::create([
            'nama' => 'Tugas Akhir 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'KEY2627',
        ]);
        $enrolledStudent = User::factory()->create(['role' => 'mahasiswa']);
        $enrolledProfile = MahasiswaProfile::create([
            'user_id' => $enrolledStudent->id,
            'nim' => '12S23051',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        BatchEnrollment::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $enrolledProfile->id,
        ]);
        $this->assertTrue($enrolledStudent->hasEnrolledBatch());

        foreach ([$unenrolledStudent, $legacyFlagStudent, $enrolledStudent] as $student) {
            $this->actingAs($student)
                ->get(route('arsip.index', [
                    'q' => 'Danau Toba',
                    'prodi' => 'S1 Sistem Informasi',
                    'tahun' => 2025,
                ]))
                ->assertOk()
                ->assertSee('Analitik Pariwisata Danau Toba')
                ->assertDontSee('Optimasi Jaringan Sensor Elektro')
                ->assertDontSee('Unggah Arsip');

            $this->actingAs($student)
                ->get(route('arsip.show', $archiveTarget))
                ->assertOk()
                ->assertSee('Analitik Pariwisata Danau Toba')
                ->assertSee('Clear & Final Perpustakaan')
                ->assertSee('Abstrak riset pariwisata Danau Toba.');

            $this->actingAs($student)
                ->get(route('arsip.download', $archiveTarget))
                ->assertOk()
                ->assertDownload('analitik-pariwisata-danau-toba.pdf');

            $this->actingAs($student)
                ->get(route('arsip.create'))
                ->assertForbidden();

            $this->actingAs($student)
                ->post(route('arsip.store'), [])
                ->assertForbidden();
        }
    }

    private function createLulusFinalTask(string $revisionStatus, bool $cleared): TugasAkhir
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'P4M'.$student->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2021,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Riset Fase 4 '.$student->id,
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'lulus_final',
            'fase' => 'selesai',
            'is_perpustakaan_clear' => $cleared,
            'perpustakaan_clear_at' => $cleared ? now() : null,
        ]);
        $ta->anggota()->attach($profile->id);

        $examinerUser = User::factory()->create(['role' => 'dosen']);
        $examiner = DosenProfile::create([
            'user_id' => $examinerUser->id,
            'nidn' => 'P4D'.$examinerUser->id,
            'kode_dosen' => 'P4D'.$examinerUser->id,
            'prodi' => 'S1 Informatika',
        ]);

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'uploads/persyaratan/final.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
            'status_revisi' => $revisionStatus,
            'is_hasil_terkunci' => true,
            'tanggal_ujian' => now()->toDateString(),
            'dosen_penguji_1_id' => $examiner->id,
        ]);

        return $ta->fresh();
    }

    private function archivePayload(TugasAkhir $ta, string $prodi = 'S1 Informatika'): array
    {
        return [
            'tugas_akhir_id' => $ta->id,
            'judul' => $ta->judul,
            'penulis' => 'Mahasiswa Uji',
            'nim' => 'P4NIM'.$ta->id,
            'prodi' => $prodi,
            'tahun_lulus' => 2026,
            'nama_dospem_1' => 'Dosen Pembimbing',
            'kata_kunci' => 'arsip, perpustakaan',
            'abstrak' => 'Abstrak pengujian Fase 4.',
            'file_dokumen' => UploadedFile::fake()->create('naskah-final.pdf', 100, 'application/pdf'),
        ];
    }
}
