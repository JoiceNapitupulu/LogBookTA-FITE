# Audit Modul Seminar dan Peta Alur Tahap Formal

Audit ini mencatat perilaku yang sudah ada pada branch `feature/pre-ta-formal-pipeline` berbasis `main` setelah merge F6. Dokumen ini hanya memetakan kondisi saat ini dan titik sambung; belum mengubah logika aplikasi.

## 1. Peta file, model, route, dan komponen

| Area | File | Peran saat ini |
| --- | --- | --- |
| Pendaftaran dan gate seminar | [`app/Http/Controllers/UjianController.php`](../app/Http/Controllers/UjianController.php) | Memuat antrean per role, memvalidasi syarat pendaftaran tiap jenis ujian, menerima unggahan, memproses persetujuan pembimbing/verifikasi Koordinator, serta mengatur jadwal dan fasilitas oleh BAAK. |
| Validasi pendaftaran | [`app/Http/Requests/StoreUjianTaRequest.php`](../app/Http/Requests/StoreUjianTaRequest.php) | Hanya Mahasiswa TA yang dapat mengirim; membatasi jenis ujian dan file persyaratan. |
| Data ujian | [`app/Models/UjianTa.php`](../app/Models/UjianTa.php) | Relasi ke TA, Koordinator yang memverifikasi, dan dua penguji; label jenis ujian dan scope antrean. |
| Data TA | [`app/Models/TugasAkhir.php`](../app/Models/TugasAkhir.php) | Relasi anggota kelompok, pembimbing, logbook, dan seluruh pengajuan ujian (`ujianTa`). Memuat `fase` dan relasi Batch/Proposal pada skema F5. |
| Skema ujian | [`database/migrations/2026_11_02_000007_create_ujian_ta_table.php`](../database/migrations/2026_11_02_000007_create_ujian_ta_table.php) dan [`database/migrations/2026_11_05_000001_add_persetujuan_pembimbing_to_ujian_ta_table.php`](../database/migrations/2026_11_05_000001_add_persetujuan_pembimbing_to_ujian_ta_table.php) | Menyimpan jenis ujian, bundel, status dokumen, pelaksanaan, hasil, status izin pembimbing, feedback, batch pengajuan, dan waktu pengajuan ulang. |
| Routes | [`routes/web.php`](../routes/web.php) | `ujian.index`, `ujian.store`, `ujian.verifikasi`, `ujian.jadwal`, dan `ujian.fasilitas` berada di grup `auth` + `ensure.mahasiswa.ta`. `pre-ta.show` juga berada di grup tersebut. Hak aksi tetap diperiksa di controller. |
| UI seminar dan Form Siap Maju | [`resources/views/ujian/index.blade.php`](../resources/views/ujian/index.blade.php) | Form mahasiswa, status pengajuan, tab verifikasi Koordinator, persetujuan pembimbing, antrean BAAK, monitoring, dan modal aksi. |
| Workspace dan detail tahap | [`resources/views/dashboard/partials/pre-ta-shell.blade.php`](../resources/views/dashboard/partials/pre-ta-shell.blade.php), [`app/Services/PreTaStageService.php`](../app/Services/PreTaStageService.php), [`app/Http/Controllers/PreTaController.php`](../app/Http/Controllers/PreTaController.php), [`resources/views/pre-ta/show.blade.php`](../resources/views/pre-ta/show.blade.php) | F6 menampilkan empat card formal dari data `ujian_ta`, menyediakan halaman detail per tahap, dan menautkan pengelolaan berkas ke halaman seminar yang sama. |
| Status progres dashboard | [`app/Http/Controllers/DashboardController.php`](../app/Http/Controllers/DashboardController.php) | Menyusun stepper progres TA legacy sepuluh tahap, terpisah dari empat card `PreTaStageService`. |
| Regression tests | [`tests/Feature/UjianSiapMajuTest.php`](../tests/Feature/UjianSiapMajuTest.php), [`tests/Feature/PreTaShellTest.php`](../tests/Feature/PreTaShellTest.php), [`tests/Feature/DashboardOfficialStepsTest.php`](../tests/Feature/DashboardOfficialStepsTest.php) | Menguji pemisahan wewenang/gate, status card dari data ujian, serta stepper progres lama. |

## 2. Alur status seminar saat ini

