<?php

namespace Tests\Feature;

use App\Models\MahasiswaProfile;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AcademicStatusNotification;
use Tests\TestCase;

class LogbookMultiBabTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_submit_multiple_chapters_and_filter_by_one_chapter(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => '11S21001',
            'prodi' => 'S1 Informatika',
            'angkatan' => 2021,
            'is_ta' => true,
        ]);
        $tugasAkhir = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'Penelitian Tugas Akhir',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
        ]);
        $tugasAkhir->anggota()->attach($profile->id);

        $this->actingAs($user)
            ->post(route('logbook.store'), [
                'tanggal' => '2026-11-06',
                'bab_progresses' => ['BAB 1', 'BAB 2'],
                'deskripsi_kegiatan' => 'Multi bab activity',
            ])
            ->assertRedirect();

        $multiBabLogbook = $tugasAkhir->logbooks()->firstOrFail();
        $this->assertSame(['BAB 1', 'BAB 2'], $multiBabLogbook->bab_progresses);
        $this->assertSame('BAB 1', $multiBabLogbook->bab_progress);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('logbook.index', ['bab' => 'BAB 1']), false);

        $tugasAkhir->logbooks()->create([
            'tanggal' => '2026-11-05',
            'bab_progress' => 'BAB 3',
            'bab_progresses' => ['BAB 3'],
            'deskripsi_kegiatan' => 'Different chapter activity',
            'status_verifikasi' => 'pending',
        ]);

        $this->get(route('logbook.index', ['bab' => '2']))
            ->assertOk()
            ->assertSee('Multi bab activity')
            ->assertDontSee('Different chapter activity')
            ->assertSee('Semua Bab');
    }

    public function test_student_can_create_pending_logbook_from_completed_appointment(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => 'COPY'.$user->id,
            'prodi' => 'S1 Informatika',
            'angkatan' => 2021,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'mahasiswa_id' => $profile->id,
            'judul' => 'TA konversi bimbingan',
            'prodi' => 'S1 Informatika',
            'tahun_ajaran' => '2025/2026',
        ]);
        $ta->anggota()->attach($profile->id);
        $dosenUser = User::factory()->create(['role' => 'dosen']);
        $dosen = DosenProfile::create([
            'user_id' => $dosenUser->id,
            'nidn' => 'N'.$dosenUser->id,
            'kode_dosen' => 'D'.$dosenUser->id,
            'prodi' => 'S1 Informatika',
        ]);
        $appointment = JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $dosen->id,
            'inisiator' => 'mahasiswa',
            'tanggal_waktu' => '2026-12-01 10:00:00',
            'topik_pembahasan' => 'Evaluasi rancangan',
            'metode' => 'offline',
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($dosenUser)->patch(route('bimbingan.status', $appointment), [
            'status' => 'disetujui',
            'tanggal_waktu' => '2026-12-01 11:00:00',
        ])->assertSessionHas('success');
        Notification::assertSentTo($user, AcademicStatusNotification::class);

        $this->actingAs($dosenUser)->patch(route('bimbingan.status', $appointment), [
            'status' => 'selesai',
            'catatan_hasil' => 'Perbaiki evaluasi hasil dan tambahkan analisis pembanding.',
        ])->assertSessionHas('success');
        $appointment->refresh();

        $this->actingAs($user)
            ->post(route('logbook.from-appointment', $appointment))
            ->assertRedirect(route('logbook.index'));

        $this->assertDatabaseHas('logbooks', [
            'janji_bimbingan_id' => $appointment->id,
            'tugas_akhir_id' => $ta->id,
            'deskripsi_kegiatan' => $appointment->catatan_hasil,
            'status_verifikasi' => 'pending',
        ]);
        $this->assertSame('2026-12-01', $appointment->logbooks()->firstOrFail()->tanggal->toDateString());
        $this->assertSame(1, $appointment->logbooks()->count());
    }
}
