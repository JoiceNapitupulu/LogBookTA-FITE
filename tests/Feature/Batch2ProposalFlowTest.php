<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch2ProposalFlowTest extends TestCase
{
    use RefreshDatabase;

    private function fakeProposalPdf(): UploadedFile
    {
        return UploadedFile::fake()->create('proposal-topik.pdf', 120, 'application/pdf');
    }

    public function test_mahasiswa_gagal_dapat_mengajukan_proposal_attempt_2_walau_attempt_1_pernah_diterima(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [$student, $profile] = $this->createStudent($batch);

        $this->createTa($profile, $batch, ['fase' => 'gagal_batch_1', 'attempt' => 1]);

        // Proposal attempt 1 yang dulu diterima tidak boleh memblokir attempt 2.
        $lama = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $profile->id,
            'judul_proposal' => 'Proposal Batch 1',
            'status' => ProposalTa::STATUS_DITERIMA,
            'attempt' => 1,
        ]);
        $lama->anggota()->sync([$profile->id => ['peran' => 'ketua']]);

        Storage::fake('public');

        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Batch 2',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('proposal_ta', [
            'mahasiswa_id' => $profile->id,
            'judul_proposal' => 'Proposal Batch 2',
            'attempt' => 2,
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        // Proposal attempt 1 tidak berubah.
        $this->assertDatabaseHas('proposal_ta', [
            'id' => $lama->id,
            'attempt' => 1,
            'status' => ProposalTa::STATUS_DITERIMA,
        ]);
    }

    public function test_penolakan_proposal_topik_tidak_menaikkan_attempt_dan_boleh_ajukan_ulang(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [$student, $profile] = $this->createStudent($batch);

        Storage::fake('public');

        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Topik Awal',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $proposal1 = ProposalTa::where('mahasiswa_id', $profile->id)->firstOrFail();
        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $proposal1), [
                'keputusan' => 'ditolak',
                'catatan_review' => 'Topik belum sesuai ruang lingkup.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(ProposalTa::STATUS_DITOLAK, $proposal1->fresh()->status);
        $this->assertSame(1, (int) $proposal1->fresh()->attempt);

        $this->actingAs($student)
            ->get(route('topik.index'))
            ->assertOk()
            ->assertDontSee('Batch 2: Anda mengulang dari pilih topik');

        $this->actingAs($student)
            ->get(route('pre-ta.show', 'sempro'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('info');

        // Mahasiswa dapat mengajukan ulang tanpa penalti, tetap di attempt 1.
        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Topik Revisi',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $proposal2 = ProposalTa::where('mahasiswa_id', $profile->id)
            ->where('judul_proposal', 'Proposal Topik Revisi')
            ->firstOrFail();

        $this->assertSame(1, (int) $proposal2->attempt);

        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $proposal2), ['keputusan' => 'diterima'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tugas_akhir', [
            'mahasiswa_id' => $profile->id,
            'proposal_ta_id' => $proposal2->id,
            'batch_ta_id' => $batch->id,
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);
    }

    public function test_approval_decrements_dosen_quota_and_rejects_when_it_is_exhausted(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $dosen->update(['sisa_kuota_bimbingan' => 1]);
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        $topik->update(['kuota' => 2]);

        Storage::fake('public');
        [$firstStudent, $firstProfile] = $this->createStudent($batch);
        $this->actingAs($firstStudent)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Kelompok Kuota Dosen 1',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');
        $firstProposal = ProposalTa::where('mahasiswa_id', $firstProfile->id)->firstOrFail();

        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $firstProposal), ['keputusan' => 'diterima'])
            ->assertSessionHas('success');
        $this->assertSame(0, (int) $dosen->fresh()->sisa_kuota_bimbingan);

        [$secondStudent, $secondProfile] = $this->createStudent($batch);
        $this->actingAs($secondStudent)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Kelompok Kuota Dosen 2',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');
        $secondProposal = ProposalTa::where('mahasiswa_id', $secondProfile->id)->firstOrFail();

        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $secondProposal), ['keputusan' => 'diterima'])
            ->assertSessionHas('error', 'Kuota bimbingan dosen ini sudah habis.');

        $this->assertSame(ProposalTa::STATUS_DIAJUKAN, $secondProposal->fresh()->status);
        $this->assertSame(0, (int) $dosen->fresh()->sisa_kuota_bimbingan);
    }

    public function test_mahasiswa_dengan_ta_aktif_tidak_dapat_mengajukan_proposal(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [$student, $profile] = $this->createStudent($batch);

        $this->createTa($profile, $batch, ['fase' => 'sempro', 'attempt' => 1]);

        Storage::fake('public');

        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Tidak Boleh Masuk',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('proposal_ta', ['judul_proposal' => 'Tidak Boleh Masuk']);
    }

    public function test_proposal_aktif_attempt_2_memblokir_pengajuan_kedua(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [$student, $profile] = $this->createStudent($batch);

        $this->createTa($profile, $batch, ['fase' => 'gagal_batch_1', 'attempt' => 1]);

        Storage::fake('public');

        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Pengajuan Pertama',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('success');

        $this->actingAs($student)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Pengajuan Kedua',
                'file_proposal' => $this->fakeProposalPdf(),
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, ProposalTa::where('mahasiswa_id', $profile->id)->where('attempt', 2)->count());
    }

    public function test_keputusan_diterima_membuat_ta_attempt_2_dan_attempt_1_tetap_utuh(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [$student, $profile] = $this->createStudent($batch);

        $ta1 = $this->createTa($profile, $batch, [
            'judul' => 'Judul Batch 1',
            'fase' => 'gagal_batch_1',
            'attempt' => 1,
        ]);

        $proposal = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $profile->id,
            'judul_proposal' => 'Judul Batch 2',
            'status' => ProposalTa::STATUS_DIAJUKAN,
            'attempt' => 2,
        ]);
        $proposal->anggota()->sync([$profile->id => ['peran' => 'ketua']]);

        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $proposal), [
                'keputusan' => 'diterima',
                'catatan_review' => 'Disetujui untuk Batch 2.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, TugasAkhir::where('mahasiswa_id', $profile->id)->count());

        // Attempt 1 tidak tertimpa.
        $ta1->refresh();
        $this->assertSame('Judul Batch 1', $ta1->judul);
        $this->assertSame('gagal_batch_1', $ta1->fase);
        $this->assertSame(1, (int) $ta1->attempt);

        // Attempt 2 dibuat baru, terhubung ke proposal.
        $ta2 = TugasAkhir::where('mahasiswa_id', $profile->id)->where('attempt', 2)->firstOrFail();
        $this->assertSame('Judul Batch 2', $ta2->judul);
        $this->assertSame('pre_ta', $ta2->fase);
        $this->assertSame($proposal->id, $ta2->proposal_ta_id);
        $this->assertSame($batch->id, $ta2->batch_ta_id);
        $this->assertSame($dosen->id, $ta2->dosen_pembimbing_1_id);
        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'tugas_akhir_id' => $ta2->id,
            'mahasiswa_id' => $profile->id,
        ]);

        // TA berjalan mahasiswa kini attempt 2.
        $this->assertSame($ta2->id, $student->fresh()->tugasAkhir()?->id);
    }

    public function test_keputusan_diterima_pada_batch_1_tetap_membuat_ta_attempt_1(): void
    {
        [$dosenUser, $dosen] = $this->createDosen();
        $batch = $this->createBatch($dosenUser);
        $topik = $this->createTopik($batch, $dosen);
        [, $profile] = $this->createStudent($batch);

        $proposal = ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $profile->id,
            'judul_proposal' => 'Judul Batch 1 Baru',
            'status' => ProposalTa::STATUS_DIAJUKAN,
            'attempt' => 1,
        ]);
        $proposal->anggota()->sync([$profile->id => ['peran' => 'ketua']]);

        $this->actingAs($dosenUser)
            ->patch(route('proposal.keputusan', $proposal), ['keputusan' => 'diterima'])
            ->assertSessionHas('success');

        $this->assertSame(1, TugasAkhir::where('mahasiswa_id', $profile->id)->count());
        $this->assertDatabaseHas('tugas_akhir', [
            'mahasiswa_id' => $profile->id,
            'judul' => 'Judul Batch 1 Baru',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);
    }

    /**
     * @return array{0: User, 1: DosenProfile}
     */
    private function createDosen(): array
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'N'.$user->id,
            'kode_dosen' => 'D'.$user->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => false,
        ]);

        return [$user, $profile];
    }

    private function createBatch(User $creator): BatchTa
    {
        // status otomatis 'buka' karena enroll_key terisi (lihat BatchTa::booted).
        return BatchTa::create([
            'nama' => 'Batch Uji',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => 'TA2526-ABCD',
            'created_by' => $creator->id,
        ]);
    }

    private function createTopik(BatchTa $batch, DosenProfile $dosen): TopikTa
    {
        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Uji Batch 2',
            'prodi' => 'S1 Informatika',
            'kuota' => 10,
            'status' => 'dipublikasikan',
        ]);
        $topik->dosens()->attach($dosen->id, ['urutan' => 1]);

        return $topik;
    }

    /**
     * Mahasiswa TA yang sudah terdaftar pada batch.
     *
     * @return array{0: User, 1: MahasiswaProfile}
     */
    private function createStudent(BatchTa $batch): array
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'TEST'.$student->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2022,
            'is_ta' => true,
        ]);
        $profile->batchTa()->attach($batch->id, ['enrolled_at' => now()]);

        return [$student, $profile];
    }

    private function createTa(MahasiswaProfile $profile, BatchTa $batch, array $attributes = []): TugasAkhir
    {
        $ta = TugasAkhir::create(array_merge([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'judul' => 'TA Uji',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'proposal',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ], $attributes));

        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $profile->id,
        ]);

        return $ta;
    }
}
