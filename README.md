# ATLAS — Academic Thesis Logbook & Archive System

**ATLAS** (*Academic Thesis Logbook & Archive System*, sebelumnya LogBookTA-FITE) adalah sistem manajemen, logbook, dan arsip Tugas Akhir berbasis web untuk **Fakultas Informatika dan Teknik Elektro (FITE) — Institut Teknologi Del**.

> **Live Demo (Vercel):** [https://logbook-ta-fite.vercel.app](https://logbook-ta-fite.vercel.app)  
> **REST API v1 Base URL:** `https://logbook-ta-fite.vercel.app/api/v1`  
> **Password default seluruh akun uji:** `password123` *(login mendukung Email, NIM, NIDN, atau Kode Dosen)*

Aplikasi ini mengorkestrasi seluruh siklus pelaksanaan Tugas Akhir pada tiga program studi FITE (**S1 Informatika**, **S1 Sistem Informasi**, dan **S1 Teknik Elektro**) dengan konsep **Ruang eCourse per periode akademik**, isolasi data antar program studi, serta pemisahan hak akses per peran.

---

## Tech Stack

- **Backend:** Laravel 11, PHP 8.2+
- **Frontend:** Server-rendered Blade, Bootstrap 5.3, Bootstrap Icons, Alpine.js, Vite
  - Layout utama modular: `resources/views/layouts/app.blade.php` dengan partisi `resources/views/layouts/partials/*` (termasuk navigasi per role di `layouts/partials/nav/*`)
  - Styling modular: `resources/css/workspace.css` (`layout/shell.css`, `components/glass-ui.css`, `components/stepper.css`, `components/exam-calendar.css`)
- **Database:**
  - Development / staging: PostgreSQL atau MySQL
  - Automated testing (`phpunit.xml`): SQLite `:memory:`

---

## Peran Pengguna (5 Role Aktif)

| Peran | Guard / Deskripsi | Wewenang Utama |
| :--- | :--- | :--- |
| **Mahasiswa** | `role = mahasiswa` (`is_ta = true` untuk peserta TA aktif; `is_ta = false` untuk tingkat 3 ke bawah) | Enroll ruang TA sesuai prodi, pilih topik & bentuk kelompok (1–3 orang), ajukan Proposal Topik, kelola janji & notula bimbingan, daftar 4 tahap seminar/sidang, unggah revisi, ajukan ganti judul, serta akses Pustaka Arsip TA. Mahasiswa Non-TA tidak dapat melihat maupun enroll ruang TA. |
| **Dosen Pembimbing / Penguji** | `role = dosen` (dapat membimbing lintas prodi) | Melihat seluruh ruang TA (filter `Semua / SI / IF / TE`, mode hanya lihat), seleksi Proposal Topik, mengundang Pembimbing 2 (sebagai P1), verifikasi notula & janji bimbingan, persetujuan Form Siap Maju, penilaian & verifikasi revisi pasca-ujian. |
| **Koordinator TA** | `role = dosen` + `dosen_profiles.is_koordinator_ta = true` (1 aktif per prodi) | Membuat dan mengelola ruang TA khusus prodinya, mengatur enrollment key, kuota dosen per tahun ajaran, dan impor topik CSV; memantau kelompok TA; menetapkan 2 Dosen Penguji tetap + tanggal/jam; memproses ganti judul, ganti pembimbing, dan Carry-Over lintas tahun ajaran. |
| **BAAK** | `role = baak` | Memplot ruangan dan tautan Zoom untuk jadwal seminar/sidang yang sudah disetujui pembimbing dan sudah memiliki 2 penguji, dilengkapi pengecekan anti-bentrok ruangan/penguji/pembimbing serta tampilan Kalender Agenda. |
| **Teaching Assistant** | `role = teaching_assistant` | Memverifikasi status Clear & Final Perpustakaan untuk TA lulus final serta mengunggah dan memublikasikan naskah ke Pustaka Arsip TA (role lain bersifat view-only). |

---

## Fitur Utama

1. **Ruang TA per Prodi & Tahun Ajaran**
   - Kolom `batch_ta.prodi` otomatis terisi dari prodi Koordinator pembuatnya.
   - Ruang otomatis berstatus `Dibuka` jika memiliki `enroll_key`, atau `Ditutup` (arsip) jika dikosongkan.
   - Isolasi ketat: mahasiswa hanya melihat dan hanya dapat enroll ke ruang prodinya sendiri; Koordinator hanya dapat mengubah ruang prodinya sendiri (arsip lama mengunci `created_by`).
   - Dosen lintas prodi tetap dapat meninjau seluruh ruang menggunakan filter **Semua / SI / IF / TE**.

2. **Topik, Proposal Topik & Seleksi Calon Pembimbing**
   - Pengelolaan topik oleh Koordinator (satuan maupun impor CSV) beserta daftar calon pembimbing.
   - Dukungan topik dosen (Kandidat #1 terkunci ke pemilik topik) dan topik buatan sendiri (3 kandidat berurutan).
   - Manajemen kuota bimbingan dosen per tahun ajaran (`batch_dosen_quotas`).
   - Mekanisme 4 Ronde (Ronde 1–3 berdurasi 1 hari + Ronde Extra FIFO 1 jam dengan `DB::transaction()` dan `lockForUpdate()`).
   - Fitur Pembimbing 1 mengundang Pembimbing 2 (dengan konfirmasi terima/tolak).

3. **Janji Bimbingan & Notula Bimbingan (Free Text)**
   - Arah pengajuan dibatasi hanya ke Dosen Pembimbing 1 atau Pembimbing 2 kelompok terkait; lokasi ruangan bersifat opsional saat pengajuan dan dapat diperbarui setelah booking ruangan.
   - Penyelesaian sesi bimbingan mendukung catatan hasil opsional dan menampilkan seluruh nama anggota kelompok.
   - Notula bimbingan dicatat secara free text (kompatibel dengan kolom historis `bab_progress` / `bab_progresses`), dilengkapi draf otomatis dari sesi selesai, loop revisi & unggah ulang, serta ekspor/cetak PDF gabungan notula berstatus `disetujui` (`/logbook/export`).

4. **4 Tahap Formal (`Sempro`, `TA 1`, `Semhas`, `Sidang Akhir`)**
   - Syarat minimal notula disetujui sebelum mendaftar Form Siap Maju (bawaan: Sempro 4, TA 1/Semhas/Sidang 8).
   - Alur berjenjang: Persetujuan Form Siap Maju (Pembimbing) -> Penetapan 2 Penguji Tetap + Tanggal/Jam (Koordinator TA) -> Plotting Ruangan/Zoom anti-bentrok (BAAK).
   - Tampilan **Tabel | Kalender Agenda** untuk jadwal seminar dan sidang.
   - Penilaian angka/huruf, revisi pasca-ujian 3 pihak (Penguji 1, Penguji 2, Pembimbing), penguncian hasil permanen setelah lulus final, ganti judul/pembimbing, dan Carry-Over lintas tahun ajaran tanpa menghapus riwayat lama.

5. **Clear Perpustakaan & Pustaka Arsip TA**
   - Publikasi ke Pustaka Arsip TA wajib melalui verifikasi **Clear & Final Perpustakaan** oleh Teaching Assistant (mencegah duplikasi via unique `tugas_akhir_id`).
   - Dropdown unggah arsip mengisi otomatis (*auto-fill*) metadata dari database.
   - Pencarian serta filter Program Studi dan Tahun Lulus tersedia untuk seluruh pengguna terautentikasi (view-only bagi selain TA).

6. **Autentikasi Fleksibel & Notifikasi In-App**
   - Login mendukung **Email**, **NIM Mahasiswa**, atau **Kode Dosen / NIDN**.
   - Notifikasi in-app berbasis tabel `notifications` dengan badge belum dibaca, tanda baca per item maupun tandai semua dibaca, dan redirect aman berbasis path relatif.

---

## Instalasi & Menjalankan Lokal

```bash
# 1. Clone repository
git clone https://github.com/JoiceNapitupulu/LogBookTA-FITE.git
cd LogBookTA-FITE

# 2. Install dependency PHP & Node.js
composer install
npm install

# 3. Salin environment & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 4. Atur koneksi database di .env (PostgreSQL / MySQL)
#    lalu jalankan migrasi & seeder
php artisan migrate --seed

# 5. Buat symlink storage untuk file upload (proposal, logbook, ujian, arsip)
php artisan storage:link

# 6. Build asset frontend & jalankan server
npm run build
php artisan serve
```

---

## Menjalankan Pengujian Otomatis

Seluruh pengujian fitur dijalankan menggunakan SQLite `:memory:` sehingga tidak memengaruhi database development lokal:

```bash
php artisan test
```

Status terakhir: **171/171 passed (1.389 assertions)**.

---

## Akun Demo & Pengujian Lokal (Hasil Seeder)

> **Catatan:** Seluruh akun dan enrollment key di bawah ini **hanya untuk keperluan development dan pengujian lokal** setelah menjalankan `php artisan migrate --seed`. Jangan gunakan kredensial ini di lingkungan produksi.
>
> **Password default seluruh akun:** `password`

### Ruang TA Hasil Seeder

| ID | Nama Ruang TA | Program Studi | Enrollment Key | Status |
| :---: | :--- | :--- | :--- | :--- |
| `1` | TA 25/26 | S1 Sistem Informasi | *(kosong)* | Tutup / Arsip |
| `2` | Tugas Akhir (TA) 2026/2027 | S1 Sistem Informasi | `TA2627-FITE` | Dibuka |
| `3` | Tugas Akhir (TA) IF 2026/2027 | S1 Informatika | `TA2627-IF01` | Dibuka |

### Daftar Akun Staf & Dosen

| Nama | Email | Kode Dosen | Role | Prodi | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| Chandro Pardede, S.Kom., M.Sc. | `dosen1@del.ac.id` | `CHP` | Koordinator TA | S1 Sistem Informasi | Pengelola Ruang TA SI (`id=2`) & pembimbing |
| Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech. | `koor.if@del.ac.id` | `AMS` | Koordinator TA | S1 Informatika | Pengelola Ruang TA IF (`id=3`) |
| Mario Elyezer Subekti Simaremare, S.Kom., M.Sc. | `dosen7@del.ac.id` | `MES` | Dosen Pembimbing | S1 Sistem Informasi | Contoh dosen lintas prodi (kuota di SI & IF) |
| Grace Panjaitan, S.Kom. | `ta@del.ac.id` | - | Teaching Assistant | FITE | Verifikasi Clear Perpustakaan & unggah arsip |
| Biro Administrasi Akademik (BAAK) | `baak@del.ac.id` | - | BAAK | FITE | Plotting ruangan & tautan Zoom seminar/sidang |

### Daftar Akun Mahasiswa

| Nama | Email | NIM | Prodi | Status TA / Kondisi Awal |
| :--- | :--- | :---: | :--- | :--- |
| Samuel Siahaan | `mhs.ta@students.del.ac.id` | `12S22004` | S1 Sistem Informasi | Peserta TA aktif (`TA 25/26`, kelompok 3 orang) |
| Ruth Simanjuntak | `mhs.ta2@students.del.ac.id` | `12S22020` | S1 Sistem Informasi | Lulus final & sudah diarsipkan |
| Hanna Siahaan | `mhs.siaparsip@students.del.ac.id` | `12S22048` | S1 Sistem Informasi | Lulus final, menunggu Clear Perpustakaan |
| Mahasiswa Carry-Over | `mhs.carryover@students.del.ac.id` | `12S21044` | S1 Sistem Informasi | Riwayat mengulang lintas tahun (`TA-2526-SI-004` -> `TA-2627-SI-001`) |
| Clara Hutagalung | `mhs.enrolled@students.del.ac.id` | `12S23036` | S1 Sistem Informasi | Sudah enroll di Ruang SI, belum ajukan proposal |
| Bintang Sihombing | `mhs.baru@students.del.ac.id` | `12S23035` | S1 Sistem Informasi | Layak TA (`is_ta = true`), belum enroll |
| Kevin Manurung | `mhs.if@students.del.ac.id` | `11S23001` | S1 Informatika | Layak TA (`is_ta = true`), belum enroll |
| Dodi Pasaribu | `mhs.te@students.del.ac.id` | `13S23001` | S1 Teknik Elektro | Layak TA (`is_ta = true`), belum ada ruang TE |
| Lukas Nainggolan | `mhs.tingkat3@students.del.ac.id` | `11S24010` | S1 Informatika | Non-TA (`is_ta = false`, tingkat 3 ke bawah) |

> **Aturan Format NIM & Tingkat Mahasiswa (FITE IT Del):**
> - Prefix prodi: `11S` = S1 Informatika, `12S` = S1 Sistem Informasi, `13S` = S1 Teknik Elektro.
> - Dua digit setelah `S` menunjukkan tahun angkatan (`20YY`), contoh: `12S24020` = angkatan 2024 (Tingkat 3 pada TA 2026/2027), `12S23020` = angkatan 2023 (Tingkat 4 pada TA 2026/2027).
> - Mahasiswa **Tingkat 1–3** otomatis ditandai non-TA (`is_ta = false`) dan belum dapat mengakses ruang TA; hanya **Tingkat 4** yang layak menjadi peserta TA.

---

## REST API v1 & Postman Collection

Sistem menyediakan **REST API v1** berbasis **Laravel Sanctum (Bearer Token)** dengan total **57 endpoint** di bawah prefix `/api/v1/*` untuk kebutuhan integrasi aplikasi mobile, layanan kampus, dan frontend terpisah.

- **Live Base URL (Production):** `https://logbook-ta-fite.vercel.app/api/v1`
- **Dokumentasi Endpoint Lengkap:** [docs/api/README.md](docs/api/README.md)
- **Postman Collection (Siap Pakai + Auto-Auth per Role):** [docs/api/LogBookTA_FITE_Postman_Collection.json](docs/api/LogBookTA_FITE_Postman_Collection.json)

---

## Tim Pengembang

Proyek Tugas Besar Pemrograman Pengembangan Web (PPW) — **FITE Institut Teknologi Del**:

- **Joice**
- **Ika**
- **Desnita**
- **Fredrick**
