<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTopikManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createKoordinator(): array
    {
        $user = User::factory()->create([
            'name' => 'Dr. Koordinator TA',
            'role' => 'dosen',
        ]);

        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0199000101',
            'kode_dosen' => 'KTA',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
            'is_kaprodi' => false,
        ]);

        return [$user, $profile];
    }

    private function createDosenBiasa(string $kode = 'DSN', string $nidnSuffix = '02'): array
    {
        $user = User::factory()->create([
            'name' => 'Dosen '.$kode,
            'role' => 'dosen',
        ]);

        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '01990002'.$nidnSuffix,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => false,
            'is_kaprodi' => false,
        ]);

        return [$user, $profile];
    }

    private function createMahasiswaTa(string $nim = '11S26001'): array
    {
        $user = User::factory()->create([
            'name' => 'Mahasiswa '.$nim,
            'role' => 'mahasiswa',
        ]);

        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        return [$user, $profile];
    }

    private function createBatch(User $creator, string $nama, string $tahunAjaran, ?string $enrollKey): BatchTa
    {
        return BatchTa::create([
            'nama' => $nama,
            'tahun_ajaran' => $tahunAjaran,
            'enroll_key' => $enrollKey,
            'created_by' => $creator->id,
        ]);
    }

    public function test_ruang_ta_show_displays_kelola_topik_button_and_sidebar_removes_standalone_menu(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-XYZ1');

        $response = $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.show', $batch));

        $response->assertOk()
            ->assertSee('Kelola Topik &amp; Dospem', false)
            ->assertSee(route('koordinator.batch-ta.topik.index', $batch), false)
            ->assertDontSee('title="Kelola Topik & Dospem"', false);
    }

    public function test_kelola_topik_page_isolates_topics_strictly_by_batch(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [, $dosenA] = $this->createDosenBiasa('DSA', '11');

        $batchA = $this->createBatch($koorUser, 'Ruang Batch A', '2026/2027', 'TA2627-AAAA');
        $batchB = $this->createBatch($koorUser, 'Ruang Batch B', '2026/2027', 'TA2627-BBBB');

        $topikA = TopikTa::create([
            'batch_ta_id' => $batchA->id,
            'dosen_id' => $dosenA->id,
            'judul_topik' => 'Topik Khusus Batch A Alpha',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikA->dosens()->sync([$dosenA->id => ['urutan' => 1]]);

        $topikB = TopikTa::create([
            'batch_ta_id' => $batchB->id,
            'dosen_id' => $dosenA->id,
            'judul_topik' => 'Topik Khusus Batch B Beta',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikB->dosens()->sync([$dosenA->id => ['urutan' => 1]]);

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.topik.index', $batchA))
            ->assertOk()
            ->assertSee('Topik Khusus Batch A Alpha')
            ->assertDontSee('Topik Khusus Batch B Beta')
            ->assertDontSee('name="batch_ta_id"', false);
    }

    public function test_koordinator_can_store_topic_with_ordered_multi_dospem_inside_batch(): void
    {
        [$koorUser] = $this->createKoordinator();
        [, $dosen1] = $this->createDosenBiasa('DS1', '21');
        [, $dosen2] = $this->createDosenBiasa('DS2', '22');

        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-CR01');

        $response = $this->actingAs($koorUser)
            ->post(route('koordinator.batch-ta.topik.store', $batch), [
                'judul_topik' => 'Optimasi Scheduler Kubernetes',
                'bidang' => 'Cloud & DevOps',
                'prodi' => 'S1 Informatika',
                'deskripsi' => 'Riset penjadwalan workload heterogen.',
                'status' => 'dipublikasikan',
                'dosen_ids' => [$dosen2->id, $dosen1->id],
            ]);

        $response->assertRedirect(route('koordinator.batch-ta.topik.index', $batch));
        $response->assertSessionHas('success');

        $created = TopikTa::where('judul_topik', 'Optimasi Scheduler Kubernetes')->first();
        $this->assertNotNull($created);
        $this->assertSame($batch->id, $created->batch_ta_id);
        $this->assertSame($dosen2->id, $created->dosen_id);

        $this->assertDatabaseHas('topik_ta_dosen', [
            'topik_ta_id' => $created->id,
            'dosen_id' => $dosen2->id,
            'urutan' => 1,
        ]);
        $this->assertDatabaseHas('topik_ta_dosen', [
            'topik_ta_id' => $created->id,
            'dosen_id' => $dosen1->id,
            'urutan' => 2,
        ]);
    }

    public function test_koordinator_can_update_topic_and_reorder_multi_dospem(): void
    {
        [$koorUser] = $this->createKoordinator();
        [, $dosen1] = $this->createDosenBiasa('DS1', '31');
        [, $dosen2] = $this->createDosenBiasa('DS2', '32');

        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-UP01');
        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen1->id,
            'judul_topik' => 'Judul Awal Topik',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'draft',
        ]);
        $topik->dosens()->sync([$dosen1->id => ['urutan' => 1]]);

        $response = $this->actingAs($koorUser)
            ->put(route('koordinator.batch-ta.topik.update', ['batchTa' => $batch->id, 'topik' => $topik->id]), [
                'judul_topik' => 'Judul Revisi Topik',
                'bidang' => 'AI',
                'prodi' => 'S1 Sistem Informasi',
                'deskripsi' => 'Deskripsi terbaru.',
                'status' => 'dipublikasikan',
                'dosen_ids' => [$dosen2->id, $dosen1->id],
            ]);

        $response->assertRedirect(route('koordinator.batch-ta.topik.index', $batch));
        $response->assertSessionHas('success');

        $topik->refresh();
        $this->assertSame('Judul Revisi Topik', $topik->judul_topik);
        $this->assertSame('S1 Sistem Informasi', $topik->prodi);
        $this->assertSame('dipublikasikan', $topik->status);
        $this->assertSame($dosen2->id, $topik->dosen_id);

        $orderedDosens = $topik->dosens()->pluck('dosen_profiles.id')->all();
        $this->assertSame([$dosen2->id, $dosen1->id], $orderedDosens);
    }

    public function test_koordinator_can_toggle_publikasi_and_tahap1_inside_batch(): void
    {
        [$koorUser] = $this->createKoordinator();
        [, $dosen1] = $this->createDosenBiasa('DS1', '41');

        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-TG01');
        $topik = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen1->id,
            'judul_topik' => 'Topik Toggle Status',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'draft',
            'tahap1_selesai' => false,
        ]);

        $this->actingAs($koorUser)
            ->patch(route('koordinator.batch-ta.topik.publikasi', ['batchTa' => $batch->id, 'topik' => $topik->id]))
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batch));

        $this->assertSame('dipublikasikan', $topik->fresh()->status);

        $this->actingAs($koorUser)
            ->patch(route('koordinator.batch-ta.topik.tahap1', ['batchTa' => $batch->id, 'topik' => $topik->id]))
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batch));

        $this->assertTrue($topik->fresh()->tahap1_selesai);
    }

    public function test_koordinator_can_delete_empty_topic_but_blocked_when_proposal_exists(): void
    {
        [$koorUser] = $this->createKoordinator();
        [, $dosen1] = $this->createDosenBiasa('DS1', '51');
        [, $mhsProfile] = $this->createMahasiswaTa('11S26051');

        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-DL01');

        $topikKosong = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen1->id,
            'judul_topik' => 'Topik Kosong',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'draft',
        ]);
        $topikKosong->dosens()->sync([$dosen1->id => ['urutan' => 1]]);

        $this->actingAs($koorUser)
            ->delete(route('koordinator.batch-ta.topik.destroy', ['batchTa' => $batch->id, 'topik' => $topikKosong->id]))
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batch))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('topik_ta', ['id' => $topikKosong->id]);

        $topikBerisi = TopikTa::create([
            'batch_ta_id' => $batch->id,
            'dosen_id' => $dosen1->id,
            'judul_topik' => 'Topik Berproposal',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        ProposalTa::create([
            'batch_ta_id' => $batch->id,
            'topik_ta_id' => $topikBerisi->id,
            'mahasiswa_id' => $mhsProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Pengujian Hapus',
            'status' => 'diajukan',
        ]);

        $this->actingAs($koorUser)
            ->delete(route('koordinator.batch-ta.topik.destroy', ['batchTa' => $batch->id, 'topik' => $topikBerisi->id]))
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batch))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('topik_ta', ['id' => $topikBerisi->id]);
    }

    public function test_scoped_route_binding_returns_404_when_modifying_topic_from_different_batch(): void
    {
        [$koorUser] = $this->createKoordinator();
        [, $dosen1] = $this->createDosenBiasa('DS1', '61');

        $batchA = $this->createBatch($koorUser, 'Ruang A', '2026/2027', 'TA2627-SCA1');
        $batchB = $this->createBatch($koorUser, 'Ruang B', '2026/2027', 'TA2627-SCB1');

        $topikB = TopikTa::create([
            'batch_ta_id' => $batchB->id,
            'dosen_id' => $dosen1->id,
            'judul_topik' => 'Topik Milik Batch B',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        $this->actingAs($koorUser)
            ->put(route('koordinator.batch-ta.topik.update', ['batchTa' => $batchA->id, 'topik' => $topikB->id]), [
                'judul_topik' => 'Coba Ubah Lintas Batch',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$dosen1->id],
            ])
            ->assertNotFound();

        $this->actingAs($koorUser)
            ->patch(route('koordinator.batch-ta.topik.publikasi', ['batchTa' => $batchA->id, 'topik' => $topikB->id]))
            ->assertNotFound();

        $this->actingAs($koorUser)
            ->patch(route('koordinator.batch-ta.topik.tahap1', ['batchTa' => $batchA->id, 'topik' => $topikB->id]))
            ->assertNotFound();

        $this->actingAs($koorUser)
            ->delete(route('koordinator.batch-ta.topik.destroy', ['batchTa' => $batchA->id, 'topik' => $topikB->id]))
            ->assertNotFound();
    }

    public function test_non_koordinator_roles_receive_403_on_batch_topik_routes(): void
    {
        [$koorUser] = $this->createKoordinator();
        [$dosenUser, $dosenProfile] = $this->createDosenBiasa('DS1', '71');
        [$mhsUser] = $this->createMahasiswaTa('11S26071');
        $baakUser = User::factory()->create(['role' => 'baak']);
        $taUser = User::factory()->create(['role' => 'teaching_assistant']);

        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-AUTH');

        // Dosen biasa dapat melihat daftar topik dalam mode Hanya Lihat (200 OK), tapi dilarang menambah topik (403)
        $this->actingAs($dosenUser)
            ->get(route('koordinator.batch-ta.topik.index', $batch))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertDontSee('Tambah Topik &amp; Dospem', false);

        $this->actingAs($dosenUser)
            ->post(route('koordinator.batch-ta.topik.store', $batch), [
                'judul_topik' => 'Akses Ilegal',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$dosenProfile->id],
            ])
            ->assertForbidden();

        foreach ([$mhsUser, $baakUser, $taUser] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('koordinator.batch-ta.topik.index', $batch))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post(route('koordinator.batch-ta.topik.store', $batch), [
                    'judul_topik' => 'Akses Ilegal',
                    'prodi' => 'S1 Informatika',
                    'dosen_ids' => [$dosenProfile->id],
                ])
                ->assertForbidden();
        }
    }

    public function test_legacy_get_topik_redirects_koordinator_while_mahasiswa_and_dosen_remain_ok(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [$dosenUser, $dosenProfile] = $this->createDosenBiasa('DS1', '81');
        [$mhsUser, $mhsProfile] = $this->createMahasiswaTa('11S26081');

        $batchA = $this->createBatch($koorUser, 'Ruang Batch A', '2026/2027', 'TA2627-RDR1');
        $batchB = $this->createBatch($koorUser, 'Ruang Batch B', '2026/2027', 'TA2627-RDR2');

        $this->actingAs($koorUser)
            ->get(route('topik.index'))
            ->assertRedirect(route('koordinator.batch-ta.index'))
            ->assertSessionHas('info');

        $this->actingAs($koorUser)
            ->get(route('topik.index', ['batch_ta_id' => $batchA->id]))
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batchA));

        $this->actingAs($mhsUser)
            ->get(route('topik.index'))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('topik.index'))
            ->assertOk();

        // Uji filter ?batch_ta_id pada /koordinator/rekap-proposal
        $topikA = TopikTa::create([
            'batch_ta_id' => $batchA->id,
            'dosen_id' => $dosenProfile->id,
            'judul_topik' => 'Topik Rekap A',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikB = TopikTa::create([
            'batch_ta_id' => $batchB->id,
            'dosen_id' => $dosenProfile->id,
            'judul_topik' => 'Topik Rekap B',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        [, $mhsProfileB] = $this->createMahasiswaTa('11S26082');

        ProposalTa::create([
            'batch_ta_id' => $batchA->id,
            'topik_ta_id' => $topikA->id,
            'mahasiswa_id' => $mhsProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Lolos Ruang A',
            'status' => 'diterima',
            'tanggal_keputusan' => now(),
        ]);
        ProposalTa::create([
            'batch_ta_id' => $batchB->id,
            'topik_ta_id' => $topikB->id,
            'mahasiswa_id' => $mhsProfileB->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Lolos Ruang B',
            'status' => 'diterima',
            'tanggal_keputusan' => now(),
        ]);

        $this->actingAs($koorUser)
            ->get(route('koordinator.rekap-proposal', ['batch_ta_id' => $batchA->id]))
            ->assertOk()
            ->assertSee('Proposal Lolos Ruang A')
            ->assertDontSee('Proposal Lolos Ruang B')
            ->assertSee(route('koordinator.batch-ta.topik.index', $batchA), false);
    }

    public function test_simplified_topic_form_auto_assigns_coordinator_prodi_allows_cross_prodi_supervisors_and_caps_at_two(): void
    {
        $this->withoutVite();

        $koorSiUser = User::factory()->create([
            'name' => 'Koordinator SI',
            'role' => 'dosen',
        ]);
        DosenProfile::create([
            'user_id' => $koorSiUser->id,
            'nidn' => '0199009101',
            'kode_dosen' => 'KSI',
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
            'is_kaprodi' => false,
        ]);

        [, $dosenSi] = $this->createDosenBiasa('DSI', '91');
        $dosenSi->update(['prodi' => 'S1 Sistem Informasi']);
        [, $dosenIf] = $this->createDosenBiasa('DIF', '92');
        $dosenIf->update(['prodi' => 'S1 Informatika']);
        [, $dosenTe] = $this->createDosenBiasa('DTE', '93');
        $dosenTe->update(['prodi' => 'S1 Teknik Elektro']);

        $batch = $this->createBatch($koorSiUser, 'TA 2026/2027 SI', '2026/2027', 'TA2627-SI01');

        // Modal tidak lagi menampilkan field Program Studi Tujuan, Bidang / Peminatan, atau Status Awal
        $this->actingAs($koorSiUser)
            ->get(route('koordinator.batch-ta.topik.index', $batch))
            ->assertOk()
            ->assertSee('Calon Dosen Pembimbing (Maks. 2, Lintas Prodi)')
            ->assertSee('S1 Informatika')
            ->assertSee('S1 Teknik Elektro')
            ->assertDontSee('Program Studi Tujuan')
            ->assertDontSee('Bidang / Peminatan')
            ->assertDontSee('Status Awal');

        // Submit tanpa prodi, bidang, dan status -> otomatis ikut prodi Koordinator (S1 Sistem Informasi) & bisa pilih dosen lintas prodi (maks 2)
        $this->actingAs($koorSiUser)
            ->post(route('koordinator.batch-ta.topik.store', $batch), [
                'judul_topik' => 'Topik Lintas Prodi SI',
                'deskripsi' => 'Deskripsi topik kolaborasi lintas prodi.',
                'dosen_ids' => [$dosenSi->id, $dosenIf->id],
            ])
            ->assertRedirect(route('koordinator.batch-ta.topik.index', $batch))
            ->assertSessionHas('success');

        $created = TopikTa::where('judul_topik', 'Topik Lintas Prodi SI')->firstOrFail();
        $this->assertSame('S1 Sistem Informasi', $created->prodi);
        $this->assertSame('dipublikasikan', $created->status);
        $this->assertNull($created->bidang);
        $this->assertSame([$dosenSi->id, $dosenIf->id], $created->dosens()->pluck('dosen_profiles.id')->all());

        // Memilih 3 dosen pada store maupun update ditolak oleh validasi max:2
        $this->actingAs($koorSiUser)
            ->post(route('koordinator.batch-ta.topik.store', $batch), [
                'judul_topik' => 'Topik Kebanyakan Dospem',
                'dosen_ids' => [$dosenSi->id, $dosenIf->id, $dosenTe->id],
            ])
            ->assertSessionHasErrors('dosen_ids');

        $this->actingAs($koorSiUser)
            ->put(route('koordinator.batch-ta.topik.update', ['batchTa' => $batch->id, 'topik' => $created->id]), [
                'judul_topik' => 'Topik Edit Kebanyakan Dospem',
                'dosen_ids' => [$dosenSi->id, $dosenIf->id, $dosenTe->id],
            ])
            ->assertSessionHasErrors('dosen_ids');
    }
}
