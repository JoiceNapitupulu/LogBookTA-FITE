<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Tests\TestCase;

class KaprodiKoordinatorTest extends TestCase
{
    /**
     * Test 1: Route kaprodi tidak lagi tersedia (404)
     */
    public function test_route_kaprodi_sudah_dihapus(): void
    {
        $user = User::where('role', 'kaprodi')->first() ?? User::where('role', 'dosen')->first();
        $dosen = DosenProfile::first();

        // Panel kaprodi harus 404
        $this->actingAs($user)->get('/kaprodi')->assertStatus(404);

        // Endpoint toggle/tetapkan koordinator kaprodi harus 404
        $this->actingAs($user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post("/kaprodi/dosen/{$dosen->id}/tetapkan-koordinator", ['_token' => 'test-csrf-token'])
            ->assertStatus(404);

        $this->actingAs($user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->patch("/kaprodi/dosen/{$dosen->id}/toggle-koordinator", ['_token' => 'test-csrf-token'])
            ->assertStatus(404);
    }

    /**
     * Test 2: Panel Koordinator tetap dapat diakses oleh user Koordinator TA
     */
    public function test_koordinator_tetap_dapat_mengakses_panel_koordinator(): void
    {
        $dosenKoor = DosenProfile::where('is_koordinator_ta', true)->with('user')->first();
        $this->assertNotNull($dosenKoor);

        $response = $this->actingAs($dosenKoor->user)->get('/koordinator');
        $response->assertStatus(200);
    }

    /**
     * Test 3: Koordinator TA hanya ada 1 per prodi di level model operasional
     */
    public function test_koordinator_ta_hanya_ada_satu_tiap_prodi(): void
    {
        $dosenKoorAwal = DosenProfile::where('kode_dosen', 'CHP')->firstOrFail(); // S1 Sistem Informasi
        $dosenHumasakSi = DosenProfile::where('kode_dosen', 'HTS')->firstOrFail(); // S1 Sistem Informasi
        $dosenJunitaSi = DosenProfile::where('kode_dosen', 'JNA')->firstOrFail(); // S1 Sistem Informasi

        // 1. Pastikan Humasak adalah koordinator awal untuk skenario rotasi
        $dosenHumasakSi->tetapkanSebagaiKoordinator();
        $this->assertTrue($dosenHumasakSi->fresh()->is_koordinator_ta);

        // 2. Tetapkan Junita sebagai koordinator baru di prodi yang sama
        $dosenJunitaSi->tetapkanSebagaiKoordinator();

        // 3. Verifikasi Junita aktif, dan Humasak otomatis dinonaktifkan
        $this->assertTrue($dosenJunitaSi->fresh()->is_koordinator_ta);
        $this->assertFalse($dosenHumasakSi->fresh()->is_koordinator_ta);

        // 4. Hitung total koordinator aktif di S1 Sistem Informasi: HARUS TEPAT 1
        $count = DosenProfile::where('prodi', 'S1 Sistem Informasi')->where('is_koordinator_ta', true)->count();
        $this->assertEquals(1, $count, 'Jumlah koordinator TA aktif di S1 Sistem Informasi harus tepat 1 orang');

        // Kembalikan koordinator awal (Chandro Pardede)
        $dosenKoorAwal->tetapkanSebagaiKoordinator();
    }

    /**
     * Test 4: Panel Koordinator bersifat monitoring (tanpa plot manual) dan membedakan Belum Entry vs Menunggu Review Dospem
     */
    public function test_panel_koordinator_tanpa_tombol_plot_manual_dan_membedakan_belum_entry_vs_menunggu_review(): void
    {
        $dosenKoor = DosenProfile::where('is_koordinator_ta', true)->with('user')->first();
        $this->assertNotNull($dosenKoor);

        $mhsUser = User::factory()->create([
            'name' => 'Budi Belum Entry',
            'role' => 'mahasiswa',
        ]);
        MahasiswaProfile::create([
            'user_id' => $mhsUser->id,
            'nim' => '11S29999',
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);

        // Route plot pembimbing manual sudah dihapus (404).
        $this->actingAs($dosenKoor->user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post('/koordinator/assign-pembimbing', ['_token' => 'test-csrf-token'])
            ->assertStatus(404);

        $response = $this->actingAs($dosenKoor->user)->get('/koordinator');
        $response->assertStatus(200)
            ->assertSee('Belum Mengajukan Proposal Topik')
            ->assertSee('Budi Belum Entry')
            ->assertSee('Menunggu Keputusan Calon Dosen Pembimbing')
            ->assertSee('Willem Sinaga')
            ->assertSee('Nia Silalahi')
            ->assertDontSee('Atur Pembimbing')
            ->assertDontSee('Plot Pembimbing');
    }
}
