<?php

namespace Tests\Feature\Api;

use App\Models\BatchDosenQuota;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\PembimbingInvitation;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBatchAndProposalFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeDosen(string $email, string $kode, string $prodi, bool $isKoor = false, int $kuota = 5): array
    {
        $user = User::create([
            'name' => "Dosen {$kode}",
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'dosen',
        ]);
        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0100'.random_int(10000, 99999),
            'kode_dosen' => $kode,
            'prodi' => $prodi,
            'is_koordinator_ta' => $isKoor,
            'sisa_kuota_bimbingan' => $kuota,
        ]);

        return [$user, $profile];
    }

    private function makeMahasiswa(string $email, string $nim, string $prodi, bool $isTa = true): array
    {
        $user = User::create([
            'name' => "Mhs {$nim}",
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'mahasiswa',
        ]);
        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => $prodi,
            'angkatan' => $isTa ? 2022 : 2024,
            'is_ta' => $isTa,
        ]);

        return [$user, $profile];
    }

    public function test_batch_prodi_isolation_and_non_ta_visibility(): void
    {
        [$koorSi] = $this->makeDosen('koor.si@del.ac.id', 'KSI', 'S1 Sistem Informasi', true);
        [$mhsSi] = $this->makeMahasiswa('mhs.si@students.del.ac.id', '12S22001', 'S1 Sistem Informasi', true);
        [$mhsIf] = $this->makeMahasiswa('mhs.if@students.del.ac.id', '11S22001', 'S1 Informatika', true);
        [$mhsTk3] = $this->makeMahasiswa('mhs.tk3@students.del.ac.id', '12S24001', 'S1 Sistem Informasi', false);

        Sanctum::actingAs($koorSi);
        $batchRes = $this->postJson('/api/v1/batches', [
            'nama' => 'TA SI 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TASI2026',
        ])->assertCreated()->assertJsonPath('data.prodi', 'S1 Sistem Informasi');

        $batchId = $batchRes->json('data.id');

        Sanctum::actingAs($mhsSi);
        $this->getJson('/api/v1/batches')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs($mhsIf);
        $this->getJson('/api/v1/batches')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/batches/{$batchId}")->assertStatus(403);
        $this->postJson("/api/v1/batches/{$batchId}/enroll", ['enroll_key' => 'TASI2026'])->assertStatus(403);

        Sanctum::actingAs($mhsTk3);
        $this->getJson('/api/v1/batches')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/batches/{$batchId}/enroll", ['enroll_key' => 'TASI2026'])->assertStatus(403);

        Sanctum::actingAs($mhsSi);
        $this->postJson("/api/v1/batches/{$batchId}/enroll", ['enroll_key' => 'TASI2026'])->assertCreated();
    }

    public function test_full_proposal_blind_review_accept_and_flow_h_three_stage(): void
    {
        Storage::fake('public');

        [$koorSi, $koorSiProf] = $this->makeDosen('koor.si@del.ac.id', 'KSI', 'S1 Sistem Informasi', true, 5);
        [$koorIf] = $this->makeDosen('koor.if@del.ac.id', 'KIF', 'S1 Informatika', true, 5);
        [$dsnP1, $dsnP1Prof] = $this->makeDosen('dsn.p1@del.ac.id', 'DP1', 'S1 Sistem Informasi', false, 3);
        [$dsnP2, $dsnP2Prof] = $this->makeDosen('dsn.p2@del.ac.id', 'DP2', 'S1 Sistem Informasi', false, 3);
        [$mhsUser, $mhsProf] = $this->makeMahasiswa('mhs1@students.del.ac.id', '12S22010', 'S1 Sistem Informasi', true);

        $batch = BatchTa::create([
            'nama' => 'TA SI 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'KEYSI26',
            'created_by' => $koorSi->id,
        ]);

        BatchDosenQuota::create(['batch_ta_id' => $batch->id, 'dosen_id' => $dsnP1Prof->id, 'kuota_maks' => 3, 'sisa_kuota' => 3]);
        BatchDosenQuota::create(['batch_ta_id' => $batch->id, 'dosen_id' => $dsnP2Prof->id, 'kuota_maks' => 3, 'sisa_kuota' => 3]);
        BatchEnrollment::create(['batch_ta_id' => $batch->id, 'mahasiswa_id' => $mhsProf->id]);

        // Koordinator menambah topik dengan 1 calon pembimbing (P1)
        Sanctum::actingAs($koorSi);
        $topikId = $this->postJson("/api/v1/batches/{$batch->id}/topics", [
            'judul_topik' => 'Topik API Pengujian',
            'kuota' => 2,
            'status' => 'dipublikasikan',
            'dosen_ids' => [$dsnP1Prof->id],
        ])->assertCreated()->json('data.id');

        // Mahasiswa mengajukan proposal topik
        Sanctum::actingAs($mhsUser);
        $proposalId = $this->post("/api/v1/topics/{$topikId}/proposals", [
            'judul_proposal' => 'Implementasi REST API Akademik',
            'ringkasan' => 'Ringkasan proposal topik.',
            'file_proposal' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        // Blind review: identitas ketua disembunyikan bagi dosen non-koordinator saat diajukan
        Sanctum::actingAs($dsnP1);
        $this->getJson("/api/v1/proposals/{$proposalId}")
            ->assertOk()
            ->assertJsonPath('data.is_blind_review', true)
            ->assertJsonPath('data.ketua', null);

        // P1 menerima proposal -> TA terbentuk & kuota P1 berkurang
        $decisionRes = $this->patchJson("/api/v1/proposals/{$proposalId}/decision", [
            'keputusan' => 'diterima',
            'catatan_review' => 'Disetujui.',
        ])->assertOk()->assertJsonPath('data.proposal.status', 'diterima');

        $taId = $decisionRes->json('data.tugas_akhir_id');
        $this->assertNotNull($taId);
        $this->assertSame(2, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $dsnP1Prof->id)->value('sisa_kuota'));

        // Flow H Tahap 1: P1 mengusulkan P2
        $inviteId = $this->postJson("/api/v1/tugas-akhir/{$taId}/invite-pembimbing-2", [
            'invited_dosen_id' => $dsnP2Prof->id,
            'catatan' => 'Mohon dampingi.',
        ])->assertCreated()->assertJsonPath('data.status', PembimbingInvitation::STATUS_MENUNGGU)->json('data.id');

        // Flow H Tahap 2: Calon P2 menyatakan bersedia -> status menunggu_koordinator, P2 & kuota BELUM berubah
        Sanctum::actingAs($dsnP2);
        $this->patchJson("/api/v1/pembimbing-invitations/{$inviteId}/respond", [
            'keputusan' => 'diterima',
            'catatan' => 'Bersedia.',
        ])->assertOk()->assertJsonPath('data.status', PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR);

        $this->assertNull(TugasAkhir::find($taId)->dosen_pembimbing_2_id);
        $this->assertSame(3, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $dsnP2Prof->id)->value('sisa_kuota'));

        // Isolasi prodi: Koordinator IF tidak boleh memutuskan usulan SI
        Sanctum::actingAs($koorIf);
        $this->patchJson("/api/v1/pembimbing-invitations/{$inviteId}/decide", [
            'keputusan' => 'diterima',
        ])->assertStatus(403);

        // Flow H Tahap 3: Koordinator SI menetapkan resmi -> P2 terisi & kuota P2 berkurang
        Sanctum::actingAs($koorSi);
        $this->patchJson("/api/v1/pembimbing-invitations/{$inviteId}/decide", [
            'keputusan' => 'diterima',
            'catatan_koordinator' => 'Kuota mencukupi.',
        ])->assertOk()->assertJsonPath('data.status', PembimbingInvitation::STATUS_DITERIMA);

        $this->assertSame($dsnP2Prof->id, (int) TugasAkhir::find($taId)->dosen_pembimbing_2_id);
        $this->assertSame(2, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $dsnP2Prof->id)->value('sisa_kuota'));

        // Detail TA menyertakan 4 tahap formal
        $this->getJson("/api/v1/tugas-akhir/{$taId}")
            ->assertOk()
            ->assertJsonCount(4, 'data.stages');
    }
}
