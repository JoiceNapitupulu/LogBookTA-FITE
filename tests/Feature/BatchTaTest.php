<?php

namespace Tests\Feature;

use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTaTest extends TestCase
{
    use RefreshDatabase;

    private function createKoordinator(): User
    {
        $user = User::factory()->create([
            'name' => 'Dr. Koordinator TA',
            'role' => 'dosen',
        ]);

        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0199000101',
            'kode_dosen' => 'KTA',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
            'is_kaprodi' => false,
        ]);

        return $user;
    }

    private function createMahasiswa(bool $isTa, string $nimSuffix = '01'): User
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => '11S230'.$nimSuffix,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => $isTa,
        ]);

        return $user;
    }

    private function createDosenBiasa(): User
    {
        $user = User::factory()->create([
            'role' => 'dosen',
        ]);

        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0199000202',
            'kode_dosen' => 'DSN',
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => false,
            'is_kaprodi' => false,
        ]);

        return $user;
    }

    public function test_koordinator_can_create_open_ecourse_ta_card_when_enroll_key_is_provided(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.index'))
            ->assertOk()
            ->assertSee('Daftar Tugas Akhir (TA)')
            ->assertSee('New TA');

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.create'))
            ->assertOk()
            ->assertSee('Buat Tugas Akhir (TA) Baru')
            ->assertDontSee('Status Batch')
            ->assertDontSee('Maks. Kuota per Dospem');

        $response = $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Tugas Akhir (TA) 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'deskripsi' => 'Ruang utama Tugas Akhir periode berjalan.',
                'enroll_key' => 'TA2627-MAN1',
            ]);

        $response->assertRedirect(route('koordinator.batch-ta.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-MAN1',
            'status' => BatchTa::STATUS_BUKA,
            'created_by' => $koordinator->id,
        ]);
    }

    public function test_koordinator_can_create_multiple_closed_archive_cards_without_enroll_key(): void
    {
        $koordinator = $this->createKoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'TA 25/26',
                'tahun_ajaran' => '2025/2026',
                'deskripsi' => 'Arsip TA periode 2025/2026.',
                'enroll_key' => '',
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'TA 24/25',
                'tahun_ajaran' => '2024/2025',
                'deskripsi' => 'Arsip TA periode 2024/2025.',
                'enroll_key' => null,
            ])
            ->assertRedirect(route('koordinator.batch-ta.index'));

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA 25/26',
            'enroll_key' => null,
            'status' => BatchTa::STATUS_TUTUP,
        ]);

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA 24/25',
            'enroll_key' => null,
            'status' => BatchTa::STATUS_TUTUP,
        ]);
    }

    public function test_duplicate_non_null_enroll_key_fails_validation(): void
    {
        $koordinator = $this->createKoordinator();

        BatchTa::create([
            'nama' => 'TA Pertama',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-DUPL',
            'created_by' => $koordinator->id,
        ]);

        $secondRoom = BatchTa::create([
            'nama' => 'TA Kedua',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-UNIK',
            'created_by' => $koordinator->id,
        ]);

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'TA Duplikat Key',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-DUPL',
            ])
            ->assertSessionHasErrors('enroll_key');

        $this->actingAs($koordinator)
            ->put(route('koordinator.batch-ta.update', $secondRoom), [
                'nama' => 'TA Kedua Updated',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-DUPL',
            ])
            ->assertSessionHasErrors('enroll_key');
    }

    public function test_koordinator_can_edit_toggle_open_close_via_enroll_key_and_regenerate_key(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();

        $room = BatchTa::create([
            'nama' => 'TA Awal',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-AWAL',
            'created_by' => $koordinator->id,
        ]);

        $this->assertTrue($room->isBuka());

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.show', $room))
            ->assertOk()
            ->assertSee('Daftar Topik & Calon Dosen Pembimbing', false)
            ->assertSee('Kelompok & Mahasiswa Tugas Akhir', false);

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.edit', $room))
            ->assertOk()
            ->assertSee('Edit Ruang Tugas Akhir')
            ->assertDontSee('Status Batch')
            ->assertDontSee('Maks. Kuota per Dospem');

        // Edit metadata & key
        $this->actingAs($koordinator)
            ->put(route('koordinator.batch-ta.update', $room), [
                'nama' => 'TA Revisi Final',
                'tahun_ajaran' => '2026/2027',
                'deskripsi' => 'Deskripsi terbaru',
                'enroll_key' => 'TA2627-EDIT',
            ])
            ->assertRedirect(route('koordinator.batch-ta.show', $room))
            ->assertSessionHas('success');

        $this->assertSame('TA Revisi Final', $room->fresh()->nama);
        $this->assertSame('TA2627-EDIT', $room->fresh()->enroll_key);
        $this->assertSame(BatchTa::STATUS_BUKA, $room->fresh()->status);

        // Tutup pendaftaran -> enroll_key dikosongkan dan status otomatis menjadi tutup
        $this->actingAs($koordinator)
            ->patch(route('koordinator.batch-ta.update-status', $room), [
                'action' => 'close',
            ])
            ->assertSessionHas('success');

        $this->assertNull($room->fresh()->enroll_key);
        $this->assertSame(BatchTa::STATUS_TUTUP, $room->fresh()->status);

        // Buka kembali pendaftaran -> auto-generate key baru & status otomatis menjadi buka
        $this->actingAs($koordinator)
            ->patch(route('koordinator.batch-ta.update-status', $room), [
                'action' => 'open',
            ])
            ->assertSessionHas('success');

        $openedKey = $room->fresh()->enroll_key;
        $this->assertNotNull($openedKey);
        $this->assertSame(BatchTa::STATUS_BUKA, $room->fresh()->status);

        // Mahasiswa yang sudah enroll sebelum regenerate key tetap tergabung dalam ruang yang sama
        $enrolledMhs = $this->createMahasiswa(true, '77');
        BatchEnrollment::create([
            'batch_ta_id' => $room->id,
            'mahasiswa_id' => $enrolledMhs->mahasiswaProfile->id,
            'enrolled_at' => now(),
        ]);

        // Regenerate key menghasilkan key baru yang valid dan berbeda tanpa menduplikasi ruang
        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.regenerate-key', $room))
            ->assertSessionHas('success');

        $regeneratedKey = $room->fresh()->enroll_key;
        $this->assertNotSame($openedKey, $regeneratedKey);
        $this->assertMatchesRegularExpression('/^TA2627-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4,6}$/', $regeneratedKey);
        $this->assertSame(1, BatchTa::where('id', $room->id)->count());
        $this->assertSame(1, BatchTa::count());
        $this->assertDatabaseHas('batch_enrollments', [
            'batch_ta_id' => $room->id,
            'mahasiswa_id' => $enrolledMhs->mahasiswaProfile->id,
        ]);
    }

    public function test_ta_25_26_archive_card_displays_previous_period_data_and_blocks_deletion(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();
        $mhs = $this->createMahasiswa(true, '88');

        $archiveCard = BatchTa::create([
            'nama' => 'TA 25/26',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => null,
            'created_by' => $koordinator->id,
        ]);

        $ta2526 = TugasAkhir::create([
            'mahasiswa_id' => $mhs->mahasiswaProfile->id,
            'dosen_pembimbing_1_id' => $koordinator->dosenProfile->id,
            'judul' => 'Sistem Arsip Tugas Akhir Angkatan Lalu',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'selesai',
        ]);
        $ta2526->anggota()->attach($mhs->mahasiswaProfile->id);

        TopikTa::create([
            'batch_ta_id' => $archiveCard->id,
            'dosen_id' => $koordinator->dosenProfile->id,
            'judul_topik' => 'Topik Riset Periode 25/26',
            'bidang' => 'Software Engineering',
            'prodi' => 'S1 Informatika',
            'kuota' => 2,
            'status' => 'dipublikasikan',
        ]);

        // Card TA 25/26 menampilkan data Tugas Akhir & Topik periode lalu
        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.show', $archiveCard))
            ->assertOk()
            ->assertSee('TA 25/26')
            ->assertSee('Sistem Arsip Tugas Akhir Angkatan Lalu')
            ->assertSee('Topik Riset Periode 25/26');

        // Ruang TA yang sudah memiliki data TugasAkhir tidak boleh dihapus
        $this->actingAs($koordinator)
            ->delete(route('koordinator.batch-ta.destroy', $archiveCard))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batch_ta', ['id' => $archiveCard->id]);

        // Ruang TA yang kosong boleh dihapus
        $emptyRoom = BatchTa::create([
            'nama' => 'Ruang Uji Kosong',
            'tahun_ajaran' => '2027/2028',
            'enroll_key' => null,
            'created_by' => $koordinator->id,
        ]);

        $this->actingAs($koordinator)
            ->delete(route('koordinator.batch-ta.destroy', $emptyRoom))
            ->assertRedirect(route('koordinator.batch-ta.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('batch_ta', ['id' => $emptyRoom->id]);
    }

    public function test_non_koordinator_roles_cannot_access_ecourse_ta_routes(): void
    {
        $koordinator = $this->createKoordinator();
        $room = BatchTa::create([
            'nama' => 'TA Proteksi Role',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PROT',
            'created_by' => $koordinator->id,
        ]);

        $mhsTa = $this->createMahasiswa(true, '11');
        $dosen = $this->createDosenBiasa();
        $baak = User::factory()->create(['role' => 'baak']);
        $ta = User::factory()->create(['role' => 'teaching_assistant']);

        // Dosen biasa dapat melihat daftar & detail Ruang TA (mode Hanya Lihat), tapi dilarang buat/edit/hapus (403)
        $this->actingAs($dosen)->get(route('koordinator.batch-ta.index'))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertDontSee('New TA');
        $this->actingAs($dosen)->get(route('koordinator.batch-ta.show', $room))
            ->assertOk()
            ->assertSee('Hanya Lihat')
            ->assertDontSee(route('koordinator.batch-ta.edit', $room), false);
        $this->actingAs($dosen)->get(route('koordinator.batch-ta.create'))->assertForbidden();
        $this->actingAs($dosen)->post(route('koordinator.batch-ta.store'), [
            'nama' => 'Ilegal',
            'tahun_ajaran' => '2026/2027',
        ])->assertForbidden();
        $this->actingAs($dosen)->get(route('koordinator.batch-ta.edit', $room))->assertForbidden();
        $this->actingAs($dosen)->put(route('koordinator.batch-ta.update', $room), [
            'nama' => 'Ilegal Edit',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PROT',
        ])->assertForbidden();

        foreach ([$mhsTa, $baak, $ta] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.index'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.create'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Ilegal',
                'tahun_ajaran' => '2026/2027',
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.show', $room))->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.edit', $room))->assertForbidden();
            $this->actingAs($unauthorizedUser)->put(route('koordinator.batch-ta.update', $room), [
                'nama' => 'Ilegal Edit',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-PROT',
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->patch(route('koordinator.batch-ta.update-status', $room), [
                'action' => 'close',
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('koordinator.batch-ta.regenerate-key', $room))->assertForbidden();
            $this->actingAs($unauthorizedUser)->delete(route('koordinator.batch-ta.destroy', $room))->assertForbidden();
        }
    }

    public function test_database_seeder_creates_archive_and_active_ta_cards_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $johannes = User::where('email', 'dosen1@del.ac.id')->firstOrFail();
        $samuel = User::where('email', 'dosen4@del.ac.id')->firstOrFail();

        $this->assertSame(1, BatchTa::where('nama', 'TA 25/26')->count());
        $this->assertSame(1, BatchTa::where('enroll_key', 'TA2627-FITE')->count());

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'TA 25/26',
            'tahun_ajaran' => '2025/2026',
            'enroll_key' => null,
            'status' => BatchTa::STATUS_TUTUP,
            'created_by' => $samuel->id,
        ]);

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-FITE',
            'status' => BatchTa::STATUS_BUKA,
            'created_by' => $johannes->id,
        ]);

        $this->assertNotSame($johannes->id, $samuel->id);

        $ta2526 = BatchTa::where('nama', 'TA 25/26')->firstOrFail();
        $ta2627 = BatchTa::where('enroll_key', 'TA2627-FITE')->firstOrFail();

        $this->assertSame(10, DosenProfile::where('prodi', 'S1 Sistem Informasi')->count());
        $this->assertSame(17, MahasiswaProfile::where('prodi', 'S1 Sistem Informasi')->count());

        $this->assertSame(5, TugasAkhir::aktif()->forBatch($ta2526)->count());
        $this->assertSame(3, $ta2526->topikTa()->count());
        $this->assertSame(9, $ta2526->enrollments()->count());

        $this->assertSame(1, TugasAkhir::aktif()->forBatch($ta2627)->count());
        $this->assertSame(5, $ta2627->topikTa()->count());
        $this->assertSame(8, $ta2627->enrollments()->count());

        // Verifikasi skenario demo Fase 1-4 tersedia (tanpa 4 Ronde sesuai Pedoman TA)
        $this->assertNull($ta2627->ronde_aktif);
        $this->assertDatabaseHas('proposal_ta', [
            'batch_ta_id' => $ta2627->id,
            'sumber_topik' => 'mandiri',
            'topik_ta_id' => null,
        ]);
        $this->assertDatabaseHas('tugas_akhir', [
            'kode_ta' => 'TA-2627-SI-001',
            'batch_ta_id' => $ta2627->id,
        ]);
        $this->assertDatabaseHas('arsip_tugas_akhir', [
            'nim' => '12S22020',
        ]);

        $ta2526->topikTa()->withCount('dosens')->get()->each(function (TopikTa $topik): void {
            $this->assertGreaterThanOrEqual(1, $topik->dosens_count);
        });

        // Simulasikan key ruang aktif di-regenerate lalu seeder dijalankan lagi: tidak boleh terduplikasi
        $ta2627->update(['enroll_key' => 'TA2627-NEW9']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, BatchTa::where('tahun_ajaran', '2026/2027')->where('nama', 'Tugas Akhir (TA) 2026/2027')->count());
        $this->assertSame('TA2627-NEW9', $ta2627->fresh()->enroll_key);
    }

    public function test_ruang_ta_show_displays_enrolled_students_and_accurate_proposal_submission_status(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();
        $dosen = $this->createDosenBiasa();

        $mhsTa = $this->createMahasiswa(true, '91');
        $mhsPending = $this->createMahasiswa(true, '92');
        $mhsRejected = $this->createMahasiswa(true, '93');
        $mhsBelum = $this->createMahasiswa(true, '94');
        $mhsOtherBatch = $this->createMahasiswa(true, '95');

        $room = BatchTa::create([
            'nama' => 'TA Enrolled Status',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-ENR1',
            'created_by' => $koordinator->id,
        ]);

        $otherRoom = BatchTa::create([
            'nama' => 'TA Lain',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-ENR2',
            'created_by' => $koordinator->id,
        ]);

        foreach ([$mhsTa, $mhsPending, $mhsRejected, $mhsBelum] as $student) {
            BatchEnrollment::create([
                'batch_ta_id' => $room->id,
                'mahasiswa_id' => $student->mahasiswaProfile->id,
                'enrolled_at' => now(),
            ]);
        }

        BatchEnrollment::create([
            'batch_ta_id' => $otherRoom->id,
            'mahasiswa_id' => $mhsOtherBatch->mahasiswaProfile->id,
            'enrolled_at' => now(),
        ]);

        $topik = TopikTa::create([
            'batch_ta_id' => $room->id,
            'dosen_id' => $dosen->dosenProfile->id,
            'judul_topik' => 'Topik Uji Status Enrolled',
            'prodi' => 'S1 Informatika',
            'kuota' => 99,
            'status' => 'dipublikasikan',
        ]);

        $ta = TugasAkhir::create([
            'batch_ta_id' => $room->id,
            'mahasiswa_id' => $mhsTa->mahasiswaProfile->id,
            'dosen_pembimbing_1_id' => $dosen->dosenProfile->id,
            'judul' => 'TA Disetujui Resmi',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2026/2027',
            'status' => 'pengerjaan',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ]);
        $ta->anggota()->attach($mhsTa->mahasiswaProfile->id);

        ProposalTa::create([
            'batch_ta_id' => $room->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhsPending->mahasiswaProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Masih Pending',
            'status' => ProposalTa::STATUS_DIAJUKAN,
        ]);

        ProposalTa::create([
            'batch_ta_id' => $room->id,
            'topik_ta_id' => $topik->id,
            'mahasiswa_id' => $mhsRejected->mahasiswaProfile->id,
            'attempt' => 1,
            'judul_proposal' => 'Proposal Ditolak Dospem',
            'status' => ProposalTa::STATUS_DITOLAK,
        ]);

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.show', $room))
            ->assertOk()
            ->assertSee('Daftar Mahasiswa Enrolled')
            ->assertSee($mhsTa->name)
            ->assertSee($mhsPending->name)
            ->assertSee($mhsRejected->name)
            ->assertSee($mhsBelum->name)
            ->assertDontSee('Status Pengajuan Proposal')
            ->assertDontSee('Menunggu Review Dosen')
            ->assertDontSee('Belum Mengajukan Proposal Topik')
            ->assertDontSee($mhsOtherBatch->name);
    }
}
