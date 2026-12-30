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

    public function test_proposal_topik_dosen_otomatis_dan_topik_mandiri_1_sampai_2_calon_pembimbing(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR3', true);
        [, $d1] = $this->createDosen('D1A');
        [, $d2] = $this->createDosen('D2A');
        [, $d3] = $this->createDosen('D3A');
        $batch = $this->createBatch($koorUser);
        $topik = $this->createTopik($batch, [$d1, $d2]);
        [$mhs1] = $this->createStudent($batch);
        [$mhs2] = $this->createStudent($batch);
        [$mhs3] = $this->createStudent($batch);

        // Topik dosen otomatis mengikuti calon pembimbing yang ditetapkan pada topik (tanpa input kandidat)
        $this->actingAs($mhs1)
            ->post(route('proposal.store', $topik), [
                'judul_proposal' => 'Proposal Topik Dosen Valid',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d3->id], // harus diabaikan
            ])
            ->assertSessionHas('success');

        $propDosen = ProposalTa::where('judul_proposal', 'Proposal Topik Dosen Valid')->firstOrFail();
        $this->assertSame(
            [$d1->id, $d2->id],
            $propDosen->kandidatDosen()->pluck('dosen_id')->all()
        );

        // Topik buatan sendiri: menolak 0, >2, atau duplikat
        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Topik Mandiri Tanpa Dosen',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [],
            ])
            ->assertSessionHasErrors('kandidat_dosen_ids');

        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Topik Mandiri 3 Dosen',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d1->id, $d2->id, $d3->id],
            ])
            ->assertSessionHasErrors('kandidat_dosen_ids');

        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Topik Mandiri Duplikat',
                'file_proposal' => $this->fakePdf(),
                'kandidat_dosen_ids' => [$d2->id, $d2->id],
            ])
            ->assertSessionHasErrors();

        // Topik mandiri 1 dosen valid (via pembimbing_1_id)
        $this->actingAs($mhs2)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Proposal Mandiri Satu Pembimbing',
                'file_proposal' => $this->fakePdf(),
                'pembimbing_1_id' => $d3->id,
            ])
            ->assertSessionHas('success');

        $propMandiri1 = ProposalTa::where('judul_proposal', 'Proposal Mandiri Satu Pembimbing')->firstOrFail();
        $this->assertNull($propMandiri1->topik_ta_id);
        $this->assertSame(ProposalTa::SUMBER_MANDIRI, $propMandiri1->sumber_topik);
        $this->assertSame([$d3->id], $propMandiri1->kandidatDosen()->pluck('dosen_id')->all());

        // Topik mandiri 2 dosen valid (via pembimbing_1_id + pembimbing_2_id)
        $this->actingAs($mhs3)
            ->post(route('proposal.store-mandiri', $batch), [
                'judul_proposal' => 'Proposal Mandiri Dua Pembimbing',
                'file_proposal' => $this->fakePdf(),
                'pembimbing_1_id' => $d1->id,
                'pembimbing_2_id' => $d2->id,
            ])
            ->assertSessionHas('success');

        $propMandiri2 = ProposalTa::where('judul_proposal', 'Proposal Mandiri Dua Pembimbing')->firstOrFail();
        $this->assertSame([$d1->id, $d2->id], $propMandiri2->kandidatDosen()->pluck('dosen_id')->all());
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

    public function test_seleksi_langsung_tanpa_ronde_dan_keputusan_pertama_mengunci_proposal(): void
    {
        Storage::fake('public');
        [$koorUser] = $this->createDosen('KOOR5', true);
        [$u1, $d1] = $this->createDosen('R51');
        [$u2, $d2] = $this->createDosen('R52');
        $batch = $this->createBatch($koorUser);
        $topik1 = $this->createTopik($batch, [$d1, $d2]);
        $topik2 = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $d2->id,
            'judul_topik' => 'Topik Alternatif',
            'prodi' => 'S1 Sistem Informasi',
            'kuota' => 5,
            'status' => 'dipublikasikan',
        ]);
        $topik2->dosens()->sync([$d2->id => ['urutan' => 1]]);

        [$mhs] = $this->createStudent($batch);
        $this->actingAs($mhs)->post(route('proposal.store', $topik1), [
            'judul_proposal' => 'Proposal Review Langsung',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');

        $prop = ProposalTa::where('judul_proposal', 'Proposal Review Langsung')->firstOrFail();

        // Kedua calon pembimbing langsung melihat proposal di inbox tanpa menunggu ronde
        $this->actingAs($u1)->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertOk()
            ->assertSee('Proposal Review Langsung')
            ->assertDontSee('Kandidat #');
        $this->actingAs($u2)->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertOk()
            ->assertSee('Proposal Review Langsung');

        // Keputusan Tolak dari salah satu pembimbing langsung mengunci proposal sebagai ditolak
        $this->actingAs($u1)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'ditolak', 'catatan_dosen' => 'Perlu penyempurnaan'])
            ->assertSessionHas('success');
        $this->assertSame(ProposalTa::STATUS_DITOLAK, $prop->fresh()->status);

        // Dosen kedua tidak dapat menimpa keputusan yang sudah terkunci
        $this->actingAs($u2)->patch(route('proposal.keputusan', $prop), ['keputusan' => 'diterima'])
            ->assertSessionHas('error', 'Keputusan untuk proposal ini sudah dikunci dan tidak dapat diubah lagi.');

        // Mahasiswa dapat langsung memilih topik lain dan diterima (tetap attempt = 1)
        $this->actingAs($mhs)->post(route('proposal.store', $topik2), [
            'judul_proposal' => 'Proposal Topik Alternatif',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $propAlt = ProposalTa::where('judul_proposal', 'Proposal Topik Alternatif')->firstOrFail();
        $this->assertSame(1, $propAlt->attempt);

        $this->actingAs($u2)->patch(route('proposal.keputusan', $propAlt), ['keputusan' => 'diterima'])
            ->assertSessionHas('success');
        $this->assertSame(ProposalTa::STATUS_DITERIMA, $propAlt->fresh()->status);
        $this->assertDatabaseHas('tugas_akhir', [
            'proposal_ta_id' => $propAlt->id,
            'dosen_pembimbing_1_id' => $d2->id,
        ]);
    }

    public function test_route_dan_ui_ronde_seleksi_serta_ronde_extra_telah_dinonaktifkan(): void
    {
        [$koorUser] = $this->createDosen('KOOR6', true);
        [$u1, $d1] = $this->createDosen('EX01');
        $batch = $this->createBatch($koorUser);
        $this->createTopik($batch, [$d1]);
        [$mhs] = $this->createStudent($batch);

        $this->actingAs($koorUser)->patch("/koordinator/batch-ta/{$batch->id}/ronde", [
            'ronde_aktif' => '1',
        ])->assertNotFound();

        $this->actingAs($mhs)->post("/batch/{$batch->id}/ronde-extra", [
            'dosen_id' => $d1->id,
            'judul_proposal' => 'Tidak Aktif',
        ])->assertNotFound();

        $this->actingAs($koorUser)->get(route('koordinator.batch-ta.show', $batch))
            ->assertOk()
            ->assertDontSee('Manajemen 4 Ronde Seleksi')
            ->assertDontSee('Ronde Extra');

        $this->actingAs($u1)->get(route('koordinator.batch-ta.seleksi.index', $batch))
            ->assertOk()
            ->assertDontSee('Ronde aktif saat ini');

        $this->actingAs($mhs)->get(route('topik.index'))
            ->assertOk()
            ->assertDontSee('Urutan 3 Kandidat Dosen Pembimbing')
            ->assertDontSee('Ronde Extra (Gel. 4 FIFO)')
            ->assertSee('Usulan Calon Dosen Pembimbing');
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

        // d3 menyatakan bersedia -> status menunggu_koordinator, P2 BELUM terisi & kuota BELUM berkurang
        $sisaSebelum = BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->value('sisa_kuota');
        $this->actingAs($u3)->patch(route('pembimbing-invitations.respond', $invite), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('success');
        $this->assertSame(PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR, $invite->fresh()->status);
        $this->assertNull($taSingle->fresh()->dosen_pembimbing_2_id);
        $this->assertSame($sisaSebelum, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->value('sisa_kuota'));

        // Dosen biasa & Koordinator prodi lain ditolak menetapkan (403)
        $this->actingAs($u1)->patch(route('koordinator.pembimbing-invitations.decide', $invite), [
            'keputusan' => 'diterima',
        ])->assertForbidden();

        $koorIf = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $koorIf->id,
            'nidn' => '0199990099',
            'kode_dosen' => 'KIF9',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
            'is_kaprodi' => false,
        ]);
        $this->actingAs($koorIf)->patch(route('koordinator.pembimbing-invitations.decide', $invite), [
            'keputusan' => 'diterima',
        ])->assertForbidden();

        // Halaman monitoring Koordinator menampilkan antrean penetapan
        $this->actingAs($koorUser)->get(route('koordinator.batch-ta.monitoring.index', $batch))
            ->assertOk()
            ->assertSee('Penetapan Usulan Pembimbing 2')
            ->assertSee('Tetapkan');

        // Jika kuota habis saat hendak ditetapkan -> ditolak dengan session error
        BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->update(['sisa_kuota' => 0]);
        $this->actingAs($koorUser)->patch(route('koordinator.pembimbing-invitations.decide', $invite), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('error');
        $this->assertNull($taSingle->fresh()->dosen_pembimbing_2_id);
        $this->assertSame(PembimbingInvitation::STATUS_MENUNGGU_KOORDINATOR, $invite->fresh()->status);

        // Kembalikan kuota -> Koordinator menetapkan -> P2 terisi & kuota berkurang 1
        BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->update(['sisa_kuota' => $sisaSebelum]);
        $this->actingAs($koorUser)->patch(route('koordinator.pembimbing-invitations.decide', $invite), [
            'keputusan' => 'diterima',
            'catatan_koordinator' => 'Disetujui sesuai beban bimbingan.',
        ])->assertSessionHas('success');
        $this->assertSame(PembimbingInvitation::STATUS_DITERIMA, $invite->fresh()->status);
        $this->assertSame($koorUser->id, $invite->fresh()->decided_by_user_id);
        $this->assertNotNull($invite->fresh()->decided_at);
        $this->assertSame($d3->id, $taSingle->fresh()->dosen_pembimbing_2_id);
        $this->assertSame($sisaSebelum - 1, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d3->id)->value('sisa_kuota'));

        // Uji skenario penolakan oleh Koordinator: P2 tetap kosong & kuota utuh
        $topikTolak = $this->createTopik($batch, [$d1]);
        [$mhs3] = $this->createStudent($batch);
        $this->actingAs($mhs3)->post(route('proposal.store', $topikTolak), [
            'judul_proposal' => 'TA Usulan P2 Ditolak Koor',
            'file_proposal' => $this->fakePdf(),
        ])->assertSessionHas('success');
        $pTolak = ProposalTa::where('judul_proposal', 'TA Usulan P2 Ditolak Koor')->firstOrFail();
        $this->actingAs($u1)->patch(route('proposal.keputusan', $pTolak), ['keputusan' => 'diterima'])->assertSessionHas('success');
        $taTolak = TugasAkhir::where('proposal_ta_id', $pTolak->id)->firstOrFail();

        $this->actingAs($u1)->post(route('pembimbing-invitations.store', $taTolak), [
            'invited_dosen_id' => $d2->id,
        ])->assertSessionHas('success');
        $inviteTolak = PembimbingInvitation::where('tugas_akhir_id', $taTolak->id)->firstOrFail();
        $sisaD2 = BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d2->id)->value('sisa_kuota');

        $this->actingAs($u2)->patch(route('pembimbing-invitations.respond', $inviteTolak), [
            'keputusan' => 'diterima',
        ])->assertSessionHas('success');
        $this->actingAs($koorUser)->patch(route('koordinator.pembimbing-invitations.decide', $inviteTolak), [
            'keputusan' => 'ditolak',
            'catatan_koordinator' => 'Beban bimbingan sedang padat.',
        ])->assertSessionHas('success');

        $this->assertSame(PembimbingInvitation::STATUS_DITOLAK, $inviteTolak->fresh()->status);
        $this->assertNull($taTolak->fresh()->dosen_pembimbing_2_id);
        $this->assertSame($sisaD2, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $d2->id)->value('sisa_kuota'));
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
