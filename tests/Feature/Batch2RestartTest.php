<?php

namespace Tests\Feature;

use App\Models\AnggotaTugasAkhir;
use App\Models\MahasiswaProfile;
use App\Models\DosenProfile;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch2RestartTest extends TestCase
{
    use RefreshDatabase;

    public function test_koordinator_menandai_ta_gagal_tanpa_menghapus_riwayat(): void
    {
        [, $ta, $profile] = $this->createStudentWithTa(['fase' => 'sempro']);
        $koordinator = $this->createCoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch2.store', $ta), ['catatan' => 'Tidak lulus sempro'])
            ->assertSessionHas('success');

        $ta->refresh();
        $this->assertSame('gagal_batch_1', $ta->fase);
        $this->assertSame('Tidak lulus sempro', $ta->batch_restart_catatan);
        $this->assertNotNull($ta->batch_restart_at);

        // Riwayat Batch 1 tetap utuh: judul dan keanggotaan tidak dihapus.
        $this->assertSame('Pengujian Batch 2', $ta->judul);
        $this->assertDatabaseHas('anggota_tugas_akhir', [
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $profile->id,
        ]);
    }

    public function test_catatan_wajib_diisi(): void
    {
        [, $ta] = $this->createStudentWithTa(['fase' => 'sempro']);
        $koordinator = $this->createCoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch2.store', $ta), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->assertSame('sempro', $ta->fresh()->fase);
    }

    public function test_koordinator_dapat_memisahkan_anggota_yang_lanjut_ke_batch_2(): void
    {
        [$student, $ta, $profile] = $this->createStudentWithTa(['fase' => 'sempro']);
        $other = User::factory()->create(['role' => 'mahasiswa']);
        $otherProfile = MahasiswaProfile::create([
            'user_id' => $other->id, 'nim' => 'TEST'.$other->id, 'prodi' => 'S1 Informatika', 'angkatan' => 2022, 'is_ta' => true,
        ]);
        $member = AnggotaTugasAkhir::create(['tugas_akhir_id' => $ta->id, 'mahasiswa_id' => $otherProfile->id]);

        $this->actingAs($this->createCoordinator())->post(route('koordinator.batch2.store', $ta), [
            'catatan' => 'Kelompok dipisah',
            'anggota_lanjut' => [$ta->anggotaKelompok()->where('mahasiswa_id', $profile->id)->first()->id],
        ])->assertSessionHas('success');

        $this->assertSame('lanjut_batch_2', $ta->anggotaKelompok()->where('mahasiswa_id', $profile->id)->first()->status_keanggotaan);
        $this->assertSame('gugur', $member->fresh()->status_keanggotaan);
        $this->assertDatabaseHas('anggota_tugas_akhir', ['id' => $member->id, 'tugas_akhir_id' => $ta->id]);
    }

    public function test_bukan_koordinator_tidak_dapat_menolak_formal(): void
    {
        [$student, $ta] = $this->createStudentWithTa(['fase' => 'sempro']);

        $response = $this->actingAs($student)
            ->post(route('koordinator.batch2.store', $ta), ['catatan' => 'Percobaan']);

        // Middleware bisa menjawab 403 atau redirect; yang penting data tidak berubah.
        $this->assertContains($response->getStatusCode(), [302, 403]);
        $this->assertSame('sempro', $ta->fresh()->fase);
        $this->assertNull($ta->fresh()->batch_restart_at);
    }

    public function test_attempt_2_tidak_dapat_ditolak_lagi(): void
    {
        [, $ta] = $this->createStudentWithTa(['fase' => 'sempro', 'attempt' => 2]);
        $koordinator = $this->createCoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch2.store', $ta), ['catatan' => 'Gagal lagi'])
            ->assertSessionHas('error');

        $this->assertSame('sempro', $ta->fresh()->fase);
    }

    public function test_ta_yang_sudah_selesai_tidak_dapat_ditolak_formal(): void
    {
        [, $ta] = $this->createStudentWithTa(['fase' => 'selesai']);
        $koordinator = $this->createCoordinator();

        $this->actingAs($koordinator)
            ->post(route('koordinator.batch2.store', $ta), ['catatan' => 'Salah klik'])
            ->assertSessionHas('error');

        $this->assertSame('selesai', $ta->fresh()->fase);
    }

    public function test_user_tugas_akhir_mengabaikan_ta_gagal(): void
    {
        [$student, $ta] = $this->createStudentWithTa(['fase' => 'gagal_batch_1']);
        $student = $student->fresh();

        $this->assertNull($student->tugasAkhir());
        $this->assertSame($ta->id, $student->tugasAkhirGagal()?->id);
    }

    public function test_mahasiswa_dapat_memiliki_dua_ta_beda_attempt_dan_tugas_akhir_memilih_yang_terbaru(): void
    {
        [$student, $ta1, $profile] = $this->createStudentWithTa(['fase' => 'gagal_batch_1']);

        // Ini hanya bisa berhasil kalau unique mahasiswa_id sudah dilonggarkan oleh migration F8.
        $ta2 = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Judul Attempt 2',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'proposal',
            'attempt' => 2,
            'fase' => 'pre_ta',
        ]);
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta2->id,
            'mahasiswa_id' => $profile->id,
        ]);

        $student = $student->fresh();

        $this->assertSame($ta2->id, $student->tugasAkhir()?->id);
        $this->assertSame($ta1->id, $student->tugasAkhirGagal()?->id);

        // Baris attempt 1 tidak tertimpa.
        $this->assertSame('Pengujian Batch 2', $ta1->fresh()->judul);
        $this->assertSame('gagal_batch_1', $ta1->fresh()->fase);
    }

    public function test_scope_eligible_anggota_ta_menyertakan_mahasiswa_yang_ta_nya_gagal(): void
    {
        [, , $profileAktif] = $this->createStudentWithTa(['fase' => 'sempro']);
        [, , $profileGagal] = $this->createStudentWithTa(['fase' => 'gagal_batch_1']);

        $eligibleIds = MahasiswaProfile::eligibleAnggotaTa()->pluck('id');

        $this->assertFalse($eligibleIds->contains($profileAktif->id));
        $this->assertTrue($eligibleIds->contains($profileGagal->id));
    }

    public function test_halaman_batch_2_menampilkan_kandidat_dan_riwayat(): void
    {
        $this->withoutVite();
        $this->createStudentWithTa(['fase' => 'sempro', 'judul' => 'Kandidat Tolak Formal']);
        $this->createStudentWithTa([
            'fase' => 'gagal_batch_1',
            'judul' => 'Sudah Gagal Batch Satu',
            'batch_restart_at' => now(),
            'batch_restart_catatan' => 'Catatan audit contoh',
        ]);
        $koordinator = $this->createCoordinator();

        $this->actingAs($koordinator)->get(route('koordinator.batch2.index'))
            ->assertOk()
            ->assertSee('Kandidat Tolak Formal')
            ->assertSee('Sudah Gagal Batch Satu')
            ->assertSee('Catatan audit contoh');
    }

    /**
     * @return array{0: User, 1: TugasAkhir, 2: MahasiswaProfile}
     */
    private function createStudentWithTa(array $taAttributes = []): array
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $student->id,
            'nim' => 'TEST'.$student->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2022,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create(array_merge([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Pengujian Batch 2',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
            'status' => 'seminar_ta',
            'attempt' => 1,
            'fase' => 'pre_ta',
        ], $taAttributes));
        AnggotaTugasAkhir::create([
            'tugas_akhir_id' => $ta->id,
            'mahasiswa_id' => $profile->id,
        ]);

        return [$student, $ta, $profile];
    }

    private function createCoordinator(): User
    {
        $user = User::factory()->create(['role' => 'dosen']);

        DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'N'.$user->id,
            'kode_dosen' => 'D'.$user->id,
            'prodi' => 'S1 Informatika',
            'is_koordinator_ta' => true,
        ]);

        return $user;
    }
}
