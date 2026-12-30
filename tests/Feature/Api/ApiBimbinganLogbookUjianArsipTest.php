<?php

namespace Tests\Feature\Api;

use App\Models\AnggotaTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBimbinganLogbookUjianArsipTest extends TestCase
{
    use RefreshDatabase;

    private function seedActiveTa(): array
    {
        $koorUser = User::create(['name' => 'Koor SI', 'email' => 'koor@del.ac.id', 'password' => Hash::make('password'), 'role' => 'dosen']);
        $koorProf = DosenProfile::create(['user_id' => $koorUser->id, 'nidn' => '01010101', 'kode_dosen' => 'KRS', 'prodi' => 'S1 Sistem Informasi', 'is_koordinator_ta' => true, 'sisa_kuota_bimbingan' => 5]);

        $penguji1User = User::create(['name' => 'Penguji 1', 'email' => 'pg1@del.ac.id', 'password' => Hash::make('password'), 'role' => 'dosen']);
        $penguji1Prof = DosenProfile::create(['user_id' => $penguji1User->id, 'nidn' => '01010102', 'kode_dosen' => 'PG1', 'prodi' => 'S1 Sistem Informasi', 'sisa_kuota_bimbingan' => 5]);

        $penguji2User = User::create(['name' => 'Penguji 2', 'email' => 'pg2@del.ac.id', 'password' => Hash::make('password'), 'role' => 'dosen']);
        $penguji2Prof = DosenProfile::create(['user_id' => $penguji2User->id, 'nidn' => '01010103', 'kode_dosen' => 'PG2', 'prodi' => 'S1 Sistem Informasi', 'sisa_kuota_bimbingan' => 5]);

        $taUser = User::create(['name' => 'TA Staff', 'email' => 'ta@del.ac.id', 'password' => Hash::make('password'), 'role' => 'teaching_assistant']);
        $baakUser = User::create(['name' => 'BAAK Staff', 'email' => 'baak@del.ac.id', 'password' => Hash::make('password'), 'role' => 'baak']);

        $mhsUser = User::create(['name' => 'Mhs Aktif', 'email' => 'mhs@students.del.ac.id', 'password' => Hash::make('password'), 'role' => 'mahasiswa']);
        $mhsProf = MahasiswaProfile::create(['user_id' => $mhsUser->id, 'nim' => '12S22050', 'prodi' => 'S1 Sistem Informasi', 'angkatan' => 2022, 'is_ta' => true]);

        $tk3User = User::create(['name' => 'Mhs Tk3', 'email' => 'tk3@students.del.ac.id', 'password' => Hash::make('password'), 'role' => 'mahasiswa']);
        MahasiswaProfile::create(['user_id' => $tk3User->id, 'nim' => '12S24050', 'prodi' => 'S1 Sistem Informasi', 'angkatan' => 2024, 'is_ta' => false]);

        $batch = BatchTa::create([
            'nama' => 'TA SI 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'prodi' => 'S1 Sistem Informasi',
            'enroll_key' => 'TASI26',
            'created_by' => $koorUser->id,
            'min_notula_sempro' => 1,
        ]);

        $ta = TugasAkhir::create([
            'kode_ta' => 'TA-2026-SI-01',
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $mhsProf->id,
            'dosen_pembimbing_1_id' => $koorProf->id,
            'judul' => 'Sistem Uji API',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'fase' => 'sempro',
            'attempt' => 1,
        ]);
        AnggotaTugasAkhir::create(['tugas_akhir_id' => $ta->id, 'mahasiswa_id' => $mhsProf->id]);

        return compact('koorUser', 'koorProf', 'penguji1User', 'penguji1Prof', 'penguji2User', 'penguji2Prof', 'taUser', 'baakUser', 'mhsUser', 'mhsProf', 'tk3User', 'batch', 'ta');
    }

    public function test_appointments_and_logbook_lifecycle_with_strict_guards(): void
    {
        Storage::fake('public');
        $ctx = $this->seedActiveTa();

        // TA / BAAK ditolak di Janji Bimbingan & Logbook
        Sanctum::actingAs($ctx['taUser']);
        $this->getJson('/api/v1/appointments')->assertStatus(403);
        $this->getJson('/api/v1/logbooks')->assertStatus(403);

        // Mahasiswa mengajukan janji bimbingan
        Sanctum::actingAs($ctx['mhsUser']);
        $aptId = $this->postJson('/api/v1/appointments', [
            'dosen_id' => $ctx['koorProf']->id,
            'tanggal_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'topik_pembahasan' => 'Review BAB 1',
            'metode' => 'offline',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($ctx['koorUser']);
        $this->patchJson("/api/v1/appointments/{$aptId}/status", [
            'status' => 'disetujui',
        ])->assertOk()->assertJsonPath('data.status', 'disetujui');

        // Logbook menolak file ZIP (hanya PDF/Word)
        Sanctum::actingAs($ctx['mhsUser']);
        $this->post('/api/v1/logbooks', [
            'dosen_id' => $ctx['koorProf']->id,
            'tanggal' => now()->toDateString(),
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'BAB 1',
            'notula_bimbingan' => 'Catatan bimbingan pertama.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('arsip.zip', 50, 'application/zip'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $logbookId = $this->post('/api/v1/logbooks', [
            'dosen_id' => $ctx['koorProf']->id,
            'tanggal' => now()->toDateString(),
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'BAB 1',
            'notula_bimbingan' => 'Catatan bimbingan pertama.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('draf.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        // Evaluasi dosen wajib catatan_dosen
        Sanctum::actingAs($ctx['koorUser']);
        $this->patchJson("/api/v1/logbooks/{$logbookId}/review", [
            'status_verifikasi' => 'revisi',
        ])->assertStatus(422);

        // Dosen meminta revisi -> evaluasi ulang terkunci 409
        $this->patchJson("/api/v1/logbooks/{$logbookId}/review", [
            'status_verifikasi' => 'revisi',
            'catatan_dosen' => 'Tambahkan latar belakang.',
        ])->assertOk()->assertJsonPath('data.status_verifikasi', 'revisi');

        $this->patchJson("/api/v1/logbooks/{$logbookId}/review", [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Coba timpa.',
        ])->assertStatus(409);

        // Mahasiswa kirim ulang -> kembali pending -> Dosen setujui
        Sanctum::actingAs($ctx['mhsUser']);
        $this->putJson("/api/v1/logbooks/{$logbookId}", [
            'dosen_id' => $ctx['koorProf']->id,
            'tanggal' => now()->toDateString(),
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'BAB 1 Revisi',
            'notula_bimbingan' => 'Sudah ditambahkan latar belakang.',
        ])->assertOk()->assertJsonPath('data.status_verifikasi', 'pending');

        Sanctum::actingAs($ctx['koorUser']);
        $this->patchJson("/api/v1/logbooks/{$logbookId}/review", [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Sudah baik, lanjutkan.',
        ])->assertOk()->assertJsonPath('data.status_verifikasi', 'disetujui');
    }

    public function test_exam_flow_change_request_library_clear_and_archive_download(): void
    {
        Storage::fake('public');
        $ctx = $this->seedActiveTa();

        // Ganti judul via API
        Sanctum::actingAs($ctx['mhsUser']);
        $crId = $this->postJson('/api/v1/change-requests', [
            'tugas_akhir_id' => $ctx['ta']->id,
            'judul_baru' => 'Sistem Uji API v2',
            'alasan' => 'Penyesuaian ruang lingkup.',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($ctx['koorUser']);
        $this->patchJson("/api/v1/change-requests/{$crId}/decide", [
            'keputusan' => 'setuju',
        ])->assertOk()->assertJsonPath('data.status', 'disetujui');
        $this->assertSame('Sistem Uji API v2', $ctx['ta']->fresh()->judul);

        // 1 logbook disetujui untuk memenuhi min_notula_sempro = 1
        Logbook::create([
            'tugas_akhir_id' => $ctx['ta']->id,
            'dosen_id' => $ctx['koorProf']->id,
            'tanggal' => now()->toDateString(),
            'topik_progres' => 'BAB 1',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'OK',
            'notula_bimbingan' => 'OK',
            'status_verifikasi' => 'disetujui',
            'verified_by_dosen_id' => $ctx['koorProf']->id,
        ]);

        // Daftar Sempro -> Verifikasi Pembimbing -> Assign Penguji -> Jadwal BAAK
        Sanctum::actingAs($ctx['mhsUser']);
        $ujianId = $this->post('/api/v1/exams', [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => UploadedFile::fake()->create('naskah.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($ctx['koorUser']);
        $this->patchJson("/api/v1/exams/{$ujianId}/verify", [
            'status_persetujuan_pembimbing' => 'diizinkan',
        ])->assertOk()->assertJsonPath('data.status_persetujuan_pembimbing', 'diizinkan');

        $this->patchJson("/api/v1/exams/{$ujianId}/assign-examiners", [
            'dosen_penguji_1_id' => $ctx['penguji1Prof']->id,
            'dosen_penguji_2_id' => $ctx['penguji2Prof']->id,
        ])->assertOk()->assertJsonPath('data.penguji_1.dosen_id', $ctx['penguji1Prof']->id);

        Sanctum::actingAs($ctx['baakUser']);
        $this->patchJson("/api/v1/exams/{$ujianId}/schedule", [
            'tanggal_ujian' => '2027-01-25',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'ruangan' => 'GD 721',
            'link_zoom' => 'https://zoom.us/j/987654321',
        ])->assertOk()->assertJsonPath('data.status_ujian', 'terjadwal');

        // Simulasikan TA lulus final sidang akhir -> Clear Perpustakaan -> Arsip -> Download oleh mhs tk 3
        UjianTa::create([
            'tugas_akhir_id' => $ctx['ta']->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'uploads/persyaratan/sidang-final.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'lulus',
            'status_revisi' => 'tidak_ada',
            'is_hasil_terkunci' => true,
            'dosen_penguji_1_id' => $ctx['penguji1Prof']->id,
            'dosen_penguji_2_id' => $ctx['penguji2Prof']->id,
            'tanggal_ujian' => '2027-02-01',
        ]);
        $ctx['ta']->update(['status' => 'selesai', 'fase' => 'selesai']);

        Sanctum::actingAs($ctx['taUser']);
        $this->patchJson("/api/v1/tugas-akhir/{$ctx['ta']->id}/library-clear", [
            'catatan_perpustakaan' => 'Bebas tanggungan OK.',
        ])->assertOk()->assertJsonPath('data.is_perpustakaan_clear', true);

        $arsipId = $this->post('/api/v1/archives', [
            'tugas_akhir_id' => $ctx['ta']->id,
            'judul' => 'Sistem Uji API v2',
            'penulis' => 'Mhs Aktif',
            'nim' => '12S22050',
            'prodi' => 'S1 Sistem Informasi',
            'tahun_lulus' => 2027,
            'nama_dospem_1' => 'Koor SI',
            'abstrak' => 'Abstrak pengujian arsip REST API.',
            'file_dokumen' => UploadedFile::fake()->create('laporan-final.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        // Mahasiswa tingkat 3 (non-TA) tetap dapat melihat dan mengunduh arsip
        Sanctum::actingAs($ctx['tk3User']);
        $this->getJson('/api/v1/archives')->assertOk()->assertJsonCount(1, 'data');
        $this->get("/api/v1/archives/{$arsipId}/download")->assertOk();
    }
}
