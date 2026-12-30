<?php

namespace Tests\Feature;

use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NimTingkatEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private function createOpenBatch(string $prodi = 'S1 Sistem Informasi', string $key = 'TA2627-SI'): BatchTa
    {
        $koor = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $koor->id,
            'nidn' => '0199'.random_int(100000, 999999),
            'kode_dosen' => 'K'.random_int(10, 99),
            'prodi' => $prodi,
            'is_koordinator_ta' => true,
        ]);

        return BatchTa::create([
            'nama' => 'Tugas Akhir (TA) 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'prodi' => $prodi,
            'enroll_key' => $key,
            'created_by' => $koor->id,
        ]);
    }

    public function test_parses_prodi_angkatan_and_tingkat_from_it_del_nim(): void
    {
        $this->createOpenBatch('S1 Sistem Informasi', 'TA2627-SI01');

        $cases = [
            ['11s24020', 'S1 Informatika', 2024, 3],
            ['12s24020', 'S1 Sistem Informasi', 2024, 3],
            ['13s24020', 'S1 Teknik Elektro', 2024, 3],
            ['11s23020', 'S1 Informatika', 2023, 4],
            ['12s23020', 'S1 Sistem Informasi', 2023, 4],
            ['13s23020', 'S1 Teknik Elektro', 2023, 4],
            ['12s25020', 'S1 Sistem Informasi', 2025, 2],
            ['12s26020', 'S1 Sistem Informasi', 2026, 1],
            ['12s22004', 'S1 Sistem Informasi', 2022, 4],
        ];

        foreach ($cases as [$nim, $expectedProdi, $expectedAngkatan, $expectedTingkat]) {
            $parsed = MahasiswaProfile::parseNim($nim);

            $this->assertNotNull($parsed, "Failed to parse NIM {$nim}");
            $this->assertSame($expectedProdi, $parsed['prodi'], "Wrong prodi for {$nim}");
            $this->assertSame($expectedAngkatan, $parsed['angkatan'], "Wrong angkatan for {$nim}");
            $this->assertSame($expectedTingkat, MahasiswaProfile::parseTingkatFromNim($nim, 2026), "Wrong tingkat for {$nim}");
        }
    }

    public function test_saving_hook_forces_non_ta_for_tingkat_1_to_3_and_blocks_ta_room_access(): void
    {
        $batchSi = $this->createOpenBatch('S1 Sistem Informasi', 'TA2627-SI02');

        $userTk3 = User::factory()->create(['role' => 'mahasiswa', 'password' => 'password']);
        $profileTk3 = MahasiswaProfile::create([
            'user_id' => $userTk3->id,
            'nim' => '12s24020',
            'prodi' => '',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $profileTk3->refresh();
        $this->assertSame('12S24020', $profileTk3->nim);
        $this->assertSame('S1 Sistem Informasi', $profileTk3->prodi);
        $this->assertSame(2024, $profileTk3->angkatan);
        $this->assertSame(3, $profileTk3->tingkat());
        $this->assertSame('Tingkat 3', $profileTk3->tingkatLabel());
        $this->assertFalse($profileTk3->is_ta);
        $this->assertFalse($profileTk3->isEligibleTa());
        $this->assertFalse($userTk3->fresh()->isMahasiswaTa());

        $this->actingAs($userTk3)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akses Ruang Tugas Akhir Belum Dibuka')
            ->assertSee('12S24020')
            ->assertSee('Angkatan 2024')
            ->assertSee('Tingkat 3')
            ->assertDontSee($batchSi->nama);

        $this->actingAs($userTk3)
            ->get(route('batch.enroll.form', $batchSi))
            ->assertForbidden();

        $this->actingAs($userTk3)
            ->post(route('batch.enroll', $batchSi), ['enroll_key' => 'TA2627-SI02'])
            ->assertForbidden();

        $token = $userTk3->createToken('test-tk3')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/batches/{$batchSi->id}/enroll", ['enroll_key' => 'TA2627-SI02'])
            ->assertForbidden();
    }

    public function test_case_insensitive_nim_login_and_api_user_resource_exposes_tingkat(): void
    {
        $this->createOpenBatch('S1 Sistem Informasi', 'TA2627-SI03');

        $userTk4 = User::factory()->create([
            'role' => 'mahasiswa',
            'email' => 'mhs.tk4@students.del.ac.id',
            'password' => 'secret123',
        ]);
        MahasiswaProfile::create([
            'user_id' => $userTk4->id,
            'nim' => '12s23020',
            'prodi' => '',
            'is_ta' => null,
        ]);

        $profile = $userTk4->mahasiswaProfile()->first();
        $this->assertSame('12S23020', $profile->nim);
        $this->assertSame('S1 Sistem Informasi', $profile->prodi);
        $this->assertSame(2023, $profile->angkatan);
        $this->assertTrue($profile->is_ta);
        $this->assertTrue($profile->isEligibleTa());

        // Login Web case-insensitive
        $this->post(route('login.post'), [
            'username' => '12s23020',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($userTk4);
        $this->post(route('logout'));

        // Login API case-insensitive + ekspos tingkat & tingkat_label
        $this->postJson('/api/v1/auth/login', [
            'username' => '12s23020',
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.is_mahasiswa_ta', true)
            ->assertJsonPath('data.user.mahasiswa_profile.nim', '12S23020')
            ->assertJsonPath('data.user.mahasiswa_profile.prodi', 'S1 Sistem Informasi')
            ->assertJsonPath('data.user.mahasiswa_profile.angkatan', 2023)
            ->assertJsonPath('data.user.mahasiswa_profile.tingkat', 4)
            ->assertJsonPath('data.user.mahasiswa_profile.tingkat_label', 'Tingkat 4')
            ->assertJsonPath('data.user.mahasiswa_profile.is_ta', true);
    }

    public function test_quick_demo_login_is_removed(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('ATLAS')
            ->assertSee('Academic Thesis Logbook')
            ->assertDontSee('Quick Demo Login')
            ->assertDontSee('/demo-login');

        $this->get('/demo-login/dosen')
            ->assertNotFound();
    }
}
