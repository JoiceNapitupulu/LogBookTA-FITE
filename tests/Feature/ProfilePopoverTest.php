<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePopoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_profile_popover_displays_key_identity_fields(): void
    {
        $student = User::factory()->create([
            'name' => 'Joice Anastasya Napitupulu',
            'email' => 'joice.ta@students.del.ac.id',
            'role' => 'mahasiswa',
        ]);
        MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => '12S23015',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('gh-profile-popover', false)
            ->assertSee('Joice Anastasya Napitupulu')
            ->assertSee('joice.ta@students.del.ac.id')
            ->assertSee('12S23015')
            ->assertSee('S1 Sistem Informasi')
            ->assertSee('2023');
    }

    public function test_dosen_koordinator_profile_popover_displays_nidn_and_prodi(): void
    {
        $dosen = User::factory()->create([
            'name' => 'Dr. Chandro Pardede, S.Kom., M.Sc.',
            'email' => 'chandro@del.ac.id',
            'role' => 'dosen',
        ]);
        DosenProfile::create([
            'user_id' => $dosen->id,
            'nidn' => '0102030405',
            'kode_dosen' => 'CHP',
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => true,
        ]);

        $this->assertSame('CP', $dosen->initials());

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chandro@del.ac.id')
            ->assertSee('0102030405')
            ->assertSee('CHP')
            ->assertSee('S1 Sistem Informasi');
    }

    public function test_baak_and_ta_profile_popovers_render_email_and_unit(): void
    {
        $baak = User::factory()->create([
            'name' => 'Staf BAAK FITE',
            'email' => 'baak.fite@del.ac.id',
            'role' => 'baak',
        ]);

        $this->actingAs($baak)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('baak.fite@del.ac.id')
            ->assertSee('BAAK Fakultas (FITE)');

        $assistant = User::factory()->create([
            'name' => 'Grace Panjaitan',
            'email' => 'grace.ta@del.ac.id',
            'role' => 'teaching_assistant',
        ]);

        $this->actingAs($assistant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('grace.ta@del.ac.id')
            ->assertSee('Teaching Assistant (FITE)');
    }

    public function test_user_can_upload_view_replace_and_delete_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Bintang Sihombing',
            'email' => 'bintang@students.del.ac.id',
            'role' => 'mahasiswa',
        ]);
        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => '12S23099',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        // 1. Unggah foto pertama (PNG 1x1 valid tanpa ketergantungan ekstensi GD)
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        $firstFile = UploadedFile::fake()->createWithContent('avatar1.png', $pngBytes);
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('profile.avatar.update'), ['avatar' => $firstFile])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $user->refresh();
        $firstPath = $user->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // 2. Akses endpoint avatar
        $this->actingAs($user)
            ->get(route('profile.avatar', $user))
            ->assertOk();

        // 3. Ganti foto -> file lama terhapus (JPEG 1x1 valid tanpa ketergantungan ekstensi GD)
        $jpgBytes = base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
        );
        $secondFile = UploadedFile::fake()->createWithContent('avatar2.jpg', $jpgBytes);
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('profile.avatar.update'), ['avatar' => $secondFile])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $user->refresh();
        $secondPath = $user->avatar_path;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 4. Hapus foto -> file & path bersih
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->delete(route('profile.avatar.destroy'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);

        $this->actingAs($user)
            ->get(route('profile.avatar', $user))
            ->assertNotFound();
    }

    public function test_avatar_upload_rejects_non_image_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'baak']);
        $fakePdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('profile.avatar.update'), ['avatar' => $fakePdf])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('avatar');

        $user->refresh();
        $this->assertNull($user->avatar_path);
    }
}
