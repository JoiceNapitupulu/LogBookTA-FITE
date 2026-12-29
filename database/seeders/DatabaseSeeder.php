<?php

namespace Database\Seeders;

use App\Models\AnggotaTugasAkhir;
use App\Models\ArsipTugasAkhir;
use App\Models\BatchDosenQuota;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\PembimbingInvitation;
use App\Models\ProposalKandidatDosen;
use App\Models\ProposalTa;
use App\Models\TopikTa;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
use App\Models\UjianTa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password123');

        // =========================================================
        // 1. Seluruh 10 Dosen Tetap S1 Sistem Informasi IT Del
        // (Dosen prodi lain akan ditambahkan pada tahap berikutnya)
        // =========================================================

        // 1. Koordinator TA Aktif S1 Sistem Informasi (Pengelola TA 2026/2027)
        $userDosen1 = User::updateOrCreate(
            ['email' => 'dosen1@del.ac.id'],
            [
                'name' => 'Chandro Pardede, S.Kom., M.Sc.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen1Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen1->id],
            [
                'nidn' => '0118048201',
                'kode_dosen' => 'CHP',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => true,
            ]
        );

        // 2. Humasak Tommy Argo Simanjuntak, S.T., M.ISD.
        $userDosen2 = User::updateOrCreate(
            ['email' => 'dosen2@del.ac.id'],
            [
                'name' => 'Humasak Tommy Argo Simanjuntak, S.T., M.ISD.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen2Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen2->id],
            [
                'nidn' => '0124088701',
                'kode_dosen' => 'HTS',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 3. Junita Amalia, S.Pd., M.Si.
        $userDosen3 = User::updateOrCreate(
            ['email' => 'dosen3@del.ac.id'],
            [
                'name' => 'Junita Amalia, S.Pd., M.Si.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen3Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen3->id],
            [
                'nidn' => '0128038902',
                'kode_dosen' => 'JNA',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 4. Samuel Indra Gunawan Situmeang, S.T.I., M.Sc. (Pengelola Arsip TA 25/26)
        $userDosen4 = User::updateOrCreate(
            ['email' => 'dosen4@del.ac.id'],
            [
                'name' => 'Samuel Indra Gunawan Situmeang, S.T.I., M.Sc.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen4Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen4->id],
            [
                'nidn' => '0112057901',
                'kode_dosen' => 'SIG',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 4b. Dosen S1 Teknik Elektro
        $userDosenTe = User::updateOrCreate(
            ['email' => 'dosen.te@del.ac.id'],
            [
                'name' => 'Dr. Parman Sukses, S.T., M.Sc.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosenTeProfile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosenTe->id],
            [
                'nidn' => '0109048102',
                'kode_dosen' => 'PSS',
                'prodi' => 'S1 Teknik Elektro',
                'is_koordinator_ta' => false,
            ]
        );

        // 4c. Dosen S1 Sistem Informasi
        $userDosen5 = User::updateOrCreate(
            ['email' => 'dosen5@del.ac.id'],
            [
                'name' => 'Rosni R. Lumbantoruan, M.ISD., Ph.D.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen5Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen5->id],
            [
                'nidn' => '0102067801',
                'kode_dosen' => 'RRL',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 6. Parmonangan Rotua Togatorop, S.Kom., M.T.I.
        $userDosen6 = User::updateOrCreate(
            ['email' => 'dosen6@del.ac.id'],
            [
                'name' => 'Parmonangan Rotua Togatorop, S.Kom., M.T.I.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen6Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen6->id],
            [
                'nidn' => '0109048201',
                'kode_dosen' => 'PRT',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 7. Mario Elyezer Subekti Simaremare, S.Kom., M.Sc.
        $userDosen7 = User::updateOrCreate(
            ['email' => 'dosen7@del.ac.id'],
            [
                'name' => 'Mario Elyezer Subekti Simaremare, S.Kom., M.Sc.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen7Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen7->id],
            [
                'nidn' => '0115078801',
                'kode_dosen' => 'MES',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 8. Sarah Rosdiana Tambunan, S.Kom., M.Cs.
        $userDosen8 = User::updateOrCreate(
            ['email' => 'dosen8@del.ac.id'],
            [
                'name' => 'Sarah Rosdiana Tambunan, S.Kom., M.Cs.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen8Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen8->id],
            [
                'nidn' => '0121099001',
                'kode_dosen' => 'SRT',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 9. Susi Eva Maria Purba, S.Kom., M.Cs.
        $userDosen9 = User::updateOrCreate(
            ['email' => 'dosen9@del.ac.id'],
            [
                'name' => 'Susi Eva Maria Purba, S.Kom., M.Cs.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen9Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen9->id],
            [
                'nidn' => '0114039101',
                'kode_dosen' => 'SEM',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 10. Tennov Simanjuntak, S.T., M.Sc.
        $userDosen10 = User::updateOrCreate(
            ['email' => 'dosen10@del.ac.id'],
            [
                'name' => 'Tennov Simanjuntak, S.T., M.Sc.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );

        $dosen10Profile = DosenProfile::updateOrCreate(
            ['user_id' => $userDosen10->id],
            [
                'nidn' => '0105118901',
                'kode_dosen' => 'TNS',
                'prodi' => 'S1 Sistem Informasi',
                'is_koordinator_ta' => false,
            ]
        );

        // 2. Teaching Assistant (TA FITE)
        $userTA = User::updateOrCreate(
            ['email' => 'ta@del.ac.id'],
            [
                'name' => 'Grace Panjaitan, S.Kom.',
                'password' => $defaultPassword,
                'role' => 'teaching_assistant',
                'email_verified_at' => now(),
            ]
        );

        // 3. BAAK IT Del
        $userBaak = User::updateOrCreate(
            ['email' => 'baak@del.ac.id'],
            [
                'name' => 'Biro Administrasi Akademik (BAAK)',
                'password' => $defaultPassword,
                'role' => 'baak',
                'email_verified_at' => now(),
            ]
        );

        // =========================================================
        // 4. Ruang eCourse Tugas Akhir (TA 25/26 & TA 2026/2027)
        // =========================================================
        $batch2526 = BatchTa::updateOrCreate(
            ['tahun_ajaran' => '2025/2026', 'nama' => 'TA 25/26'],
            [
                'prodi' => 'S1 Sistem Informasi',
                'deskripsi' => 'Arsip pelaksanaan Tugas Akhir Prodi S1 Sistem Informasi FITE Tahun Ajaran 2025/2026 beserta kelompok, pembimbing, dan topik periode sebelumnya.',
                'enroll_key' => null,
                'created_by' => $userDosen4->id,
                'min_notula_sempro' => 4,
                'min_notula_ta1' => 8,
                'min_notula_semhas' => 8,
                'min_notula_sidang' => 8,
                'ronde_aktif' => BatchTa::RONDE_DITUTUP,
                'ronde_mulai_at' => null,
                'ronde_selesai_at' => null,
            ]
        );

        $batch2627 = BatchTa::firstOrCreate(
            ['tahun_ajaran' => '2026/2027', 'nama' => 'Tugas Akhir (TA) 2026/2027'],
            [
                'deskripsi' => 'Ruang pelaksanaan Tugas Akhir Fakultas Informatika dan Teknik Elektro (FITE) Tahun Ajaran 2026/2027.',
                'prodi' => 'S1 Sistem Informasi',
                'enroll_key' => 'TA2627-FITE',
                'created_by' => $userDosen1->id,
                'min_notula_sempro' => 4,
                'min_notula_ta1' => 8,
                'min_notula_semhas' => 8,
                'min_notula_sidang' => 8,
                'ronde_aktif' => BatchTa::RONDE_1,
                'ronde_mulai_at' => now()->subHours(2),
                'ronde_selesai_at' => now()->addHours(22),
            ]
        );
        $batch2627->fill([
            'min_notula_sempro' => $batch2627->min_notula_sempro ?? 4,
            'min_notula_ta1' => $batch2627->min_notula_ta1 ?? 8,
            'min_notula_semhas' => $batch2627->min_notula_semhas ?? 8,
            'min_notula_sidang' => $batch2627->min_notula_sidang ?? 8,
            'ronde_aktif' => $batch2627->ronde_aktif ?? BatchTa::RONDE_1,
            'ronde_mulai_at' => $batch2627->ronde_mulai_at ?? now()->subHours(2),
            'ronde_selesai_at' => $batch2627->ronde_selesai_at ?? now()->addHours(22),
        ])->save();

        // Kuota Dosen per Tahun Ajaran (Fase 1)
        $quotaMap2526 = [
            $dosen1Profile->id => [5, 4],
            $dosen2Profile->id => [5, 3],
            $dosen3Profile->id => [5, 4],
            $dosen4Profile->id => [5, 4],
            $dosen5Profile->id => [5, 4],
            $dosen6Profile->id => [4, 3],
            $dosen7Profile->id => [4, 4],
            $dosen8Profile->id => [4, 4],
            $dosen9Profile->id => [4, 4],
            $dosen10Profile->id => [4, 3],
            $dosenTeProfile->id => [4, 4],
        ];
        foreach ($quotaMap2526 as $dosenId => [$maks, $sisa]) {
            BatchDosenQuota::updateOrCreate(
                ['batch_ta_id' => $batch2526->id, 'dosen_id' => $dosenId],
                ['kuota_maks' => $maks, 'sisa_kuota' => $sisa]
            );
        }

        $quotaMap2627 = [
            $dosen1Profile->id => [5, 5],
            $dosen2Profile->id => [6, 6],
            $dosen3Profile->id => [5, 5],
            $dosen4Profile->id => [5, 4], // 1 terpakai oleh kelompok carry-over TA-2627-SI-001
            $dosen5Profile->id => [5, 5],
            $dosen6Profile->id => [4, 4],
            $dosen7Profile->id => [4, 4],
            $dosen8Profile->id => [4, 4],
            $dosen9Profile->id => [4, 4],
            $dosen10Profile->id => [4, 4],
            $dosenTeProfile->id => [4, 4],
        ];
        foreach ($quotaMap2627 as $dosenId => [$maks, $sisa]) {
            BatchDosenQuota::updateOrCreate(
                ['batch_ta_id' => $batch2627->id, 'dosen_id' => $dosenId],
                ['kuota_maks' => $maks, 'sisa_kuota' => $sisa]
            );
        }

        // =========================================================
        // 5. Topik Arsip TA 25/26 (Prodi S1 Sistem Informasi)
        // =========================================================
        $topik2526_1 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Deteksi Anomali Akses Sistem Informasi Akademik Menggunakan Deep Learning'],
            [
                'batch_ta_id' => $batch2526->id,
                'dosen_id' => $dosen1Profile->id,
                'deskripsi' => 'Pengembangan model deep learning untuk mendeteksi anomali lalu lintas dan percobaan intrusi pada infrastruktur sistem informasi kampus.',
                'bidang' => 'Keamanan Sistem Informasi & AI',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'ditutup',
                'tahap1_selesai' => true,
            ]
        );
        $topik2526_1->dosens()->sync([
            $dosen1Profile->id => ['urutan' => 1],
            $dosen2Profile->id => ['urutan' => 2],
        ]);

        $topik2526_2 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Tata Kelola & Evaluasi Keamanan Siber Institusi Pendidikan Berbasis NIST CSF'],
            [
                'batch_ta_id' => $batch2526->id,
                'dosen_id' => $dosen2Profile->id,
                'deskripsi' => 'Audit dan evaluasi tingkat kematangan keamanan siber sistem informasi akademik berbasis framework NIST CSF.',
                'bidang' => 'Tata Kelola & Keamanan Informasi',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'ditutup',
                'tahap1_selesai' => true,
            ]
        );
        $topik2526_2->dosens()->sync([
            $dosen2Profile->id => ['urutan' => 1],
            $dosen3Profile->id => ['urutan' => 2],
        ]);

        $topik2526_3 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Dashboard Integrasi Data Kualitas dan Ketersediaan Layanan TI Kampus Berbasis BI'],
            [
                'batch_ta_id' => $batch2526->id,
                'dosen_id' => $dosen6Profile->id,
                'deskripsi' => 'Perancangan data warehouse dan visualisasi Business Intelligence untuk pemantauan SLA layanan sistem informasi institusi.',
                'bidang' => 'Business Intelligence & Data Warehouse',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'ditutup',
                'tahap1_selesai' => true,
            ]
        );
        $topik2526_3->dosens()->sync([
            $dosen6Profile->id => ['urutan' => 1],
            $dosen5Profile->id => ['urutan' => 2],
        ]);

        // =========================================================
        // 6. Mahasiswa TA S1 Sistem Informasi — Periode Arsip TA 25/26
        // =========================================================

        // Kelompok 1 (3 Mahasiswa)
        $userMhsTa = User::updateOrCreate(
            ['email' => 'mhs.ta@students.del.ac.id'],
            [
                'name' => 'Samuel Siahaan',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa->id],
            [
                'nim' => '12S22004',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        $userMhsTa3 = User::updateOrCreate(
            ['email' => 'mhs.ta3@students.del.ac.id'],
            [
                'name' => 'Daniel Siregar',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile3 = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa3->id],
            [
                'nim' => '12S22015',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        $userMhsTa4 = User::updateOrCreate(
            ['email' => 'mhs.ta4@students.del.ac.id'],
            [
                'name' => 'Joy Christine',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile4 = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa4->id],
            [
                'nim' => '12S22028',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        foreach ([$mhsTaProfile, $mhsTaProfile3, $mhsTaProfile4] as $mhsEnrolled2526) {
            BatchEnrollment::updateOrCreate(
                ['batch_ta_id' => $batch2526->id, 'mahasiswa_id' => $mhsEnrolled2526->id],
                ['enrolled_at' => now()->subMonths(6)]
            );
        }

        $proposal2526_1 = ProposalTa::updateOrCreate(
            [
                'topik_ta_id' => $topik2526_1->id,
                'mahasiswa_id' => $mhsTaProfile->id,
            ],
            [
                'batch_ta_id' => $batch2526->id,
                'attempt' => 1,
                'judul_proposal' => 'Pengembangan Sistem Deteksi Anomali Akses Informasi Akademik Berbasis Deep Learning di IT Del',
                'ringkasan' => 'Proposal topik arsitektur CNN 1D & BiLSTM untuk deteksi anomali akses sistem informasi kampus.',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-topik-anomali-akademik.pdf',
                    'Proposal Topik - Deteksi Anomali Akses Informasi Akademik'
                ),
                'status' => 'diterima',
                'reviewed_by' => $dosen1Profile->id,
                'catatan_review' => 'Disetujui untuk dibimbing pada periode TA 2025/2026.',
                'tanggal_keputusan' => now()->subMonths(5),
            ]
        );
        $proposal2526_1->anggota()->sync([
            $mhsTaProfile->id => ['peran' => 'ketua'],
            $mhsTaProfile3->id => ['peran' => 'anggota'],
            $mhsTaProfile4->id => ['peran' => 'anggota'],
        ]);

        $tugasAkhir = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsTaProfile->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-001',
                'proposal_ta_id' => $proposal2526_1->id,
                'fase' => 'ta_1',
                'dosen_pembimbing_1_id' => $dosen1Profile->id,
                'dosen_pembimbing_2_id' => $dosen2Profile->id,
                'judul' => 'Pengembangan Sistem Deteksi Anomali Akses Informasi Akademik Berbasis Deep Learning di IT Del',
                'abstrak' => 'Penelitian ini mengembangkan arsitektur Convolutional Neural Network (CNN) 1D dan Bidirectional LSTM untuk mendeteksi anomali akses siber secara real-time pada sistem informasi internal Institut Teknologi Del.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'seminar_ta',
            ]
        );

        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'mahasiswa_id' => $mhsTaProfile->id]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'mahasiswa_id' => $mhsTaProfile3->id]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'mahasiswa_id' => $mhsTaProfile4->id]
        );

        // Kelompok 2 (Solo TA 1 Mahasiswa)
        $userMhsTa2 = User::updateOrCreate(
            ['email' => 'mhs.ta2@students.del.ac.id'],
            [
                'name' => 'Ruth Simanjuntak',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile2 = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa2->id],
            [
                'nim' => '12S22020',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        BatchEnrollment::updateOrCreate(
            ['batch_ta_id' => $batch2526->id, 'mahasiswa_id' => $mhsTaProfile2->id],
            ['enrolled_at' => now()->subMonths(6)]
        );

        $proposal2526_2 = ProposalTa::updateOrCreate(
            [
                'topik_ta_id' => $topik2526_2->id,
                'mahasiswa_id' => $mhsTaProfile2->id,
            ],
            [
                'batch_ta_id' => $batch2526->id,
                'attempt' => 1,
                'judul_proposal' => 'Perancangan Tata Kelola dan Evaluasi Kematangan Keamanan Siber Berdasarkan Kerangka Kerja NIST CSF',
                'ringkasan' => 'Proposal topik evaluasi tingkat maturitas keamanan informasi akademik menggunakan NIST CSF.',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-topik-rekomendasi-krs.pdf',
                    'Proposal Topik - Evaluasi Kematangan Keamanan Siber NIST CSF'
                ),
                'status' => 'diterima',
                'reviewed_by' => $dosen2Profile->id,
                'catatan_review' => 'Disetujui untuk dibimbing pada periode TA 2025/2026.',
                'tanggal_keputusan' => now()->subMonths(5),
            ]
        );
        $proposal2526_2->anggota()->sync([
            $mhsTaProfile2->id => ['peran' => 'ketua'],
        ]);

        $tugasAkhir2 = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsTaProfile2->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-002',
                'proposal_ta_id' => $proposal2526_2->id,
                'fase' => 'selesai',
                'dosen_pembimbing_1_id' => $dosen2Profile->id,
                'dosen_pembimbing_2_id' => $dosen3Profile->id,
                'judul' => 'Perancangan Tata Kelola dan Evaluasi Kematangan Keamanan Siber Berdasarkan Kerangka Kerja NIST CSF',
                'abstrak' => 'Evaluasi tingkat maturitas sistem informasi akademik menggunakan framework NIST CSF untuk mengidentifikasi celah keamanan data pribadi mahasiswa.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'lulus_final',
                'is_perpustakaan_clear' => true,
                'perpustakaan_clear_at' => now()->subDays(3),
                'perpustakaan_verified_by_user_id' => $userTA->id,
                'catatan_perpustakaan' => 'Bebas pinjam perpustakaan & penyerahan hardcopy terverifikasi.',
            ]
        );

        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'mahasiswa_id' => $mhsTaProfile2->id]
        );

        // Kelompok 3 (2 Mahasiswa — Chandro HANYA Koordinator TA, bukan pembimbing)
        $userMhsTa5 = User::updateOrCreate(
            ['email' => 'mhs.ta5@students.del.ac.id'],
            [
                'name' => 'Andreas Nababan',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile5 = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa5->id],
            [
                'nim' => '12S22031',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        $userMhsTa6 = User::updateOrCreate(
            ['email' => 'mhs.ta6@students.del.ac.id'],
            [
                'name' => 'Maria Nainggolan',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTaProfile6 = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTa6->id],
            [
                'nim' => '12S22039',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );

        foreach ([$mhsTaProfile5, $mhsTaProfile6] as $mhsEnrolledKel3) {
            BatchEnrollment::updateOrCreate(
                ['batch_ta_id' => $batch2526->id, 'mahasiswa_id' => $mhsEnrolledKel3->id],
                ['enrolled_at' => now()->subMonths(6)]
            );
        }

        $proposal2526_3 = ProposalTa::updateOrCreate(
            [
                'topik_ta_id' => $topik2526_3->id,
                'mahasiswa_id' => $mhsTaProfile5->id,
            ],
            [
                'batch_ta_id' => $batch2526->id,
                'attempt' => 1,
                'judul_proposal' => 'Rancang Bangun Dashboard Business Intelligence untuk Pemantauan SLA Layanan TI Kampus IT Del',
                'ringkasan' => 'Proposal topik perancangan data warehouse dan visualisasi performa layanan TI kampus.',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-topik-sentiment-feedback.pdf',
                    'Proposal Topik - Dashboard Business Intelligence SLA Layanan TI'
                ),
                'status' => 'diterima',
                'reviewed_by' => $dosen6Profile->id,
                'catatan_review' => 'Disetujui untuk dibimbing pada periode TA 2025/2026.',
                'tanggal_keputusan' => now()->subMonths(5),
            ]
        );
        $proposal2526_3->anggota()->sync([
            $mhsTaProfile5->id => ['peran' => 'ketua'],
            $mhsTaProfile6->id => ['peran' => 'anggota'],
        ]);

        $tugasAkhir3 = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsTaProfile5->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-003',
                'proposal_ta_id' => $proposal2526_3->id,
                'fase' => 'sempro',
                'dosen_pembimbing_1_id' => $dosen6Profile->id,
                'dosen_pembimbing_2_id' => $dosen5Profile->id,
                'judul' => 'Rancang Bangun Dashboard Business Intelligence untuk Pemantauan SLA Layanan TI Kampus IT Del',
                'abstrak' => 'Implementasi ETL pipeline dan dashboard Business Intelligence untuk analisis pencapaian service level agreement layanan teknologi informasi.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'sempro',
            ]
        );

        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir3->id, 'mahasiswa_id' => $mhsTaProfile5->id]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $tugasAkhir3->id, 'mahasiswa_id' => $mhsTaProfile6->id]
        );

        // Kelompok 4 (Carry-Over Lintas Tahun Ajaran TA 25/26 -> TA 2026/2027)
        $userMhsCarry = User::updateOrCreate(
            ['email' => 'mhs.carryover@students.del.ac.id'],
            [
                'name' => 'Kevin Lumban Tobing',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        $mhsCarryProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsCarry->id],
            [
                'nim' => '12S21044',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2021,
                'is_ta' => true,
            ]
        );
        foreach ([$batch2526, $batch2627] as $carryBatch) {
            BatchEnrollment::updateOrCreate(
                ['batch_ta_id' => $carryBatch->id, 'mahasiswa_id' => $mhsCarryProfile->id],
                ['enrolled_at' => $carryBatch->id === $batch2526->id ? now()->subMonths(7) : now()->subDays(10)]
            );
        }
        $taCarryOld = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsCarryProfile->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-004',
                'fase' => TugasAkhir::FASE_MENGULANG,
                'dosen_pembimbing_1_id' => $dosen4Profile->id,
                'dosen_pembimbing_2_id' => $dosen10Profile->id,
                'judul' => 'Integrasi Data Sensor IoT untuk Prediksi Kualitas Air Keramba Danau Toba',
                'abstrak' => 'Riwayat pelaksanaan TA periode 2025/2026 yang dilanjutkan melalui mekanisme carry-over lintas tahun ajaran.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'sempro',
                'batch_restart_at' => now()->subDays(10),
                'batch_restart_catatan' => 'Dilanjutkan lintas tahun ajaran ke TA 2026/2027.',
            ]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $taCarryOld->id, 'mahasiswa_id' => $mhsCarryProfile->id]
        );

        $taCarryNew = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsCarryProfile->id, 'batch_ta_id' => $batch2627->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2627-SI-001',
                'previous_tugas_akhir_id' => $taCarryOld->id,
                'fase' => 'pre_ta',
                'dosen_pembimbing_1_id' => $dosen4Profile->id,
                'dosen_pembimbing_2_id' => null,
                'judul' => 'Integrasi Data Sensor IoT untuk Prediksi Kualitas Air Keramba Danau Toba (Lanjutan)',
                'abstrak' => 'Pelaksanaan lanjutan carry-over TA 2025/2026 pada tahun ajaran 2026/2027 dengan cakupan dataset dan validasi model yang diperluas.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2026/2027',
                'status' => 'pengerjaan',
            ]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $taCarryNew->id, 'mahasiswa_id' => $mhsCarryProfile->id]
        );

        // Undangan Pembimbing 2 (Fase 1) pada TA Carry-Over
        PembimbingInvitation::updateOrCreate(
            ['tugas_akhir_id' => $taCarryNew->id, 'invited_dosen_id' => $dosen10Profile->id],
            [
                'invited_by_dosen_id' => $dosen4Profile->id,
                'status' => 'menunggu',
                'catatan' => 'Mohon kesediaan mendampingi kembali sebagai Pembimbing 2 untuk lanjutan carry-over TA 2026/2027.',
            ]
        );

        // Pengajuan Ganti Judul (Fase 3) menunggu keputusan Koordinator TA
        TugasAkhirChangeRequest::updateOrCreate(
            [
                'tugas_akhir_id' => $taCarryNew->id,
                'jenis_perubahan' => 'judul',
                'status' => 'menunggu',
            ],
            [
                'judul_lama' => $taCarryNew->judul,
                'judul_baru' => 'Penerapan Time-Series Forecasting Berbasis LSTM untuk Prediksi Kualitas Air Danau Toba',
                'alasan' => 'Penyesuaian fokus metode setelah evaluasi lanjutan bersama Pembimbing 1.',
            ]
        );

        // Kelompok 5 (Demo Revisi Pasca-Ujian 3 Pihak — Fase 3)
        $userMhsRevisi = User::updateOrCreate(
            ['email' => 'mhs.revisi@students.del.ac.id'],
            [
                'name' => 'Gabriel Manullang',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        $mhsRevisiProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsRevisi->id],
            [
                'nim' => '12S22045',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );
        BatchEnrollment::updateOrCreate(
            ['batch_ta_id' => $batch2526->id, 'mahasiswa_id' => $mhsRevisiProfile->id],
            ['enrolled_at' => now()->subMonths(6)]
        );
        $taRevisi = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsRevisiProfile->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-005',
                'fase' => 'semhas',
                'dosen_pembimbing_1_id' => $dosen1Profile->id,
                'dosen_pembimbing_2_id' => $dosen2Profile->id,
                'judul' => 'Optimasi Klasifikasi Sentimen Ulasan Wisatawan Kawasan Danau Toba Menggunakan IndoBERT',
                'abstrak' => 'Evaluasi performa fine-tuning IndoBERT untuk analisis sentimen ulasan destinasi wisata Danau Toba.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'revisi',
            ]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $taRevisi->id, 'mahasiswa_id' => $mhsRevisiProfile->id]
        );

        // Kelompok 6 (Lulus Final tapi Belum Clear Perpustakaan — Antrean Teaching Assistant Fase 4)
        $userMhsSiapArsip = User::updateOrCreate(
            ['email' => 'mhs.siaparsip@students.del.ac.id'],
            [
                'name' => 'Hanna Siahaan',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        $mhsSiapArsipProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsSiapArsip->id],
            [
                'nim' => '12S22048',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2022,
                'is_ta' => true,
            ]
        );
        BatchEnrollment::updateOrCreate(
            ['batch_ta_id' => $batch2526->id, 'mahasiswa_id' => $mhsSiapArsipProfile->id],
            ['enrolled_at' => now()->subMonths(6)]
        );
        $taSiapArsip = TugasAkhir::updateOrCreate(
            ['mahasiswa_id' => $mhsSiapArsipProfile->id, 'batch_ta_id' => $batch2526->id, 'attempt' => 1],
            [
                'kode_ta' => 'TA-2526-SI-006',
                'fase' => 'selesai',
                'dosen_pembimbing_1_id' => $dosen3Profile->id,
                'dosen_pembimbing_2_id' => $dosen7Profile->id,
                'judul' => 'Perancangan Aplikasi Tracking Inventaris Laboratorium FITE Berbasis QR Code',
                'abstrak' => 'Sistem pencatatan dan peminjaman aset laboratorium fakultas menggunakan pemindaian QR Code.',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_ajaran' => '2025/2026',
                'status' => 'lulus_final',
                'is_perpustakaan_clear' => false,
                'perpustakaan_clear_at' => null,
            ]
        );
        AnggotaTugasAkhir::firstOrCreate(
            ['tugas_akhir_id' => $taSiapArsip->id, 'mahasiswa_id' => $mhsSiapArsipProfile->id]
        );

        // =========================================================
        // 7. Mahasiswa TA S1 Sistem Informasi — Periode Aktif 2026/2027 (6 Orang)
        // =========================================================
        $userMhsTopik = User::updateOrCreate(
            ['email' => 'mhs.topik@students.del.ac.id'],
            [
                'name' => 'Nia Silalahi',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTopikProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTopik->id],
            [
                'nim' => '12S23001',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        $userMhsTopik2 = User::updateOrCreate(
            ['email' => 'mhs.topik2@students.del.ac.id'],
            [
                'name' => 'Willem Sinaga',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsTopik2Profile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsTopik2->id],
            [
                'nim' => '12S23002',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        $userMhsSi1 = User::updateOrCreate(
            ['email' => 'mhs.si1@students.del.ac.id'],
            [
                'name' => 'Joice Napitupulu',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsSi1Profile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsSi1->id],
            [
                'nim' => '12S23010',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        $userMhsSi2 = User::updateOrCreate(
            ['email' => 'mhs.si2@students.del.ac.id'],
            [
                'name' => 'Ika Sitorus',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsSi2Profile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsSi2->id],
            [
                'nim' => '12S23014',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        $userMhsSi3 = User::updateOrCreate(
            ['email' => 'mhs.si3@students.del.ac.id'],
            [
                'name' => 'Desnita Simbolon',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsSi3Profile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsSi3->id],
            [
                'nim' => '12S23021',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        $userMhsSi4 = User::updateOrCreate(
            ['email' => 'mhs.si4@students.del.ac.id'],
            [
                'name' => 'Fredrick Tampubolon',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );

        $mhsSi4Profile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $userMhsSi4->id],
            [
                'nim' => '12S23027',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        // =========================================================
        // 8. Logbook (Notula Bimbingan Free Text), Janji Bimbingan, Ujian, & Arsip Alumni S1 SI
        // =========================================================
        // Kelompok 2 (Ruth Simanjuntak): SELESAI / LULUS FINAL — Notula lengkap
        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'bab_progress' => 'BAB 1'],
            [
                'tanggal' => now()->subDays(95),
                'topik_progres' => 'Perumusan Masalah & Ruang Lingkup Privasi Data',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 1'],
                'deskripsi_kegiatan' => 'Penyusunan latar belakang masalah, identifikasi risiko privasi data, dan perumusan pertanyaan penelitian Bab 1.',
                'notula_bimbingan' => 'Latar belakang diperkuat dengan UU PDP No. 27/2022; rumusan masalah difokuskan pada pemetaan domain Protect dan Detect NIST CSF.',
                'kendala' => 'Menyelaraskan regulasi PDP UU No. 27/2022 dengan kontrol spesifik NIST CSF.',
                'rencana_berikutnya' => 'Melakukan pemetaan domain Protect dan Detect pada infrastruktur kampus.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab1_Ruth.pdf',
                    'Draf Logbook Bab 1 - Ruth Simanjuntak',
                    'Perumusan masalah dan ruang lingkup privasi data (UU PDP & NIST CSF).'
                ),
                'catatan_dosen' => 'Latar belakang sudah fokus dan relevan. Lanjutkan studi literatur Bab 2.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen2Profile->id,
                'verified_by_dosen_id' => $dosen2Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'bab_progress' => 'BAB 2'],
            [
                'tanggal' => now()->subDays(80),
                'topik_progres' => 'Komparasi ISO 27001 vs NIST CSF v2.0',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 2'],
                'deskripsi_kegiatan' => 'Analisis komparatif standar ISO 27001 vs NIST CSF v2.0 untuk institusi pendidikan tinggi.',
                'notula_bimbingan' => 'Matriks perbandingan kontrol keamanan ISO 27001 dan NIST CSF v2.0 disepakati sebagai dasar kerangka evaluasi.',
                'kendala' => 'Dokumentasi acuan maturity model NIST terbaru masih sangat minim berbahasa Indonesia.',
                'rencana_berikutnya' => 'Menyelesaikan sintesis matriks perbandingan kontrol keamanan.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab2_Ruth_v1.pdf',
                    'Draf Logbook Bab 2 - Ruth Simanjuntak',
                    'Analisis komparatif ISO 27001 vs NIST CSF v2.0.'
                ),
                'catatan_dosen' => 'Matriks perbandingan literatur sudah kuat dan terstruktur.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen2Profile->id,
                'verified_by_dosen_id' => $dosen2Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'bab_progress' => 'BAB 3'],
            [
                'tanggal' => now()->subDays(60),
                'topik_progres' => 'Perancangan Instrumen Evaluasi Maturitas',
                'tahap_seminar' => 'ta_1',
                'bab_progresses' => ['BAB 3', 'BAB 4'],
                'deskripsi_kegiatan' => 'Penyusunan analisis gap keamanan dan perancangan instrumen evaluasi maturitas NIST CSF.',
                'notula_bimbingan' => 'Kuesioner wawancara unit TI dan rubrik penilaian tier maturitas telah diverifikasi pembimbing.',
                'kendala' => null,
                'rencana_berikutnya' => 'Melaksanakan asesmen lapangan dan wawancara unit TI.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab3_4_Ruth.pdf',
                    'Draf Logbook Bab 3-4 - Ruth Simanjuntak',
                    'Perancangan instrumen evaluasi maturitas NIST CSF.'
                ),
                'catatan_dosen' => 'Rancangan instrumen dan metode evaluasi disetujui untuk Seminar TA 1.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen2Profile->id,
                'verified_by_dosen_id' => $dosen2Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'bab_progress' => 'BAB 5'],
            [
                'tanggal' => now()->subDays(35),
                'topik_progres' => 'Pengolahan Skor Asesmen & Analisis Gap',
                'tahap_seminar' => 'semhas',
                'bab_progresses' => ['BAB 5', 'BAB 6'],
                'deskripsi_kegiatan' => 'Pelaksanaan asesmen maturitas, pengolahan skor domain NIST CSF, dan pembahasan temuan utama.',
                'notula_bimbingan' => 'Temuan gap kontrol akses dan pencatatan audit dirangkum menjadi prioritas mitigasi jangka pendek.',
                'kendala' => null,
                'rencana_berikutnya' => 'Menyusun rekomendasi perbaikan serta kesimpulan akhir.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab5_6_Ruth.pdf',
                    'Draf Logbook Bab 5-6 - Ruth Simanjuntak',
                    'Pengolahan skor asesmen dan analisis gap keamanan.'
                ),
                'catatan_dosen' => 'Hasil dan pembahasan sudah menjawab seluruh pertanyaan penelitian.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen3Profile->id,
                'verified_by_dosen_id' => $dosen3Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id, 'bab_progress' => 'BAB 7'],
            [
                'tanggal' => now()->subDays(18),
                'topik_progres' => 'Finalisasi Kesimpulan & Kelengkapan Naskah Akhir',
                'tahap_seminar' => 'sidang_akhir',
                'bab_progresses' => ['BAB 7'],
                'deskripsi_kegiatan' => 'Finalisasi kesimpulan, saran penelitian lanjutan, dan pengecekan format naskah akhir.',
                'notula_bimbingan' => 'Format daftar pustaka, lampiran kuesioner, dan kesimpulan akhir dinyatakan siap Sidang Akhir.',
                'kendala' => null,
                'rencana_berikutnya' => 'Mendaftar Sidang Akhir dan menyerahkan artefak final.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab7_Ruth.pdf',
                    'Draf Logbook Bab 7 - Ruth Simanjuntak',
                    'Finalisasi kesimpulan dan kelengkapan naskah akhir.'
                ),
                'catatan_dosen' => 'Naskah final siap diujikan pada Sidang Akhir.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen2Profile->id,
                'verified_by_dosen_id' => $dosen2Profile->id,
            ]
        );

        // Kelompok 3 (Andreas Nababan & Maria Nainggolan): Sedang di tahap Seminar Proposal
        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir3->id, 'bab_progress' => 'BAB 1'],
            [
                'tanggal' => now()->subDays(16),
                'topik_progres' => 'Identifikasi Kebutuhan Pemantauan SLA Layanan TI',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 1'],
                'deskripsi_kegiatan' => 'Penyusunan latar belakang kebutuhan pemantauan SLA layanan TI dan perumusan masalah penelitian.',
                'notula_bimbingan' => 'Target indikator SLA ditentukan mencakup response time, resolution time, dan kepuasan pengguna.',
                'kendala' => null,
                'rencana_berikutnya' => 'Menyusun kajian literatur BI dan pemodelan data warehouse.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab1_Andreas.pdf',
                    'Draf Logbook Bab 1 - Andreas Nababan',
                    'Identifikasi kebutuhan pemantauan SLA layanan TI.'
                ),
                'catatan_dosen' => 'Rumusan masalah sudah jelas, lanjutkan Bab 2 dan Bab 3.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen6Profile->id,
                'verified_by_dosen_id' => $dosen6Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir3->id, 'bab_progress' => 'BAB 2'],
            [
                'tanggal' => now()->subDays(6),
                'topik_progres' => 'Kajian Literatur BI & Analisis Sumber Data Tiket',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 2', 'BAB 3'],
                'deskripsi_kegiatan' => 'Kajian literatur Business Intelligence dan analisis sumber data tiket layanan TI kampus.',
                'notula_bimbingan' => 'Sumber data tiket historis 2 tahun terakhir siap diekstrak ke skema star warehouse.',
                'kendala' => null,
                'rencana_berikutnya' => 'Melengkapi proposal formal untuk Seminar Proposal.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab2_3_Andreas.pdf',
                    'Draf Logbook Bab 2-3 - Andreas Nababan',
                    'Kajian literatur BI dan analisis sumber data tiket layanan TI.'
                ),
                'catatan_dosen' => 'Analisis sumber data disetujui sebagai dasar Seminar Proposal.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen5Profile->id,
                'verified_by_dosen_id' => $dosen5Profile->id,
            ]
        );

        // Kelompok 1 (Samuel Siahaan dkk): 4 notula disetujui (sempro, siap merge PDF), 1 revisi, 1 pending
        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Latar Belakang & Research Gap Deteksi Anomali'],
            [
                'tanggal' => now()->subDays(48),
                'bab_progress' => 'BAB 1',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 1'],
                'deskripsi_kegiatan' => 'Penyusunan latar belakang, rumusan masalah, tujuan, dan ruang lingkup deteksi anomali akses informasi akademik.',
                'notula_bimbingan' => 'Pembimbing mengarahkan agar ruang lingkup fokus pada log autentikasi dan akses layanan akademik internal IT Del.',
                'kendala' => null,
                'rencana_berikutnya' => 'Melanjutkan studi literatur algoritma deep learning di Bab 2.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab1_Samuel.pdf',
                    'Draf Logbook Bab 1 - Samuel Siahaan',
                    'Latar belakang dan research gap deteksi anomali akses.'
                ),
                'catatan_dosen' => 'Latar belakang dan research gap sudah tajam. Disetujui lanjut ke Bab 2.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen1Profile->id,
                'verified_by_dosen_id' => $dosen1Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Studi Literatur CNN vs Transformer Log Akses'],
            [
                'tanggal' => now()->subDays(40),
                'bab_progress' => 'BAB 2',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 2'],
                'deskripsi_kegiatan' => 'Kajian literatur komparasi algoritma CNN vs Transformer untuk klasifikasi lalu lintas akses sistem informasi.',
                'notula_bimbingan' => 'Minimal 15 jurnal bereputasi 5 tahun terakhir telah dirangkum dengan fokus metrik F1-Score untuk data imbalanced.',
                'kendala' => 'Keterbatasan akses jurnal IEEE terbaru untuk tahun terbit 2024-2026.',
                'rencana_berikutnya' => 'Melanjutkan perancangan alur diagram sistem metodologi Bab 3.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab2_Literature_Review.pdf',
                    'Draf Logbook Bab 2 - Samuel Siahaan',
                    'Studi literatur komparasi CNN vs Transformer pada log akses.'
                ),
                'catatan_dosen' => 'Format sitasi IEEE telah disetujui. Silakan lanjut ke Bab 3.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen1Profile->id,
                'verified_by_dosen_id' => $dosen1Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Pipeline Preprocessing Log & Pembagian Dataset 80:20'],
            [
                'tanggal' => now()->subDays(36),
                'bab_progress' => 'BAB 3',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 3'],
                'deskripsi_kegiatan' => 'Penyusunan arsitektur data pipeline preprocessing log akses, pembersihan noise, dan pembagian dataset rasio 80:20.',
                'notula_bimbingan' => 'Anonimisasi alamat IP dan NIM wajib dilakukan sebelum dataset dipakai pada proses pelatihan model.',
                'kendala' => 'Ketidakseimbangan kelas anomali pada dataset log internal.',
                'rencana_berikutnya' => 'Melakukan augmentasi teknik SMOTE dan uji coba training epoch awal.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab3_Metodologi_v2.pdf',
                    'Draf Logbook Bab 3 - Samuel Siahaan',
                    'Pipeline preprocessing log dan pembagian dataset 80:20.'
                ),
                'catatan_dosen' => 'Desain metodologi terstruktur dengan baik. Disetujui untuk implementasi coding.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen2Profile->id,
                'verified_by_dosen_id' => $dosen2Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Finalisasi Proposal & Simulasi Dataset Awal'],
            [
                'tanggal' => now()->subDays(34),
                'bab_progress' => 'BAB 3',
                'tahap_seminar' => 'sempro',
                'bab_progresses' => ['BAB 3'],
                'deskripsi_kegiatan' => 'Finalisasi draf proposal Seminar Proposal dan demo simulasi ekstraksi fitur log akses awal.',
                'notula_bimbingan' => 'Simulasi awal berjalan lancar; 4 notula Sempro terpenuhi dan kelompok diizinkan maju Seminar Proposal.',
                'kendala' => null,
                'rencana_berikutnya' => 'Mengunggah bundel pendaftaran Seminar Proposal dan menyiapkan slide presentasi.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Final_Proposal_Sempro_Samuel.pdf',
                    'Final Proposal Sempro - Samuel Siahaan',
                    'Finalisasi proposal dan simulasi dataset awal.'
                ),
                'catatan_dosen' => 'Siap maju Seminar Proposal. Pertahankan konsistensi eksperimen.',
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'disetujui',
                'dosen_id' => $dosen1Profile->id,
                'verified_by_dosen_id' => $dosen1Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Desain Eksperimen CNN 1D + BiLSTM'],
            [
                'tanggal' => now()->subDays(5),
                'bab_progress' => 'BAB 4',
                'tahap_seminar' => 'ta_1',
                'bab_progresses' => ['BAB 4'],
                'deskripsi_kegiatan' => 'Perancangan desain eksperimen dan arsitektur model CNN 1D + BiLSTM serta skenario evaluasi akurasi, precision, recall, dan F1-Score.',
                'notula_bimbingan' => 'Pembimbing meminta penambahan rincian stratified k-fold cross-validation pada subbab 4.2 sebelum disetujui.',
                'kendala' => 'Penyesuaian parameter arsitektur untuk data log yang tidak seimbang.',
                'rencana_berikutnya' => 'Menyempurnakan diagram rancangan eksperimen sebelum Seminar TA 1.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Draf_Bab4_Model_v3.pdf',
                    'Draf Logbook Bab 4 (v3) - Samuel Siahaan',
                    'Desain eksperimen arsitektur model CNN 1D + BiLSTM.'
                ),
                'catatan_dosen' => 'Perjelas skenario pengujian cross-validation pada subbab 4.2.',
                'file_revisi_dosen' => $this->ensureSampleProposalPdf(
                    'uploads/revisi/Revisi_Dosen_Bab4_CHP.pdf',
                    'Revisi Dosen Pembimbing - Bab 4 (CHP)',
                    'Catatan evaluasi cross-validation subbab 4.2 dari Dosen Pembimbing.'
                ),
                'status_verifikasi' => 'revisi',
                'dosen_id' => $dosen1Profile->id,
                'verified_by_dosen_id' => $dosen1Profile->id,
            ]
        );

        Logbook::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_progres' => 'Evaluasi Hyperparameter & Confusion Matrix Awal'],
            [
                'tanggal' => now()->subDays(1),
                'bab_progress' => null,
                'tahap_seminar' => 'ta_1',
                'bab_progresses' => null,
                'deskripsi_kegiatan' => 'Eksperimen awal tuning learning rate dan ukuran batch untuk menurunkan false positive pada deteksi anomali.',
                'notula_bimbingan' => 'Learning rate 0.001 dengan dropout 0.3 menghasilkan F1-Score awal 0.89; menunggu verifikasi hasil uji oleh pembimbing.',
                'kendala' => 'Waktu training per fold cukup panjang pada GPU terbatas.',
                'rencana_berikutnya' => 'Menyiapkan grafik kurva loss dan perbandingan baseline.',
                'file_dokumen_mhs' => $this->ensureSampleProposalPdf(
                    'uploads/logbooks/Evaluasi_Hyperparameter_Samuel.pdf',
                    'Evaluasi Hyperparameter - Samuel Siahaan',
                    'Eksperimen awal tuning learning rate dan confusion matrix.'
                ),
                'catatan_dosen' => null,
                'file_revisi_dosen' => null,
                'status_verifikasi' => 'pending',
                'dosen_id' => $dosen1Profile->id,
                'verified_by_dosen_id' => null,
            ]
        );

        JanjiBimbingan::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_pembahasan' => 'Evaluasi Hasil Revisi Confusion Matrix Bab 4 & Kesiapan Seminar TA'],
            [
                'dosen_id' => $dosen1Profile->id,
                'inisiator' => 'mahasiswa',
                'tanggal_waktu' => now()->addDays(3)->setTime(10, 0),
                'metode' => 'offline',
                'lokasi_atau_link' => null, // Lokasi opsional sebelum ruangan di-booking lewat BAAK Fakultas
                'status' => 'menunggu_persetujuan',
                'alasan_penolakan' => null,
            ]
        );

        JanjiBimbingan::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_pembahasan' => 'Verifikasi Format Penulisan Naskah Bab 1 s/d 4'],
            [
                'dosen_id' => $dosen2Profile->id,
                'inisiator' => 'dosen',
                'tanggal_waktu' => now()->subDays(7)->setTime(14, 0),
                'metode' => 'online',
                'lokasi_atau_link' => 'https://zoom.us/j/itdel-fite-dosen2',
                'status' => 'disetujui',
                'alasan_penolakan' => null,
                'catatan_hasil' => null,
            ]
        );

        JanjiBimbingan::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'topik_pembahasan' => 'Diskusi Perancangan Diagram Metodologi dan Dataset Log Bab 3'],
            [
                'dosen_id' => $dosen1Profile->id,
                'inisiator' => 'mahasiswa',
                'tanggal_waktu' => now()->subDays(18)->setTime(13, 30),
                'metode' => 'offline',
                'lokasi_atau_link' => 'Ruang Dosen Gedung 5 Lantai 1 (GD 512)',
                'status' => 'selesai',
                'alasan_penolakan' => null,
                'catatan_hasil' => 'Mahasiswa telah memaparkan alur diagram metodologi. Disetujui melanjutkan ke tahap preprocessing sebelum implementasi coding model.',
            ]
        );

        // Ujian Kelompok 1 — Sempro (Lulus & Terkunci) & Seminar TA 1 (Terjadwal)
        UjianTa::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'jenis_ujian' => 'seminar_proposal'],
            [
                'file_persyaratan' => $this->ensureSampleProposalPdf(
                    'uploads/persyaratan/Bundel_Sempro_12S22004.pdf',
                    'Naskah Seminar Proposal - Samuel Siahaan (12S22004)'
                ),
                'status_dokumen' => 'berkas_lengkap',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'persetujuan_pembimbing_1' => 'diizinkan',
                'persetujuan_pembimbing_2' => 'diizinkan',
                'verified_by_ta_id' => $userDosen1->id,
                'catatan_verifikasi_ta' => 'Berkas Seminar Proposal dinyatakan lengkap & valid.',
                'tanggal_ujian' => now()->subDays(35)->toDateString(),
                'dosen_penguji_1_id' => $dosen5Profile->id,
                'dosen_penguji_2_id' => $dosen3Profile->id,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'ruangan' => 'Ruang Sidang FITE GD 514',
                'status_ujian' => 'lulus',
                'is_hasil_terkunci' => true,
                'nilai_angka' => 86.50,
                'nilai_huruf' => 'A',
                'status_revisi' => 'tidak_ada',
                'batch_pengajuan' => 1,
            ]
        );

        UjianTa::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir->id, 'jenis_ujian' => 'seminar_ta_1'],
            [
                'file_persyaratan' => $this->ensureSampleProposalPdf(
                    'uploads/persyaratan/Bundel_Seminar_TA_12S22004.pdf',
                    'Naskah Seminar TA 1 - Samuel Siahaan (12S22004)'
                ),
                'status_dokumen' => 'berkas_lengkap',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'persetujuan_pembimbing_1' => 'diizinkan',
                'persetujuan_pembimbing_2' => 'diizinkan',
                'verified_by_ta_id' => $userDosen1->id,
                'catatan_verifikasi_ta' => 'Semua berkas fisik dan digital telah diperiksa lengkap & valid oleh Koordinator TA FITE.',
                'tanggal_ujian' => now()->addDays(8)->toDateString(),
                'dosen_penguji_1_id' => $dosen5Profile->id,
                'dosen_penguji_2_id' => $dosen3Profile->id,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'ruangan' => 'Ruang Sidang FITE GD 514',
                'link_zoom' => 'https://zoom.us/j/itdel-sidang-fite1',
                'status_ujian' => 'terjadwal',
                'is_hasil_terkunci' => false,
                'status_revisi' => 'tidak_ada',
                'tingkat_revisi' => null,
                'batch_pengajuan' => 1,
            ]
        );

        // Ujian Kelompok 2 (Ruth Simanjuntak) — Seluruh 4 tahap Lulus & Terkunci
        $ruthExams = [
            ['jenis' => 'seminar_proposal', 'days_ago' => 85, 'file' => 'Bundel_Sempro_12S22020.pdf', 'label' => 'Naskah Seminar Proposal - Ruth Simanjuntak (12S22020)'],
            ['jenis' => 'seminar_ta_1', 'days_ago' => 55, 'file' => 'Bundel_TA1_12S22020.pdf', 'label' => 'Naskah Seminar TA 1 - Ruth Simanjuntak (12S22020)'],
            ['jenis' => 'seminar_hasil', 'days_ago' => 30, 'file' => 'Bundel_Semhas_12S22020.pdf', 'label' => 'Naskah Seminar Hasil - Ruth Simanjuntak (12S22020)'],
            ['jenis' => 'seminar_skripsi', 'days_ago' => 12, 'file' => 'Bundel_Sidang_12S22020.pdf', 'label' => 'Naskah Sidang Akhir - Ruth Simanjuntak (12S22020)'],
        ];
        foreach ($ruthExams as $rExam) {
            UjianTa::updateOrCreate(
                ['tugas_akhir_id' => $tugasAkhir2->id, 'jenis_ujian' => $rExam['jenis']],
                [
                    'file_persyaratan' => $this->ensureSampleProposalPdf(
                        'uploads/persyaratan/' . $rExam['file'],
                        $rExam['label']
                    ),
                    'status_dokumen' => 'berkas_lengkap',
                    'status_persetujuan_pembimbing' => 'diizinkan',
                    'persetujuan_pembimbing_1' => 'diizinkan',
                    'persetujuan_pembimbing_2' => 'diizinkan',
                    'verified_by_ta_id' => $userDosen1->id,
                    'catatan_verifikasi_ta' => 'Seluruh berkas telah lengkap dan terverifikasi.',
                    'tanggal_ujian' => now()->subDays($rExam['days_ago'])->toDateString(),
                    'dosen_penguji_1_id' => $dosen5Profile->id,
                    'dosen_penguji_2_id' => $dosen6Profile->id,
                    'jam_mulai' => '10:00:00',
                    'jam_selesai' => '12:00:00',
                    'ruangan' => 'Ruang Sidang FITE GD 515',
                    'status_ujian' => 'lulus',
                    'is_hasil_terkunci' => true,
                    'nilai_angka' => 88.00,
                    'nilai_huruf' => 'A',
                    'status_revisi' => 'tidak_ada',
                    'tingkat_revisi' => null,
                    'batch_pengajuan' => 1,
                ]
            );
        }

        // Ujian Kelompok 3 (Andreas Nababan & Maria Nainggolan: Chandro HANYA Koordinator TA, bukan pembimbing tim)
        UjianTa::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir3->id, 'jenis_ujian' => 'seminar_proposal'],
            [
                'file_persyaratan' => $this->ensureSampleProposalPdf(
                    'uploads/persyaratan/Bundel_Sempro_12S22031.pdf',
                    'Naskah Seminar Proposal - Andreas Nababan (12S22031)'
                ),
                'status_dokumen' => 'menunggu_verifikasi',
                'status_persetujuan_pembimbing' => 'menunggu_verifikasi',
                'batch_pengajuan' => 1,
                'status_ujian' => 'diajukan',
            ]
        );

        // Ujian Kelompok 5 (Gabriel Manullang): Demo Revisi Multi-Pihak (P1 setuju, P2 perlu perbaikan, Pembimbing menunggu)
        UjianTa::updateOrCreate(
            ['tugas_akhir_id' => $taRevisi->id, 'jenis_ujian' => UjianTa::JENIS_UJIAN_SEMHAS],
            [
                'file_persyaratan' => $this->ensureSampleProposalPdf(
                    'uploads/persyaratan/semhas-12S22045.pdf',
                    'Naskah Seminar Hasil - Gabriel Manullang'
                ),
                'status_dokumen' => 'berkas_lengkap',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'persetujuan_pembimbing_1' => 'diizinkan',
                'persetujuan_pembimbing_2' => 'diizinkan',
                'verified_by_ta_id' => $userDosen1->id,
                'catatan_verifikasi_ta' => 'Berkas Seminar Hasil lengkap dan valid.',
                'tanggal_ujian' => now()->subDays(4)->toDateString(),
                'dosen_penguji_1_id' => $dosen5Profile->id,
                'dosen_penguji_2_id' => $dosen6Profile->id,
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'ruangan' => 'Ruang Sidang FITE GD 516',
                'status_ujian' => 'revisi',
                'is_hasil_terkunci' => false,
                'nilai_angka' => 82.00,
                'nilai_huruf' => 'AB',
                'tingkat_revisi' => 'minor',
                'catatan_revisi_penguji' => 'Lengkapi perbandingan model baseline dan perjelas error analysis.',
                'status_revisi' => 'menunggu_verifikasi_revisi',
                'file_revisi_mahasiswa' => $this->ensureSampleProposalPdf(
                    'uploads/revisi/revisi-semhas-12S22045.pdf',
                    'Dokumen Revisi Seminar Hasil - Gabriel Manullang'
                ),
                'acc_revisi_penguji_1' => 'disetujui',
                'catatan_revisi_penguji_1' => 'Perbaikan analisis evaluasi sudah sesuai.',
                'acc_revisi_penguji_2' => 'perlu_perbaikan',
                'catatan_revisi_penguji_2' => 'Lengkapi tabel perbandingan baseline pada Bab 5.',
                'acc_revisi_pembimbing' => 'menunggu',
                'batch_pengajuan' => 1,
            ]
        );

        // Ujian Kelompok 6 (Hanna Siahaan): Sidang Akhir Lulus Final, menunggu Clear Perpustakaan (Fase 4)
        UjianTa::updateOrCreate(
            ['tugas_akhir_id' => $taSiapArsip->id, 'jenis_ujian' => UjianTa::JENIS_UJIAN_SIDANG_AKHIR],
            [
                'file_persyaratan' => $this->ensureSampleProposalPdf(
                    'uploads/persyaratan/sidang-12S22048.pdf',
                    'Naskah Sidang Akhir - Hanna Siahaan'
                ),
                'status_dokumen' => 'berkas_lengkap',
                'status_persetujuan_pembimbing' => 'diizinkan',
                'persetujuan_pembimbing_1' => 'diizinkan',
                'persetujuan_pembimbing_2' => 'diizinkan',
                'verified_by_ta_id' => $userDosen1->id,
                'tanggal_ujian' => now()->subDays(2)->toDateString(),
                'dosen_penguji_1_id' => $dosen8Profile->id,
                'dosen_penguji_2_id' => $dosen9Profile->id,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'ruangan' => 'Ruang Sidang FITE GD 517',
                'status_ujian' => 'lulus',
                'is_hasil_terkunci' => true,
                'nilai_angka' => 87.50,
                'nilai_huruf' => 'A',
                'status_revisi' => 'tidak_ada',
                'batch_pengajuan' => 1,
            ]
        );

        // Arsip Tugas Akhir Terverifikasi Clear & Final Perpustakaan (terkait tugas_akhir_id — anti-duplikasi Fase 4)
        ArsipTugasAkhir::updateOrCreate(
            ['tugas_akhir_id' => $tugasAkhir2->id],
            [
                'judul' => $tugasAkhir2->judul,
                'penulis' => 'Ruth Simanjuntak',
                'nim' => '12S22020',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_lulus' => 2026,
                'nama_dospem_1' => 'Humasak Tommy Argo Simanjuntak, S.T., M.ISD.',
                'nama_dospem_2' => 'Junita Amalia, S.Pd., M.Si.',
                'kata_kunci' => 'NIST CSF, Keamanan Siber, Tata Kelola TI, PDP',
                'abstrak' => $tugasAkhir2->abstrak,
                'file_dokumen' => $this->ensureSampleProposalPdf(
                    'uploads/arsip/Naskah_TA_12S22020_Ruth.pdf',
                    'Naskah Final TA - Evaluasi Keamanan Siber NIST CSF'
                ),
                'perpustakaan_clear_at' => $tugasAkhir2->perpustakaan_clear_at,
                'uploaded_by_user_id' => $userTA->id,
            ]
        );

        // Arsip Tugas Akhir Alumni S1 Sistem Informasi (Legacy NULL tugas_akhir_id)
        ArsipTugasAkhir::updateOrCreate(
            ['nim' => '12S20011'],
            [
                'tugas_akhir_id' => null,
                'judul' => 'Sistem Pendukung Keputusan Manajemen Wisata Danau Toba Berbasis Data Pengunjung',
                'penulis' => 'Grace Hutapea',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_lulus' => 2025,
                'nama_dospem_1' => 'Chandro Pardede, S.Kom., M.Sc.',
                'nama_dospem_2' => 'Humasak Tommy Argo Simanjuntak, S.T., M.ISD.',
                'kata_kunci' => 'SPK, Pariwisata, Danau Toba, Analitik',
                'abstrak' => 'Penelitian ini merancang sistem pendukung keputusan untuk memetakan pola kunjungan wisata dan rekomendasi pengembangan destinasi Danau Toba.',
                'file_dokumen' => $this->ensureSampleProposalPdf(
                    'uploads/arsip/Naskah_TA_12S20011_Grace.pdf',
                    'Naskah Final TA - SPK Manajemen Wisata Danau Toba'
                ),
                'perpustakaan_clear_at' => now()->subMonths(6),
                'uploaded_by_user_id' => $userTA->id,
            ]
        );

        ArsipTugasAkhir::updateOrCreate(
            ['nim' => '12S20042'],
            [
                'tugas_akhir_id' => null,
                'judul' => 'Implementasi Microservices Architecture pada Platform E-Commerce Produk Pertanian Toba',
                'penulis' => 'Bona Manurung',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_lulus' => 2024,
                'nama_dospem_1' => 'Humasak Tommy Argo Simanjuntak, S.T., M.ISD.',
                'nama_dospem_2' => 'Rosni R. Lumbantoruan, M.ISD., Ph.D.',
                'kata_kunci' => 'Microservices, Docker, Kafka, E-Commerce',
                'abstrak' => 'Membangun arsitektur backend terdistribusi untuk mengatasi lonjakan beban transaksi produk UMKM kopi dan andaliman Toba.',
                'file_dokumen' => $this->ensureSampleProposalPdf(
                    'uploads/arsip/Naskah_TA_12S20042_Bona.pdf',
                    'Naskah Final TA - Microservices E-Commerce Pertanian Toba'
                ),
                'perpustakaan_clear_at' => now()->subYear(),
                'uploaded_by_user_id' => $userTA->id,
            ]
        );

        ArsipTugasAkhir::updateOrCreate(
            ['nim' => '12S20005'],
            [
                'tugas_akhir_id' => null,
                'judul' => 'Perancangan Enterprise Architecture Sistem Rantai Pasok Koperasi Kopi Menggunakan TOGAF ADM',
                'penulis' => 'Tulus Simanjuntak',
                'prodi' => 'S1 Sistem Informasi',
                'tahun_lulus' => 2024,
                'nama_dospem_1' => 'Parmonangan Rotua Togatorop, S.Kom., M.T.I.',
                'nama_dospem_2' => 'Samuel Indra Gunawan Situmeang, S.T.I., M.Sc.',
                'kata_kunci' => 'TOGAF ADM, Enterprise Architecture, UMKM',
                'abstrak' => 'Menyusun cetak biru arsitektur bisnis, data, aplikasi, dan teknologi untuk digitalisasi proses pengadaan koperasi kopi kawasan Toba.',
                'file_dokumen' => $this->ensureSampleProposalPdf(
                    'uploads/arsip/Naskah_TA_12S20005_Tulus.pdf',
                    'Naskah Final TA - Enterprise Architecture TOGAF ADM'
                ),
                'perpustakaan_clear_at' => now()->subYear(),
                'uploaded_by_user_id' => $userTA->id,
            ]
        );

        // =========================================================
        // 9. Topik TA, Enrollment, & Proposal Topik Ruang TA 2026/2027 (S1 SI)
        // Mendistribusikan seluruh 10 dosen S1 Sistem Informasi pada topik aktif.
        // =========================================================
        foreach ([
            $mhsTopikProfile,
            $mhsTopik2Profile,
            $mhsSi1Profile,
            $mhsSi2Profile,
            $mhsSi3Profile,
            $mhsSi4Profile,
        ] as $mhsEnrolled2627) {
            BatchEnrollment::updateOrCreate(
                ['batch_ta_id' => $batch2627->id, 'mahasiswa_id' => $mhsEnrolled2627->id],
                ['enrolled_at' => now()->subDays(5)]
            );
        }

        // Topik 1 (Humasak & Sarah — S1 SI: Dipublikasikan, Tahap 1 Belum)
        $topik1 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Analisis Kematangan Tata Kelola TI Menggunakan Kerangka Kerja COBIT 2019 pada UMKM Kawasan Toba'],
            [
                'batch_ta_id' => $batch2627->id,
                'dosen_id' => $dosen2Profile->id,
                'deskripsi' => 'Penelitian ini berfokus pada penilaian maturity level proses bisnis dan tata kelola teknologi informasi UMKM lokal sekitar kawasan Danau Toba untuk akselerasi transformasi digital.',
                'bidang' => 'Tata Kelola TI & Enterprise Architecture',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'dipublikasikan',
                'tahap1_selesai' => false,
            ]
        );
        $topik1->dosens()->sync([
            $dosen2Profile->id => ['urutan' => 1],
            $dosen8Profile->id => ['urutan' => 2],
        ]);

        // Topik 2 (Humasak & Susi — S1 SI: Dipublikasikan, Tahap 1 Selesai)
        $topik2 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Rancang Bangun Sistem Enterprise Resource Planning (ERP) Modul Pengadaan Berbasis Odoo untuk Koperasi Kopi Toba'],
            [
                'batch_ta_id' => $batch2627->id,
                'dosen_id' => $dosen2Profile->id,
                'deskripsi' => 'Mengembangkan modul custom rantai pasok dan pengadaan bahan baku green beans kopi arabika & robusta Toba terintegrasi akuntansi.',
                'bidang' => 'Enterprise Systems',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'dipublikasikan',
                'tahap1_selesai' => true,
            ]
        );
        $topik2->dosens()->sync([
            $dosen2Profile->id => ['urutan' => 1],
            $dosen9Profile->id => ['urutan' => 2],
        ]);

        // Topik 3 (Chandro & Junita — S1 SI: Dipublikasikan, Tahap 1 Selesai)
        $topik3 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Audit Risiko Keamanan Informasi dan Evaluasi Kontrol Akses Sistem Akademik Menggunakan ISO/IEC 27001'],
            [
                'batch_ta_id' => $batch2627->id,
                'dosen_id' => $dosen1Profile->id,
                'deskripsi' => 'Analisis celah keamanan informasi, manajemen risiko, dan kepatuhan kontrol akses sistem informasi akademik perguruan tinggi.',
                'bidang' => 'Keamanan Informasi & Audit TI',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'dipublikasikan',
                'tahap1_selesai' => true,
            ]
        );
        $topik3->dosens()->sync([
            $dosen1Profile->id => ['urutan' => 1],
            $dosen3Profile->id => ['urutan' => 2],
        ]);

        // Topik 4 (Samuel & Tennov — S1 SI: Draft)
        $topik4 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Optimasi Kinerja Gudang Data dan Integrasi ETL Multi-Sumber untuk Analitik Akademik Perguruan Tinggi'],
            [
                'batch_ta_id' => $batch2627->id,
                'dosen_id' => $dosen4Profile->id,
                'deskripsi' => 'Eksperimen arsitektur skema star-galaxy dan indexing basis data analitik untuk mendukung dashboard pengambilan keputusan akademik.',
                'bidang' => 'Data Engineering & Analitik',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'draft',
                'tahap1_selesai' => false,
            ]
        );
        $topik4->dosens()->sync([
            $dosen4Profile->id => ['urutan' => 1],
            $dosen10Profile->id => ['urutan' => 2],
        ]);

        // Topik 5 (Rosni, Parmonangan, & Mario — S1 SI: Dipublikasikan)
        $topik5 = TopikTa::updateOrCreate(
            ['judul_topik' => 'Analisis Adopsi Teknologi dan Evaluasi User Experience Sistem Informasi Akademik Menggunakan Model UTAUT2'],
            [
                'batch_ta_id' => $batch2627->id,
                'dosen_id' => $dosen5Profile->id,
                'deskripsi' => 'Pengujian faktor penerimaan pengguna dan perbaikan pengalaman antarmuka sistem akademik berbasis survei empiris dan usability testing.',
                'bidang' => 'Human-Computer Interaction & Adoption',
                'prodi' => 'S1 Sistem Informasi',
                'kuota' => 99,
                'status' => 'dipublikasikan',
                'tahap1_selesai' => false,
            ]
        );
        $topik5->dosens()->sync([
            $dosen5Profile->id => ['urutan' => 1],
            $dosen6Profile->id => ['urutan' => 2],
            $dosen7Profile->id => ['urutan' => 3],
        ]);

        // Proposal 1: Mahasiswa Willem Sinaga (Topik Dosen + 3 Kandidat)
        $proposal2627_1 = ProposalTa::updateOrCreate(
            ['topik_ta_id' => $topik1->id, 'mahasiswa_id' => $mhsTopik2Profile->id],
            [
                'batch_ta_id' => $batch2627->id,
                'sumber_topik' => ProposalTa::SUMBER_DOSEN,
                'attempt' => 1,
                'judul_proposal' => 'Penerapan Domain EDM dan APO COBIT 2019 pada Digitalisasi UMKM Produk Olahan Kopi',
                'link_ecourse' => 'https://ecourse.del.ac.id/mod/assign/view.php?id=1204',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-topik-cobit-umkm-kopi.pdf',
                    'Proposal Topik - COBIT 2019 Digitalisasi UMKM Produk Olahan Kopi'
                ),
                'ringkasan' => 'Proposal telah disiapkan dengan instrumen kuesioner awal.',
                'status' => 'diajukan',
            ]
        );
        $proposal2627_1->anggota()->sync([
            $mhsTopik2Profile->id => ['peran' => 'ketua'],
        ]);
        foreach ([$dosen2Profile->id => 1, $dosen8Profile->id => 2, $dosen9Profile->id => 3] as $kandidatDosenId => $urutan) {
            ProposalKandidatDosen::updateOrCreate(
                ['proposal_ta_id' => $proposal2627_1->id, 'urutan' => $urutan],
                ['dosen_id' => $kandidatDosenId, 'status' => ProposalKandidatDosen::STATUS_MENUNGGU]
            );
        }

        // Proposal 2: Mahasiswa Nia Silalahi (Topik Dosen + 3 Kandidat)
        $proposal2627_2 = ProposalTa::updateOrCreate(
            ['topik_ta_id' => $topik3->id, 'mahasiswa_id' => $mhsTopikProfile->id],
            [
                'batch_ta_id' => $batch2627->id,
                'sumber_topik' => ProposalTa::SUMBER_DOSEN,
                'attempt' => 1,
                'judul_proposal' => 'Evaluasi Kepatuhan Kontrol Akses Sistem Akademik Menggunakan Kerangka ISO/IEC 27001 Annex A',
                'link_ecourse' => 'https://ecourse.del.ac.id/mod/assign/view.php?id=1205',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-topik-iso27001-si.pdf',
                    'Proposal Topik - Evaluasi Kontrol Akses ISO/IEC 27001 Annex A'
                ),
                'ringkasan' => 'Menggunakan pemetaan risiko kontrol akses berbasis peran dan audit log aplikasi kampus.',
                'status' => 'diajukan',
            ]
        );
        $proposal2627_2->anggota()->sync([
            $mhsTopikProfile->id => ['peran' => 'ketua'],
        ]);
        foreach ([$dosen1Profile->id => 1, $dosen3Profile->id => 2, $dosen5Profile->id => 3] as $kandidatDosenId => $urutan) {
            ProposalKandidatDosen::updateOrCreate(
                ['proposal_ta_id' => $proposal2627_2->id, 'urutan' => $urutan],
                ['dosen_id' => $kandidatDosenId, 'status' => ProposalKandidatDosen::STATUS_MENUNGGU]
            );
        }

        // Proposal 3: Kelompok Topik Buatan Sendiri (Mandiri) + 3 Kandidat (Simulasi Ronde 1 ditolak -> lanjut Ronde 2)
        $proposalMandiri = ProposalTa::updateOrCreate(
            [
                'batch_ta_id' => $batch2627->id,
                'mahasiswa_id' => $mhsSi1Profile->id,
                'sumber_topik' => ProposalTa::SUMBER_MANDIRI,
            ],
            [
                'topik_ta_id' => null,
                'attempt' => 1,
                'judul_proposal' => 'Sistem Rekomendasi Jalur Wisata Berkelanjutan Berbasis Graph Neural Network di Kawasan Kaldera Toba',
                'file_proposal' => $this->ensureSampleProposalPdf(
                    'proposals/proposal-mandiri-gnn-toba.pdf',
                    'Proposal Topik Mandiri - Rekomendasi Wisata GNN Kaldera Toba'
                ),
                'ringkasan' => 'Topik mandiri kelompok yang memodelkan graf destinasi wisata dan kapasitas lingkungan berbasis GNN.',
                'status' => ProposalTa::STATUS_DIAJUKAN,
            ]
        );
        $proposalMandiri->anggota()->sync([
            $mhsSi1Profile->id => ['peran' => 'ketua'],
            $mhsSi2Profile->id => ['peran' => 'anggota'],
        ]);
        ProposalKandidatDosen::updateOrCreate(
            ['proposal_ta_id' => $proposalMandiri->id, 'urutan' => 1],
            [
                'dosen_id' => $dosen5Profile->id,
                'status' => ProposalKandidatDosen::STATUS_DITOLAK,
                'catatan_review' => 'Kuota riset topik graf semester ini sedang penuh.',
                'reviewed_at' => now()->subHours(5),
            ]
        );
        ProposalKandidatDosen::updateOrCreate(
            ['proposal_ta_id' => $proposalMandiri->id, 'urutan' => 2],
            [
                'dosen_id' => $dosen6Profile->id,
                'status' => ProposalKandidatDosen::STATUS_MENUNGGU,
                'catatan_review' => null,
                'reviewed_at' => null,
            ]
        );
        ProposalKandidatDosen::updateOrCreate(
            ['proposal_ta_id' => $proposalMandiri->id, 'urutan' => 3],
            [
                'dosen_id' => $dosen7Profile->id,
                'status' => ProposalKandidatDosen::STATUS_MENUNGGU,
                'catatan_review' => null,
                'reviewed_at' => null,
            ]
        );

        // Mahasiswa TA Baru (Belum Enroll ke Ruang TA manapun — untuk demo alur enroll dari awal)
        $mhsBaruUser = User::updateOrCreate(
            ['email' => 'mhs.baru@students.del.ac.id'],
            [
                'name' => 'Bintang Sihombing',
                'password' => Hash::make('password'),
                'role' => 'mahasiswa',
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsBaruUser->id],
            [
                'nim' => '12S23035',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        // Mahasiswa TA Sudah Enroll ke Ruang TA 2026/2027, tetapi Belum Mengajukan Proposal Topik
        $mhsEnrolledUser = User::updateOrCreate(
            ['email' => 'mhs.enrolled@students.del.ac.id'],
            [
                'name' => 'Clara Hutagalung',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        $mhsEnrolledProfile = MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsEnrolledUser->id],
            [
                'nim' => '12S23036',
                'prodi' => 'S1 Sistem Informasi',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );
        BatchEnrollment::updateOrCreate(
            ['batch_ta_id' => $batch2627->id, 'mahasiswa_id' => $mhsEnrolledProfile->id],
            ['enrolled_at' => now()->subDays(2)]
        );

        // =========================================================
        // 9. Demo Isolasi Multi-Prodi FITE (S1 Informatika, S1 Teknik Elektro, & Non-TA Tingkat 3)
        // =========================================================
        $userKoorIf = User::updateOrCreate(
            ['email' => 'koor.if@del.ac.id'],
            [
                'name' => 'Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech.',
                'password' => $defaultPassword,
                'role' => 'dosen',
                'email_verified_at' => now(),
            ]
        );
        $koorIfProfile = DosenProfile::updateOrCreate(
            ['user_id' => $userKoorIf->id],
            [
                'nidn' => '0112038201',
                'kode_dosen' => 'AMS',
                'prodi' => 'S1 Informatika',
                'is_koordinator_ta' => true,
            ]
        );

        $batchIf2627 = BatchTa::firstOrCreate(
            ['tahun_ajaran' => '2026/2027', 'nama' => 'Tugas Akhir (TA) IF 2026/2027'],
            [
                'prodi' => 'S1 Informatika',
                'deskripsi' => 'Ruang pelaksanaan Tugas Akhir Prodi S1 Informatika FITE Tahun Ajaran 2026/2027.',
                'enroll_key' => 'TA2627-IF01',
                'created_by' => $userKoorIf->id,
                'min_notula_sempro' => 4,
                'min_notula_ta1' => 8,
                'min_notula_semhas' => 8,
                'min_notula_sidang' => 8,
                'ronde_aktif' => BatchTa::RONDE_1,
                'ronde_mulai_at' => now()->subHours(2),
                'ronde_selesai_at' => now()->addHours(22),
            ]
        );

        BatchDosenQuota::updateOrCreate(
            ['batch_ta_id' => $batchIf2627->id, 'dosen_id' => $koorIfProfile->id],
            ['kuota_maks' => 5, 'sisa_kuota' => 5]
        );
        BatchDosenQuota::updateOrCreate(
            ['batch_ta_id' => $batchIf2627->id, 'dosen_id' => $dosen7Profile->id],
            ['kuota_maks' => 4, 'sisa_kuota' => 4]
        );

        $topikIf = TopikTa::updateOrCreate(
            ['judul_topik' => 'Optimasi Deteksi Anomali Jaringan Berbasis Deep Learning'],
            [
                'batch_ta_id' => $batchIf2627->id,
                'dosen_id' => $koorIfProfile->id,
                'deskripsi' => 'Eksplorasi model deep learning ringan untuk mendeteksi anomali lalu lintas jaringan secara real-time.',
                'bidang' => 'Cybersecurity & AI',
                'prodi' => 'S1 Informatika',
                'kuota' => 3,
                'status' => 'dipublikasikan',
                'tahap1_selesai' => false,
            ]
        );
        $topikIf->dosens()->sync([
            $koorIfProfile->id => ['urutan' => 1],
            $dosen7Profile->id => ['urutan' => 2],
        ]);

        // Mahasiswa TA S1 Informatika (belum enroll)
        $mhsIfUser = User::updateOrCreate(
            ['email' => 'mhs.if@students.del.ac.id'],
            [
                'name' => 'Kevin Manurung',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsIfUser->id],
            [
                'nim' => '11S23001',
                'prodi' => 'S1 Informatika',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        // Mahasiswa TA S1 Teknik Elektro (belum enroll; belum ada ruang TE terbuka)
        $mhsTeUser = User::updateOrCreate(
            ['email' => 'mhs.te@students.del.ac.id'],
            [
                'name' => 'Dodi Pasaribu',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsTeUser->id],
            [
                'nim' => '14S23001',
                'prodi' => 'S1 Teknik Elektro',
                'angkatan' => 2023,
                'is_ta' => true,
            ]
        );

        // Mahasiswa Non-TA / Tingkat 3 ke bawah (S1 Informatika, is_ta = false)
        $mhsTingkat3User = User::updateOrCreate(
            ['email' => 'mhs.tingkat3@students.del.ac.id'],
            [
                'name' => 'Lukas Nainggolan',
                'password' => $defaultPassword,
                'role' => 'mahasiswa',
                'email_verified_at' => now(),
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsTingkat3User->id],
            [
                'nim' => '11S24010',
                'prodi' => 'S1 Informatika',
                'angkatan' => 2024,
                'is_ta' => false,
            ]
        );

        // Contoh notifikasi in-app (idempoten: hanya dibuat jika user belum punya notifikasi)
        $notifKoorSi = User::where('email', 'dosen1@del.ac.id')->first();
        if ($notifKoorSi && $notifKoorSi->notifications()->count() === 0) {
            $notifKoorSi->notify(new \App\Notifications\AcademicStatusNotification(
                'Pengajuan janji bimbingan baru',
                'Samuel Siahaan dkk mengajukan bimbingan pada 31 Dec 2026 pukul 10:00 WIB.',
                route('bimbingan.index', [], false)
            ));
            $notifKoorSi->notify(new \App\Notifications\AcademicStatusNotification(
                'Proposal topik menunggu tinjauan',
                'Ada proposal topik baru pada ruang Tugas Akhir (TA) 2026/2027.',
                route('koordinator.batch-ta.seleksi.index', $batch2627, false)
            ));
            $notifKoorSi->notifications()->oldest()->first()?->markAsRead();
        }

        $notifMhsTa = User::where('email', 'mhs.ta@students.del.ac.id')->first();
        if ($notifMhsTa && $notifMhsTa->notifications()->count() === 0) {
            $notifMhsTa->notify(new \App\Notifications\AcademicStatusNotification(
                'Catatan logbook diperbarui',
                'Dosen pembimbing telah meninjau entri notula bimbingan Anda.',
                route('logbook.index', [], false)
            ));
            $notifMhsTa->notify(new \App\Notifications\AcademicStatusNotification(
                'Jadwal seminar telah diterbitkan',
                'Silakan periksa jadwal dan ruangan Seminar & Ujian TA Anda.',
                route('ujian.index', [], false)
            ));
            $notifMhsTa->notifications()->oldest()->first()?->markAsRead();
        }
    }

    private function ensureSampleProposalPdf(
        string $path,
        string $title,
        string $subtitle = 'Dokumen contoh FITE IT Del untuk pengujian lokal.'
    ): string {
        if (! Storage::disk('public')->exists($path)) {
            $sanitize = static fn (string $text): string => str_replace(
                ['\\', '(', ')'],
                ['\\\\', '\\(', '\\)'],
                preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? ''
            );
            $safeTitle = $sanitize($title !== '' ? $title : 'Dokumen Contoh');
            $safeSubtitle = $sanitize($subtitle);
            $stream = "BT\n/F1 14 Tf\n50 760 Td\n({$safeTitle}) Tj\n0 -28 Td\n/F1 11 Tf\n({$safeSubtitle}) Tj\nET\n";
            $objects = [
                1 => "<< /Type /Catalog /Pages 2 0 R >>",
                2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
                3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
                4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
                5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            ];

            $pdf = "%PDF-1.4\n";
            $offsets = [0 => 0];
            foreach ($objects as $num => $body) {
                $offsets[$num] = strlen($pdf);
                $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
            }

            $xrefOffset = strlen($pdf);
            $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
            $pdf .= "0000000000 65535 f \n";
            for ($i = 1; $i <= count($objects); $i++) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            }
            $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
            $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

            Storage::disk('public')->put($path, $pdf);
        }

        return $path;
    }
}
