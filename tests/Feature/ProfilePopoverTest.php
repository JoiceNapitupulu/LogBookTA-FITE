<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePopoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_profile_popover_displays_key_identity_fields_without_upload_controls(): void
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
            ->assertSee('2023')
            ->assertDontSee('gh-avatar-file-input', false)
            ->assertDontSee('Hapus foto');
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
            ->assertDontSee('(CHP)')
            ->assertSee('S1 Sistem Informasi')
            ->assertDontSee('gh-avatar-file-input', false);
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
            ->assertSee('BAAK Fakultas (FITE)')
            ->assertDontSee('gh-avatar-file-input', false);

        $assistant = User::factory()->create([
            'name' => 'Grace Panjaitan',
            'email' => 'grace.ta@del.ac.id',
            'role' => 'teaching_assistant',
        ]);

        $this->actingAs($assistant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('grace.ta@del.ac.id')
            ->assertSee('Teaching Assistant (FITE)')
            ->assertDontSee('gh-avatar-file-input', false);
    }

    public function test_avatar_is_read_only_for_local_and_external_cis_urls(): void
    {
        Storage::fake('public');

        $localUser = User::factory()->create([
            'name' => 'Bintang Sihombing',
            'email' => 'bintang@students.del.ac.id',
            'role' => 'mahasiswa',
            'avatar_path' => 'avatars/cis-bintang.png',
        ]);
        MahasiswaProfile::create([
            'user_id' => $localUser->id,
            'nim' => '12S23099',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        Storage::disk('public')->put('avatars/cis-bintang.png', $pngBytes);

        $this->actingAs($localUser)
            ->get(route('profile.avatar', $localUser))
            ->assertOk();

        $cisUrl = 'https://cis.del.ac.id/photos/12S23099.jpg';
        $cisUser = User::factory()->create([
            'name' => 'Ruth Simanjuntak',
            'email' => 'ruth@students.del.ac.id',
            'role' => 'mahasiswa',
            'avatar_path' => $cisUrl,
        ]);
        MahasiswaProfile::create([
            'user_id' => $cisUser->id,
            'nim' => '12S23098',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        $this->assertSame($cisUrl, $cisUser->avatarUrl());

        $this->actingAs($cisUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($cisUrl, false)
            ->assertDontSee('gh-avatar-file-input', false)
            ->assertDontSee('Hapus foto');

        $this->actingAs($localUser)
            ->post('/profil/avatar')
            ->assertNotFound();

        $this->actingAs($localUser)
            ->delete('/profil/avatar')
            ->assertNotFound();
    }
}
