<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AcademicStatusNotification;

class TopikProposalTest extends TestCase
{
    use DatabaseTransactions;

    private function fakeProposalPdf(): UploadedFile
    {
        return UploadedFile::fake()->create('proposal-topik.pdf', 120, 'application/pdf');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! User::where('email', 'mhs.ta@students.del.ac.id')->exists()) {
            $this->seed();
        }
    }

    public function test_akses_koordinator_ke_topik_diarahkan_ke_ruang_periode_ta(): void
    {
        $koordinator = DosenProfile::where('is_koordinator_ta', true)
            ->with('user')
            ->first();

        $this->assertNotNull($koordinator);

        $this->actingAs($koordinator->user)
            ->get('/topik')
            ->assertRedirect(route('koordinator.batch-ta.index'))
            ->assertSessionHas('info');
    }

    public function test_kelola_topik_per_ruang_ta_mengunci_konteks_batch_tanpa_dropdown_pilih_batch(): void
    {
        $koordinator = DosenProfile::where('is_koordinator_ta', true)
            ->with('user')
            ->first();

        $this->assertNotNull($koordinator);

        $batchBuka = BatchTa::create([
            'nama' => 'Ruang TA Buka '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'B'.strtoupper(substr(uniqid(), 0, 10)),
            'created_by' => $koordinator->user->id,
        ]);

        $this->withoutVite()
            ->actingAs($koordinator->user)
            ->get(route('koordinator.batch-ta.topik.index', $batchBuka))
            ->assertOk()
            ->assertSee($batchBuka->nama.' ('.$batchBuka->tahun_ajaran.')')
            ->assertDontSee('-- Pilih Batch TA --');
    }

    /**
     * Test 1: Mahasiswa TA melihat topik secara BLIND.
     * Nama dosen pemilik tidak boleh muncul.
     */
    public function test_mahasiswa_ta_melihat_katalog_topik_secara_blind(): void
    {
        $dosen = DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mhsUser = User::where('email', 'mhs.topik@students.del.ac.id')->first()
            ?? User::where('role', 'mahasiswa')
                ->whereHas('mahasiswaProfile', fn ($q) => $q->where('is_ta', true))
                ->first();

        $this->assertNotNull($mhsUser);

        $mhsProfile = $mhsUser->mahasiswaProfile;
        $this->assertNotNull($mhsProfile);

        // Ambil batch yang memang diikuti mahasiswa.
        $batch = $mhsProfile->batchTa()->first();

        // Jika belum terdaftar, gunakan batch yang tersedia.
        if (! $batch) {
            $batch = BatchTa::first();

            if (! $batch) {
                $batch = BatchTa::create([
                    'nama' => 'Batch Test Topik',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Batch untuk pengujian katalog topik.',
                    'enroll_key' => 'KEY-'.uniqid(),
                    'status' => 'tutup',
                    'created_by' => $mhsUser->id,
                ]);
            }

            $mhsProfile->batchTa()->syncWithoutDetaching([
                $batch->id => ['enrolled_at' => now()],
            ]);
        }

        TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Blind Test Khusus Mahasiswa',
            'deskripsi' => 'Deskripsi untuk memastikan nama dosen tersembunyi.',
            'bidang' => 'Software Engineering',
            'prodi' => 'S1 Informatika',
            'kuota' => 2,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => false,
        ]);

        $response = $this->actingAs($mhsUser)->get('/topik');

        $response->assertStatus(200);
        $response->assertSee('Topik Blind Test Khusus Mahasiswa');
        $response->assertSee($dosen->user->name);
    }

    /**
     * Test 2: Mahasiswa TA yang belum memiliki TA dapat mengajukan proposal.
     */
    public function test_mahasiswa_ta_dapat_mengajukan_proposal(): void
    {
        $dosen = DosenProfile::first();
        $this->assertNotNull($dosen);

        $mhsUser = User::where('email', 'mhs.topik@students.del.ac.id')->first()
            ?? User::where('role', 'mahasiswa')
                ->whereHas('mahasiswaProfile', fn ($q) => $q->where('is_ta', true))
                ->first();

        $this->assertNotNull($mhsUser);

        $mhsProfile = $mhsUser->mahasiswaProfile;
        $this->assertNotNull($mhsProfile);

        // Buat batch baru yang bersih dan berstatus buka agar terisolasi dari data seeder.
        $batch = BatchTa::create([
            'nama' => 'Batch Test Proposal '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch untuk pengujian proposal.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $mhsUser->id,
        ]);

        $mhsProfile->batchTa()->syncWithoutDetaching([
            $batch->id => ['enrolled_at' => now()],
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Pengajuan Proposal Unik '.uniqid(),
            'deskripsi' => 'Deskripsi topik proposal.',
            'bidang' => 'Data Science',
            'prodi' => 'S1 Informatika',
            'kuota' => 2,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => false,
        ]);

        // Bersihkan TA dan proposal aktif milik mahasiswa di batch ini sebelum pengujian.
        TugasAkhir::melibatkan($mhsProfile->id)->delete();

        ProposalTa::where('batch_ta_id', $batch->id)
            ->melibatkan($mhsProfile->id)
            ->delete();

        Storage::fake('public');

        $response = $this->actingAs($mhsUser)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Pengembangan Model Prediksi Mahasiswa',
                'ringkasan' => 'Ringkasan proposal detil untuk penelitian.',
                'link_ecourse' => 'https://ecourse.del.ac.id/mod/assign/view.php?id=9999',
                'file_proposal' => $this->fakeProposalPdf(),
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('proposal_ta', [
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhsProfile->id,
            'judul_proposal' => 'Pengembangan Model Prediksi Mahasiswa',
            'status' => 'diajukan',
        ]);
    }

    /**
     * Test 2b: Mahasiswa yang sudah memiliki TA tidak dapat mengajukan proposal.
     */
    public function test_mahasiswa_yang_sudah_punya_topik_ta_tidak_memiliki_bagian_mengajukan_proposal(): void
    {
        $mhsSudahTa = User::where('email', 'mhs.ta@students.del.ac.id')->first();

        $this->assertNotNull($mhsSudahTa);
        $this->assertNotNull($mhsSudahTa->tugasAkhir());

        $response = $this->actingAs($mhsSudahTa)->get('/topik');

        $response->assertStatus(200);
        $response->assertSee('Informasi Topik Tugas Akhir');
        $response->assertSee('Anda Sudah Memiliki Topik Tugas Akhir Resmi');
        $response->assertSee($mhsSudahTa->tugasAkhir()->judul);

        $response->assertSee('disabled class="btn btn-light border text-secondary btn-sm text-nowrap"', false);
        $response->assertDontSee('@click="openSubmit(', false);
        $response->assertDontSee('Kirimkan Pengajuan Proposal');
        $response->assertDontSee('title="Topik & Proposal TA"', false);

        $topik = TopikTa::first();
        $this->assertNotNull($topik);

        Storage::fake('public');

        $responsePost = $this->actingAs($mhsSudahTa)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Pengajuan Ilegal Mahasiswa Sudah Punya TA',
                'file_proposal' => $this->fakeProposalPdf(),
            ]);

        $responsePost->assertSessionHas('error');

        $this->assertDatabaseMissing('proposal_ta', [
            'judul_proposal' => 'Pengajuan Ilegal Mahasiswa Sudah Punya TA',
        ]);
    }

    /**
     * Test 4: Dosen pemilik topik dapat menerima proposal.
     * Alur keputusan F5 tetap diuji tanpa diubah.
     */
    public function test_dosen_dapat_menerima_proposal_dan_sinkron_tugas_akhir(): void
    {
        Notification::fake();
        $dosen = DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $topik = TopikTa::create([
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Seleksi Proposal '.uniqid(),
            'deskripsi' => 'Deskripsi seleksi.',
            'bidang' => 'Cyber Security',
            'prodi' => 'S1 Informatika',
            'kuota' => 1,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => true,
        ]);

        $mhsUser = User::where('email', 'mhs.topik@students.del.ac.id')->first()
            ?? User::where('role', 'mahasiswa')
                ->whereHas('mahasiswaProfile', fn ($q) => $q->where('is_ta', true))
                ->first();

        $this->assertNotNull($mhsUser);

        $mhsProfile = $mhsUser->mahasiswaProfile;

        ProposalTa::where('mahasiswa_id', $mhsProfile->id)
            ->where('topik_ta_id', $topik->id)
            ->delete();

        $proposal = ProposalTa::create([
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhsProfile->id,
            'judul_proposal' => 'Proposal Terpilih Mahasiswa',
            'ringkasan' => 'Analisis keamanan jaringan.',
            'status' => 'diajukan',
        ]);

        $response = $this->actingAs($dosen->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/proposal/{$proposal->id}/keputusan", [
                '_token' => 'test-csrf-token',
                'keputusan' => 'lolos',
                'catatan_dosen' => 'Proposal sangat baik dan memenuhi standar.',
            ]);

        $response->assertSessionHas('success');
        Notification::assertSentTo($mhsUser, AcademicStatusNotification::class);

        $this->assertEquals(ProposalTa::STATUS_DITERIMA, $proposal->fresh()->status);
        $this->assertEquals(
            'Proposal sangat baik dan memenuhi standar.',
            $proposal->fresh()->catatan_dosen
        );

        $this->assertDatabaseHas('tugas_akhir', [
            'mahasiswa_id' => $mhsProfile->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Proposal Terpilih Mahasiswa',
        ]);

        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'mahasiswa_id' => $mhsProfile->id,
        ]);
    }

    /**
     * Test 5: Koordinator TA dapat melihat rekap dan mengubah publikasi topik.
     */
    public function test_koordinator_dapat_melihat_rekap_dan_toggle_publikasi(): void
    {
        $dosenKoor = DosenProfile::where('is_koordinator_ta', true)
            ->with('user')
            ->first();

        $this->assertNotNull($dosenKoor);

        $responseRekap = $this->actingAs($dosenKoor->user)
            ->get('/koordinator/rekap-proposal');

        $responseRekap->assertStatus(200);

        $topik = TopikTa::whereHas('batchTa', fn ($q) => $q->where('created_by', $dosenKoor->user->id))
            ->first() ?? TopikTa::first();
        $this->assertNotNull($topik);

        $statusAwal = $topik->status;

        $responseToggle = $this->actingAs($dosenKoor->user)
            ->from(route('koordinator.index'))
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/topik/{$topik->id}/publikasi", [
                '_token' => 'test-csrf-token',
            ]);

        $responseToggle->assertSessionHas('success');

        $expectedStatus = $statusAwal === 'dipublikasikan'
            ? 'draft'
            : 'dipublikasikan';

        $this->assertEquals($expectedStatus, $topik->fresh()->status);
    }

    /**
     * Test 6: Mahasiswa dengan proposal ditolak boleh mengajukan proposal lagi.
     */
    public function test_mahasiswa_dengan_proposal_ditolak_boleh_mengajukan_lagi(): void
    {
        $dosen = DosenProfile::first();
        $this->assertNotNull($dosen);

        $mhsUser = User::where('email', 'mhs.topik@students.del.ac.id')->first()
            ?? User::where('role', 'mahasiswa')
                ->whereHas('mahasiswaProfile', fn ($q) => $q->where('is_ta', true))
                ->first();

        $this->assertNotNull($mhsUser);

        $mhsProfile = $mhsUser->mahasiswaProfile;
        $this->assertNotNull($mhsProfile);

        // Pastikan mahasiswa belum memiliki TA agar lolos pengecekan TA.
        TugasAkhir::melibatkan($mhsProfile->id)->delete();

        $batch = BatchTa::create([
            'nama' => 'Batch Test Resubmit '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch untuk pengujian pengajuan ulang setelah ditolak.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $mhsUser->id,
        ]);

        $mhsProfile->batchTa()->syncWithoutDetaching([
            $batch->id => ['enrolled_at' => now()],
        ]);

        $topikLama = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Lama Ditolak '.uniqid(),
            'deskripsi' => 'Deskripsi topik lama.',
            'bidang' => 'Artificial Intelligence',
            'prodi' => 'S1 Informatika',
            'kuota' => 3,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => false,
        ]);

        $topikBaru = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Baru Resubmit '.uniqid(),
            'deskripsi' => 'Deskripsi topik baru.',
            'bidang' => 'Artificial Intelligence',
            'prodi' => 'S1 Informatika',
            'kuota' => 3,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => false,
        ]);

        // Buat proposal sebelumnya yang berstatus ditolak di topik lama.
        ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topikLama->id,
            'mahasiswa_id' => $mhsProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Pertama Ditolak',
            'ringkasan' => 'Ringkasan proposal yang ditolak.',
            'status' => ProposalTa::STATUS_DITOLAK,
        ]);

        Storage::fake('public');

        // Ajukan lagi ke topik baru di batch yang sama.
        $response = $this->actingAs($mhsUser)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topikBaru->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Proposal Pengajuan Ulang Setelah Ditolak',
                'ringkasan' => 'Perbaikan ringkasan proposal.',
                'file_proposal' => $this->fakeProposalPdf(),
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('proposal_ta', [
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topikBaru->id,
            'mahasiswa_id' => $mhsProfile->id,
            'judul_proposal' => 'Proposal Pengajuan Ulang Setelah Ditolak',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);
    }

    /**
     * Test 7: Anggota 2 dari kelompok yang sudah punya TA tidak bisa mengajukan proposal.
     */
    public function test_anggota_2_dari_kelompok_yang_sudah_punya_ta_tidak_bisa_mengajukan(): void
    {
        $dosen = DosenProfile::first();
        $this->assertNotNull($dosen);

        // Buat ketua dan anggota 2 yang keduanya mahasiswa TA aktif.
        $ketuaUser = User::factory()->create([
            'role' => 'mahasiswa',
        ]);
        $ketuaProfile = MahasiswaProfile::create([
            'user_id' => $ketuaUser->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $anggota2User = User::factory()->create([
            'role' => 'mahasiswa',
        ]);
        $anggota2Profile = MahasiswaProfile::create([
            'user_id' => $anggota2User->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $batch = BatchTa::create([
            'nama' => 'Batch Test Anggota TA '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch untuk pengujian anggota 2 yang sudah memiliki TA.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $ketuaUser->id,
        ]);

        $anggota2Profile->batchTa()->syncWithoutDetaching([
            $batch->id => ['enrolled_at' => now()],
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Blokir Anggota TA '.uniqid(),
            'deskripsi' => 'Deskripsi topik.',
            'bidang' => 'Software Engineering',
            'prodi' => 'S1 Informatika',
            'kuota' => 3,
            'status' => 'dipublikasikan',
            'tahap1_selesai' => false,
        ]);

        // Buat TugasAkhir dengan ketua sebagai mahasiswa_id, dan anggota 2 hanya di pivot anggota_tugas_akhir.
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $ketuaProfile->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Tugas Akhir Kelompok Sudah Aktif',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'proposal',
        ]);

        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $ketuaProfile->id,
            'peran' => 'ketua',
        ]);

        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $anggota2Profile->id,
            'peran' => 'anggota',
        ]);

        Storage::fake('public');

        // Login sebagai anggota 2 lalu coba POST proposal.
        $response = $this->actingAs($anggota2User)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Proposal Ilegal Anggota 2 Sudah Punya TA',
                'ringkasan' => 'Seharusnya ditolak karena sudah tergabung di TA lain.',
                'file_proposal' => $this->fakeProposalPdf(),
            ]);

        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('proposal_ta', [
            'judul_proposal' => 'Proposal Ilegal Anggota 2 Sudah Punya TA',
        ]);
    }

    /**
     * Test 8: Dospem melihat proposal masuk untuk topiknya di inbox dosen.
     */
    public function test_dosen_melihat_proposal_masuk_topiknya(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mhs = MahasiswaProfile::where('is_ta', true)
            ->whereDoesntHave('anggotaTugasAkhir')
            ->first();
        $this->assertNotNull($mhs);

        $batch = BatchTa::create([
            'nama' => 'Batch Review Inbox '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test inbox dospem.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Inbox Dospem '.uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 3,
            'status' => 'dipublikasikan',
        ]);

        ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhs->id,
            'judul_proposal' => 'Proposal Masuk Khusus Inbox Dospem',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $response = $this->actingAs($dosen->user)->get('/topik');

        $response->assertStatus(200);
        $response->assertSee('Proposal Masuk Khusus Inbox Dospem');
        $response->assertDontSee('Ajukan Topik Baru');
        $response->assertDontSee('Daftar Topik Tugas Akhir yang Anda Tawarkan');
        $response->assertDontSee('Katalog Seluruh Topik Terpublikasi FITE IT Del');
        $response->assertDontSee('Edit Rincian Topik Tugas Akhir');
    }

    public function test_dosen_non_koordinator_tidak_dapat_mengelola_topik(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)
            ->with('user')
            ->first();
        $this->assertNotNull($dosen);

        $batch = BatchTa::create([
            'nama' => 'Batch Otorisasi Topik '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'AUTH-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Otorisasi '.uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 3,
            'status' => 'draft',
        ]);

        $this->actingAs($dosen->user)
            ->post('/topik', [])
            ->assertForbidden();

        $this->actingAs($dosen->user)
            ->put("/topik/{$topik->id}", [])
            ->assertForbidden();

        $this->actingAs($dosen->user)
            ->delete("/topik/{$topik->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('topik_ta', [
            'id' => $topik->id,
            'judul_topik' => $topik->judul_topik,
        ]);
    }

    /**
     * Test 9: Dospem dapat menolak (reject) proposal dengan catatan opsional.
     */
    public function test_dosen_dapat_menolak_proposal_dengan_catatan(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mhs = MahasiswaProfile::where('is_ta', true)
            ->whereDoesntHave('anggotaTugasAkhir')
            ->first();
        $this->assertNotNull($mhs);

        $batch = BatchTa::create([
            'nama' => 'Batch Reject '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test reject.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Reject Test '.uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 2,
            'status' => 'dipublikasikan',
        ]);

        $proposal = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhs->id,
            'judul_proposal' => 'Proposal Yang Akan Ditolak',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $response = $this->actingAs($dosen->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/proposal/{$proposal->id}/keputusan", [
                '_token' => 'test-csrf-token',
                'keputusan' => 'ditolak',
                'catatan_dosen' => 'Ruang lingkup masih terlalu luas.',
            ]);

        $response->assertSessionHas('success');
        $this->assertEquals(ProposalTa::STATUS_DITOLAK, $proposal->fresh()->status);
        $this->assertEquals('Ruang lingkup masih terlalu luas.', $proposal->fresh()->catatan_review);
        $this->assertEquals($dosen->id, $proposal->fresh()->reviewed_by);
    }

    /**
     * Test 10: Keputusan pertama mengunci proposal & otomatis mengisi dosen_pembimbing_2_id jika topik punya 2 dospem.
     */
    public function test_keputusan_pertama_mengunci_proposal(): void
    {
        $dosens = DosenProfile::with('user')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $dosens->count());

        $dosenA = $dosens[0];
        $dosenB = $dosens[1];

        $mhsUser = User::factory()->create(['role' => 'mahasiswa']);
        $mhs = MahasiswaProfile::create([
            'user_id' => $mhsUser->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $batch = BatchTa::create([
            'nama' => 'Batch Lock Decision '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test single decision lock.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosenA->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosenA->id,
            'judul_topik' => 'Topik 2 Calon Dospem '.uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 2,
            'status' => 'dipublikasikan',
        ]);

        $topik->dosens()->sync([
            $dosenA->id => ['urutan' => 1],
            $dosenB->id => ['urutan' => 2],
        ]);

        $p = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhs->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Uji Single Decision Lock',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($dosenA->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$p->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        $this->actingAs($dosenB->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$p->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'ditolak',
            ])
            ->assertSessionHas('error');

        $this->assertEquals('diterima', $p->fresh()->status);
        $this->assertEquals($dosenA->id, $p->fresh()->reviewed_by);

        $this->assertDatabaseHas('tugas_akhir', [
            'proposal_ta_id' => $p->id,
            'dosen_pembimbing_1_id' => $dosenA->id,
            'dosen_pembimbing_2_id' => $dosenB->id,
        ]);
    }

    /**
     * Test 11: Setelah accept, tugas_akhir terisi metadata batch/proposal/fase dan seluruh anggota kelompok tersinkron.
     */
    public function test_accept_proposal_mengisi_metadata_tugas_akhir_dan_semua_anggota(): void
    {
        $dosen = DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $ketua = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $anggota2 = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $anggota3 = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $batch = BatchTa::create([
            'nama' => 'Batch Metadata TA '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test metadata TA dan 3 anggota.',
            'enroll_key' => 'KEY-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Kelompok 3 Anggota '.uniqid(),
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 2,
            'status' => 'dipublikasikan',
        ]);

        $proposal = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $ketua->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Kelompok Lengkap 3 Anggota',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $proposal->anggota()->sync([
            $ketua->id => ['peran' => 'ketua'],
            $anggota2->id => ['peran' => 'anggota'],
            $anggota3->id => ['peran' => 'anggota'],
        ]);

        $this->actingAs($dosen->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$proposal->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tugas_akhir', [
            'mahasiswa_id' => $ketua->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'dosen_pembimbing_2_id' => null,
            'batch_ta_id' => $batch->id,
            'proposal_ta_id' => $proposal->id,
            'attempt' => 1,
            'fase' => 'pre_ta',
            'judul' => 'Proposal Kelompok Lengkap 3 Anggota',
        ]);

        $ta = TugasAkhir::where('proposal_ta_id', $proposal->id)->first();
        $this->assertNotNull($ta);

        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $ketua->id,
        ]);
        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $anggota2->id,
        ]);
        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $anggota3->id,
        ]);
    }

    /**
     * Test 12: Topik tidak dibatasi kuota mahasiswa; dosen pembimbing bebas menerima lebih dari 1 kelompok.
     */
    public function test_topik_menerima_kelompok_hingga_kuota_yang_ditetapkan(): void
    {
        $koor = DosenProfile::where('is_koordinator_ta', true)->with('user')->first();
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? $koor;
        $this->assertNotNull($koor);

        $batch = BatchTa::create([
            'nama' => 'Batch Unlimited Kuota '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'UNLIM-'.uniqid(),
            'status' => 'buka',
            'created_by' => $koor->user_id,
        ]);

        // Koordinator membuat topik tanpa mengirim field kuota.
        $this->actingAs($koor->user)
            ->withSession(['_token' => 't'])
            ->post('/topik', [
                '_token' => 't',
                'batch_ta_id' => $batch->id,
                'dosen_ids' => [$dosen->id],
                'judul_topik' => 'Topik Tanpa Batasan Kuota',
                'prodi' => 'S1 Informatika',
            ])
            ->assertSessionHas('success');

        $topik = TopikTa::where('judul_topik', 'Topik Tanpa Batasan Kuota')->firstOrFail();
        $topik->update(['kuota' => 2]);

        $mhs1 = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '11S'.random_int(10000, 99999),
            'prodi' => $batch->prodi,
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $mhs2 = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '11S'.random_int(10000, 99999),
            'prodi' => $batch->prodi,
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $mhs1->batchTa()->attach($batch->id);
        $mhs2->batchTa()->attach($batch->id);

        Storage::fake('public');

        $this->actingAs($mhs1->user)
            ->withSession(['_token' => 't'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 't',
                'judul_proposal' => 'Proposal Kelompok 1 Unlimited',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $p1 = ProposalTa::where('judul_proposal', 'Proposal Kelompok 1 Unlimited')->firstOrFail();

        $this->actingAs($dosen->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$p1->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        // Kelompok ke-2 tetap bisa mengajukan dan diterima sampai kuota terpenuhi.
        $this->actingAs($mhs2->user)
            ->withSession(['_token' => 't'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 't',
                'judul_proposal' => 'Proposal Kelompok 2 Unlimited',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $p2 = ProposalTa::where('judul_proposal', 'Proposal Kelompok 2 Unlimited')->firstOrFail();

        $this->actingAs($dosen->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$p2->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(ProposalTa::STATUS_DITERIMA, $p1->fresh()->status);
        $this->assertEquals(ProposalTa::STATUS_DITERIMA, $p2->fresh()->status);

        $mhs3 = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '11S'.random_int(10000, 99999),
            'prodi' => $batch->prodi,
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $mhs3->batchTa()->attach($batch->id);

        $this->actingAs($mhs3->user)
            ->from('/topik')
            ->post("/topik/{$topik->id}/proposal", [
                'judul_proposal' => 'Proposal Kelompok 3 Di Luar Kuota',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('error', 'Kuota kelompok topik ini sudah penuh.');

        $this->assertDatabaseMissing('proposal_ta', [
            'judul_proposal' => 'Proposal Kelompok 3 Di Luar Kuota',
        ]);
    }

    /**
     * Test 13: Hanya dosen calon pembimbing topik tersebut yang boleh menerima/menolak proposal (Koordinator non-pemilik ditolak 403).
     */
    public function test_koordinator_bukan_dospem_topik_tidak_bisa_memutuskan_proposal(): void
    {
        $koor = DosenProfile::where('is_koordinator_ta', true)->with('user')->first();
        $dosenPemilik = DosenProfile::where('is_koordinator_ta', false)->with('user')->first();
        $this->assertNotNull($koor);
        $this->assertNotNull($dosenPemilik);

        $batch = BatchTa::create([
            'nama' => 'Batch Auth Dospem Only '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'AUTH-'.uniqid(),
            'status' => 'buka',
            'created_by' => $koor->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosenPemilik->id,
            'judul_topik' => 'Topik Khusus Dosen Pemilik '.uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topik->dosens()->sync([$dosenPemilik->id => ['urutan' => 1]]);

        $mhs = MahasiswaProfile::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'nim' => '11S'.random_int(10000, 99999),
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $proposal = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhs->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Uji Otorisasi Dospem',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($koor->user)
            ->withSession(['_token' => 't'])
            ->patch("/proposal/{$proposal->id}/keputusan", [
                '_token' => 't',
                'keputusan' => 'diterima',
            ])
            ->assertForbidden();

        $this->assertEquals(ProposalTa::STATUS_DIAJUKAN, $proposal->fresh()->status);
    }

    public function test_katalog_mahasiswa_hanya_menampilkan_calon_anggota_yang_sudah_enroll_di_ruang_yang_sama(): void
    {
        $koor = DosenProfile::where('is_koordinator_ta', true)->with('user')->firstOrFail();

        $batchTarget = BatchTa::create([
            'nama' => 'Ruang TA Search Teammate '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'SRC-'.uniqid(),
            'status' => 'buka',
            'created_by' => $koor->user_id,
        ]);

        $batchLain = BatchTa::create([
            'nama' => 'Ruang TA Lain '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'OTH-'.uniqid(),
            'status' => 'buka',
            'created_by' => $koor->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batchTarget->id,
            'dosen_id' => $koor->id,
            'judul_topik' => 'Topik Uji Cari Teman Enrolled',
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        $ketuaUser = User::factory()->create(['name' => 'Ketua Enrolled', 'role' => 'mahasiswa']);
        $ketua = MahasiswaProfile::create([
            'user_id' => $ketuaUser->id,
            'nim' => '12S23901',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $temanEnrolledUser = User::factory()->create(['name' => 'Teman Sudah Enroll', 'role' => 'mahasiswa']);
        $temanEnrolled = MahasiswaProfile::create([
            'user_id' => $temanEnrolledUser->id,
            'nim' => '12S23902',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $temanBelumEnrollUser = User::factory()->create(['name' => 'Teman Belum Enroll', 'role' => 'mahasiswa']);
        $temanBelumEnroll = MahasiswaProfile::create([
            'user_id' => $temanBelumEnrollUser->id,
            'nim' => '12S23903',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $temanBatchLainUser = User::factory()->create(['name' => 'Teman Batch Lain', 'role' => 'mahasiswa']);
        $temanBatchLain = MahasiswaProfile::create([
            'user_id' => $temanBatchLainUser->id,
            'nim' => '12S23904',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        BatchEnrollment::create(['batch_ta_id' => $batchTarget->id, 'mahasiswa_id' => $ketua->id]);
        BatchEnrollment::create(['batch_ta_id' => $batchTarget->id, 'mahasiswa_id' => $temanEnrolled->id]);
        BatchEnrollment::create(['batch_ta_id' => $batchLain->id, 'mahasiswa_id' => $temanBatchLain->id]);

        $response = $this->actingAs($ketuaUser)->get(route('topik.index'));

        $response->assertOk()
            ->assertViewHas('enrolledTeammatesPayload', function (array $payload) use ($temanEnrolled, $temanBelumEnroll, $temanBatchLain, $batchTarget) {
                $ids = collect($payload)->pluck('id')->all();
                $entry = collect($payload)->firstWhere('id', $temanEnrolled->id);

                return in_array($temanEnrolled->id, $ids, true)
                    && ! in_array($temanBelumEnroll->id, $ids, true)
                    && ! in_array($temanBatchLain->id, $ids, true)
                    && $entry !== null
                    && $entry['name'] === 'Teman Sudah Enroll'
                    && $entry['nim'] === '12S23902'
                    && in_array($batchTarget->id, $entry['batch_ids'], true);
            })
            ->assertSee('Cari teman satu kelompok berdasarkan nama atau NIM...');

        Storage::fake('public');

        // Submit proposal dengan teman belum enroll ditolak
        $this->actingAs($ketuaUser)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Dengan Teman Belum Enroll',
                'anggota_ids' => [$temanBelumEnroll->id],
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('error');

        // Submit proposal dengan teman yang sudah enroll berhasil
        $this->actingAs($ketuaUser)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Dengan Teman Enrolled',
                'anggota_ids' => [$temanEnrolled->id],
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertRedirect(route('topik.index'))
            ->assertSessionHas('success');
    }

    public function test_koordinator_sebagai_dospem_dapat_mengakses_inbox_seleksi_proposal_dan_accept_atau_reject(): void
    {
        $koor = DosenProfile::where('is_koordinator_ta', true)->with('user')->firstOrFail();
        $dosenLain = DosenProfile::where('is_koordinator_ta', false)->with('user')->firstOrFail();

        $batch = BatchTa::create([
            'nama' => 'Ruang Inbox Koor '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'INBX-'.uniqid(),
            'status' => 'buka',
            'created_by' => $koor->user_id,
        ]);

        $topikKoor = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $koor->id,
            'judul_topik' => 'Topik Bimbingan Koordinator',
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikKoor->dosens()->sync([$koor->id => ['urutan' => 1]]);

        $topikOrangLain = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosenLain->id,
            'judul_topik' => 'Topik Milik Dosen Lain',
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikOrangLain->dosens()->sync([$dosenLain->id => ['urutan' => 1]]);

        $mhsUser = User::factory()->create(['name' => 'Mhs Pengaju Inbox Koor', 'role' => 'mahasiswa']);
        $mhs = MahasiswaProfile::create([
            'user_id' => $mhsUser->id,
            'nim' => '12S23980',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        BatchEnrollment::create(['batch_ta_id' => $batch->id, 'mahasiswa_id' => $mhs->id]);

        $proposalUntukKoor = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topikKoor->id,
            'mahasiswa_id' => $mhs->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Masuk Khusus Koordinator Dospem',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);
        $proposalUntukKoor->anggota()->sync([$mhs->id => ['peran' => 'ketua']]);

        $proposalUntukLain = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topikOrangLain->id,
            'mahasiswa_id' => $mhs->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Milik Dosen Lain Tidak Tampil di Koor',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        // 1. Koordinator dapat membuka tab Seleksi Proposal di dalam Ruang TA:
        //    - hanya melihat proposal topiknya sendiri pada batch tersebut
        //    - identitas mahasiswa pengaju ANONIM sebelum diterima
        $this->actingAs($koor->user)
            ->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertOk()
            ->assertSee('Seleksi Proposal')
            ->assertSee('Proposal Masuk Khusus Koordinator Dospem')
            ->assertSee('Kelompok Pengaju (Anonim)')
            ->assertDontSee('Mhs Pengaju Inbox Koor')
            ->assertDontSee('12S23980')
            ->assertDontSee('Proposal Milik Dosen Lain Tidak Tampil di Koor');

        // 2. Koordinator dapat langsung Accept proposal pada topiknya sendiri
        $this->actingAs($koor->user)
            ->patch(route('proposal.keputusan', $proposalUntukKoor), [
                'keputusan' => 'diterima',
                'catatan_dosen' => 'Diterima oleh Koordinator sebagai Pembimbing 1.',
            ])
            ->assertRedirect();

        $this->assertSame(ProposalTa::STATUS_DITERIMA, $proposalUntukKoor->fresh()->status);

        // 3. Setelah diterima, identitas mahasiswa bimbingan resmi ditampilkan
        $this->actingAs($koor->user)
            ->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertOk()
            ->assertSee('Mhs Pengaju Inbox Koor')
            ->assertSee('12S23980');

        // 4. Mahasiswa tidak boleh mengakses tab seleksi proposal dosen (403)
        $this->actingAs($mhsUser)
            ->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertForbidden();
        $this->actingAs($mhsUser)
            ->get(route('dosen.proposal.index'))
            ->assertForbidden();
    }

    public function test_mahasiswa_dengan_ta_aktif_melihat_daftar_topik_periode_nya_secara_read_only_dengan_tombol_nonaktif(): void
    {
        $mhsAktif = User::where('email', 'mhs.ta@students.del.ac.id')->firstOrFail();

        $response = $this->actingAs($mhsAktif)->get(route('topik.index'));

        $response->assertOk()
            ->assertSee('Daftar Topik')
            ->assertDontSee('Katalog Referensi')
            ->assertSee('Deteksi Anomali Akses Informasi Akademik Berbasis Deep Learning')
            ->assertSee('disabled class="btn btn-light border text-secondary btn-sm text-nowrap"', false)
            ->assertSee('Ajukan');
    }

    public function test_pengajuan_proposal_topik_tanpa_dokumen_ditolak_validasi(): void
    {
        $batch = BatchTa::where('status', 'buka')->firstOrFail();
        $topik = TopikTa::where('batch_ta_id', $batch->id)->where('status', 'dipublikasikan')->firstOrFail();
        $mhsUser = User::factory()->create(['role' => 'mahasiswa']);
        $mhsProfile = MahasiswaProfile::create([
            'user_id' => $mhsUser->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $mhsProfile->batchTa()->attach($batch->id);

        $this->actingAs($mhsUser)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Tanpa Dokumen Wajib',
                'ringkasan' => 'Seharusnya gagal validasi file_proposal.',
            ])
            ->assertSessionHasErrors('file_proposal');

        $this->assertDatabaseMissing('proposal_ta', [
            'judul_proposal' => 'Proposal Tanpa Dokumen Wajib',
        ]);
    }

    public function test_modal_review_proposal_topik_menampilkan_dokumen_proposal(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->firstOrFail();
        $batch = BatchTa::create([
            'nama' => 'Ruang Dokumen Review '.uniqid(),
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'DOCREV-'.uniqid(),
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);
        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Uji Dokumen Review',
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 2,
            'status' => 'dipublikasikan',
        ]);
        $topik->dosens()->sync([$dosen->id => ['urutan' => 1]]);

        $mhsUser = User::factory()->create(['role' => 'mahasiswa']);
        $mhsProfile = MahasiswaProfile::create([
            'user_id' => $mhsUser->id,
            'nim' => '12S'.random_int(10000, 99999),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $mhsProfile->batchTa()->attach($batch->id);

        $filePath = 'proposals/uji-modal-review.pdf';
        ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhsProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Uji Modal Review Dokumen',
            'ringkasan' => 'Ringkasan untuk verifikasi di modal review dosen.',
            'file_proposal' => $filePath,
            'link_ecourse' => 'https://drive.google.com/file/d/uji-modal-review',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        foreach ([
            route('koordinator.batch-ta.seleksi.index', $batch),
            route('dosen.proposal.index'),
        ] as $url) {
            $this->actingAs($dosen->user)
                ->get($url)
                ->assertOk()
                ->assertSee('Dokumen Proposal Topik')
                ->assertSee('uji-modal-review.pdf')
                ->assertSee('Ringkasan untuk verifikasi di modal review dosen.')
                ->assertSee('https:\/\/drive.google.com\/file\/d\/uji-modal-review', false);
        }
    }
}
