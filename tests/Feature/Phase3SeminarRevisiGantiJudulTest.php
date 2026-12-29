<?php

namespace Tests\Feature;

use App\Models\BatchDosenQuota;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3SeminarRevisiGantiJudulTest extends TestCase
{
    use RefreshDatabase;

    private function createDosen(string $kode, bool $isKoordinator = false): array
    {
        $user = User::factory()->create(['role' => 'dosen', 'name' => "Dosen {$kode}"]);
        $profile = DosenProfile::create([
            'user_id' => $user->id,
            'nidn' => 'NIDN-'.$kode.'-'.$user->id,
            'kode_dosen' => $kode,
            'prodi' => 'S1 Sistem Informasi',
            'is_koordinator_ta' => $isKoordinator,
        ]);

        return [$user, $profile];
    }

    private function createStudentTa(BatchTa $batch, DosenProfile $p1, ?DosenProfile $p2 = null, string $judul = 'Judul TA'): array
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
            'kode_ta' => TugasAkhir::generateKodeTa($batch->tahun_ajaran, 'S1 Sistem Informasi'),
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $profile->id,
            'dosen_pembimbing_1_id' => $p1->id,
            'dosen_pembimbing_2_id' => $p2?->id,
            'judul' => $judul,
            'prodi' => 'S1 Sistem Informasi',
            'tahun_ajaran' => $batch->tahun_ajaran,
            'status' => 'sempro',
            'fase' => 'sempro',
        ]);
        $ta->anggota()->attach($profile->id);

        return [$user, $profile, $ta];
    }

    private function addApprovedNotula(TugasAkhir $ta, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Logbook::create([
                'tugas_akhir_id' => $ta->id,
                'tanggal' => now()->subDays($i)->toDateString(),
                'topik_progres' => "Topik {$i}",
                'deskripsi_kegiatan' => "Notula {$i}",
                'notula_bimbingan' => "Notula {$i}",
                'status_verifikasi' => 'disetujui',
            ]);
        }
    }

    public function test_minimal_notula_per_tahap_dan_daftar_ulang_setelah_tidak_lulus(): void
    {
        Storage::fake('public');
        [$koor] = $this->createDosen('KR31', true);
        [, $p1] = $this->createDosen('PB31');
        $batch = BatchTa::create([
            'nama' => 'TA 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-P3A1',
            'created_by' => $koor->id,
        ]);

        // Default Sempro = 4 notula disetujui
        [$mhs, , $ta] = $this->createStudentTa($batch, $p1);
        $this->addApprovedNotula($ta, 3);

        $this->actingAs($mhs)->post(route('ujian.store'), [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => UploadedFile::fake()->create('sempro.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('error', 'Pendaftaran ujian gagal: Minimal 4 logbook harus disetujui Dosen Pembimbing (saat ini: 3).');

        $this->addApprovedNotula($ta, 1); // total 4

        $this->actingAs($mhs)->post(route('ujian.store'), [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => UploadedFile::fake()->create('sempro.pdf', 100, 'application/pdf'),
            'link_artefak' => 'https://drive.google.com/drive/folders/abc',
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('success');

        $exam1 = UjianTa::where('tugas_akhir_id', $ta->id)->firstOrFail();
        $exam1->update(['status_ujian' => 'tidak_lulus']);

        // Daftar ulang langsung setelah tidak_lulus harus DIIZINKAN
        $this->actingAs($mhs)->post(route('ujian.store'), [
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => UploadedFile::fake()->create('sempro-ulang.pdf', 100, 'application/pdf'),
            'konfirmasi_persetujuan_pembimbing' => '1',
        ])->assertSessionHas('success');

        $this->assertSame(2, UjianTa::where('tugas_akhir_id', $ta->id)->count());
        $this->assertDatabaseHas('ujian_ta', [
            'tugas_akhir_id' => $ta->id,
            'batch_pengajuan' => 2,
        ]);

        // Koordinator dapat mengubah pengaturan min_notula per tahap
        $this->actingAs($koor)->patch(route('koordinator.batch-ta.min-notula.update', $batch), [
            'min_notula_sempro' => 2,
            'min_notula_ta1' => 6,
            'min_notula_semhas' => 6,
            'min_notula_sidang' => 6,
        ])->assertSessionHas('success');

        $this->assertSame(2, $batch->fresh()->min_notula_sempro);
        $this->assertSame(6, $batch->fresh()->min_notula_ta1);
    }

    public function test_opsi_1a_koordinator_atur_hari_jam_penguji_baak_ruangan_dan_cek_bentrok_pembimbing(): void
    {
        Notification::fake();
        [$koor] = $this->createDosen('KR32', true);
        [, $pembA] = $this->createDosen('PA32');
        [, $peng1] = $this->createDosen('PG31');
        [, $peng2] = $this->createDosen('PG32');
        [, $peng3] = $this->createDosen('PG33');
        $baak = User::factory()->create(['role' => 'baak']);

        $batch = BatchTa::create([
            'nama' => 'TA Jadwal 1a',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-P3B1',
            'created_by' => $koor->id,
        ]);

        [, , $taA] = $this->createStudentTa($batch, $pembA);
        [, , $taB] = $this->createStudentTa($batch, $peng1);

        $ujianA = UjianTa::create([
            'tugas_akhir_id' => $taA->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'a.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'diajukan',
        ]);
        $ujianB = UjianTa::create([
            'tugas_akhir_id' => $taB->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL,
            'file_persyaratan' => 'b.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'status_ujian' => 'diajukan',
        ]);

        $date = now()->addDays(5)->toDateString();

        // Koordinator tetapkan 2 penguji + hari/jam untuk Ujian A
        $this->actingAs($koor)->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujianA->id]), [
            'dosen_penguji_1_id' => $peng1->id,
            'dosen_penguji_2_id' => $peng2->id,
            'tanggal_ujian' => $date,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ])->assertSessionHas('success');

        // Bentrok menyeluruh: $peng1 adalah Penguji di Ujian A dan Pembimbing di Ujian B pada jam sama -> DITOLAK!
        $this->actingAs($koor)->patch(route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batch->id, 'ujian' => $ujianB->id]), [
            'dosen_penguji_1_id' => $pembA->id,
            'dosen_penguji_2_id' => $peng3->id,
            'tanggal_ujian' => $date,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
        ])->assertSessionHas('error');
        $this->assertNull($ujianB->fresh()->tanggal_ujian);

        // BAAK cukup menetapkan Ruangan & Zoom untuk Ujian A (tanpa wajib kirim tanggal/jam lagi)
        $this->actingAs($baak)->patch(route('ujian.jadwal', $ujianA), [
            'ruangan' => 'Ruang Sidang FITE GD 514',
            'link_zoom' => 'https://zoom.us/j/opsi-1a',
        ])->assertSessionHas('success');

        $ujianA->refresh();
        $this->assertSame('terjadwal', $ujianA->status_ujian);
        $this->assertSame('Ruang Sidang FITE GD 514', $ujianA->ruangan);
        $this->assertSame($date, $ujianA->tanggal_ujian->toDateString());
    }

    public function test_nilai_kunci_permanen_cetak_h2_dan_revisi_3_pihak_tolak_ulang(): void
    {
        Storage::fake('public');
        Notification::fake();

        [$koor] = $this->createDosen('KR33', true);
        [$uPemb, $pemb] = $this->createDosen('PB33');
        [$uP1, $p1] = $this->createDosen('P133');
        [$uP2, $p2] = $this->createDosen('P233');
        $baak = User::factory()->create(['role' => 'baak']);
        $batch = BatchTa::create([
            'nama' => 'TA Revisi 3 Pihak',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-P3C1',
            'created_by' => $koor->id,
        ]);

        [$mhs, , $ta] = $this->createStudentTa($batch, $pemb);
        $ujian = UjianTa::create([
            'tugas_akhir_id' => $ta->id,
            'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR,
            'file_persyaratan' => 'sidang.pdf',
            'status_dokumen' => 'berkas_lengkap',
            'status_persetujuan_pembimbing' => 'diizinkan',
            'dosen_penguji_1_id' => $p1->id,
            'dosen_penguji_2_id' => $p2->id,
            'tanggal_ujian' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruangan' => 'GD 514',
            'status_ujian' => 'terjadwal',
        ]);

        // Input nilai + revisi minor
        $this->actingAs($uP1)->patch(route('ujian.hasil', $ujian), [
            'status_ujian' => 'revisi_minor',
            'nilai_angka' => 84.5,
            'catatan_hasil_ujian' => 'Lengkapi lampiran uji.',
        ])->assertSessionHas('success');
        $this->assertSame(84.5, (float) $ujian->fresh()->nilai_angka);
        $this->assertSame('A', $ujian->fresh()->nilai_huruf);

        // Mahasiswa unggah revisi -> P1 ACC -> P2 MINTA PERBAIKAN ULANG
        $this->actingAs($mhs)->post(route('ujian.revisi.store', $ujian), [
            'link_revisi_mahasiswa' => 'https://drive.google.com/rev1',
        ])->assertSessionHas('success');

        $this->actingAs($uP1)->patch(route('ujian.revisi.verify', $ujian), [
            'keputusan' => 'revisi_disetujui',
        ])->assertSessionHas('success');
        $this->actingAs($uP2)->patch(route('ujian.revisi.verify', $ujian), [
            'keputusan' => 'perlu_perbaikan',
            'catatan_revisi_penguji' => 'Lampiran tabel masih terpotong.',
        ])->assertSessionHas('success');

        $this->assertSame('perlu_perbaikan', $ujian->fresh()->acc_revisi_penguji_2);
        $this->assertSame('revisi', $ujian->fresh()->status_ujian);

        // Mahasiswa unggah ulang -> status P2 reset ke menunggu -> P2 & Pembimbing ACC -> lulus final & terkunci!
        $this->actingAs($mhs)->post(route('ujian.revisi.store', $ujian), [
            'link_revisi_mahasiswa' => 'https://drive.google.com/rev2',
        ])->assertSessionHas('success');
        $this->assertSame('menunggu', $ujian->fresh()->acc_revisi_penguji_2);

        $this->actingAs($uP2)->patch(route('ujian.revisi.verify', $ujian), [
            'keputusan' => 'revisi_disetujui',
        ])->assertSessionHas('success');
        $this->actingAs($uPemb)->patch(route('ujian.revisi.verify', $ujian), [
            'keputusan' => 'revisi_disetujui',
        ])->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('lulus', $ujian->status_ujian);
        $this->assertTrue($ujian->is_hasil_terkunci);
        $this->assertSame('lulus_final', $ta->fresh()->status);

        // Upaya menimpa hasil yang sudah dikunci wajib ditolak
        $this->actingAs($uP1)->patch(route('ujian.hasil', $ujian), [
            'status_ujian' => 'tidak_lulus',
        ])->assertSessionHas('error', 'Hasil ujian ini sudah dikunci permanen dan tidak dapat diubah lagi.');
        $this->assertSame('lulus', $ujian->fresh()->status_ujian);

        // Input logbook/janji baru diblokir setelah lulus_final
        $this->actingAs($mhs)->post(route('logbook.store'), [
            'tanggal' => now()->toDateString(),
            'tahap_seminar' => 'sidang_akhir',
            'topik_progres' => 'Setelah lulus',
            'notula_bimbingan' => 'Tidak boleh masuk',
        ])->assertSessionHas('error');
    }

    public function test_ganti_judul_cukup_koordinator_dan_ganti_pembimbing_sinkron_kuota(): void
    {
        [$koor] = $this->createDosen('KR34', true);
        [$uLama, $dLama] = $this->createDosen('DL34');
        [, $dBaru] = $this->createDosen('DB34');
        $batch = BatchTa::create([
            'nama' => 'TA Change Request',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-P3D1',
            'created_by' => $koor->id,
        ]);

        BatchDosenQuota::create(['batch_ta_id' => $batch->id, 'dosen_id' => $dLama->id, 'kuota_maks' => 2, 'sisa_kuota' => 1]);
        BatchDosenQuota::create(['batch_ta_id' => $batch->id, 'dosen_id' => $dBaru->id, 'kuota_maks' => 2, 'sisa_kuota' => 2]);

        [$mhs, , $ta] = $this->createStudentTa($batch, $dLama, null, 'Judul Awal Lama');

        // Mahasiswa tidak boleh menyertakan dosen_pembimbing_baru_id
        $this->actingAs($mhs)->post(route('tugas-akhir.perubahan.store'), [
            'tugas_akhir_id' => $ta->id,
            'judul_baru' => 'Judul Baru Valid',
            'dosen_pembimbing_baru_id' => $dBaru->id,
            'alasan' => 'Penyesuaian ruang lingkup.',
        ])->assertSessionHasErrors('dosen_pembimbing_baru_id');

        // Mahasiswa ajukan ganti judul
        $this->actingAs($mhs)->post(route('tugas-akhir.perubahan.store'), [
            'tugas_akhir_id' => $ta->id,
            'judul_baru' => 'Judul Baru Valid',
            'alasan' => 'Penyesuaian ruang lingkup.',
        ])->assertSessionHas('success');

        $cr = TugasAkhirChangeRequest::where('tugas_akhir_id', $ta->id)->firstOrFail();
        $this->assertSame('Judul Awal Lama', $cr->judul_lama);

        // Dosen pembimbing bukan koordinator ditolak (403)
        $this->actingAs($uLama)->patch(route('tugas-akhir.perubahan.decide', $cr), [
            'keputusan' => 'setuju',
        ])->assertForbidden();

        // Koordinator TA menyetujui -> judul langsung berubah!
        $this->actingAs($koor)->patch(route('tugas-akhir.perubahan.decide', $cr), [
            'keputusan' => 'setuju',
        ])->assertSessionHas('success');
        $this->assertSame('Judul Baru Valid', $ta->fresh()->judul);
        $this->assertSame('disetujui', $cr->fresh()->status);

        // Koordinator mengganti pembimbing -> kuota dosen lama kembali +1, dosen baru berkurang -1
        $this->actingAs($koor)->patch(route('koordinator.tugas-akhir.pembimbing.update', $ta), [
            'dosen_pembimbing_1_id' => $dBaru->id,
            'alasan' => 'Pemerataan beban bimbingan.',
        ])->assertSessionHas('success');

        $this->assertSame($dBaru->id, $ta->fresh()->dosen_pembimbing_1_id);
        $this->assertSame(2, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $dLama->id)->value('sisa_kuota'));
        $this->assertSame(1, BatchDosenQuota::where('batch_ta_id', $batch->id)->where('dosen_id', $dBaru->id)->value('sisa_kuota'));
    }

    public function test_navigasi_dan_badge_permohonan_ganti_judul_untuk_mahasiswa_dan_koordinator(): void
    {
        [$koor] = $this->createDosen('KRNAV', true);
        [, $dosen] = $this->createDosen('DSNAV');
        $batch = BatchTa::create([
            'nama' => 'TA Navigasi Ganti Judul',
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => 'TA2627-NAV1',
            'created_by' => $koor->id,
        ]);
        [$mhs, , $ta] = $this->createStudentTa($batch, $dosen);

        // Mahasiswa melihat tab & tombol Ganti Judul di Dashboard dan /topik, serta header utuh di /tugas-akhir/perubahan
        $this->actingAs($mhs)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ganti Judul')
            ->assertSee(route('tugas-akhir.perubahan.index'), false);

        $this->actingAs($mhs)->get(route('topik.index'))
            ->assertOk()
            ->assertSee(route('tugas-akhir.perubahan.index'), false);

        $this->actingAs($mhs)->get(route('tugas-akhir.perubahan.index'))
            ->assertOk()
            ->assertSee('TA Navigasi Ganti Judul')
            ->assertSee('Ajukan Pergantian Judul');

        // Mahasiswa mengajukan ganti judul -> Koordinator melihat menu & badge counter
        $this->actingAs($mhs)->post(route('tugas-akhir.perubahan.store'), [
            'tugas_akhir_id' => $ta->id,
            'judul_baru' => 'Judul Baru Navigasi',
            'alasan' => 'Penyesuaian fokus penelitian.',
        ])->assertSessionHas('success');

        $this->actingAs($koor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Permohonan Ganti Judul')
            ->assertSee('gh-nav-badge', false);

        $this->actingAs($koor)->get(route('tugas-akhir.perubahan.index'))
            ->assertOk()
            ->assertSee('Judul Baru Navigasi')
            ->assertSee('Setujui')
            ->assertSee('Tolak');
    }
}
