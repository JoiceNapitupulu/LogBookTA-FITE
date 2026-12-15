<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaprodiKoordinatorTest extends TestCase
{
    use RefreshDatabase;

    private function createKoordinator(): User
    {
        $user = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0199000101',
            'kode_dosen' => 'KTA',
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
        ]);

        return $user;
    }

    public function test_koordinator_can_access_monitoring_and_batch_management(): void
    {
        $this->withoutVite();
        $koordinator = $this->createKoordinator();
        $batch = BatchTa::create([
            'nama' => 'TA 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-TEST',
            'created_by' => $koordinator->id,
        ]);

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.monitoring.index', $batch))
            ->assertOk()
            ->assertSee('Monitoring Kelompok Tugas Akhir')
            ->assertSee('TA 2026/2027');

        $this->actingAs($koordinator)
            ->get(route('koordinator.batch-ta.index'))
            ->assertOk();
    }

    public function test_teaching_assistant_is_staff_but_cannot_access_monitoring_or_batch_management(): void
    {
        $assistant = User::factory()->create(['role' => 'teaching_assistant']);
        $batch = BatchTa::create([
            'nama' => 'TA Proteksi Role',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-PROT',
        ]);

        $this->actingAs($assistant)
            ->get(route('koordinator.batch-ta.monitoring.index', $batch))
            ->assertForbidden();
        $this->actingAs($assistant)->get(route('koordinator.batch-ta.index'))->assertForbidden();
        $this->actingAs($assistant)->get(route('koordinator.batch-ta.show', $batch))->assertForbidden();
    }

    public function test_kaprodi_role_is_invalid_for_koordinator_routes_and_has_no_panel(): void
    {
        $legacyRole = User::factory()->create(['role' => 'kaprodi']);
        $unverifiedKoordinatorRole = User::factory()->create(['role' => 'koordinator']);

        $this->actingAs($legacyRole)->get('/kaprodi')->assertNotFound();
        $this->actingAs($legacyRole)->get('/koordinator')->assertForbidden();
        $this->actingAs($legacyRole)->get(route('koordinator.batch-ta.index'))->assertForbidden();
        $this->actingAs($unverifiedKoordinatorRole)->get('/koordinator')->assertForbidden();
    }
}
