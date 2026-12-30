<?php

namespace Tests\Feature;

use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2BimbinganNotulaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: DosenProfile}
     */
    private function createDosen(string $kode): array
    {
        $user = User::factory()->create(['role' => 'dosen', 'name' => "Dosen {$kode}"]);
        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'NIDN-'.$kode.'-'.$user->id,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        return [$user, $profile];
    }

    /**
     * @return array{0: User, 1: MahasiswaProfile, 2: TugasAkhir}
     */
    private function createStudentWithTa(?DosenProfile $p1, ?DosenProfile $p2 = null, string $judul = 'TA Uji Fase 2'): array
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $profile = MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => '12S'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => 2023,
            'is_ta' => true,
        ]);
        $ta = TugasAkhir::create([
            'kode_ta' => TugasAkhir::generateKodeTa('2026/2027', 'S1 Sistem Informasi'),
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $p1?->id,
            'dosen_pembimbing_2_id' => $p2?->id,
            'judul' => $judul,
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => '2026/2027',
            'status' => 'sempro',
            'fase' => 'sempro',
        ]);
        $ta->anggota()->attach($profile->id);

        return [$user, $profile, $ta];
    }

    public function test_janji_bimbingan_hanya_menampilkan_dan_mengizinkan_pembimbing_resmi(): void
    {
        [, $p1] = $this->createDosen('P1X');
        [, $p2] = $this->createDosen('P2X');
        [, $lain] = $this->createDosen('OTH');
        [$mhs] = $this->createStudentWithTa($p1, $p2);

        $this->actingAs($mhs)
            ->get(route('bimbingan.index'))
            ->assertOk()
            ->assertSee('Dosen P1X')
            ->assertSee('Dosen P2X')
            ->assertDontSee('value="'.$lain->id.'"', false);

        // Pengajuan ke Pembimbing 1 tanpa lokasi_atau_link berhasil (opsional)
        $this->actingAs($mhs)
            ->post(route('bimbingan.store'), [
                'dosen_id' => $p1->id,
                'tanggal_waktu' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'topik_pembahasan' => 'Diskusi arsitektur awal',
                'metode' => 'offline',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('janji_bimbingan', [
            'dosen_id' => $p1->id,
            'lokasi_atau_link' => null,
            'status' => 'menunggu_persetujuan',
        ]);

        // Pengajuan ke dosen lain (bukan pembimbing) wajib ditolak 403
        $this->actingAs($mhs)
            ->post(route('bimbingan.store'), [
                'dosen_id' => $lain->id,
                'tanggal_waktu' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'topik_pembahasan' => 'Pengajuan tidak sah',
                'metode' => 'offline',
            ])
            ->assertForbidden();
    }

    public function test_update_lokasi_ruangan_setelah_booking_baak_dan_otorisasi(): void
    {
        [$u1, $p1] = $this->createDosen('LK1');
        [$uLain] = $this->createDosen('LK2');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);
        [$mhsLain] = $this->createStudentWithTa($p1, null, 'TA Lain');

        $janji = JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'inisiator' => 'mahasiswa',
            'tanggal_waktu' => now()->addDays(2),
            'topik_pembahasan' => 'Review proposal',
            'metode' => 'offline',
            'lokasi_atau_link' => null,
            'status' => 'disetujui',
        ]);

        // Mahasiswa lain & dosen lain ditolak
        $this->actingAs($mhsLain)->patch(route('bimbingan.lokasi.update', $janji), [
            'lokasi_atau_link' => 'GD 999',
        ])->assertForbidden();

        $this->actingAs($uLain)->patch(route('bimbingan.lokasi.update', $janji), [
            'lokasi_atau_link' => 'GD 999',
        ])->assertForbidden();

        // Mahasiswa pemilik TA dapat memperbarui ruangan
        $this->actingAs($mhs)->patch(route('bimbingan.lokasi.update', $janji), [
            'metode' => 'offline',
            'lokasi_atau_link' => 'Ruang GD 514 (Booking BAAK)',
        ])->assertSessionHas('success');
        $this->assertSame('Ruang GD 514 (Booking BAAK)', $janji->fresh()->lokasi_atau_link);

        // Dosen pembimbing juga dapat memperbarui tautan daring
        $this->actingAs($u1)->patch(route('bimbingan.lokasi.update', $janji), [
            'metode' => 'online',
            'lokasi_atau_link' => 'https://zoom.us/j/123456',
        ])->assertSessionHas('success');
        $this->assertSame('online', $janji->fresh()->metode);
        $this->assertSame('https://zoom.us/j/123456', $janji->fresh()->lokasi_atau_link);

        // Jika sudah selesai, lokasi tidak bisa diubah
        $janji->update(['status' => 'selesai', 'catatan_hasil' => 'Selesai dengan catatan evaluasi memadai.']);
        $this->actingAs($mhs)->patch(route('bimbingan.lokasi.update', $janji), [
            'lokasi_atau_link' => 'Ruang Baru',
        ])->assertSessionHas('error');
    }

    public function test_sla_reminder_command_menggunakan_status_menunggu_persetujuan(): void
    {
        Notification::fake();
        [$dosenUser, $p1] = $this->createDosen('SLA1');
        [, , $ta] = $this->createStudentWithTa($p1);

        $janji = JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'inisiator' => 'mahasiswa',
            'tanggal_waktu' => now()->addDay(),
            'topik_pembahasan' => 'Menunggu lebih dari 7 hari',
            'metode' => 'offline',
            'status' => 'menunggu_persetujuan',
        ]);
        JanjiBimbingan::whereKey($janji->id)->update(['created_at' => now()->subDays(10)]);

        $this->artisan('academic:send-sla-reminders')->assertSuccessful();

        Notification::assertSentTo(
            $dosenUser,
            AcademicStatusNotification::class,
            fn (AcademicStatusNotification $n) => str_contains($n->toDatabase($dosenUser)['title'], 'Janji bimbingan')
        );
    }

    public function test_notula_free_text_tanpa_wajib_bab_dan_terhitung_di_dashboard(): void
    {
        [, $p1] = $this->createDosen('NT1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);

        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => now()->toDateString(),
            'topik_progres' => 'Revisi latar belakang dan tujuan penelitian',
            'tahap_seminar' => 'sempro',
            'notula_bimbingan' => 'Dosen meminta penajaman rumusan masalah dan studi literatur terbaru.',
            'rencana_berikutnya' => 'Lengkapi 5 referensi jurnal IEEE.',
        ])->assertSessionHas('success');

        $log = Logbook::where('tugas_akhir_id', $ta->id)->firstOrFail();
        $this->assertNull($log->bab_progress);
        $this->assertSame('sempro', $log->tahap_seminar);
        $this->assertSame('Revisi latar belakang dan tujuan penelitian', $log->topik_progres);

        // Filter per tahap seminar
        $this->actingAs($mhs)->get(route('logbook.index', ['tahap' => 'sempro']))
            ->assertOk()
            ->assertSee('Revisi latar belakang dan tujuan penelitian');
        $this->actingAs($mhs)->get(route('logbook.index', ['tahap' => 'semhas']))
            ->assertOk()
            ->assertDontSee('Revisi latar belakang dan tujuan penelitian');

        // Tahap seminar wajib diisi & Tag Bab Tambahan dihapus, breadcrumb tidak double-escape
        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => now()->toDateString(),
            'topik_progres' => 'Tanpa tahap seminar',
            'notula_bimbingan' => 'Harus gagal validasi tahap seminar.',
        ])->assertSessionHasErrors('tahap_seminar');

        $this->actingAs($mhs)->get(route('logbook.index'))
            ->assertOk()
            ->assertSee('Bab (Opsional)')
            ->assertSee('Notula &amp; Logbook', false)
            ->assertDontSee('Notula &amp;amp; Logbook', false);

        // Terhitung di stepper Dashboard
        $dash = $this->actingAs($mhs)->get(route('dashboard'))->assertOk();
        $stages = $dash->viewData('formalStages');
        $this->assertSame(1, $stages['sempro']['logbook_total']);
    }

    public function test_loop_revisi_edit_unggah_ulang_kembali_pending_hingga_disetujui(): void
    {
        Storage::fake('public');
        [$dosenUser, $p1] = $this->createDosen('REV1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);
        [$mhsLain] = $this->createStudentWithTa($p1, null, 'TA Kelompok Lain');

        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => '2026-12-10',
            'topik_progres' => 'Draf Metodologi',
            'tahap_seminar' => 'sempro',
            'notula_bimbingan' => 'Isi awal belum lengkap.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('draf-v1.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $log = Logbook::where('tugas_akhir_id', $ta->id)->firstOrFail();

        // Dosen tandai perlu revisi
        $this->actingAs($dosenUser)->patch(route('logbook.review', $log), [
            'status_verifikasi' => 'revisi',
            'catatan_dosen' => 'Tambahkan diagram alur eksperimen.',
        ])->assertSessionHas('success');
        $this->assertSame('revisi', $log->fresh()->status_verifikasi);

        // Mahasiswa lain ditolak edit (403)
        $this->actingAs($mhsLain)->put(route('logbook.update', $log), [
            'tanggal' => '2026-12-11',
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'Percobaan IDOR',
            'notula_bimbingan' => 'Tidak sah',
        ])->assertForbidden();

        // Mahasiswa pemilik edit & unggah ulang revisi -> kembali ke pending
        $this->actingAs($mhs)->put(route('logbook.update', $log), [
            'tanggal' => '2026-12-11',
            'topik_progres' => 'Draf Metodologi v2',
            'tahap_seminar' => 'sempro',
            'notula_bimbingan' => 'Sudah ditambahkan diagram alur eksperimen sesuai arahan.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('draf-v2.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('logbook.index'))->assertSessionHas('success');

        $log->refresh();
        $this->assertSame('pending', $log->status_verifikasi);
        $this->assertSame('Draf Metodologi v2', $log->topik_progres);
        $this->assertNotNull($log->file_dokumen_mhs);

        // Dosen setujui -> entri terkunci, mahasiswa tidak dapat edit lagi
        $this->actingAs($dosenUser)->patch(route('logbook.review', $log), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Sudah lengkap dan disetujui.',
        ])->assertSessionHas('success');

        $this->actingAs($mhs)->put(route('logbook.update', $log), [
            'tanggal' => '2026-12-12',
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'Ubah setelah ACC',
            'notula_bimbingan' => 'Harusnya ditolak',
        ])->assertForbidden();
    }

    public function test_from_appointment_membuat_draf_notula_yang_dapat_diedit_mahasiswa(): void
    {
        [, $p1] = $this->createDosen('DRF1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);

        $janji = JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'inisiator' => 'mahasiswa',
            'tanggal_waktu' => '2026-12-15 10:00:00',
            'topik_pembahasan' => 'Evaluasi Rancangan Sistem',
            'metode' => 'offline',
            'status' => 'selesai',
            'catatan_hasil' => 'Lanjutkan ke implementasi prototipe halaman utama.',
        ]);

        $this->actingAs($mhs)
            ->post(route('logbook.from-appointment', $janji))
            ->assertRedirect(route('logbook.index'))
            ->assertSessionHas('edit_logbook_id');

        $draft = $janji->logbooks()->firstOrFail();
        $this->assertSame('Evaluasi Rancangan Sistem', $draft->topik_progres);
        $this->assertSame('Lanjutkan ke implementasi prototipe halaman utama.', $draft->notula_bimbingan);
        $this->assertTrue($draft->canBeEditedByStudent());

        // Mahasiswa dapat melengkapi draf tersebut sebelum diverifikasi
        $this->actingAs($mhs)->put(route('logbook.update', $draft), [
            'tanggal' => '2026-12-15',
            'topik_progres' => 'Evaluasi Rancangan Sistem (Lengkap)',
            'tahap_seminar' => 'ta_1',
            'notula_bimbingan' => 'Notula lengkap hasil bimbingan evaluasi rancangan sistem.',
        ])->assertRedirect(route('logbook.index'))->assertSessionHas('success');

        $this->assertSame('ta_1', $draft->fresh()->tahap_seminar);
    }

    public function test_export_notula_hanya_memuat_disetujui_dan_anti_idor(): void
    {
        [$dosenUser, $p1] = $this->createDosen('EXP1');
        [$dosenLain] = $this->createDosen('EXP2');
        [$mhs, $profile, $ta] = $this->createStudentWithTa($p1, null, 'Sistem Prediksi Akademik');
        [$mhsLain, , $taLain] = $this->createStudentWithTa($p1, null, 'TA Kelompok Berbeda');
        $taStaff = User::factory()->create(['role' => 'teaching_assistant']);

        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => '2026-12-01',
            'topik_progres' => 'Notula Sempro Approved',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi Sempro ACC',
            'notula_bimbingan' => 'Isi Sempro ACC',
            'status_verifikasi' => 'disetujui',
            'verified_by_dosen_id' => $p1->id,
        ]);
        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => '2026-12-02',
            'topik_progres' => 'Notula Sempro Pending',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Tidak boleh tampil',
            'notula_bimbingan' => 'Tidak boleh tampil',
            'status_verifikasi' => 'pending',
        ]);
        Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'tanggal' => '2026-12-03',
            'topik_progres' => 'Notula Semhas Approved',
            'tahap_seminar' => 'semhas',
            'deskripsi_kegiatan' => 'Isi Semhas ACC',
            'notula_bimbingan' => 'Isi Semhas ACC',
            'status_verifikasi' => 'disetujui',
            'verified_by_dosen_id' => $p1->id,
        ]);

        // Ekspor filter sempro: hanya memuat Notula Sempro Approved
        $this->actingAs($mhs)->get(route('logbook.export', ['tahap' => 'sempro']))
            ->assertOk()
            ->assertSee('Sistem Prediksi Akademik')
            ->assertSee($profile->nim)
            ->assertSee('Dosen EXP1')
            ->assertSee('Isi Sempro ACC')
            ->assertDontSee('Tidak boleh tampil')
            ->assertDontSee('Isi Semhas ACC');

        // Dosen pembimbing dapat mengekspor semua tahap
        $this->actingAs($dosenUser)->get(route('logbook.export', ['tugas_akhir_id' => $ta->id]))
            ->assertOk()
            ->assertSee('Isi Sempro ACC')
            ->assertSee('Isi Semhas ACC');

        // Anti-IDOR & RBAC
        $this->actingAs($mhs)->get(route('logbook.export', ['tugas_akhir_id' => $taLain->id]))->assertForbidden();
        $this->actingAs($dosenLain)->get(route('logbook.export', ['tugas_akhir_id' => $ta->id]))->assertForbidden();
        $this->actingAs($taStaff)->get(route('logbook.export'))->assertForbidden();
        $this->assertNotNull($mhsLain);
    }

    public function test_dosen_dapat_menyelesaikan_bimbingan_tanpa_catatan_dan_mahasiswa_tetap_bisa_buat_notula(): void
    {
        [$dosenUser, $p1] = $this->createDosen('OPT1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);

        $janji = JanjiBimbingan::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'inisiator' => 'mahasiswa',
            'tanggal_waktu' => '2026-12-20 09:00:00',
            'topik_pembahasan' => 'Konsultasi Opsional Catatan',
            'metode' => 'offline',
            'status' => 'disetujui',
        ]);

        $this->actingAs($dosenUser)->patch(route('bimbingan.status', $janji), [
            'status' => 'selesai',
            'catatan_hasil' => '',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('selesai', $janji->fresh()->status);
        $this->assertNull($janji->fresh()->catatan_hasil);

        $this->actingAs($mhs)
            ->post(route('logbook.from-appointment', $janji))
            ->assertRedirect(route('logbook.index'))
            ->assertSessionHas('edit_logbook_id');

        $draft = $janji->logbooks()->firstOrFail();
        $this->assertStringContainsString('Konsultasi Opsional Catatan', $draft->deskripsi_kegiatan);
        $this->assertSame($p1->id, $draft->dosen_id);
    }

    public function test_mahasiswa_memilih_dosen_pembimbing_pada_logbook_dan_tolak_dosen_luar(): void
    {
        [$d1User, $p1] = $this->createDosen('PB1');
        [, $p2] = $this->createDosen('PB2');
        [, $dosenLuar] = $this->createDosen('OUT1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1, $p2, 'TA Dua Pembimbing');

        // Dosen luar ditolak
        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => '2026-12-21',
            'tahap_seminar' => 'sempro',
            'dosen_id' => $dosenLuar->id,
            'topik_progres' => 'Coba Dosen Luar',
            'notula_bimbingan' => 'Seharusnya ditolak.',
        ])->assertSessionHasErrors('dosen_id');

        // Pilih Pembimbing 2 berhasil
        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => '2026-12-21',
            'tahap_seminar' => 'sempro',
            'dosen_id' => $p2->id,
            'topik_progres' => 'Diskusi dengan P2',
            'notula_bimbingan' => 'Masukan kajian literatur dari pembimbing 2.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $log = Logbook::where('tugas_akhir_id', $ta->id)->firstOrFail();
        $this->assertSame($p2->id, $log->dosen_id);

        // Nama pembimbing muncul di daftar logbook
        $this->actingAs($mhs)->get(route('logbook.index'))
            ->assertOk()
            ->assertSee('Dosen PB1')
            ->assertSee('Dosen PB2')
            ->assertSee('Pembimbing 2');

        // Ubah ke Pembimbing 1 lewat edit
        $this->actingAs($mhs)->put(route('logbook.update', $log), [
            'tanggal' => '2026-12-22',
            'tahap_seminar' => 'ta_1',
            'dosen_id' => $p1->id,
            'topik_progres' => 'Diskusi dengan P1',
            'notula_bimbingan' => 'Update bimbingan bersama pembimbing 1.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $log->refresh();
        $this->assertSame($p1->id, $log->dosen_id);

        // Setujui lalu cek nama pembimbing tampil di halaman ekspor PDF
        $this->actingAs($d1User)->patch(route('logbook.review', $log), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Disetujui.',
        ])->assertSessionHas('success');

        $this->actingAs($mhs)->get(route('logbook.export', ['tahap' => 'ta_1']))
            ->assertOk()
            ->assertSee('Pembimbing: Dosen PB1');
    }

    public function test_upload_notula_hanya_menerima_pdf_atau_word_dan_label_tanpa_zip(): void
    {
        Storage::fake('public');
        [, $p1] = $this->createDosen('DOC1');
        [$mhs, , $ta] = $this->createStudentWithTa($p1);

        $this->actingAs($mhs)->get(route('logbook.index'))
            ->assertOk()
            ->assertSee('Unggah Ulang Dokumen (Opsional — PDF / Word)')
            ->assertDontSee('Unggah Ulang Dokumen Revisi')
            ->assertDontSee('ZIP');

        // Tolak file ZIP saat membuat notula baru
        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => '2026-12-23',
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'Uji Validasi File ZIP',
            'notula_bimbingan' => 'Mencoba unggah arsip zip.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('lampiran.zip', 50, 'application/zip'),
        ])->assertSessionHasErrors('file_dokumen_mhs');

        $log = Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'tanggal' => '2026-12-23',
            'topik_progres' => 'Notula Untuk Update',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi awal.',
            'notula_bimbingan' => 'Isi awal.',
            'status_verifikasi' => 'revisi',
        ]);

        // Tolak file ZIP saat unggah ulang revisi
        $this->actingAs($mhs)->put(route('logbook.update', $log), [
            'tanggal' => '2026-12-24',
            'tahap_seminar' => 'sempro',
            'topik_progres' => 'Notula Untuk Update',
            'notula_bimbingan' => 'Isi perbaikan.',
            'file_dokumen_mhs' => UploadedFile::fake()->create('revisi.zip', 50, 'application/zip'),
        ])->assertSessionHasErrors('file_dokumen_mhs');
    }

    public function test_catatan_evaluasi_dosen_wajib_dan_lampiran_revisi_opsional(): void
    {
        [$dosenUser, $p1] = $this->createDosen('EVL1');
        [, , $ta] = $this->createStudentWithTa($p1);

        $log = Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'tanggal' => '2026-12-25',
            'topik_progres' => 'Evaluasi Wajib Catatan',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi bimbingan.',
            'notula_bimbingan' => 'Isi bimbingan.',
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($dosenUser)->get(route('logbook.index'))
            ->assertOk()
            ->assertSee('Catatan Evaluasi Dosen')
            ->assertDontSee('Catatan Evaluasi Dosen (Opsional)')
            ->assertDontSee('Catatan Evaluasi / Arahan Revisi Dosen')
            ->assertSee('Unggah Lampiran Revisi (Opsional — PDF / Word)');

        $this->actingAs($dosenUser)->patch(route('logbook.review', $log), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => '',
        ])->assertSessionHasErrors('catatan_dosen');
        $this->assertSame('pending', $log->fresh()->status_verifikasi);

        $this->actingAs($dosenUser)->patch(route('logbook.review', $log), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Sudah sesuai dan dapat dilanjutkan.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('disetujui', $log->fresh()->status_verifikasi);
    }

    public function test_aksi_evaluasi_dan_cetak_baris_konsisten_dengan_status_notula(): void
    {
        [$dosenUser, $p1] = $this->createDosen('ACT1');
        [, , $ta] = $this->createStudentWithTa($p1);

        $pendingLog = Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'tanggal' => '2026-12-26',
            'topik_progres' => 'Notula Menunggu Evaluasi',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi menunggu.',
            'notula_bimbingan' => 'Isi menunggu.',
            'status_verifikasi' => 'pending',
        ]);

        $revisiLog = Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'tanggal' => '2026-12-27',
            'topik_progres' => 'Notula Perlu Revisi',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi revisi.',
            'notula_bimbingan' => 'Isi revisi.',
            'status_verifikasi' => 'revisi',
            'verified_by_dosen_id' => $p1->id,
        ]);

        $approvedLog = Logbook::create([
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $p1->id,
            'tanggal' => '2026-12-28',
            'topik_progres' => 'Notula Disetujui',
            'tahap_seminar' => 'sempro',
            'deskripsi_kegiatan' => 'Isi disetujui.',
            'notula_bimbingan' => 'Isi disetujui.',
            'status_verifikasi' => 'disetujui',
            'verified_by_dosen_id' => $p1->id,
        ]);

        $response = $this->actingAs($dosenUser)->get(route('logbook.index'))
            ->assertOk()
            ->assertDontSee('Ekspor Notula Kelompok');

        // Hanya 1 baris (status pending) yang memiliki tombol evaluasi (openReview)
        $this->assertSame(1, substr_count($response->getContent(), '@click="openReview('));

        // Guard backend menolak evaluasi ulang pada status disetujui atau revisi
        $this->actingAs($dosenUser)->patch(route('logbook.review', $approvedLog), [
            'status_verifikasi' => 'revisi',
            'catatan_dosen' => 'Coba ubah yang sudah disetujui.',
        ])->assertSessionHas('error');
        $this->assertSame('disetujui', $approvedLog->fresh()->status_verifikasi);

        $this->actingAs($dosenUser)->patch(route('logbook.review', $revisiLog), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'Coba setujui sebelum mahasiswa kirim ulang.',
        ])->assertSessionHas('error');
        $this->assertSame('revisi', $revisiLog->fresh()->status_verifikasi);

        // Status pending tetap bisa dievaluasi
        $this->actingAs($dosenUser)->patch(route('logbook.review', $pendingLog), [
            'status_verifikasi' => 'disetujui',
            'catatan_dosen' => 'OK.',
        ])->assertSessionHas('success');
        $this->assertSame('disetujui', $pendingLog->fresh()->status_verifikasi);
    }
}
