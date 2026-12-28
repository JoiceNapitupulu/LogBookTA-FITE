<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTaOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function createDosen(string $name, string $kode, string $nidn, bool $isKoordinator): array
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'dosen',
        ]);

        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => $isKoordinator,
            'is_kaprodi' => false,
        ]);

        return [$user, $profile];
    }

    private function createMahasiswaTa(string $nim): array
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

    public function test_seeded_ta_25_26_is_read_only_for_active_koordinator_johannes(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $johannes = User::where('email', 'dosen1@del.ac.id')->firstOrFail();
        $samuel = User::where('email', 'dosen4@del.ac.id')->firstOrFail();

        $ta2526 = BatchTa::where('nama', 'TA 25/26')->firstOrFail();
        $ta2627 = BatchTa::where('enroll_key', 'TA2627-FITE')->firstOrFail();

        $this->assertSame($samuel->id, $ta2526->created_by);
        $this->assertSame($johannes->id, $ta2627->created_by);
        $this->assertFalse($ta2526->isManagedBy($johannes));
        $this->assertTrue($ta2627->isManagedBy($johannes));

        // Daftar Ruang TA menampilkan label kepemilikan yang tepat dan menyembunyikan Edit pada TA 25/26.
        $this->actingAs($johannes)
            ->get(route('koordinator.batch-ta.index'))
            ->assertOk()
            ->assertSee('Pengelola Anda')
            ->assertSee('Hanya Lihat')
            ->assertSee($samuel->name)
            ->assertSee('Lihat Ruang TA')
            ->assertSee(route('koordinator.batch-ta.edit', $ta2627), false)
            ->assertDontSee(route('koordinator.batch-ta.edit', $ta2526), false);

        // Halaman detail TA 25/26 dapat dibuka (200 OK) dalam mode read-only.
        $this->actingAs($johannes)
            ->get(route('koordinator.batch-ta.show', $ta2526))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertSee($samuel->name)
            ->assertSee('Lihat Topik &amp; Dospem', false)
            ->assertDontSee('Buka Pendaftaran (Buat Enrollment Key)')
            ->assertDontSee(route('koordinator.batch-ta.edit', $ta2526), false);

        // Halaman topik TA 25/26 dapat dibuka (200 OK), tanpa tombol tambah/edit/hapus.
        $this->actingAs($johannes)
            ->get(route('koordinator.batch-ta.topik.index', $ta2526))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertDontSee('Tambah Topik &amp; Dospem', false)
            ->assertDontSee('Aksi Koordinator');

        // Halaman monitoring & rekap proposal TA 25/26 tetap dapat dilihat (200 OK).
        $this->actingAs($johannes)
            ->get(route('koordinator.batch-ta.monitoring.index', $ta2526))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertDontSee(route('koordinator.batch2.index', ['batch_ta_id' => $ta2526->id]), false);

        $this->actingAs($johannes)
            ->get(route('koordinator.rekap-proposal', ['batch_ta_id' => $ta2526->id]))
            ->assertOk();
    }

    public function test_non_manager_koordinator_receives_403_on_all_batch_mutation_endpoints(): void
    {
        [$koorAktif] = $this->createDosen('Koordinator Baru', 'KBR', '0199001001', true);
        [$mantanKoor] = $this->createDosen('Mantan Koordinator', 'MKR', '0199001002', false);

        $batchLama = BatchTa::create([
            'nama' => 'TA 25/26 Milik Mantan Koor',
            'tahun_ajaran' => '2025/2026',
            'prodi' => 'S1 Informatika',
            'deskripsi' => 'Arsip periode lalu.',
            'enroll_key' => null,
            'created_by' => $mantanKoor->id,
        ]);

        [$koorProdiLain] = $this->createDosen('Koordinator SI', 'KSI', '0199001003', true);
        $koorProdiLain->dosenProfile->update(['prodi' => 'S1 Sistem Informasi']);
        $batchAktifProdiLain = BatchTa::create([
            'nama' => 'TA 26/27 Aktif SI',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TA2627-SI01',
            'created_by' => $koorProdiLain->id,
        ]);

        $this->actingAs($koorAktif)
            ->get(route('koordinator.batch-ta.edit', $batchAktifProdiLain))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->put(route('koordinator.batch-ta.update', $batchAktifProdiLain), [
                'nama' => 'Dibajak Lintas Prodi',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-HACK',
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('koordinator.batch-ta.update-status', $batchAktifProdiLain), [
                'action' => 'close',
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->post(route('koordinator.batch-ta.regenerate-key', $batchAktifProdiLain))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->delete(route('koordinator.batch-ta.destroy', $batchAktifProdiLain))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->get(route('koordinator.batch-ta.edit', $batchLama))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->put(route('koordinator.batch-ta.update', $batchLama), [
                'nama' => 'Dibajak',
                'tahun_ajaran' => '2025/2026',
                'enroll_key' => 'TA2526-HACK',
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('koordinator.batch-ta.update-status', $batchLama), [
                'action' => 'open',
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->post(route('koordinator.batch-ta.regenerate-key', $batchLama))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->delete(route('koordinator.batch-ta.destroy', $batchLama))
            ->assertForbidden();

        $batchLama->refresh();
        $this->assertSame('TA 25/26 Milik Mantan Koor', $batchLama->nama);
        $this->assertNull($batchLama->enroll_key);
        $this->assertSame(BatchTa::STATUS_TUTUP, $batchLama->status);
        $this->assertSame('TA2627-SI01', $batchAktifProdiLain->fresh()->enroll_key);
    }

    public function test_non_manager_koordinator_receives_403_on_scoped_and_legacy_topik_mutations(): void
    {
        [$koorAktif] = $this->createDosen('Koordinator Baru', 'KBR', '0199002001', true);
        [$mantanKoor, $mantanProfile] = $this->createDosen('Mantan Koordinator', 'MKR', '0199002002', false);

        $batchMilikMantan = BatchTa::create([
            'nama' => 'TA 25/26 Arsip',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => null,
            'created_by' => $mantanKoor->id,
        ]);

        $batchMilikAktif = BatchTa::create([
            'nama' => 'TA 26/27 Aktif',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-OWN1',
            'created_by' => $koorAktif->id,
        ]);

        $topikLama = TopikTa::create([
            'batch_ta_id' => $batchMilikMantan->id,
            'dosen_id' => $mantanProfile->id,
            'judul_topik' => 'Topik Asli Periode Lalu',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);
        $topikLama->dosens()->sync([$mantanProfile->id => ['urutan' => 1]]);

        // Scoped endpoints
        $this->actingAs($koorAktif)
            ->post(route('koordinator.batch-ta.topik.store', $batchMilikMantan), [
                'judul_topik' => 'Sisipan Ilegal',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$mantanProfile->id],
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->put(route('koordinator.batch-ta.topik.update', ['batchTa' => $batchMilikMantan->id, 'topik' => $topikLama->id]), [
                'judul_topik' => 'Ubah Ilegal',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$mantanProfile->id],
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('koordinator.batch-ta.topik.publikasi', ['batchTa' => $batchMilikMantan->id, 'topik' => $topikLama->id]))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('koordinator.batch-ta.topik.tahap1', ['batchTa' => $batchMilikMantan->id, 'topik' => $topikLama->id]))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->delete(route('koordinator.batch-ta.topik.destroy', ['batchTa' => $batchMilikMantan->id, 'topik' => $topikLama->id]))
            ->assertForbidden();

        // Legacy endpoints (/topik) juga diblokir jika topik/batch milik pengelola lain
        $this->actingAs($koorAktif)
            ->post(route('topik.store'), [
                'batch_ta_id' => $batchMilikMantan->id,
                'judul_topik' => 'Legacy Store Ilegal',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$mantanProfile->id],
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->put(route('topik.update', $topikLama), [
                'batch_ta_id' => $batchMilikAktif->id,
                'judul_topik' => 'Legacy Hijack Batch',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$mantanProfile->id],
            ])
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('topik.publikasi', $topikLama))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->patch(route('topik.tahap1', $topikLama))
            ->assertForbidden();

        $this->actingAs($koorAktif)
            ->delete(route('topik.destroy', $topikLama))
            ->assertForbidden();

        $topikLama->refresh();
        $this->assertSame('Topik Asli Periode Lalu', $topikLama->judul_topik);
        $this->assertSame($batchMilikMantan->id, $topikLama->batch_ta_id);
        $this->assertSame('dipublikasikan', $topikLama->status);
    }

    public function test_non_manager_koordinator_cannot_restart_batch_2_for_other_managers_batch(): void
    {
        [$koorAktif] = $this->createDosen('Koordinator Baru', 'KBR', '0199003001', true);
        [$mantanKoor] = $this->createDosen('Mantan Koordinator', 'MKR', '0199003002', false);
        [, $mhsProfile] = $this->createMahasiswaTa('11S26077');

        $batchLama = BatchTa::create([
            'nama' => 'TA 25/26 Lama',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => null,
            'created_by' => $mantanKoor->id,
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $batchLama->id,
            'mahasiswa_id' => $mhsProfile->id,
            'judul' => 'TA Periode Pengelola Lain',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $mhsProfile->id,
        ]);

        $this->actingAs($koorAktif)
            ->post(route('koordinator.batch2.store', $ta), [
                'catatan' => 'Percobaan Batch 2 ilegal',
            ])
            ->assertForbidden();

        $this->assertSame('sempro', $ta->fresh()->fase);
    }

    public function test_annual_koordinator_rotation_locks_previous_years_course_automatically(): void
    {
        [$johannes, $johannesProfile] = $this->createDosen('Dr. Johannes', 'JHH', '0199004001', true);
        [$marlina, $marlinaProfile] = $this->createDosen('Marlina Valentina', 'MVN', '0199004002', false);

        // Tahun 2026/2027: Johannes sebagai Koordinator membuat ruang TA 2026/2027.
        $this->actingAs($johannes)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Tugas Akhir (TA) 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-ROT1',
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $batch2627 = BatchTa::where('enroll_key', 'TA2627-ROT1')->firstOrFail();
        $this->assertTrue($batch2627->isManagedBy($johannes));

        // Rotasi tahun ajaran 2027/2028: Marlina ditunjuk sebagai Koordinator TA baru menggantikan Johannes.
        $johannesProfile->update(['is_koordinator_ta' => false]);
        $marlinaProfile->update(['is_koordinator_ta' => true]);
        $johannes = $johannes->fresh();
        $marlina = $marlina->fresh();

        // Saat ruang aktif masih dibuka, pergantian Koordinator dalam prodi yang sama tetap lancar.
        $this->assertTrue($batch2627->fresh()->isManagedBy($marlina));

        // Tutup ruang tahun lalu menjadi arsip agar terkunci read-only sesuai created_by.
        $this->actingAs($marlina)
            ->patch(route('koordinator.batch-ta.update-status', $batch2627), [
                'action' => 'close',
            ])
            ->assertSessionHas('success');
        $batch2627->refresh();

        $this->actingAs($marlina)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Tugas Akhir (TA) 2027/2028',
                'tahun_ajaran' => '2027/2028',
                'enroll_key' => 'TA2728-ROT2',
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $batch2728 = BatchTa::where('enroll_key', 'TA2728-ROT2')->firstOrFail();

        // Marlina dapat mengelola penuh ruang 2027/2028 buatannya.
        $this->assertTrue($batch2728->isManagedBy($marlina));
        $this->actingAs($marlina)
            ->get(route('koordinator.batch-ta.edit', $batch2728))
            ->assertOk();

        // Ruang arsip 2026/2027 milik Johannes otomatis terkunci read-only bagi Marlina.
        $this->assertFalse($batch2627->isManagedBy($marlina));
        $this->actingAs($marlina)
            ->get(route('koordinator.batch-ta.show', $batch2627))
            ->assertOk()
            ->assertSee('Hanya Lihat');

        $this->actingAs($marlina)
            ->get(route('koordinator.batch-ta.edit', $batch2627))
            ->assertForbidden();

        $this->actingAs($marlina)
            ->post(route('koordinator.batch-ta.topik.store', $batch2627), [
                'judul_topik' => 'Topik ke Ruang Tahun Lalu',
                'prodi' => 'S1 Informatika',
                'dosen_ids' => [$marlinaProfile->id],
            ])
            ->assertForbidden();

        // Mantan koordinator (Johannes) tidak lagi memiliki akses panel Koordinator sama sekali.
        $this->actingAs($johannes)
            ->get(route('koordinator.batch-ta.edit', $batch2627))
            ->assertForbidden();
    }

    public function test_batch_without_creator_is_fail_closed_read_only(): void
    {
        [$koorAktif] = $this->createDosen('Koordinator Aktif', 'KAK', '0199005001', true);

        $orphanBatch = BatchTa::create([
            'nama' => 'TA Tanpa Pengelola',
            'tahun_ajaran' => '2024/2025',
            'enroll_key' => null,
            'created_by' => null,
        ]);

        $this->assertFalse($orphanBatch->isManagedBy($koorAktif));

        $this->actingAs($koorAktif)
            ->get(route('koordinator.batch-ta.show', $orphanBatch))
            ->assertOk()
            ->assertSee('Hanya Lihat');

        $this->actingAs($koorAktif)
            ->get(route('koordinator.batch-ta.edit', $orphanBatch))
            ->assertForbidden();
    }
}
