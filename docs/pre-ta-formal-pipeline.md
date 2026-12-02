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

Keempat tahap menggunakan satu tabel `ujian_ta` dan satu form pendaftaran bersama. `jenis_ujian` membedakan `seminar_proposal` (Sempro), `seminar_ta_1` (TA 1), `seminar_hasil` (Semhas), dan `seminar_skripsi` (Sidang Akhir). Detail setiap tahap membuka form existing dengan jenis ujian terkunci dan label dokumen yang sesuai: Proposal Formal, Laporan TA 1, Naskah Seminar Hasil, atau Naskah Sidang Akhir. Berkas tetap disimpan melalui `file_persyaratan` pada rekaman `UjianTa` tahap terkait; tidak ada tabel atau form pendaftaran baru. Persetujuan Form Siap Maju yang dikirim dari browser bukan keputusan otoritatif: server selalu memulai `status_persetujuan_pembimbing` sebagai `menunggu_verifikasi`.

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

`PreTaStageService` mengambil pengajuan terbaru per jenis ujian. Jika ada pengajuan tahap itu, status lama pada `TugasAkhir` tidak dapat membuat card melompati verifikasi atau hasil pengajuan terbaru:

| Tahap | Ditandai selesai jika | Ditandai proses jika belum selesai dan |
| --- | --- | --- |
| Sempro | Pengajuan terbaru berstatus `lulus`, berkas `berkas_lengkap`, dan persetujuan pembimbing `diizinkan`. Jika belum ada pengajuan Sempro, status/fase TA lama yang sudah melewati Sempro tetap menjadi fallback kompatibilitas. | Ada pengajuan Sempro terbaru yang belum lulus; jika belum ada pengajuan, `fase=sempro` atau status TA `sempro`. |
| TA 1 | Pengajuan terbaru berstatus `lulus`, berkas `berkas_lengkap`, dan persetujuan pembimbing `diizinkan`. Jika belum ada pengajuan TA 1, status/fase TA lama yang sudah melewati TA 1 tetap menjadi fallback kompatibilitas. | Ada pengajuan TA 1 terbaru yang belum lulus; jika belum ada pengajuan, `fase=ta_1` atau status TA `seminar_ta` / `seminar_ta_1`. |
| Semhas | Pengajuan terbaru berstatus `lulus`, berkas `berkas_lengkap`, dan persetujuan pembimbing `diizinkan`. Jika belum ada pengajuan Semhas, status/fase TA lama yang sudah melewati Semhas tetap menjadi fallback kompatibilitas. | Ada pengajuan Semhas terbaru yang belum lulus; jika belum ada pengajuan, `fase=semhas` atau status TA `seminar_hasil`. |
| Sidang Akhir | Pengajuan terbaru berstatus `lulus`, berkas `berkas_lengkap`, dan persetujuan pembimbing `diizinkan`. Jika belum ada pengajuan Sidang, status/fase TA lama `selesai` tetap menjadi fallback kompatibilitas. | Ada pengajuan Sidang terbaru yang belum lulus; jika belum ada pengajuan, `fase=sidang_akhir` atau status TA `sidang_akhir`. |

Status `Selesai` pada card hanya berasal dari hasil `lulus` dengan kedua gate verifikasi terpenuhi, atau fallback status/fase legacy bila belum ada pengajuan tahap itu. `revisi`, `tidak_lulus`, dokumen lengkap saja, izin pembimbing saja, dan jadwal saja tidak menyelesaikan card. Stepper legacy di `DashboardController` mengambil pengajuan terbaru per tahap; label “Disetujui” berarti sudah siap dijadwalkan setelah berkas Koordinator `berkas_lengkap` **dan** Form Siap Maju `diizinkan`, bukan berarti hasil ujian `lulus`. Jika belum ada record ujian, status/fase TA yang lebih lanjut tetap dipakai sebagai fallback legacy.

Skema `ujian_ta.status_ujian` menyediakan `diajukan`, `terjadwal`, `lulus`, `revisi`, dan `tidak_lulus`. Controller yang diaudit mengatur `terjadwal` saat BAAK menetapkan jadwal, tetapi belum menyediakan aksi pencatatan hasil ujian. `PreTaStageService` sudah membaca nilai `lulus`/`revisi`; sumber dan proses pencatatan hasil perlu diperjelas pada langkah implementasi terkait, bukan diasumsikan sebagai perilaku yang sudah tersedia.

## 3. Gate BAAK dan Koordinator yang wajib dipertahankan

1. **Pendaftaran Mahasiswa TA:** `StoreUjianTaRequest` mengotorisasi `isMahasiswaTa()`, memvalidasi jenis ujian, PDF/ZIP/RAR dan konfirmasi. Controller juga memastikan pengguna adalah anggota TA yang sedang dipakai; route dilindungi `ensure.mahasiswa.ta`.
2. **Persetujuan Dosen Pembimbing:** `UjianController::verifikasiDokumen` hanya menerima aksi izin pembimbing dari dosen yang profilnya cocok dengan pembimbing 1 atau 2 pada TA tersebut. Pembimbing hanya dapat mengubah `status_persetujuan_pembimbing` dan catatannya; penolakan mengatur masa tunggu satu minggu.
3. **Verifikasi Koordinator TA:** hanya Koordinator dapat mengubah `status_dokumen`, catatan verifikasi, dan `verified_by_ta_id`. Koordinator yang bukan pembimbing tidak dapat mengubah persetujuan pembimbing, walaupun payload mengirim field tersebut. Jika satu akun sekaligus Koordinator dan pembimbing tim, controller menghormati kedua kewenangan yang memang dimiliki.
4. **Penjadwalan BAAK:** hanya BAAK dapat memproses jadwal dan penguji; controller menolak jika dokumen belum `berkas_lengkap` **atau** Form Siap Maju belum `diizinkan`. Tanggal, dua penguji berbeda, ruangan, dan waktu wajib valid.
5. **Alokasi fasilitas BAAK:** hanya BAAK; selain dua syarat di atas, tanggal dan kedua penguji harus sudah ditetapkan sebelum fasilitas/jam/Zoom dapat disimpan.
6. **Bukti regresi:** `UjianSiapMajuTest` menguji penolakan jadwal ketika pembimbing menolak, alur lengkap Koordinator-ke-BAAK, serta pemisahan wewenang Koordinator dan pembimbing. Gate ini adalah kontrol server; tab/tombol Blade bukan pengganti otorisasi.

## 4. Rencana singkat titik sambung tahap formal

1. Keempat card mengarahkan mahasiswa ke satu form `ujian_ta` existing dengan `jenis_ujian` tahap terkait terkunci. Form bersama memparameterkan judul, tahap, label dokumen, dan tombol tanpa menggandakan Form Siap Maju.
2. Jalur keputusan existing tetap dipertahankan: izin oleh pembimbing yang ditugaskan, verifikasi berkas oleh Koordinator, lalu jadwal/penguji/fasilitas oleh BAAK. `UjianTa::isReadyForScheduling()` menjadi definisi bersama dua gate; controller aksi Koordinator/BAAK tidak diubah.
3. `PreTaStageService` hanya menyelesaikan card dari hasil `lulus` yang lolos kedua gate. Tidak ada aksi pencatatan hasil ujian yang ditambahkan pada langkah ini; status hasil tetap bersumber dari `ujian_ta.status_ujian`.
4. Status gate Koordinator dan pembimbing juga diselaraskan pada stepper legacy, yang memeriksa record terbaru dan tidak menganggap berkas lengkap atau izin saja sebagai kesiapan.
