<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardOfficialStepsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! User::where('email', 'mhs.ta@students.del.ac.id')->exists()) {
            $this->seed();
        }
    }

    /**
     * Test 1: Dashboard Mahasiswa TA menampilkan horizontal circle stepper 4 tahap formal
     */
    public function test_dashboard_mahasiswa_ta_displays_4_stage_circle_stepper(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200)
            ->assertSee('Progres Tahap Tugas Akhir')
            ->assertSee('ta-stepper', false)
            ->assertSee('Seminar Proposal')
            ->assertSee('Seminar TA 1')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang Akhir')
            ->assertDontSee('10 Tahap Resmi');

        $formalStages = $response->viewData('formalStages');
        $this->assertIsArray($formalStages);
        $this->assertSame(['sempro', 'ta-1', 'semhas', 'sidang-akhir'], array_keys($formalStages));
    }

    /**
     * Test 2: Pemetaan cakupan bab per tahap sesuai Buku Pedoman S1 SI (Tabel 6, 11, 12)
     */
    public function test_formal_stages_map_chapters_according_to_guideline(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $formalStages = $response->viewData('formalStages');

        $this->assertSame(['BAB 1', 'BAB 2', 'BAB 3'], $formalStages['sempro']['related_babs']);
        $this->assertSame('Bab 1 - Bab 3', $formalStages['sempro']['bab_range_label']);
        $this->assertSame(['BAB 1', 'BAB 2', 'BAB 3', 'BAB 4'], $formalStages['ta-1']['related_babs']);
        $this->assertSame('Bab 1 - Bab 4', $formalStages['ta-1']['bab_range_label']);
        $this->assertSame(['BAB 5', 'BAB 6'], $formalStages['semhas']['related_babs']);
        $this->assertSame('Bab 5 - Bab 6', $formalStages['semhas']['bab_range_label']);
        $this->assertSame(['BAB 7'], $formalStages['sidang-akhir']['related_babs']);
        $this->assertSame('Bab 7', $formalStages['sidang-akhir']['bab_range_label']);
    }

    /**
     * Test 3: Step pada Progres TA mengarah ke detail tahap Pre-TA & modul terkait
     */
    public function test_clicking_stepper_stages_links_to_pre_ta_stage_pages(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $response->assertSee(route('pre-ta.show', 'sempro'))
            ->assertSee(route('pre-ta.show', 'ta-1'))
            ->assertSee(route('pre-ta.show', 'semhas'))
            ->assertSee(route('pre-ta.show', 'sidang-akhir'))
            ->assertSee(route('ujian.index'));
    }

    /**
     * Test 4: Beberapa sesi logbook multi-bab terhitung pada tahap terkait
     */
    public function test_multiple_multi_bab_logbook_sessions_are_counted_per_stage(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $ta = $user->tugasAkhir();
        $this->assertNotNull($ta);

        $beforeResponse = $this->actingAs($user)->get('/dashboard')->assertOk();
        $beforeStages = $beforeResponse->viewData('formalStages');
        $beforeSemproTotal = $beforeStages['sempro']['logbook_total'];
        $beforeSemproApproved = $beforeStages['sempro']['logbook_approved'];
        $beforeTa1Total = $beforeStages['ta-1']['logbook_total'];
        $beforeTa1Approved = $beforeStages['ta-1']['logbook_approved'];

        // Sesi 1: disetujui (BAB 1 & BAB 2)
        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => now()->toDateString(),
            'bab_progress' => 'BAB 1',
            'bab_progresses' => ['BAB 1', 'BAB 2'],
            'deskripsi_kegiatan' => 'Bimbingan sesi 1 pendahuluan dan landasan teori.',
            'status_verifikasi' => 'disetujui',
        ]);

        // Sesi 2: menunggu evaluasi (BAB 2, BAB 3, BAB 4)
        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => now()->toDateString(),
            'bab_progress' => 'BAB 2',
            'bab_progresses' => ['BAB 2', 'BAB 3', 'BAB 4'],
            'deskripsi_kegiatan' => 'Bimbingan sesi 2 analisis dan rancangan penelitian.',
            'status_verifikasi' => 'pending',
        ]);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $formalStages = $response->viewData('formalStages');

        $this->assertSame($beforeSemproTotal + 2, $formalStages['sempro']['logbook_total']);
        $this->assertSame($beforeSemproApproved + 1, $formalStages['sempro']['logbook_approved']);
        $this->assertSame($beforeTa1Total + 2, $formalStages['ta-1']['logbook_total']);
        $this->assertSame($beforeTa1Approved + 1, $formalStages['ta-1']['logbook_approved']);
    }

    /**
     * Test 5: Status selesai pada stepper mensyaratkan izin seluruh pembimbing + lulus
     */
    public function test_exam_step_requires_supervisor_approval_and_pass_status(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $ta = $user->tugasAkhir();

        $ujian = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => 'seminar_ta_1',
            'file_persyaratan' => 'ujian/ta1.pdf',
            'status_dokumen' => 'menunggu_verifikasi',
            'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
            'persetujuan_pembimbing_1' => 'diizinkan',
            'persetujuan_pembimbing_2' => 'menunggu_verifikasi',
            'batch_pengajuan' => 1,
            'status_ujian' => 'lulus',
        ]);

        $waitingResponse = $this->actingAs($user)->get('/dashboard')->assertOk();
        $waitingStage = $waitingResponse->viewData('formalStages')['ta-1'];
        $this->assertSame('proses', $waitingStage['status']);
        $this->assertSame('active', $waitingStage['stepper_state']);

        $ujian->update([
            'status_persetujuan_pembimbing' => 'diizinkan',
            'persetujuan_pembimbing_2' => 'diizinkan',
        ]);

        $verifiedResponse = $this->actingAs($user)->get('/dashboard')->assertOk();
        $verifiedStage = $verifiedResponse->viewData('formalStages')['ta-1'];
        $this->assertSame('selesai', $verifiedStage['status']);
        $this->assertSame('completed', $verifiedStage['stepper_state']);
    }

    /**
     * Test 6: Data seed Samuel Siahaan berurutan (Sempro selesai, TA 1 aktif, Semhas & Sidang Akhir abu-abu tanpa logbook)
     */
    public function test_seeded_samuel_stage_stepper_is_sequential_and_upcoming_after_active_stage(): void
    {
        $user = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $stages = $response->viewData('formalStages');

        $this->assertSame('selesai', $stages['sempro']['status']);
        $this->assertSame('completed', $stages['sempro']['stepper_state']);

        $this->assertSame('proses', $stages['ta-1']['status']);
        $this->assertSame('active', $stages['ta-1']['stepper_state']);

        $this->assertSame('belum', $stages['semhas']['status']);
        $this->assertSame('upcoming', $stages['semhas']['stepper_state']);
        $this->assertSame(0, $stages['semhas']['logbook_total']);

        $this->assertSame('belum', $stages['sidang-akhir']['status']);
        $this->assertSame('upcoming', $stages['sidang-akhir']['stepper_state']);
        $this->assertSame(0, $stages['sidang-akhir']['logbook_total']);
    }
}
