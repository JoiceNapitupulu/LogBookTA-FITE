<?php

namespace Tests\Feature\Api;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createMahasiswa(string $email = 'mhs.api@students.del.ac.id', string $nim = '12S22099', bool $isTa = true): User
    {
        $user = User::create([
            'name' => 'Mahasiswa API',
            'email' => $email,
            'password' => Hash::make('secret123'),
            'role' => 'mahasiswa',
        ]);
        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2022,
            'is_ta' => $isTa,
        ]);

        return $user;
    }

    private function createDosen(string $email = 'dosen.api@del.ac.id', string $nidn = '019999001', string $kode = 'DAP', bool $isKoor = false): User
    {
        $user = User::create([
            'name' => 'Dosen API',
            'email' => $email,
            'password' => Hash::make('secret123'),
            'role' => 'dosen',
        ]);
        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => $isKoor,
            'sisa_kuota_bimbingan' => 5,
        ]);

        return $user;
    }

    public function test_unauthenticated_requests_return_401_json(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJson(['success' => false, 'message' => 'Unauthenticated.']);

        $this->getJson('/api/v1/batches')->assertStatus(401);
        $this->getJson('/api/v1/kaprodi')->assertStatus(404);
    }

    public function test_login_supports_email_nim_nidn_and_kode_dosen(): void
    {
        $mhs = $this->createMahasiswa();
        $dosen = $this->createDosen();

        foreach ([$mhs->email, '12S22099', $dosen->email, '019999001', 'DAP'] as $username) {
            $this->postJson('/api/v1/auth/login', [
                'username' => $username,
                'password' => 'secret123',
            ])
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']]]);
        }

        $this->postJson('/api/v1/auth/login', [
            'username' => $mhs->email,
            'password' => 'wrong-password',
        ])
            ->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_me_and_logout_revoke_token(): void
    {
        $mhs = $this->createMahasiswa();

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => $mhs->email,
            'password' => 'secret123',
        ])->json('data.token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $mhs->email)
            ->assertJsonPath('data.user.is_mahasiswa_ta', true);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_notifications_list_and_mark_read(): void
    {
        $user = $this->createMahasiswa();
        $user->notify(new AcademicStatusNotification('Judul Notif', 'Pesan uji.', '/dashboard'));
        $user->notify(new AcademicStatusNotification('Judul Notif 2', 'Pesan uji 2.', '/dashboard'));

        Sanctum::actingAs($user);

        $res = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 2)
            ->assertJsonCount(2, 'data');

        $firstId = $res->json('data.0.id');

        $this->postJson("/api/v1/notifications/{$firstId}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_count', 1);

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
}
