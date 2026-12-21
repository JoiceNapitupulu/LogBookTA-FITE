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
use Tests\TestCase;

class PreTaShellTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $nim = '11S26010', bool $isTa = true): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => $isTa,
        ]);

        return $user->fresh('mahasiswaProfile');
    }

    private function createLecturer(string $nidn = '0123456789'): DosenProfile
    {
        $user = User::factory()->create(['role' => 'dosen']);

        return DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => 'DSN-' . substr($nidn, -4),
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => false,
        ]);
    }

    private function createActiveTa(User $student, DosenProfile $dosen): TugasAkhir
    {
        $batch = BatchTa::create([
            'nama' => 'TA 2026/2027 Pre-TA',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'KEY-PRETA-26',
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $student->mahasiswaProfile->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Implementasi Pre-TA Shell Berbasis Laravel',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        AnggotaTugasAkhir::firstOrCreate([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $student->mahasiswaProfile->id,
        ]);

        return $ta;
    }

    public function test_mahasiswa_ta_accepted_melihat_navbar_kelola_progres_dan_4_card_tahap_formal(): void
    {
        $student = $this->createStudent('11S26011', true);
        $dosen = $this->createLecturer('0101010101');
        $this->createActiveTa($student, $dosen);

        BatchTa::create([
            'nama' => 'Ruang Baru Belum Diikuti',
            'tahun_ajaran' => '2027/2028',
            'enroll_key' => 'OPEN-OTHER-27',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('TA 2026/2027 Pre-TA')
            ->assertSee('Ringkasan Ruang')
            ->assertSee('Topik &amp; Proposal Topik', false)
            ->assertSee('Logbook Bimbingan')
            ->assertSee('Janji Bimbingan')
            ->assertSee('Seminar &amp; Ujian TA', false)
            ->assertSee('Progres Tahap Tugas Akhir')
            ->assertSee('ta-stepper', false)
            ->assertSee('Seminar Proposal')
            ->assertSee('Seminar TA 1')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang Akhir')
            ->assertSee('Catatan Logbook Terakhir')
            ->assertDontSee('Kelola Tahap Formal Tugas Akhir')
            ->assertSee(route('pre-ta.show', 'sempro'))
            ->assertSee(route('pre-ta.show', 'ta-1'))
            ->assertSee(route('pre-ta.show', 'semhas'))
            ->assertSee(route('pre-ta.show', 'sidang-akhir'))
            ->assertDontSee('Ruang yang dibuka')
            ->assertDontSee('Ruang Baru Belum Diikuti');
    }

    public function test_status_4_card_mengikuti_data_ujian_aktual_dari_database(): void
    {
        $student = $this->createStudent('11S26012', true);
        $dosen = $this->createLecturer('0101010102');
        $ta = $this->createActiveTa($student, $dosen);

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_proposal',
            'file_persyaratan' => 'ujian/sempro-proposal-formal.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
            'tanggal_ujian' => '2026-09-10',
        ]);

        UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_ta_1',
            'file_persyaratan' => 'ujian/ta1-draft.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'status_ujian' => 'diajukan',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk();
        $formalStages = collect($response->viewData('formalStages'))->keyBy('slug');

        $this->assertSame('selesai', $formalStages['sempro']['status']);
        $this->assertSame('proses', $formalStages['ta-1']['status']);
        $this->assertSame('belum', $formalStages['semhas']['status']);
        $this->assertSame('belum', $formalStages['sidang-akhir']['status']);
    }

    public function test_keempat_tahap_hanya_selesai_setelah_verifikasi_dokumen_koordinator(): void
    {
        $student = $this->createStudent('11S26017', true);
        $supervisor = $this->createLecturer('0101010107');
        $ta = $this->createActiveTa($student, $supervisor);

        $coordinator = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $coordinator->id,
            'nidn' => '0101010108',
            'kode_dosen' => 'DSN-0108',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
        ]);

        $stageTypes = [
            'sempro' => 'seminar_proposal',
            'ta-1' => 'seminar_ta_1',
            'semhas' => 'seminar_hasil',
            'sidang-akhir' => 'seminar_skripsi',
        ];
        $exams = [];

        foreach ($stageTypes as $slug => $jenisUjian) {
            $exams[$slug] = UjianTa::create([
                'tugas_akhir_id' => $ta->id,
                'jenis_ujian' => $jenisUjian,
                'file_persyaratan' => "ujian/{$slug}.pdf",
                'status_dokumen' => 'menunggu_verifikasi',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'batch_pengajuan' => 1,
                'status_ujian' => 'lulus',
            ]);

            $this->actingAs($student->fresh())
                ->get(route('pre-ta.show', $slug))
                ->assertOk()
                ->assertViewHas('stage', fn (array $stage) => $stage['status'] === 'proses');
        }

        foreach ($exams as $slug => $ujian) {
            $this->actingAs($coordinator)->patch(route('ujian.verifikasi', $ujian), [
                'status_dokumen' => 'berkas_lengkap',
                'catatan_verifikasi_ta' => "Dokumen tahap {$slug} lengkap.",
            ])->assertSessionHas('success');

            $this->assertDatabaseHas('ujian_ta', [
                'id' => $ujian->id,
                'status_dokumen' => 'berkas_lengkap',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'status_ujian' => 'lulus',
            ]);

            $this->actingAs($student->fresh())
                ->get(route('pre-ta.show', $slug))
                ->assertOk()
                ->assertViewHas('stage', fn (array $stage) => $stage['status'] === 'selesai');
        }
    }

    public function test_mahasiswa_ta_belum_punya_tugas_akhir_melihat_fase_enroll_bukan_4_card_pre_ta(): void
    {
        $student = $this->createStudent('11S26013', true);

        BatchTa::create([
            'nama' => 'TA 2026/2027 Terbuka',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'OPEN-2026-KEY',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Ruang yang dibuka')
            ->assertSee('TA 2026/2027 Terbuka')
            ->assertDontSee('Progres Tahap Tugas Akhir')
            ->assertDontSee(route('pre-ta.show', 'sempro'));
    }

    public function test_klik_card_membuka_halaman_detail_tiap_tahap_dan_terhubung_ke_modul_existing(): void
    {
        $student = $this->createStudent('11S26014', true);
        $dosen = $this->createLecturer('0101010104');
        $this->createActiveTa($student, $dosen);

        foreach (['sempro', 'ta-1', 'semhas', 'sidang-akhir'] as $tahap) {
            $this->actingAs($student)
                ->get(route('pre-ta.show', $tahap))
                ->assertOk()
                ->assertSee(route('ujian.index'))
                ->assertSee(route('logbook.index'));
        }

        $this->actingAs($student)
            ->get(route('pre-ta.show', 'tahap-tidak-valid'))
            ->assertNotFound();
    }

    public function test_akses_detail_pre_ta_memblokir_dosen_dan_mahasiswa_belum_accepted(): void
    {
        $unacceptedStudent = $this->createStudent('11S26016', true);
        $dosen = $this->createLecturer('0101010105');

        $this->actingAs($unacceptedStudent)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('info');

        $this->actingAs($dosen->user)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertForbidden();
    }

    public function test_halaman_tahap_pre_ta_satu_pintu_tanpa_kotak_pemisahan_proposal_dan_mendukung_daftar_serta_revisi_langsung(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $student = $this->createStudent('11S26018', true);
        $dosen = $this->createLecturer('0101010109');
        $ta = $this->createActiveTa($student, $dosen);
        for ($i = 1; $i <= 8; $i++) {
            $ta->logbooks()->create([
                'tanggal' => now()->subDays(10 - $i)->toDateString(),
                'bab_progress' => 'BAB '.min($i, 4),
                'bab_progresses' => ['BAB '.min($i, 4)],
                'deskripsi_kegiatan' => 'Logbook '.$i,
                'status_verifikasi' => 'disetujui',
            ]);
        }

        // 1. Belum daftar Sempro: tidak ada kotak Pemisahan Jenis Proposal, form daftar langsung tampil
        $this->actingAs($student)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertOk()
            ->assertDontSee('Pemisahan Jenis Proposal')
            ->assertSee(route('ujian.store'), false)
            ->assertSee('name="link_artefak"', false)
            ->assertSee('name="file_bukti_plagiarisme"', false)
            ->assertDontSee('name="file_persetujuan_naskah"', false);

        // 2. Submit pendaftaran dengan Naskah PDF + Link Folder Artefak + Bukti Similarity
        $this->actingAs($student)->post(route('ujian.store'), [
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_proposal',
            'file_persyaratan' => \Illuminate\Http\UploadedFile::fake()->create('proposal-formal.pdf', 120, 'application/pdf'),
            'link_artefak' => 'https://drive.google.com/drive/folders/sempro-artefak-test',
            'file_bukti_plagiarisme' => \Illuminate\Http\UploadedFile::fake()->create('similarity.pdf', 80, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('success');

        $ujian = UjianTa::where('tugas_akhir_id', $ta->id)->where('jenis_ujian', 'seminar_proposal')->firstOrFail();
        $this->assertSame('https://drive.google.com/drive/folders/sempro-artefak-test', $ujian->link_artefak);
        $this->assertNotNull($ujian->file_bukti_plagiarisme);

        // 3. Saat menunggu revisi: form unggah revisi tampil langsung di /pre-ta/sempro
        $ujian->update([
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'revisi',
            'status_revisi' => 'menunggu_revisi',
            'tingkat_revisi' => 'minor',
            'catatan_revisi_penguji' => 'Perbaiki rumusan masalah.',
        ]);

        $this->actingAs($student)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertOk()
            ->assertSee(route('ujian.revisi.store', $ujian), false)
            ->assertSee('Perbaikan Minor')
            ->assertDontSee('Kirim Pendaftaran Sempro');

        // 4. Saat tahap sudah selesai: form pendaftaran & revisi tidak tampil
        $ujian->update([
            'status_ujian' => 'lulus',
            'status_revisi' => 'revisi_disetujui',
        ]);

        $this->actingAs($student)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertOk()
            ->assertSee('Tahap Seminar Proposal telah selesai.')
            ->assertDontSee('Kirim Pendaftaran Sempro')
            ->assertDontSee('Kirim Perbaikan ke Penguji');
    }
}
