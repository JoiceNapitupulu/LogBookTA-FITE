<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchMonitoringTest extends TestCase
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

    private function createMahasiswaTa(string $name, string $nim, string $prodi = 'S1 Informatika'): array
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'mahasiswa',
        ]);

        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => $prodi,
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

    public function test_ruang_ta_show_displays_monitoring_button_and_sidebar_removes_standalone_menu(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        $batch = $this->createBatch($koorUser, 'TA 2026/2027', '2026/2027', 'TA2627-MON1');

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.show', $batch))
            ->assertOk()
            ->assertSee('Monitoring Kelompok TA')
            ->assertSee(route('koordinator.batch-ta.monitoring.index', $batch), false)
            ->assertDontSee('title="Monitoring Kelompok TA"', false);
    }

    public function test_monitoring_page_isolates_groups_per_batch_and_supports_legacy_archive_card(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [, $dosen] = $this->createDosenBiasa('DSP', '10');

        [, $mhsA] = $this->createMahasiswaTa('Mahasiswa Batch A', '11S26011');
        [, $mhsB] = $this->createMahasiswaTa('Mahasiswa Batch B', '11S26012');
        [, $mhsLegacy] = $this->createMahasiswaTa('Mahasiswa Arsip 2526', '11S25001');

        $batchA = $this->createBatch($koorUser, 'Ruang TA Alpha', '2026/2027', 'TA2627-ALP1');
        $batchB = $this->createBatch($koorUser, 'Ruang TA Beta', '2026/2027', 'TA2627-BET1');
        $batchArchive = $this->createBatch($koorUser, 'TA 25/26', '2025/2026', null);

        $taA = TugasAkhir::create([
            'batch_ta_id' => $batchA->id,
            'mahasiswa_id' => $mhsA->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Judul Eksklusif Ruang Alpha',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'ta_1',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $taA->id,
            'mahasiswa_id' => $mhsA->id,
            'peran' => 'ketua',
        ]);

        $taB = TugasAkhir::create([
            'batch_ta_id' => $batchB->id,
            'mahasiswa_id' => $mhsB->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Judul Eksklusif Ruang Beta',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'ta_1',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $taB->id,
            'mahasiswa_id' => $mhsB->id,
            'peran' => 'ketua',
        ]);

        TugasAkhir::create([
            'batch_ta_id' => null,
            'mahasiswa_id' => $mhsLegacy->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Judul Arsip Periode 25/26',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'selesai',
            'attempt' => 1,
            'fase' => 'selesai',
        ]);

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.index', $batchA))
            ->assertOk()
            ->assertSee('Judul Eksklusif Ruang Alpha')
            ->assertDontSee('Judul Eksklusif Ruang Beta')
            ->assertDontSee('Judul Arsip Periode 25/26');

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.index', $batchArchive))
            ->assertOk()
            ->assertSee('Judul Arsip Periode 25/26')
            ->assertDontSee('Judul Eksklusif Ruang Alpha');
    }

    public function test_monitoring_classifies_enrolled_students_accurately_and_excludes_other_batches(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [, $dosen] = $this->createDosenBiasa('DSC', '20');

        [, $mhsBelumEntry] = $this->createMahasiswaTa('Mhs Belum Entry A', '11S26021');
        [, $mhsKetuaMenunggu] = $this->createMahasiswaTa('Mhs Ketua Menunggu A', '11S26022');
        [, $mhsAnggotaMenunggu] = $this->createMahasiswaTa('Mhs Anggota Menunggu A', '11S26023');
        [, $mhsAktif] = $this->createMahasiswaTa('Mhs Sudah Aktif A', '11S26024');
        [, $mhsBatchB] = $this->createMahasiswaTa('Mhs Enrolled Batch B', '11S26025');
        [, $mhsUnenrolled] = $this->createMahasiswaTa('Mhs Belum Enroll Manapun', '11S26026');

        $batchA = $this->createBatch($koorUser, 'Ruang Batch A', '2026/2027', 'TA2627-CLA1');
        $batchB = $this->createBatch($koorUser, 'Ruang Batch B', '2026/2027', 'TA2627-CLB1');

        foreach ([$mhsBelumEntry, $mhsKetuaMenunggu, $mhsAnggotaMenunggu, $mhsAktif] as $mhs) {
            BatchEnrollment::create([
                'batch_ta_id' => $batchA->id,
                'mahasiswa_id' => $mhs->id,
                'enrolled_at' => now(),
            ]);
        }

        BatchEnrollment::create([
            'batch_ta_id' => $batchB->id,
            'mahasiswa_id' => $mhsBatchB->id,
            'enrolled_at' => now(),
        ]);

        $topikA = TopikTa::create([
            'batch_ta_id' => $batchA->id,
            'dosen_id' => $dosen->id,
            'judul_topik' => 'Topik Klasifikasi Batch A',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        $proposalMenunggu = ProposalTa::create([
            'batch_ta_id' => $batchA->id,
            'topik_ta_id' => $topikA->id,
            'mahasiswa_id' => $mhsKetuaMenunggu->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Topik Menunggu',
            'status' => 'diajukan',
        ]);
        $proposalMenunggu->anggota()->attach([
            $mhsKetuaMenunggu->id => ['peran' => 'ketua'],
            $mhsAnggotaMenunggu->id => ['peran' => 'anggota'],
        ]);

        $taAktif = TugasAkhir::create([
            'batch_ta_id' => $batchA->id,
            'mahasiswa_id' => $mhsAktif->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'TA Resmi Kelompok Aktif A',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $taAktif->id,
            'mahasiswa_id' => $mhsAktif->id,
            'peran' => 'ketua',
        ]);

        $response = $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.index', $batchA));

        $response->assertOk()
            ->assertViewHas('totalEnrolled', 4)
            ->assertViewHas('totalTaAktif', 1)
            ->assertViewHas('belumEntryCount', 1)
            ->assertViewHas('menungguReviewCount', 2)
            ->assertViewHas('belumEntryMhs', fn ($items) => $items->pluck('id')->all() === [$mhsBelumEntry->id])
            ->assertViewHas('menungguReviewMhs', fn ($items) => $items->pluck('id')->sort()->values()->all() === collect([$mhsKetuaMenunggu->id, $mhsAnggotaMenunggu->id])->sort()->values()->all())
            ->assertSee('TA Resmi Kelompok Aktif A')
            ->assertDontSee('Belum Mengajukan Proposal Topik')
            ->assertDontSee('Menunggu Keputusan Calon Dosen Pembimbing')
            ->assertDontSee('Mhs Enrolled Batch B')
            ->assertDontSee('Mhs Belum Enroll Manapun')
            ->assertDontSee('Atur Pembimbing')
            ->assertDontSee('Plot Pembimbing');
    }

    public function test_monitoring_filters_by_prodi_status_and_search_within_batch(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [, $dosen] = $this->createDosenBiasa('DSF', '30');

        [, $mhsIf] = $this->createMahasiswaTa('Budi Informatika', '11S26031', 'S1 Informatika');
        [, $mhsSi] = $this->createMahasiswaTa('Sari Sistem Informasi', '12S26032', 'S1 Sistem Informasi');

        $batch = $this->createBatch($koorUser, 'Ruang Filter', '2026/2027', 'TA2627-FLT1');

        TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $mhsIf->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Sistem Deteksi Intrusi Kampus',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        TugasAkhir::create([
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $mhsSi->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'Audit Tata Kelola TI Kampus',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'ta_1',
        ]);

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.index', [
                'batchTa' => $batch,
                'prodi' => 'S1 Informatika',
                'status' => 'sempro',
                'search' => 'Intrusi',
            ]))
            ->assertOk()
            ->assertSee('Sistem Deteksi Intrusi Kampus')
            ->assertDontSee('Audit Tata Kelola TI Kampus');
    }

    public function test_non_koordinator_roles_receive_403_on_monitoring_route(): void
    {
        [$koorUser] = $this->createKoordinator();
        [$dosenUser] = $this->createDosenBiasa('DSU', '40');
        [$mhsUser] = $this->createMahasiswaTa('Mhs Unauthorized', '11S26041');
        $baakUser = User::factory()->create(['role' => 'baak']);
        $taUser = User::factory()->create(['role' => 'teaching_assistant']);

        $batch = $this->createBatch($koorUser, 'Ruang Auth', '2026/2027', 'TA2627-MONX');

        // Dosen biasa dapat melihat Monitoring Kelompok TA dalam mode hanya-lihat (200 OK)
        $this->actingAs($dosenUser)
            ->get(route('koordinator.batch-ta.monitoring.index', $batch))
            ->assertOk()
            ->assertSee('Hanya Lihat');

        foreach ([$mhsUser, $baakUser, $taUser] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('koordinator.batch-ta.monitoring.index', $batch))
                ->assertForbidden();
        }
    }

    public function test_legacy_koordinator_endpoint_still_returns_200_for_anti_regression_and_batch2_accepts_batch_filter(): void
    {
        $this->withoutVite();
        [$koorUser] = $this->createKoordinator();
        [, $dosen] = $this->createDosenBiasa('DSR', '50');
        [, $mhsA] = $this->createMahasiswaTa('Kandidat Batch A', '11S26051');
        [, $mhsB] = $this->createMahasiswaTa('Kandidat Batch B', '11S26052');

        $batchA = $this->createBatch($koorUser, 'Ruang Batch2 A', '2026/2027', 'TA2627-B2A1');
        $batchB = $this->createBatch($koorUser, 'Ruang Batch2 B', '2026/2027', 'TA2627-B2B1');

        TugasAkhir::create([
            'batch_ta_id' => $batchA->id,
            'mahasiswa_id' => $mhsA->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'TA Kandidat Batch A',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        TugasAkhir::create([
            'batch_ta_id' => $batchB->id,
            'mahasiswa_id' => $mhsB->id,
            'dosen_pembimbing_1_id' => $dosen->id,
            'judul' => 'TA Kandidat Batch B',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        $this->actingAs($koorUser)
            ->get(route('koordinator.index'))
            ->assertOk()
            ->assertSee('Monitoring Kelompok Tugas Akhir FITE')
            ->assertSee('Belum Ajukan Proposal Topik')
            ->assertSee(route('koordinator.batch-ta.index'), false);

        $this->actingAs($koorUser)
            ->get(route('koordinator.batch2.index', ['batch_ta_id' => $batchA->id]))
            ->assertOk()
            ->assertSee('TA Kandidat Batch A')
            ->assertDontSee('TA Kandidat Batch B');
    }

    public function test_koordinator_can_view_kelompok_detail_with_view_only_mode_for_non_bimbingan_and_actions_for_own_bimbingan(): void
    {
        $this->withoutVite();
        [$koorUser, $koorDosen] = $this->createKoordinator();
        [$dosenLainUser, $dosenLain] = $this->createDosenBiasa('DLN', '70');

        [, $mhsBimbingan] = $this->createMahasiswaTa('Mhs Bimbingan Koor', '12S26071', 'S1 Sistem Informasi');
        [, $mhsBukanBimbingan] = $this->createMahasiswaTa('Mhs Bimbingan Lain', '12S26072', 'S1 Sistem Informasi');

        $batchA = $this->createBatch($koorUser, 'Ruang Detail A', '2026/2027', 'TA2627-DET1');
        $batchB = $this->createBatch($koorUser, 'Ruang Detail B', '2026/2027', 'TA2627-DET2');

        $taMilikKoor = TugasAkhir::create([
            'batch_ta_id' => $batchA->id,
            'mahasiswa_id' => $mhsBimbingan->id,
            'dosen_pembimbing_1_id' => $koorDosen->id,
            'dosen_pembimbing_2_id' => $dosenLain->id,
            'judul' => 'TA Bimbingan Langsung Koordinator',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'attempt' => 1,
            'fase' => 'sempro',
        ]);

        $taBukanMilikKoor = TugasAkhir::create([
            'batch_ta_id' => $batchA->id,
            'mahasiswa_id' => $mhsBukanBimbingan->id,
            'dosen_pembimbing_1_id' => $dosenLain->id,
            'judul' => 'TA Bimbingan Dosen Lain',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);

        Logbook::create([
            'tugas_akhir_id' => $taMilikKoor->id,
            'tanggal' => now()->toDateString(),
            'bab_progress' => 'BAB 1',
            'deskripsi_kegiatan' => 'Diskusi rumusan masalah dengan pembimbing 1',
            'status_verifikasi' => 'disetujui',
            'verified_by_dosen_id' => $koorDosen->id,
            'catatan_dosen' => 'Sudah baik, lanjutkan ke metodologi.',
        ]);

        Logbook::create([
            'tugas_akhir_id' => $taBukanMilikKoor->id,
            'tanggal' => now()->toDateString(),
            'bab_progress' => 'BAB 2',
            'deskripsi_kegiatan' => 'Review literatur dan studi pustaka',
            'status_verifikasi' => 'menunggu',
        ]);

        UjianTa::create([
            'tugas_akhir_id' => $taMilikKoor->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'ujian/sempro-koor.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'persetujuan_pembimbing_1' => 'diizinkan',
            'persetujuan_pembimbing_2' => 'diizinkan',
            'status_ujian' => 'lulus',
        ]);

        // 1. Daftar monitoring menyediakan link ke halaman detail kelompok TA
        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.index', $batchA))
            ->assertOk()
            ->assertSee(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taMilikKoor->id]), false)
            ->assertSee(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taBukanMilikKoor->id]), false);

        // 2. Jika kelompok adalah bimbingan Koordinator sendiri -> tampil badge Bimbingan Anda + shortcut aksi
        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taMilikKoor->id]))
            ->assertOk()
            ->assertSee('TA Bimbingan Langsung Koordinator')
            ->assertSee('Diskusi rumusan masalah dengan pembimbing 1')
            ->assertSee('Selesai / Lulus')
            ->assertSee('Bimbingan Anda')
            ->assertSee('Evaluasi di Logbook Bimbingan')
            ->assertSee('Kelola Form Siap Maju')
            ->assertDontSee('Mode Hanya Lihat (View-Only)');

        // 3. Jika kelompok BUKAN bimbingan Koordinator -> hanya tampil tahapan progres, tanpa logbook & tombol evaluasi
        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taBukanMilikKoor->id]))
            ->assertOk()
            ->assertSee('TA Bimbingan Dosen Lain')
            ->assertSee('Progres Tahap Tugas Akhir')
            ->assertSee('Mode Hanya Lihat (View-Only)')
            ->assertDontSee('Riwayat Logbook Bimbingan')
            ->assertDontSee('Review literatur dan studi pustaka')
            ->assertDontSee('Evaluasi di Logbook Bimbingan')
            ->assertDontSee('Kelola Form Siap Maju');

        // 4. Lintas batch ditolak 404
        $this->actingAs($koorUser)
            ->get(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchB->id, 'tugasAkhir' => $taMilikKoor->id]))
            ->assertNotFound();

        // 5. Dosen pembimbing biasa dapat melihat detail kelompok TA (Bimbingan Anda + riwayat logbook timnya)
        $this->actingAs($dosenLainUser)
            ->get(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taBukanMilikKoor->id]))
            ->assertOk()
            ->assertSee('Bimbingan Anda')
            ->assertSee('Riwayat Logbook Bimbingan')
            ->assertSee('Review literatur dan studi pustaka');

        // 6. Mahasiswa ditolak 403
        $mhsNonStaff = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mhsNonStaff)
            ->get(route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchA->id, 'tugasAkhir' => $taBukanMilikKoor->id]))
            ->assertForbidden();
    }
}