Keempat tahap menggunakan satu tabel `ujian_ta` dan satu form pendaftaran bersama. `jenis_ujian` membedakan `seminar_proposal` (Sempro), `seminar_ta_1` (TA 1), `seminar_hasil` (Semhas), dan `seminar_skripsi` (Sidang Akhir). Dari detail card Sempro, TA 1, dan Semhas, tautan membuka form existing dengan jenis ujian masing-masing terkunci dan label unggahan Proposal Formal, Laporan TA 1, atau Naskah Semhas; berkas tetap disimpan melalui `file_persyaratan` pada rekaman `UjianTa` tahap terkait. Form umum Sidang tidak berubah. Persetujuan Form Siap Maju yang dikirim dari browser bukan keputusan otoritatif: server selalu memulai `status_persetujuan_pembimbing` sebagai `menunggu_verifikasi`.

Model menyediakan klasifikasi virtual `jenis_dokumen`: `ProposalTa` diklasifikasikan sebagai `proposal_topik`, sedangkan `UjianTa` dengan `jenis_ujian=seminar_proposal` diklasifikasikan sebagai `proposal_formal`; jenis ujian lain tidak diklasifikasikan sebagai proposal (`null`). Klasifikasi ini tidak menambah kolom atau mengubah isi rekaman lama.

### Syarat pengajuan

| Tahap | Jenis ujian tersimpan | Syarat yang diperiksa `UjianController::store` |
| --- | --- | --- |
| Sempro | `seminar_proposal` | Status TA harus `proposal`, `pengerjaan`, atau `sempro`; minimal 1 bab logbook disetujui pembimbing. |
| TA 1 | `seminar_ta_1` | Minimal 3 bab logbook disetujui, kecuali status TA sudah `seminar_ta`, `sidang_akhir`, atau `selesai`. |
| Semhas | `seminar_hasil` | Minimal 4 bab disetujui, kecuali status TA sudah `sidang_akhir` atau `selesai`. |
| Sidang Akhir | `seminar_skripsi` | Minimal 5 bab disetujui, kecuali status TA sudah `sidang_akhir` atau `selesai`. |

Pemeriksaan tersebut merupakan syarat per jenis ujian, bukan satu aturan urutan formal yang memaksa semua tahap sebelumnya selesai. Setiap pengajuan baru dimulai dengan `status_dokumen=menunggu_verifikasi`, `status_persetujuan_pembimbing=menunggu_verifikasi`, dan `status_ujian=diajukan`. Pengajuan ulang untuk tahap yang sama dibatasi selama pengajuan sebelumnya masih diproses; berkas kurang dapat dikirim ulang, sedangkan penolakan pembimbing memberlakukan jeda satu minggu dan menaikkan `batch_pengajuan`.

### Arti status tahap di workspace F6

`PreTaStageService` mengambil pengajuan terbaru per jenis ujian:

| Tahap | Ditandai selesai jika | Ditandai proses jika belum selesai dan |
| --- | --- | --- |
| Sempro | `status_ujian=lulus`, atau `TugasAkhir.status` sudah `seminar_ta`, `seminar_ta_1`, `seminar_hasil`, `sidang_akhir`, `selesai`, atau `fase` sudah tahap sesudah Sempro. | Ada pengajuan Sempro terbaru, `fase=sempro`, atau status TA `sempro`. |
| TA 1 | `status_ujian=lulus`, atau status/fase TA menunjukkan Semhas atau tahap sesudahnya. | Ada pengajuan TA 1 terbaru, `fase=ta_1`, atau status TA `seminar_ta` / `seminar_ta_1`. |
| Semhas | `status_ujian=lulus`, atau status/fase TA menunjukkan Sidang Akhir atau `selesai`. | Ada pengajuan Semhas terbaru, `fase=semhas`, atau status TA `seminar_hasil`. |
| Sidang Akhir | `status_ujian=lulus`, atau status/fase TA `selesai`. | Ada pengajuan Sidang terbaru, `fase=sidang_akhir`, atau status TA `sidang_akhir`. |

Status card adalah ringkasan heuristik dari pengajuan terbaru dan status/fase TA, bukan status verifikasi. Stepper legacy di `DashboardController` memakai aturan berbeda: `berkas_lengkap`, izin pembimbing, atau status `terjadwal` dapat dilabeli “Disetujui” untuk step seminar. Label stepper tersebut tidak selalu berarti ujian sudah lulus. Saat menyambungkan tahap formal, jangan menyamakan kelengkapan dokumen/izin/jadwal dengan hasil lulus.

