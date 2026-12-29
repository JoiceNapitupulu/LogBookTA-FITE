<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDropdownTest extends TestCase
{
    use RefreshDatabase;

    private function createDosen(string $kode, string $nidn): User
    {
        $user = User::factory()->create(['role' => 'dosen']);
        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => $nidn,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => false,
        ]);

        return $user;
    }

    public function test_topbar_shows_empty_state_when_user_has_no_notifications(): void
    {
        $this->withoutVite();
        $user = $this->createDosen('N01', '0177000101');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertDontSee('Tandai semua dibaca');
    }

    public function test_unread_notifications_display_and_can_be_marked_read(): void
    {
        $this->withoutVite();
        $user = $this->createDosen('N02', '0177000102');

        $user->notify(new AcademicStatusNotification(
            'Janji bimbingan baru',
            'Mahasiswa mengajukan jadwal bimbingan.',
            '/bimbingan'
        ));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Janji bimbingan baru')
            ->assertSee('Mahasiswa mengajukan jadwal bimbingan.')
            ->assertSee('Tandai semua dibaca')
            ->assertSee('1 baru');

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect('/bimbingan');

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_mark_all_as_read_and_prevent_other_users_reading_foreign_notification(): void
    {
        $owner = $this->createDosen('N03', '0177000103');
        $other = $this->createDosen('N04', '0177000104');

        $owner->notify(new AcademicStatusNotification('Notif 1', 'Pesan 1', '/dashboard'));
        $owner->notify(new AcademicStatusNotification('Notif 2', 'Pesan 2', '/logbook'));

        $firstId = $owner->notifications()->firstOrFail()->id;

        $this->actingAs($other)
            ->post(route('notifications.read', $firstId))
            ->assertNotFound();

        $this->actingAs($owner)
            ->from(route('dashboard'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, $owner->fresh()->unreadNotifications()->count());
    }

    public function test_localhost_absolute_url_normalizes_to_current_host_and_blocks_external_hosts(): void
    {
        $user = $this->createDosen('N05', '0177000105');

        $user->notify(new AcademicStatusNotification(
            'Tinjauan proposal',
            'Ada proposal baru.',
            'http://localhost:8000/koordinator/batch-ta/2/seleksi-proposal?tab=pending'
        ));
        $user->notify(new AcademicStatusNotification(
            'Link eksternal tidak sah',
            'Harus diarahkan ke dashboard.',
            'https://evil.example/steal'
        ));

        $localNotif = $user->notifications()->where('data->title', 'Tinjauan proposal')->firstOrFail();
        $evilNotif = $user->notifications()->where('data->title', 'Link eksternal tidak sah')->firstOrFail();

        $this->actingAs($user)
            ->post('http://127.0.0.1:8000'.route('notifications.read', $localNotif->id, false))
            ->assertRedirect('http://127.0.0.1:8000/koordinator/batch-ta/2/seleksi-proposal?tab=pending');

        $this->actingAs($user)
            ->post('http://127.0.0.1:8000'.route('notifications.read', $evilNotif->id, false))
            ->assertRedirect('http://127.0.0.1:8000/dashboard');
    }

    public function test_login_with_kode_dosen_and_wrong_password_shows_error_message(): void
    {
        $user = User::factory()->create([
            'email' => 'chp.test@del.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'dosen',
        ]);
        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => '0188000101',
            'kode_dosen' => 'CHP',
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
        ]);

        // Password salah -> ditolak & pesan error muncul di /login
        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login.post'), [
                'username' => 'CHP',
                'password' => 'salah-banget',
            ])
            ->assertOk()
            ->assertSee('Username atau kata sandi tidak cocok dengan data institusi FITE.')
            ->assertDontSee('value="password123"', false);

        $this->assertGuest();

        // Password benar -> berhasil masuk
        $this->post(route('login.post'), [
            'username' => 'CHP',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_notifications_popover_renders_fixed_with_mark_all_button(): void
    {
        $user = $this->createDosen('N06', '0177000106');
        $user->notify(new AcademicStatusNotification('Notif fixed', 'Pesan uji posisi.', '/dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('gh-notif-panel position-fixed', false)
            ->assertSee('Tandai semua dibaca');
    }
}
