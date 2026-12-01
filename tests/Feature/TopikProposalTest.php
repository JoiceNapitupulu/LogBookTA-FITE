<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TopikProposalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! User::where('email', 'mhs.ta@students.del.ac.id')->exists()) {
            $this->seed();
        }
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
        $response->assertDontSee($dosen->user->name);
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

        $batch = $mhsProfile->batchTa()->first();

        if (! $batch) {
            $batch = BatchTa::first();

            if (! $batch) {
                $batch = BatchTa::create([
                    'nama' => 'Batch Test Proposal',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Batch untuk pengujian proposal.',
                    'enroll_key' => 'KEY-'.uniqid(),
                    'status' => 'buka',
                    'created_by' => $mhsUser->id,
                ]);
            }

            $mhsProfile->batchTa()->syncWithoutDetaching([
                $batch->id => ['enrolled_at' => now()],
            ]);
        }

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

        ProposalTa::where('mahasiswa_id', $mhsProfile->id)
            ->where('topik_ta_id', $topik->id)
            ->delete();

        $response = $this->actingAs($mhsUser)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Pengembangan Model Prediksi Mahasiswa',
                'ringkasan' => 'Ringkasan proposal detil untuk penelitian.',
                'link_ecourse' => 'https://ecourse.del.ac.id/mod/assign/view.php?id=9999',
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

        $response->assertDontSee('Ajukan Proposal Topik Ini');
        $response->assertDontSee('Kirimkan Pengajuan Proposal');
        $response->assertDontSee('title="Topik & Proposal TA"', false);

        $topik = TopikTa::first();
        $this->assertNotNull($topik);

        $responsePost = $this->actingAs($mhsSudahTa)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/topik/{$topik->id}/proposal", [
                '_token' => 'test-csrf-token',
                'judul_proposal' => 'Pengajuan Ilegal Mahasiswa Sudah Punya TA',
            ]);

        $responsePost->assertSessionHas('error');

        $this->assertDatabaseMissing('proposal_ta', [
            'judul_proposal' => 'Pengajuan Ilegal Mahasiswa Sudah Punya TA',
        ]);
    }

    /**
     * Test 3: Mahasiswa Non-TA dilarang mengakses topik dan proposal.
     */
    public function test_mahasiswa_non_ta_dilarang_mengakses_topik_dan_proposal(): void
    {
        $mhsNonTaUser = User::where('role', 'mahasiswa')
            ->whereHas('mahasiswaProfile', fn ($q) => $q->where('is_ta', false))
            ->first();

        $this->assertNotNull($mhsNonTaUser);

        $responseGet = $this->actingAs($mhsNonTaUser)->get('/topik');

        $responseGet->assertRedirect(route('dashboard'));
        $responseGet->assertSessionHas('error');

        $topik = TopikTa::first();

        if ($topik) {
            $responsePost = $this->actingAs($mhsNonTaUser)
                ->withSession(['_token' => 'test-csrf-token'])
                ->post("/topik/{$topik->id}/proposal", [
                    '_token' => 'test-csrf-token',
                    'judul_proposal' => 'Proposal Ilegal Non TA',
                ]);

            $responsePost->assertRedirect(route('dashboard'));
            $responsePost->assertSessionHas('error');
        }
    }

    /**
     * Test 4: Dosen pemilik topik dapat menerima proposal.
     * Alur keputusan F5 tetap diuji tanpa diubah.
     */
    public function test_dosen_dapat_menerima_proposal_dan_sinkron_tugas_akhir(): void
    {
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

        $topik = TopikTa::first();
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
     * Test 6: Dospem melihat proposal masuk untuk topiknya di inbox dosen.
     */
    public function test_dosen_melihat_proposal_masuk_topiknya(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mhs = MahasiswaProfile::first();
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
    }

    /**
     * Test 7: Dospem dapat menolak (reject) proposal dengan catatan opsional.
     */
    public function test_dosen_dapat_menolak_proposal_dengan_catatan(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mhs = MahasiswaProfile::first();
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
     * Test 8: Keputusan pertama mengunci proposal sehingga dosen lain tidak bisa mengubahnya.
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
    }

    /**
     * Test 9: Setelah accept, tugas_akhir terisi metadata batch/proposal/fase dan seluruh anggota kelompok tersinkron.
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
}