Skema `ujian_ta.status_ujian` menyediakan `diajukan`, `terjadwal`, `lulus`, `revisi`, dan `tidak_lulus`. Controller yang diaudit mengatur `terjadwal` saat BAAK menetapkan jadwal, tetapi belum menyediakan aksi pencatatan hasil ujian. `PreTaStageService` sudah membaca nilai `lulus`/`revisi`; sumber dan proses pencatatan hasil perlu diperjelas pada langkah implementasi terkait, bukan diasumsikan sebagai perilaku yang sudah tersedia.

## 3. Gate BAAK dan Koordinator yang wajib dipertahankan

1. **Pendaftaran Mahasiswa TA:** `StoreUjianTaRequest` mengotorisasi `isMahasiswaTa()`, memvalidasi jenis ujian, PDF/ZIP/RAR dan konfirmasi. Controller juga memastikan pengguna adalah anggota TA yang sedang dipakai; route dilindungi `ensure.mahasiswa.ta`.
2. **Persetujuan Dosen Pembimbing:** `UjianController::verifikasiDokumen` hanya menerima aksi izin pembimbing dari dosen yang profilnya cocok dengan pembimbing 1 atau 2 pada TA tersebut. Pembimbing hanya dapat mengubah `status_persetujuan_pembimbing` dan catatannya; penolakan mengatur masa tunggu satu minggu.
3. **Verifikasi Koordinator TA:** hanya Koordinator dapat mengubah `status_dokumen`, catatan verifikasi, dan `verified_by_ta_id`. Koordinator yang bukan pembimbing tidak dapat mengubah persetujuan pembimbing, walaupun payload mengirim field tersebut. Jika satu akun sekaligus Koordinator dan pembimbing tim, controller menghormati kedua kewenangan yang memang dimiliki.
4. **Penjadwalan BAAK:** hanya BAAK dapat memproses jadwal dan penguji; controller menolak jika dokumen belum `berkas_lengkap` **atau** Form Siap Maju belum `diizinkan`. Tanggal, dua penguji berbeda, ruangan, dan waktu wajib valid.
5. **Alokasi fasilitas BAAK:** hanya BAAK; selain dua syarat di atas, tanggal dan kedua penguji harus sudah ditetapkan sebelum fasilitas/jam/Zoom dapat disimpan.
6. **Bukti regresi:** `UjianSiapMajuTest` menguji penolakan jadwal ketika pembimbing menolak, alur lengkap Koordinator-ke-BAAK, serta pemisahan wewenang Koordinator dan pembimbing. Gate ini adalah kontrol server; tab/tombol Blade bukan pengganti otorisasi.

## 4. Rencana singkat titik sambung tahap formal

1. Detail card Sempro, TA 1, dan Semhas mengarahkan mahasiswa ke pengajuan `ujian_ta` existing dengan jenis tahap masing-masing terkunci. Label Sempro **Proposal Formal** tetap terpisah dari Proposal Topik; TA 1 menggunakan **Laporan TA 1**, dan Semhas menggunakan **Naskah Seminar Hasil**. File tetap memakai kolom `file_persyaratan`; unggahan khusus/terpisah dari field bundel belum ditambahkan.
2. Pertahankan jalur keputusan yang ada: izin oleh pembimbing yang ditugaskan, verifikasi berkas oleh Koordinator, lalu jadwal/penguji/fasilitas oleh BAAK. Jangan memajukan tahap hanya karena dokumen lengkap atau jadwal telah terbit.
3. Tentukan sumber pencatatan hasil ujian dan aturan transisi formal; gunakan hasil lulus untuk menyelesaikan tahap dan sinkronkan `TugasAkhir.fase` secara konsisten dengan kompatibilitas status TA lama. Pastikan revisi/tidak lulus tidak tampak sebagai kelulusan pada card.
4. Pertahankan tampilan data aktual dan cakupan kelompok, lalu tambah/uji integrasi per tahap dengan kasus izin pembimbing, berkas Koordinator, prasyarat BAAK, hasil ujian, dan akses role. Pertahankan test gate existing sebagai regresi.
