<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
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
                    'enroll_key' => null,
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
                    'enroll_key' => null,
                    'status' => 'tutup',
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
            'judul_topik' => 'Topik Pengajuan Proposal Unik ' . uniqid(),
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
            'judul_topik' => 'Topik Seleksi Proposal ' . uniqid(),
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

        $this->assertEquals('lolos', $proposal->fresh()->status);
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
            'nama' => 'Batch Review Inbox ' . uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test inbox dospem.',
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Inbox Dospem ' . uniqid(),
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
            'nama' => 'Batch Reject ' . uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test reject.',
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Reject Test ' . uniqid(),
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
     * Test 8: Kuota dospem maksimal 2 proposal diterima per batch dihormati.
     */
    public function test_kuota_dospem_maksimal_dua_proposal_diterima_per_batch(): void
    {
        $dosen = DosenProfile::where('is_koordinator_ta', false)->with('user')->first()
            ?? DosenProfile::with('user')->first();
        $this->assertNotNull($dosen);

        $mahasiswaList = MahasiswaProfile::limit(3)->get();
        $this->assertGreaterThanOrEqual(3, $mahasiswaList->count());

        $batch = BatchTa::create([
            'nama' => 'Batch Kuota 2 ' . uniqid(),
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Batch test kuota 2 per dospem.',
            'status' => 'buka',
            'created_by' => $dosen->user_id,
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Kuota Dospem ' . uniqid(),
            'prodi' => 'S1 Informatika',
            'kuota' => 5,
            'status' => 'dipublikasikan',
        ]);

        $p1 = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mahasiswaList[0]->id,
            'judul_proposal' => 'Proposal Kelompok 1',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $p2 = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mahasiswaList[1]->id,
            'judul_proposal' => 'Proposal Kelompok 2',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        $p3 = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mahasiswaList[2]->id,
            'judul_proposal' => 'Proposal Kelompok 3 (Melebihi Kuota)',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        // Accept proposal 1 -> berhasil
        $this->actingAs($dosen->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/proposal/{$p1->id}/keputusan", [
                '_token' => 'test-csrf-token',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        // Accept proposal 2 -> berhasil (kuota 2/2)
        $this->actingAs($dosen->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/proposal/{$p2->id}/keputusan", [
                '_token' => 'test-csrf-token',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        // Accept proposal 3 -> ditolak karena kuota batch sudah penuh (2/2)
        $this->actingAs($dosen->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/proposal/{$p3->id}/keputusan", [
                '_token' => 'test-csrf-token',
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('error');

        $this->assertEquals(ProposalTa::STATUS_DITERIMA, $p1->fresh()->status);
        $this->assertEquals(ProposalTa::STATUS_DITERIMA, $p2->fresh()->status);
        $this->assertEquals(ProposalTa::STATUS_DIAJUKAN, $p3->fresh()->status);
    }
}