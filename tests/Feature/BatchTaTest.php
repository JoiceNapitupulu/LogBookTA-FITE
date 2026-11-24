<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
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
            'nim' => '11S260'.$nimSuffix,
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

    public function test_koordinator_can_view_index_and_create_batch_with_manual_enroll_key(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.index'))
            ->assertOk()
            ->assertSee('Manajemen Batch Tugas Akhir')
            ->assertSee('New TA');

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.create'))
            ->assertOk()
            ->assertSee('Buat Batch Tugas Akhir Baru');

        $response = $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Tugas Akhir (TA) 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'deskripsi' => 'Batch utama TA semester ganjil/genap.',
                'enroll_key' => 'TA2627-MAN1',
                'status' => BatchTa::STATUS_BUKA,
                'max_kuota_dospem' => 3,
            ]);

        $batch = BatchTa::where('enroll_key', 'TA2627-MAN1')->firstOrFail();

        $response->assertRedirect(route('koordinator.batch-ta.show', $batch));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('batch_ta', [
            'id' => $batch->id,
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-MAN1',
            'status' => BatchTa::STATUS_BUKA,
            'max_kuota_dospem' => 3,
            'created_by' => $koordinator->id,
        ]);
    }

    public function test_koordinator_can_create_batch_with_auto_generated_enroll_key(): void
    {
        $koordinator = $this->createKoordinator();

        $response = $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Tugas Akhir (TA) 2026/2027 Auto',
                'tahun_ajaran' => '2026/2027',
                'deskripsi' => null,
                'enroll_key' => '',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 2,
            ]);

        $batch = BatchTa::where('nama', 'Tugas Akhir (TA) 2026/2027 Auto')->firstOrFail();

        $response->assertRedirect(route('koordinator.batch-ta.show', $batch));
        $this->assertMatchesRegularExpression('/^TA2627-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4,6}$/', $batch->enroll_key);
        $this->assertSame(BatchTa::STATUS_DRAFT, $batch->status);
    }

    public function test_duplicate_enroll_key_fails_validation(): void
    {
        $koordinator = $this->createKoordinator();

        BatchTa::create([
            'nama' => 'Batch Existing',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-DUPL',
            'status' => BatchTa::STATUS_BUKA,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        $secondBatch = BatchTa::create([
            'nama' => 'Batch Kedua',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-UNIK',
            'status' => BatchTa::STATUS_DRAFT,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Batch Duplikat Key',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-DUPL',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 2,
            ])
            ->assertSessionHasErrors('enroll_key');

        $this->actingAs($koordinator)
            ->put(route('koordinator.batch-ta.update', $secondBatch), [
                'nama' => 'Batch Kedua Updated',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-DUPL',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 2,
            ])
            ->assertSessionHasErrors('enroll_key');
    }

    public function test_invalid_max_kuota_dospem_is_rejected(): void
    {
        $koordinator = $this->createKoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Batch Kuota Nol',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-KUOT',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 0,
            ])
            ->assertSessionHasErrors('max_kuota_dospem');

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Batch Kuota Berlebih',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-MAX1',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 11,
            ])
            ->assertSessionHasErrors('max_kuota_dospem');

        $this->assertDatabaseCount('batch_ta', 0);
    }

    public function test_koordinator_can_edit_update_status_and_regenerate_enroll_key(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();

        $batch = BatchTa::create([
            'nama' => 'Batch Awal',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-AWAL',
            'status' => BatchTa::STATUS_DRAFT,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.show', $batch))
            ->assertOk()
            ->assertSee('Daftar Topik & Calon Dospem', false)
            ->assertSee('Mahasiswa Terdaftar');

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.edit', $batch))
            ->assertOk()
            ->assertSee('Edit Batch Tugas Akhir');

        $this->actingAs($koordinator)
            ->put(route('koordinator.batch-ta.update', $batch), [
                'nama' => 'Batch Revisi Final',
                'tahun_ajaran' => '2026/2027',
                'deskripsi' => 'Deskripsi terbaru',
                'enroll_key' => 'TA2627-EDIT',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 4,
            ])
            ->assertRedirect(route('koordinator.batch-ta.show', $batch))
            ->assertSessionHas('success');

        $this->assertSame('Batch Revisi Final', $batch->fresh()->nama);
        $this->assertSame(4, $batch->fresh()->max_kuota_dospem);
        $this->assertSame('TA2627-EDIT', $batch->fresh()->enroll_key);

        // Transisi status: draft -> buka -> tutup
        $this->actingAs($koordinator)
            ->patch(route('koordinator.batch-ta.update-status', $batch), [
                'status' => BatchTa::STATUS_BUKA,
            ])
            ->assertSessionHas('success');
        $this->assertSame(BatchTa::STATUS_BUKA, $batch->fresh()->status);

        $this->actingAs($koordinator)
            ->patch(route('koordinator.batch-ta.update-status', $batch), [
                'status' => BatchTa::STATUS_TUTUP,
            ])
            ->assertSessionHas('success');
        $this->assertSame(BatchTa::STATUS_TUTUP, $batch->fresh()->status);

        // Regenerate key menghasilkan key baru yang valid dan berbeda
        $oldKey = $batch->fresh()->enroll_key;
        $this->actingAs($koordinator)
            ->post(route('koordinator.batch-ta.regenerate-key', $batch))
            ->assertSessionHas('success');

        $newKey = $batch->fresh()->enroll_key;
        $this->assertNotSame($oldKey, $newKey);
        $this->assertMatchesRegularExpression('/^TA2627-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4,6}$/', $newKey);
    }

    public function test_koordinator_can_only_delete_draft_batch(): void
    {
        $koordinator = $this->createKoordinator();

        $draftBatch = BatchTa::create([
            'nama' => 'Batch Draft Hapus',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-DRFT',
            'status' => BatchTa::STATUS_DRAFT,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        $openBatch = BatchTa::create([
            'nama' => 'Batch Dibuka Terkunci',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-OPEN',
            'status' => BatchTa::STATUS_BUKA,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        // Gagal hapus batch berstatus buka
        $this->actingAs($koordinator)
            ->delete(route('koordinator.batch-ta.destroy', $openBatch))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batch_ta', ['id' => $openBatch->id]);

        // Berhasil hapus batch berstatus draft
        $this->actingAs($koordinator)
            ->delete(route('koordinator.batch-ta.destroy', $draftBatch))
            ->assertRedirect(route('koordinator.batch-ta.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('batch_ta', ['id' => $draftBatch->id]);
    }

    public function test_non_koordinator_roles_cannot_access_batch_ta_routes(): void
    {
        $koordinator = $this->createKoordinator();
        $batch = BatchTa::create([
            'nama' => 'Batch Proteksi Role',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PROT',
            'status' => BatchTa::STATUS_DRAFT,
            'max_kuota_dospem' => 2,
            'created_by' => $koordinator->id,
        ]);

        $mhsTa = $this->createMahasiswa(true, '11');
        $mhsNonTa = $this->createMahasiswa(false, '12');
        $dosen = $this->createDosenBiasa();
        $baak = User::factory()->create(['role' => 'baak']);
        $ta = User::factory()->create(['role' => 'teaching_assistant']);

        foreach ([$mhsTa, $mhsNonTa, $dosen, $baak, $ta] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.index'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.create'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('koordinator.batch-ta.store'), [
                'nama' => 'Ilegal',
                'tahun_ajaran' => '2026/2027',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 2,
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.show', $batch))->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('koordinator.batch-ta.edit', $batch))->assertForbidden();
            $this->actingAs($unauthorizedUser)->put(route('koordinator.batch-ta.update', $batch), [
                'nama' => 'Ilegal Edit',
                'tahun_ajaran' => '2026/2027',
                'enroll_key' => 'TA2627-PROT',
                'status' => BatchTa::STATUS_DRAFT,
                'max_kuota_dospem' => 2,
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->patch(route('koordinator.batch-ta.update-status', $batch), [
                'status' => BatchTa::STATUS_BUKA,
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('koordinator.batch-ta.regenerate-key', $batch))->assertForbidden();
            $this->actingAs($unauthorizedUser)->delete(route('koordinator.batch-ta.destroy', $batch))->assertForbidden();
        }
    }

    public function test_database_seeder_creates_default_batch_ta_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, BatchTa::where('enroll_key', 'TA2627-FITE')->count());

        $this->assertDatabaseHas('batch_ta', [
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-FITE',
            'status' => BatchTa::STATUS_BUKA,
            'max_kuota_dospem' => 2,
        ]);
    }
}
