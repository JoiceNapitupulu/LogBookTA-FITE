<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchDosenQuota;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\PembimbingInvitation;
use App\Models\ProposalKandidatDosen;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Services\PreTaStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1RoundQuotaCarryOverTest extends TestCase
{
    use RefreshDatabase;

    private function fakePdf(): UploadedFile
    {
        return UploadedFile::fake()->create('proposal.pdf', 120, 'application/pdf');
    }

    /**
     * @return array{0: User, 1: DosenProfile}
     */
    private function createDosen(string $kode, bool $isKoordinator = false, string $prodi = 'S1 Sistem Informasi'): array
    {
        $user = User::factory()->create(['role' => 'dosen', 'name' => "Dosen {$kode}"]);
        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'NIDN-'.$kode.'-'.$user->id,
            'kode_dosen' => $kode,
            'prodi' => $prodi,
            'is_koordinator_ta' => $isKoordinator,
            'sisa_kuota_bimbingan' => 5,
        ]);

        return [$user, $profile];
    }

    private function createBatch(User $creator, string $tahun = '2026/2027', ?string $key = null): BatchTa
    {
        return BatchTa::create([
            'nama' => "Tugas Akhir {$tahun}",
            'tahun_ajaran' => $tahun,
            'enroll_key' => $key ?? BatchTa::generateEnrollKey($tahun),
            'created_by' => $creator->id,
        ]);
    }

    /**
     * @return array{0: User, 1: MahasiswaProfile}
     */
    private function createStudent(BatchTa $batch, ?string $nim = null, string $prodi = 'S1 Sistem Informasi'): array
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim ?? '12S'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            'prodi' => $prodi,
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $profile->batchTa()->attach($batch->id, ['enrolled_at' => now()]);

        return [$user, $profile];
    }

    private function createTopik(BatchTa $batch, array $dosenProfiles, int $kuota = 10): TopikTa
    {
        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosenProfiles[0]->id,
            'judul_topik' => 'Topik Uji '.$batch->id.'-'.$dosenProfiles[0]->kode_dosen,
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => $kuota,
            'status' => 'dipublikasikan',
        ]);

        $pivot = [];
        foreach (array_values($dosenProfiles) as $idx => $d) {
            $pivot[$d->id] = ['urutan' => $idx + 1];
        }
        $topik->dosens()->sync($pivot);

        return $topik;
    }

    public function test_batch_dosen_quota_terisolasi_per_tahun_ajaran(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR1', true);
        [$dosenUser, $dosen] = $this->createDosen('DSN1');
        $batch2526 = $this->createBatch($koorUser, '2025/2026', 'TA2526-ISO1');
        $batch2627 = $this->createBatch($koorUser, '2026/2027', 'TA2627-ISO1');

        // Atur kuota per batch via endpoint Koordinator
        $this->actingAs($koorUser)
            ->put(route('koordinator.batch-ta.quotas.update', $batch2526), [
                'quotas' => [$dosen->id => 2],
            ])
            ->assertSessionHas('success');

        $this->actingAs($koorUser)
            ->put(route('koordinator.batch-ta.quotas.update', $batch2627), [
                'quotas' => [$dosen->id => 1],
            ])
            ->assertSessionHas('success');

        // Dosen biasa ditolak (403) mengatur kuota
        $this->actingAs($dosenUser)
            ->put(route('koordinator.batch-ta.quotas.update', $batch2627), [
                'quotas' => [$dosen->id => 5],
            ])
            ->assertForbidden();

        $topik2627 = $this->createTopik($batch2627, [$dosen]);
        [$mhs1] = $this->createStudent($batch2627);
        [$mhs2] = $this->createStudent($batch2627);

        $this->actingAs($mhs1)->post(route('proposal.store', $topik2627), [
            'judul_proposal' => 'Proposal Satu 2627',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $prop1 = ProposalTa::where('judul_proposal', 'Proposal Satu 2627')->firstOrFail();

        $this->actingAs($dosenUser)->patch(route('proposal.keputusan', $prop1), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('success');

        // Kuota 2627 berkurang menjadi 0, sedangkan kuota 2526 tetap 2!
        $this->assertSame(0, BatchDosenQuota::where('batch_ta_id', $batch2627->id)->where('dosen_id', $dosen->id)->value('sisa_kuota'));
        $this->assertSame(2, BatchDosenQuota::where('batch_ta_id', $batch2526->id)->where('dosen_id', $dosen->id)->value('sisa_kuota'));

        // Mahasiswa kedua di 2627 ditolak saat accept karena kuota 2627 sudah habis
        $this->actingAs($mhs2)->post(route('proposal.store', $topik2627), [
            'judul_proposal' => 'Proposal Dua 2627',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $prop2 = ProposalTa::where('judul_proposal', 'Proposal Dua 2627')->firstOrFail();

        $this->actingAs($dosenUser)->patch(route('proposal.keputusan', $prop2), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('error', 'Kuota bimbingan dosen ini sudah habis.');
    }

    public function test_impor_csv_topik_ta_valid_dan_rollback_saat_ada_baris_invalid(): void
    {
        [$koorUser] = $this->createDosen('KOOR2', true);
        [$dosenUser1, $d1] = $this->createDosen('DS001');
        [, $d2] = $this->createDosen('DS002');
        $batch = $this->createBatch($koorUser);

        // Non-koordinator ditolak
        $csvBad = "judul_topik,deskripsi,prodi,kuota,kode_dosen_1,kode_dosen_2\n"
            ."Topik Valid,Deskripsi,S1 Sistem Informasi,2,DS001,\n"
            ."Topik Gagal,Deskripsi,S1 Sistem Informasi,2,TIDAKADA,\n";
        $badFile = UploadedFile::fake()->createWithContent('bad.csv', $csvBad);

        $this->actingAs($dosenUser1)
            ->post(route('koordinator.batch-ta.topik.import', $batch), ['file_csv' => $badFile])
            ->assertForbidden();

        // Rollback atomik: jika 1 baris gagal, tidak ada topik yang masuk
        $this->actingAs($koorUser)
            ->post(route('koordinator.batch-ta.topik.import', $batch), ['file_csv' => $badFile])
            ->assertSessionHas('error');
        $this->assertSame(0, TopikTa::where('batch_ta_id', $batch->id)->count());

        // CSV valid dengan 1 dosen & 2 dosen
        $csvOk = "judul_topik,deskripsi,prodi,kuota,kode_dosen_1,kode_dosen_2\n"
            ."Topik Satu Dosen,Desc 1,S1 Sistem Informasi,3,DS001,\n"
            ."Topik Dua Dosen,Desc 2,S1 Sistem Informasi,2,DS001,DS002\n";
        $okFile = UploadedFile::fake()->createWithContent('topik.csv', $csvOk);

        $this->actingAs($koorUser)
            ->post(route('koordinator.batch-ta.topik.import', $batch), ['file_csv' => $okFile])
            ->assertSessionHas('success');

        $t1 = TopikTa::where('judul_topik', 'Topik Satu Dosen')->firstOrFail();
        $t2 = TopikTa::where('judul_topik', 'Topik Dua Dosen')->firstOrFail();
        $this->assertSame(1, $t1->dosens()->count());
        $this->assertSame(2, $t2->dosens()->count());
        $this->assertSame([$d1->id, $d2->id], $t2->dosens()->orderBy('topik_ta_dosen.urutan')->pluck('dosen_profiles.id')->all());
    }

    public function test_proposal_topik_dosen_kunci_kandidat_1_dan_topik_mandiri_3_kandidat(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR3', true);
        [, $d1] = $this->createDosen('D1A');
        [, $d2] = $this->createDosen('D2A');
        [, $d3] = $this->createDosen('D3A');
        $batch = $this->createBatch($koorUser);
        $topik = $this->createTopik($batch, [$d1]);
        [$mhs1] = $this->createStudent($batch);
        [$mhs2] = $this->createStudent($batch);

        // Tamper Kandidat 1 pada topik dosen wajib ditolak validasi
        $this->actingAs($mhs1)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Tamper Kandidat',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d2->id, $d1->id, $d3->id],
            ])
            ->assertSessionHasErrors('kandidat_dosen_ids');

        // Submit topik dosen valid (kandidat 1 = d1 terkunci, 2 = d2, 3 = d3)
        $this->actingAs($mhs1)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Topik Dosen Valid',
                'file_proposal' => $this->fakePdf(),
                'kandidat_2_id' => $d2->id,
                'kandidat_3_id' => $d3->id,
            ])
            ->assertSessionHas('success');

        $propDosen = ProposalTa::where('judul_proposal', 'Proposal Topik Dosen Valid')->firstOrFail();
        $this->assertSame(
            [$d1->id, $d2->id, $d3->id],
            $propDosen->kandidatDosen()->pluck('dosen_id')->all()
        );

        // Submit topik buatan sendiri (topik_ta_id = null) wajib 3 kandidat unik
        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Topik Mandiri Kurang Kandidat',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d2->id, $d2->id, $d3->id],
            ])
            ->assertSessionHasErrors();

        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Proposal Topik Mandiri Valid',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d3->id, $d1->id, $d2->id],
            ])
            ->assertSessionHas('success');

        $propMandiri = ProposalTa::where('judul_proposal', 'Proposal Topik Mandiri Valid')->firstOrFail();
        $this->assertNull($propMandiri->topik_ta_id);
        $this->assertSame(ProposalTa::SUMBER_MANDIRI, $propMandiri->sumber_topik);
        $this->assertSame([$d3->id, $d1->id, $d2->id], $propMandiri->kandidatDosen()->pluck('dosen_id')->all());
    }

    public function test_next_proposal_attempt_tidak_pernah_naik_karena_penolakan_topik(): void
    {
        [$koorUser] = $this->createDosen('KOOR4', true);
        [, $d1] = $this->createDosen('D41');
        $batch = $this->createBatch($koorUser);
        $topik = $this->createTopik($batch, [$d1]);
        [, $mhs] = $this->createStudent($batch);

        for ($i = 1; $i <= 4; $i++) {
            ProposalTa::create([
                'batch_ta_id' => $batch->id,
                'topik_ta_id' => $topik->id,
                'mahasiswa_id' => $mhs->id,
                'judul_proposal' => "Ditolak ke-{$i}",
                'status' => ProposalTa::STATUS_DITOLAK,
                'attempt' => 1,
            ]);
        }

        $service = app(PreTaStageService::class);
        $this->assertSame(1, $service->nextProposalAttempt([$mhs->id], $batch->id));
    }

    public function test_mekanisme_ronde_1_sampai_3_memfilter_inbox_dan_meneruskan_keputusan(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR5', true);
        [$u1, $d1] = $this->createDosen('R51');
        [$u2, $d2] = $this->createDosen('R52');
        [$u3, $d3] = $this->createDosen('R53');
        $batch = $this->createBatch($koorUser);
        $batch->update([
            'ronde_aktif' => BatchTa::RONDE_1,
            'ronde_mulai_at' => now()->subMinute(),
            'ronde_selesai_at' => now()->addHours(23),
        ]);

        [$mhs] = $this->createStudent($batch);
        $this->actingAs($mhs)->post(route('proposal.store-mandiri', $batch), [
            'judul_proposal' => 'Proposal Uji 3 Ronde',
            'file_proposal' => $this->fakePdf(),
            'kandidat_dosen_ids' => [$d1->id, $d2->id, $d3->id],
        ])->assertSessionHas('success');

        $prop = ProposalTa::where('judul_proposal', 'Proposal Uji 3 Ronde')->firstOrFail();

        // Di Ronde 1: hanya Kandidat 1 melihat; Kandidat 2 tidak melihat & tidak bisa memutuskan
        $this->actingAs($u1)->get(route('koordinator.batch-ta.seleksi.index', $batch))->assertOk()->assertSee('Proposal Uji 3 Ronde');
        $this->actingAs($u2)->get(route('koordinator.batch-ta.seleksi.index', $batch))->assertOk()->assertDontSee('Proposal Uji 3 Ronde');
        $this->actingAs($u2)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'diterima'])
            ->assertSessionHas('error', 'Proposal ini bukan giliran Anda pada ronde aktif saat ini.');

        // Kandidat 1 menolak -> proposal tetap diajukan untuk Ronde 2
        $this->actingAs($u1)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'ditolak'])
            ->assertSessionHas('success');
        $this->assertSame(ProposalTa::STATUS_DIAJUKAN, $prop->fresh()->status);

        // Koordinator aktifkan Ronde 2 -> Kandidat 2 kini melihat & menolak -> tetap diajukan
        $this->actingAs($koorUser)->patch(route('koordinator.batch-ta.ronde.update', $batch), [
            'ronde_aktif' => '2',
            'durasi_jam' => 24,
        ])->assertSessionHas('success');
        $this->actingAs($u2)->get(route('koordinator.batch-ta.seleksi.index', $batch))->assertOk()->assertSee('Proposal Uji 3 Ronde');
        $this->actingAs($u2)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'ditolak'])
            ->assertSessionHas('success');
        $this->assertSame(ProposalTa::STATUS_DIAJUKAN, $prop->fresh()->status);

        // Koordinator aktifkan Ronde 3 -> Kandidat 3 menerima -> TA terbentuk!
        $this->actingAs($koorUser)->patch(route('koordinator.batch-ta.ronde.update', $batch), [
            'ronde_aktif' => '3',
            'durasi_jam' => 24,
        ])->assertSessionHas('success');
        $this->actingAs($u3)->get(route('koordinator.batch-ta.seleksi.index', $batch))->assertOk()->assertSee('Proposal Uji 3 Ronde');
        $this->actingAs($u3)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'diterima'])
            ->assertSessionHas('success');

        $this->assertSame(ProposalTa::STATUS_DITERIMA, $prop->fresh()->status);
        $this->assertDatabaseHas('tugas_akhir', [
            'proposal_ta_id' => $prop->id,
            'dosen_pembimbing_1_id' => $d3->id,
            'dosen_pembimbing_2_id' => null,
        ]);
    }

    public function test_ronde_extra_fifo_menjaga_kuota_tidak_negatif_dan_cek_batas_waktu(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR6', true);
        [, $d1] = $this->createDosen('EX01');
        $batch = $this->createBatch($koorUser);
        BatchDosenQuota::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $d1->id,
            'kuota_maks' => 1,
            'sisa_kuota' => 1,
        ]);

        [$mhs1] = $this->createStudent($batch);
        [$mhs2] = $this->createStudent($batch);

        // Belum dibuka -> ditolak
        $this->actingAs($mhs1)->post(route('proposal.ronde-extra.store', $batch), [
            'dosen_id' => $d1->id,
            'judul_proposal' => 'FIFO Terlalu Cepat',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('error');

        // Sudah kadaluarsa -> ditolak
        $batch->update([
            'ronde_aktif' => BatchTa::RONDE_EXTRA,
            'ronde_mulai_at' => now()->subHours(2),
            'ronde_selesai_at' => now()->subMinute(),
        ]);
        $this->actingAs($mhs1)->post(route('proposal.ronde-extra.store', $batch), [
            'dosen_id' => $d1->id,
            'judul_proposal' => 'FIFO Kadaluarsa',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('error');

        // Dibuka selama 1 jam -> mhs1 berhasil ambil kuota terakhir, mhs2 ditolak
        $this->actingAs($koorUser)->patch(route('koordinator.batch-ta.ronde.update', $batch), [
            'ronde_aktif' => 'extra',
            'durasi_jam' => 1,
        ])->assertSessionHas('success');

        $this->actingAs($mhs1)->post(route('proposal.ronde-extra.store', $batch), [
            'dosen_id' => $d1->id,
            'judul_proposal' => 'FIFO Sukses',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');

        $this->assertSame(0, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d1->id)->value('sisa_kuota'));
        $this->assertDatabaseHas('tugas_akhir', [
            'judul' => 'FIFO Sukses',
            'dosen_pembimbing_1_id' => $d1->id,
            'dosen_pembimbing_2_id' => null,
        ]);

        $this->actingAs($mhs2)->post(route('proposal.ronde-extra.store', $batch), [
            'dosen_id' => $d1->id,
            'judul_proposal' => 'FIFO Terlambat',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('error');
        $this->assertSame(0, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d1->id)->value('sisa_kuota'));
    }

    public function test_pembimbing_2_otomatis_untuk_topik_2_dosen_dan_undangan_manual_oleh_pembimbing_1(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR7', true);
        [$u1, $d1] = $this->createDosen('P71');
        [$u2, $d2] = $this->createDosen('P72');
        [$u3, $d3] = $this->createDosen('P73');
        $batch = $this->createBatch($koorUser);

        foreach ([$d1, $d2, $d3] as $d) {
            BatchDosenQuota::create([
                'batch_ta_id' => $batch->id,
                'dosen_id' => $d->id,
                'kuota_maks' => 3,
                'sisa_kuota' => 3,
            ]);
        }

        // Topik 2 dosen -> otomatis assign P1 & P2
        $topikDua = $this->createTopik($batch, [$d1, $d2]);
        [$mhs1] = $this->createStudent($batch);
        $this->actingAs($mhs1)->post(route('proposal.store', $topikDua), [
            'judul_proposal' => 'TA Dua Pembimbing Otomatis',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $pAuto = ProposalTa::where('judul_proposal', 'TA Dua Pembimbing Otomatis')->firstOrFail();
        $this->actingAs($u1)->patch(route('proposal.keputusan', $pAuto), ['keputusan' => 'diterima'])->assertSessionHas('success');
        $this->assertDatabaseHas('tugas_akhir', [
            'proposal_ta_id' => $pAuto->id,
            'dosen_pembimbing_1_id' => $d1->id,
            'dosen_pembimbing_2_id' => $d2->id,
        ]);

        // Topik 1 dosen -> hanya assign P1, lalu P1 mengundang P3 sebagai P2
        $topikSatu = $this->createTopik($batch, [$d1]);
        [$mhs2] = $this->createStudent($batch);
        $this->actingAs($mhs2)->post(route('proposal.store', $topikSatu), [
            'judul_proposal' => 'TA Undang P2',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $pSingle = ProposalTa::where('judul_proposal', 'TA Undang P2')->firstOrFail();
        $this->actingAs($u1)->patch(route('proposal.keputusan', $pSingle), ['keputusan' => 'diterima'])->assertSessionHas('success');
        $taSingle = TugasAkhir::where('proposal_ta_id', $pSingle->id)->firstOrFail();
        $this->assertNull($taSingle->dosen_pembimbing_2_id);

        // Non-P1 ditolak mengundang
        $this->actingAs($u2)->post(route('pembimbing-invitations.store', $taSingle), [
            'invited_dosen_id' => $d3->id,
        ])->assertForbidden();

        // P1 mengundang d3
        $this->actingAs($u1)->post(route('pembimbing-invitations.store', $taSingle), [
            'invited_dosen_id' => $d3->id,
            'catatan' => 'Mohon berkenan mendampingi.',
        ])->assertSessionHas('success');

        $invite = PembimbingInvitation::where('tugas_akhir_id', $taSingle->id)->firstOrFail();

        // Dosen lain (bukan d3) ditolak merespons
        $this->actingAs($u2)->patch(route('pembimbing-invitations.respond', $invite), [
            'keputusan' => 'diterima',
        ])->assertForbidden();

        // d3 menerima -> P2 terisi & kuota d3 berkurang
        $sisaSebelum = BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->value('sisa_kuota');
        $this->actingAs($u3)->patch(route('pembimbing-invitations.respond', $invite), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('success');
        $this->assertSame($d3->id, $taSingle->fresh()->dosen_pembimbing_2_id);
        $this->assertSame($sisaSebelum - 1, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->value('sisa_kuota'));
    }

    public function test_carry_over_lintas_tahun_ajaran_menjaga_riwayat_dan_menautkan_previous_ta(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR8', true);
        [$dosenUser, $dosen] = $this->createDosen('CO01');

        $batchLama = $this->createBatch($koorUser, '2025/2026', 'TA2526-CAR1');
        $batchBaru = $this->createBatch($koorUser, '2026/2027', 'TA2627-CAR1');

        [$mhsUser, $mhs] = $this->createStudent($batchLama);
        $taLama = TugasAkhir::create([
            'kode_ta' => 'TA-2526-SI-001',
            'batch_ta_id' => $batchLama->id,
            'mahasiswa_id' => $mhs->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'TA Tahun Lama Belum Selesai',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2025/2026',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);
        AnggotaTugasAkhir::create(['tugas_akhir_id' => $taLama->id, 'mahasiswa_id' => $mhs->id]);
        Logbook::create([
            'tugas_akhir_id' => $taLama->id,
            'tanggal' => now()->toDateString(),
            'bab_progress' => 'BAB 1',
            'deskripsi_kegiatan' => 'Bimbingan lama tetap tersimpan',
            'status_verifikasi' => 'disetujui',
        ]);

        // Koordinator tandai Carry-Over (mengulang)
        $this->actingAs($koorUser)
            ->post(route('koordinator.carry-over.store', $taLama), [
                'catatan' => 'Belum selesai sampai batas periode 2025/2026.',
            ])
            ->assertSessionHas('success');

        $taLama->refresh();
        $this->assertSame(TugasAkhir::FASE_MENGULANG, $taLama->fase);
        $this->assertSame('TA-2526-SI-001', $taLama->kode_ta);
        $this->assertDatabaseHas('logbooks', ['tugas_akhir_id' => $taLama->id]);

        // Mahasiswa enroll di Tahun Ajaran baru & diterima
        $mhs->batchTa()->attach($batchBaru->id, ['enrolled_at' => now()]);
        $topikBaru = $this->createTopik($batchBaru, [$dosen]);

        $this->actingAs($mhsUser)->post(route('proposal.store', $topikBaru), [
            'judul_proposal' => 'TA Lanjutan 2026/2027',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');

        $propBaru = ProposalTa::where('judul_proposal', 'TA Lanjutan 2026/2027')->firstOrFail();
        $this->actingAs($dosenUser)->patch(route('proposal.keputusan', $propBaru), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('success');

        $taBaru = TugasAkhir::where('batch_ta_id', $batchBaru->id)->where('mahasiswa_id', $mhs->id)->firstOrFail();
        $this->assertSame($taLama->id, $taBaru->previous_tugas_akhir_id);
        $this->assertNotNull($taBaru->kode_ta);
        $this->assertNotSame($taLama->kode_ta, $taBaru->kode_ta);
        $this->assertSame('2026/2027', $taBaru->tahun_ajaran);
        // TA lama tidak tertimpa dan tetap read-only
        $this->assertSame('TA-2526-SI-001', $taLama->fresh()->kode_ta);
        $this->assertSame($taBaru->id, $mhsUser->fresh()->tugasAkhir()?->id);
    }
}
