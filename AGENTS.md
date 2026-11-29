# AGENTS.md — Single Source of Truth (SSOT) Arsitektur Batch TA (LogBookTA-FITE)

Dokumen ini adalah **Single Source of Truth (SSOT)** wajib bagi seluruh AI agent dan developer (**Joice, Ika, Desnita, Fredrick**) selama proses rombak besar arsitektur **Batch TA (Model eCourse)** di repository `LogBookTA-FITE`.
Setiap perubahan kode, migrasi, model, controller, route, view, dan test **HARUS** mematuhi seluruh kontrak yang terkunci di dokumen ini.

---

## 1. Gambaran Proyek & Tech Stack

- **Framework & Runtime:** Laravel 11, PHP 8.2+.
- **Frontend & UI:** Server-rendered Blade + Bootstrap 5 + Bootstrap Icons (`bi-*`), dengan layout aktif utama `resources/views/layouts/notion.blade.php`.
  - **DILARANG keras menggunakan emoji** (Unicode emoji) di seluruh UI, badge, heading, tombol, maupun flash message.
- **Database Engine:**
  - Development lokal / staging: **MySQL** (dan kompatibel PostgreSQL).
  - Automated testing (`phpunit.xml`): **SQLite `:memory:`**.
- **Program Studi FITE Resmi:** `'S1 Informatika'`, `'S1 Sistem Informasi'`, `'S1 Teknik Elektro'`.
- **Role Aktif & Mekanisme Guard:**
  - **Mahasiswa TA:** `users.role = 'mahasiswa'` dan `mahasiswa_profiles.is_ta = true` (`User::isMahasiswaTa()`). Dilindungi middleware `ensure.mahasiswa.ta`.
  - **Mahasiswa Non-TA:** `users.role = 'mahasiswa'` dan `mahasiswa_profiles.is_ta = false` (`User::isMahasiswaNonTa()`). **WAJIB langsung diarahkan (redirect) ke `route('arsip.index')`** saat login maupun mengakses `/`, `/dashboard`, atau route di balik `ensure.mahasiswa.ta`.
  - **Dosen Pembimbing / Penguji:** `users.role = 'dosen'` (`User::isDosen()`), berelasi 1:1 dengan `dosen_profiles`.
  - **Koordinator TA:** `users.role = 'dosen'` dengan `dosen_profiles.is_koordinator_ta = true` (`User::isKoordinator()`). Dilindungi middleware `['ensure.staff', 'role:koordinator']`. Aturan operasional: maksimal **1 Koordinator TA aktif per prodi** (`DosenProfile::tetapkanSebagaiKoordinator()`). Penunjukan dilakukan di luar alur web (seed/admin DB).
  - **BAAK:** `users.role = 'baak'` (`User::isBaak()`), mengelola fasilitas ruangan & link Zoom jadwal ujian/seminar (`UjianController`).
  - **Teaching Assistant:** `users.role = 'teaching_assistant'` (`User::isTA()`), mengunggah dan mengelola `arsip_tugas_akhir` serta mendukung fitur verifikasi eksisting.
  - **LARANGAN MUTLAK — KAPRODI:** DILARANG keras mengembalikan role, route (`/kaprodi/*`), controller, menu sidebar, tombol demo login, atau fitur **Kaprodi** dalam bentuk apa pun. `User::isKaprodi()` terkunci selalu mengembalikan `false` dan test `KaprodiKoordinatorTest` / `ViewRenderingTest` memverifikasi `/kaprodi` berstatus `404`.

---

## 2. Arsitektur Alur Baru (Model eCourse / Batch TA)

Alur sistem meniru struktur kursus bertahap (eCourse) per periode akademik dengan 6 fase terurut:

1. **Fase 1 — Ruang eCourse TA (`batch_ta`) oleh Koordinator TA:**
   - Di UI, menu & tampilan menggunakan konsep **eCourse per Card** (**Daftar TA** / **New TA**, tanpa istilah "Batch"). Contoh card: `Tugas Akhir (TA) 2026/2027` (periode berjalan) dan `TA 25/26` (arsip periode sebelumnya yang memuat data `TugasAkhir` & topik `2025/2026`).
   - Koordinator membuat record `batch_ta` per tahun ajaran (`nama`, `tahun_ajaran`, `deskripsi`, dan `enroll_key` opsional).
   - **Auto-Open via Enrollment Key (Tanpa Dropdown Status):** Jika `enroll_key` diisi, status ruang otomatis menjadi `buka` (mahasiswa bisa enroll). Jika `enroll_key` dikosongkan (`null`), status ruang otomatis menjadi `tutup` (mode arsip/periode lalu).
   - **Tanpa Batas Kuota Dospem:** Tidak ada `max_kuota_dospem` pada ruang TA. Pengumpulan usulan topik dari para dosen dilakukan di luar sistem, dan **HANYA Koordinator TA** yang menginput daftar topik (`topik_ta`) serta bebas menetapkan daftar calon dosen pembimbing (`>= 1` dosen per topik di `topik_ta_dosen`).
2. **Fase 2 — Enroll Mahasiswa:**
   - Mahasiswa TA melihat daftar `batch_ta` berstatus `buka` pada halaman dashboard/workspace, memilih batch target, lalu memasukkan `enroll_key` yang valid.
   - Jika cocok, individu mahasiswa tercatat ke tabel `batch_enrollments`.
3. **Fase 3 — Pilih Topik & Proposal Topik:**
   - Mahasiswa yang sudah **enrolled** di suatu batch memilih 1 topik berstatus `dipublikasikan` pada batch tersebut, membentuk kelompok (**1–3 mahasiswa** yang sama-sama sudah enrolled di batch yang sama dan belum memiliki pengajuan aktif/diterima), mengisi metadata + mengunggah dokumen **Proposal Topik**, lalu submit (`proposal_ta`).
4. **Fase 4 — Seleksi Calon Dospem:**
   - Proposal Topik yang masuk dikirim ke inbox seluruh calon dosen pembimbing yang terhubung pada topik tersebut (`topik_ta_dosen`).
   - Calon dosen melakukan aksi **Accept** (`diterima`) atau **Reject** (`ditolak`) disertai catatan review.
   - Keputusan **Accept** secara atomik menetapkan dosen tersebut sebagai pembimbing dan membentuk/mengaktifkan relasi bimbingan di `tugas_akhir` serta seluruh anggotanya di `anggota_tugas_akhir`.
5. **Fase 5 — Pre-TA / Fase Formal:**
   - Setelah proposal berstatus `diterima`, mahasiswa/kelompok masuk ke workspace TA terstruktur dengan navbar internal (`Kelola TA` | `Progres TA`) dan **4 card tahap formal**: **Sempro**, **TA 1**, **Semhas**, **Sidang Akhir**.
   - Di fase inilah **Proposal Formal/Umum** diunggah dan seluruh siklus bimbingan terhubung ke modul existing (`logbooks`, `janji_bimbingan`, `ujian_ta`, verifikasi Koordinator/TA & plotting fasilitas BAAK).
6. **Fase 6 — Batch 2 (`attempt = 2`):**
   - Apabila kelompok dinyatakan gagal/ditolak total di fase formal (mis. tidak lulus / diminta mengulang dari awal oleh Koordinator), status `tugas_akhir` ditandai selesai-gagal pada `attempt = 1` dan mahasiswa/kelompok masuk alur **Batch 2 (`attempt = 2`)** di dalam `batch_ta` yang sama.
   - Mahasiswa mengulang alur **pilih topik -> upload Proposal Topik -> seleksi calon dospem** dengan `attempt = 2` **tanpa menghapus histori `attempt = 1`** pada `proposal_ta` maupun `tugas_akhir`.

---

## 3. Lima Aturan Bisnis Terkunci (NON-NEGOTIABLE)

1. **Enroll & Kelompok:**
   - Enroll (`batch_enrollments`) wajib dilakukan **per individu** (`mahasiswa_id`) per `batch_ta_id`.
   - Kelompok (**1–3 mahasiswa**, termasuk pengaju utama sebagai ketua) baru dibentuk pada saat submit **Proposal Topik**, dan hanya boleh beranggotakan mahasiswa TA (`is_ta = true`) yang **sudah enrolled di `batch_ta_id` yang sama** serta belum memiliki pengajuan berstatus aktif (`diajukan` atau `diterima`/`lolos`) pada batch & `attempt` berjalan.
2. **Multi-Dospem (Single-Decision Accept):**
   - Satu `topik_ta` dapat memiliki `>= 1` calon dosen pembimbing melalui tabel pivot `topik_ta_dosen`.
   - Seluruh calon dosen pembimbing pada topik tersebut melihat Proposal Topik di inbox masing-masing, tetapi **keputusan pertama** (Accept atau Reject) langsung mengunci status proposal dan mencatat `reviewed_by`. Dosen calon lain di topik yang sama tidak bisa menimpa keputusan yang sudah terkunci.
   - Saat keputusan adalah **Accept**, dosen pengeksekusi otomatis ditetapkan sebagai `dosen_pembimbing_1_id` di `tugas_akhir` (dan calon dosen lain pada topik tersebut dapat dipilih/ditetapkan sebagai `dosen_pembimbing_2_id` opsional jika tersedia pada topik tsb).
3. **Kebebasan Penunjukan & Kuota Calon Dospem:**
   - Tidak ada pembatasan kuota global per dosen pada tingkat ruang `batch_ta` (kolom `max_kuota_dospem` telah dihapus). Koordinator bebas menetapkan `>= 1` calon dosen pembimbing pada setiap topik melalui `topik_ta_dosen`.
   - Satu topik tetap boleh menerima lebih dari 1 kelompok selama kuota internal topik (`topik_ta.kuota`, bila digunakan) masih tersedia dan pembimbing terkait bersedia meng-Accept.
4. **Reject Topik vs. Batch 2:**
   - Ditolak calon dospem pada fase **Proposal Topik** (`status = 'ditolak'` / `'tidak_lolos'`) **BUKAN Batch 2**.
   - Mahasiswa/kelompok tersebut tetap berada pada `attempt = 1` di batch yang sama dan dapat langsung memilih topik lain serta mengajukan Proposal Topik baru selama `batch_ta.status = 'buka'`.
   - Aturan *"1 topik per batch"* berarti maksimal **1 proposal berstatus aktif** (`diajukan` atau `diterima`) per mahasiswa per batch (per `attempt`).
5. **Mekanisme Batch 2:**
   - Menggunakan kolom integer `attempt` (default `1`, naik menjadi `2` ketika restart dari kegagalan fase formal) pada tabel `proposal_ta` dan `tugas_akhir` di dalam `batch_ta_id` yang sama.
   - **DILARANG** membuat record `batch_ta` baru untuk mengakomodasi Batch 2 dan **DILARANG** melakukan `DELETE` atas histori `attempt = 1` (`proposal_ta`, `tugas_akhir`, `logbooks`, `ujian_ta`).

---

## 4. Kontrak Skema Database (Evolusi, Bukan Duplikasi)

**PRINSIP WAJIB:** **DILARANG membuat tabel duplikat paralel** untuk topik atau proposal (seperti `topiks`, `batch_topiks`, `proposals`, `proposal_topik`). Tetap gunakan dan evolusikan tabel `topik_ta` dan `proposal_ta` yang sudah ada.

### 4.1 Konvensi Foreign Key & Tipe Data Aktual Codebase

Berdasarkan inspeksi langsung seluruh file di `database/migrations/*` dan `app/Models/*`, codebase menggunakan aturan konvensi yang ketat:

- **Referensi ke Mahasiswa (`mahasiswa_profiles.id`):**
  - Seluruh tabel domain akademik mereferensikan `mahasiswa_profiles.id` dengan nama kolom **`mahasiswa_id`** (bukan `users.id`).
  - Bukti aktual repo: `tugas_akhir.mahasiswa_id -> mahasiswa_profiles.id`, `anggota_tugas_akhir.mahasiswa_id -> mahasiswa_profiles.id`, `proposal_ta.mahasiswa_id -> mahasiswa_profiles.id`.
- **Referensi ke Dosen (`dosen_profiles.id`):**
  - Seluruh tabel domain pembimbingan, topik, pengujian, dan logbook mereferensikan `dosen_profiles.id` (bukan `users.id`).
  - Bukti aktual repo: `topik_ta.dosen_id -> dosen_profiles.id`, `janji_bimbingan.dosen_id -> dosen_profiles.id`, `tugas_akhir.dosen_pembimbing_1_id -> dosen_profiles.id`, `tugas_akhir.dosen_pembimbing_2_id -> dosen_profiles.id`, `logbooks.verified_by_dosen_id -> dosen_profiles.id`, `ujian_ta.dosen_penguji_1_id -> dosen_profiles.id`, `ujian_ta.dosen_penguji_2_id -> dosen_profiles.id`.
- **Referensi ke Akun User Lintas-Role (`users.id`):**
  - Hanya kolom audit/administratif lintas-role yang mereferensikan `users.id`.
  - Bukti aktual repo: `mahasiswa_profiles.user_id -> users.id`, `dosen_profiles.user_id -> users.id`, `ujian_ta.verified_by_ta_id -> users.id`, `arsip_tugas_akhir.uploaded_by_user_id -> users.id`.
  - Karena itu pada ekstensi skema baru:
    - `batch_ta.created_by` -> `users.id` (nullable, `nullOnDelete`)
    - `proposal_ta.reviewed_by` -> `dosen_profiles.id` (nullable, `nullOnDelete`)
- **Resolusi `TugasAkhir` Mahasiswa di Model:**
  - `User::tugasAkhir()` memprioritaskan relasi pivot `anggota_tugas_akhir` (`MahasiswaProfile::tugasAkhirKelompok` / `hasOneThrough`), dengan fallback ke `tugas_akhir.mahasiswa_id`.
- **Unique Index Kritis Eksisting yang Wajib Diperhatikan:**
  - `tugas_akhir.mahasiswa_id` memiliki `unique()`.
  - `anggota_tugas_akhir` memiliki **dua** constraint: `unique('mahasiswa_id')` dan `unique(['tugas_akhir_id', 'mahasiswa_id'])`.
  - `proposal_ta` memiliki `unique(['topik_ta_id', 'mahasiswa_id'])`.

### 4.2 Spesifikasi Tabel Baru

#### 1. `batch_ta` (Dibuat & Disederhanakan pada F1)
| Kolom | Tipe & Modifier | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` (`$table->id()`) | PK | Primary key |
| `nama` | `string(150)` | NOT NULL | Contoh: `"Tugas Akhir (TA) 2026/2027"`, `"TA 25/26"` *(Model menyediakan accessor `nama_batch`)* |
| `tahun_ajaran` | `string(20)` | NOT NULL | Contoh: `"2026/2027"`, `"2025/2026"` |
| `deskripsi` | `text` | `nullable()` | Catatan/instruksi ruang eCourse TA |
| `enroll_key` | `string(32)` | `nullable()->unique()` | Terisi = `status = 'buka'`; `null` = `status = 'tutup'` (mode arsip / periode lalu) |
| `status` | `string(20)` | `default('draft')` / disinkronkan model (`buka`/`tutup`) | Otomatis diatur pada `BatchTa::saving()` berdasarkan `enroll_key` |
| `created_by` | `foreignId` | `nullable()->constrained('users')->nullOnDelete()` | User Koordinator pembuat ruang TA |
| `timestamps` | `timestamps()` | `created_at`, `updated_at` | Standar Laravel |

#### 2. `batch_enrollments` (Dibuat pada F2)
| Kolom | Tipe & Modifier | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` (`$table->id()`) | PK | Primary key |
| `batch_ta_id` | `foreignId` | `constrained('batch_ta')->cascadeOnDelete()` | Referensi batch |
| `mahasiswa_id` | `foreignId` | `constrained('mahasiswa_profiles')->cascadeOnDelete()` | Mahasiswa TA yang enroll (profil, bukan `users`) |
| `enrolled_at` | `timestamp` | `useCurrent()` | Waktu mahasiswa berhasil enroll |
| `timestamps` | `timestamps()` | `created_at`, `updated_at` | Standar Laravel |
| *Unique* | `unique(['batch_ta_id', 'mahasiswa_id'])` | Named / composite | 1 mahasiswa hanya bisa enroll 1x pada batch yang sama |

#### 3. `topik_ta_dosen` (Dibuat pada F3+F4)
| Kolom | Tipe & Modifier | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` (`$table->id()`) | PK | Primary key |
| `topik_ta_id` | `foreignId` | `constrained('topik_ta')->cascadeOnDelete()` | Referensi ke `topik_ta` |
| `dosen_id` | `foreignId` | `constrained('dosen_profiles')->cascadeOnDelete()` | Calon pembimbing (referensi `dosen_profiles`) |
| `urutan` | `unsignedTinyInteger` | `default(1)` | Urutan preferensi calon dospem (`1`, `2`, dst.) |
| `timestamps` | `timestamps()` | `created_at`, `updated_at` | Standar Laravel |
| *Unique* | `unique(['topik_ta_id', 'dosen_id'])` | Composite | Mencegah dosen duplikat di 1 topik |

#### 4. `anggota_proposal_ta` (Dibuat pada F3+F4 — Dukungan Kelompok 1–3 Mahasiswa)
| Kolom | Tipe & Modifier | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` (`$table->id()`) | PK | Primary key |
| `proposal_ta_id` | `foreignId` | `constrained('proposal_ta')->cascadeOnDelete()` | Referensi ke `proposal_ta` |
| `mahasiswa_id` | `foreignId` | `constrained('mahasiswa_profiles')->cascadeOnDelete()` | Ketua / anggota kelompok (1–3 orang) |
| `peran` | `string(20)` | `default('anggota')` | Nilai sah: `ketua`, `anggota` |
| `timestamps` | `timestamps()` | `created_at`, `updated_at` | Standar Laravel |
| *Unique* | `unique(['proposal_ta_id', 'mahasiswa_id'])` | Composite | 1 mahasiswa tidak ganda dalam 1 proposal |

### 4.3 Spesifikasi Alter Tabel Existing

#### 1. Alter `topik_ta` (Dikerjakan pada F3+F4)
Kolom existing: `id`, `dosen_id` (`constrained('dosen_profiles')`), `judul_topik`, `deskripsi`, `bidang`, `prodi`, `kuota`, `status` (`enum('draft','dipublikasikan','ditutup')`), `tahap1_selesai`, `timestamps()`.
- **Tambahkan:**
  - `batch_ta_id`: `foreignId('batch_ta_id')->nullable()->after('id')->constrained('batch_ta')->cascadeOnDelete()` (dibuat nullable agar seeder/data legacy tetap kompatibel, namun wajib diisi untuk topik baru di dalam batch).
- **Kebijakan Backward-Compatibility `dosen_id`:**
  - Saat Koordinator menyimpan topik dengan multi-dospem (`topik_ta_dosen`), kolom legacy `topik_ta.dosen_id` **WAJIB tetap diisi dengan ID calon dospem urutan pertama (`dosen_ids[0]`)** (atau buat `dosen_id` nullable pada alter, tetap sync dengan calon dospem #1). Dengan demikian relasi `TopikTa::dosen()` dan data legacy tetap utuh.

#### 2. Alter `proposal_ta` (Dikerjakan pada F3+F4 dan dipakai di F5)
Kolom existing: `id`, `topik_ta_id`, `mahasiswa_id` (ketua/pengaju utama), `judul_proposal`, `ringkasan`, `file_proposal`, `link_ecourse`, `status` (`enum('diajukan','tahap1_direview','lolos','tidak_lolos')`), `catatan_dosen`, `tanggal_keputusan`, `timestamps()`, serta `unique(['topik_ta_id', 'mahasiswa_id'])`.
- **Tambahkan / Ubah:**
  - `batch_ta_id`: `foreignId('batch_ta_id')->nullable()->after('id')->constrained('batch_ta')->cascadeOnDelete()`
  - `attempt`: `unsignedInteger('attempt')->default(1)->after('mahasiswa_id')` (1 = pengajuan awal/utama; 2 = Batch 2 setelah gagal formal)
  - `reviewed_by`: `foreignId('reviewed_by')->nullable()->after('status')->constrained('dosen_profiles')->nullOnDelete()` (mencatat calon dospem yang mengunci keputusan pertama kali)
  - `catatan_review`: `text('catatan_review')->nullable()->after('catatan_dosen')` (dipakai untuk feedback keputusan Accept/Reject calon dospem; tetap pertahankan `catatan_dosen` untuk kompatibilitas data lama)
  - **Dukungan Kelompok:** `proposal_ta.mahasiswa_id` merepresentasikan **Ketua Pengaju** (agar test/query lama tetap berjalan), sedangkan seluruh anggota kelompok (1–3 mahasiswa termasuk ketua) disimpan di tabel pivot `anggota_proposal_ta` melalui relasi `ProposalTa::anggota()`.
  - **Konversi Kolom `status`:** Ubah `status` dari `enum` menjadi `string(30)->default('diajukan')` dengan nilai kanonik alur baru: `'diajukan'`, `'diterima'`, `'ditolak'` (tetap akomodir nilai lama `'tahap1_direview'`, `'lolos'`, `'tidak_lolos'` di helper model seperti `ProposalTa::isAccepted()` / `status_badge`).
  - **Pembaruan Unique Constraint (Wajib Hati-Hati di MySQL):**
    - Sebelum menghapus `unique(['topik_ta_id', 'mahasiswa_id'])`, buat index pendukung `$table->index('topik_ta_id')` dan `$table->index('mahasiswa_id')` terlebih dahulu agar FK di MySQL tidak terblokir (Error 1553).
    - Ganti dengan `$table->unique(['batch_ta_id', 'topik_ta_id', 'mahasiswa_id', 'attempt'], 'proposal_ta_batch_topik_mhs_attempt_unique')` agar mahasiswa yang gagal di `attempt = 1` tetap dapat mengajukan pada `attempt = 2` (atau topik lain setelah ditolak). *Catatan: aturan "maksimal 1 proposal aktif (`diajukan`/`diterima`) per mahasiswa per batch & attempt" ditegakkan di level Service/Controller dengan `DB::transaction()` + `lockForUpdate()`, termasuk mengecek tabel `anggota_proposal_ta` agar anggota kelompok juga tidak double-submit.*

#### 3. Alter `tugas_akhir` & `anggota_tugas_akhir` (F5 & F8)
Kolom existing `tugas_akhir`: `id`, `mahasiswa_id` (`unique()->constrained('mahasiswa_profiles')`), `dosen_pembimbing_1_id`, `dosen_pembimbing_2_id`, `judul`, `abstrak`, `prodi`, `tahun_ajaran`, `status` (`enum('proposal','pengerjaan','sempro','seminar_ta','sidang_akhir','selesai','revisi')`), `timestamps()`.
- **Tambahkan pada `tugas_akhir` (mulai F5):**
  - `batch_ta_id`: `foreignId('batch_ta_id')->nullable()->after('id')->constrained('batch_ta')->nullOnDelete()`
  - `proposal_ta_id`: `foreignId('proposal_ta_id')->nullable()->after('batch_ta_id')->constrained('proposal_ta')->nullOnDelete()`
  - `attempt`: `unsignedInteger('attempt')->default(1)->after('proposal_ta_id')`
  - `fase`: `string(30)->default('pre_ta')->after('status')` — nilai sah: `pre_ta`, `sempro`, `ta_1`, `semhas`, `sidang_akhir`, `selesai`, `gagal_batch_1`.
- **Evolusi Unique Index untuk Multi-Attempt (Disiapkan di F5 atau paling lambat F8):**
  - Karena aturan Batch 2 mewajibkan histori `tugas_akhir` (`attempt = 1`) **TIDAK DIHAPUS** saat mahasiswa membuat `tugas_akhir` baru (`attempt = 2`), constraint `unique('mahasiswa_id')` pada `tugas_akhir` dan `unique('mahasiswa_id')` pada `anggota_tugas_akhir` harus direlaksasi saat memasuki alur Batch 2:
    - Pada `tugas_akhir`: buat `$table->index('mahasiswa_id')`, drop `unique('mahasiswa_id')`, lalu pasang `$table->unique(['mahasiswa_id', 'batch_ta_id', 'attempt'], 'ta_mhs_batch_attempt_unique')`.
    - Pada `anggota_tugas_akhir`: buat `$table->index('mahasiswa_id')`, lalu drop `unique('mahasiswa_id')` dengan tetap mempertahankan `$table->unique(['tugas_akhir_id', 'mahasiswa_id'])`.
    - Resolusi TA aktif di `User::tugasAkhir()` harus mengurutkan/memfilter berdasarkan `attempt` tertinggi / `fase != 'gagal_batch_1'`.

### 4.4 Catatan Kompatibilitas Migrasi (MySQL, PostgreSQL, & SQLite Test)

1. **DILARANG membuat kolom `$table->enum(...)` baru.** Gunakan `$table->string('kolom', 30)->default('...')` agar migrasi identik dan bebas error di SQLite `:memory:`, MySQL, maupun PostgreSQL.
2. **DILARANG memanggil `$table->enum(...)->change()` secara mentah.** Untuk mengubah kolom `enum` eksisting (seperti `proposal_ta.status`), gunakan pengecekan driver seperti pola pada `2026_11_03_072157_update_jenis_ujian_in_ujian_ta_table.php`:
   - `pgsql`: drop constraint check lama lalu `ALTER COLUMN ... TYPE VARCHAR(30)`.
   - `mysql`: `DB::statement("ALTER TABLE proposal_ta MODIFY status VARCHAR(30) NOT NULL DEFAULT 'diajukan'")`.
   - `sqlite` (test): `$table->string('status', 30)->default('diajukan')->change()` (atau biarkan string schema builder SQLite menanganinya).
3. **Aturan MySQL Error 1553 (`Cannot drop index needed in a foreign key constraint`):** Jika ingin melakukan `dropUnique` pada kolom ber-FK (`proposal_ta.topik_ta_id`, `tugas_akhir.mahasiswa_id`, `anggota_tugas_akhir.mahasiswa_id`), **WAJIB tambahkan `$table->index('kolom_fk')` pada statement `Schema::table` sebelumnya** sebelum memanggil `dropUnique`.
4. **Sediakan `down()` yang bersih** pada setiap file migrasi baru maupun alter.

---

## 5. Peta Fitur, Branch, Urutan Merge, & Kepemilikan File (Anti-Konflik)

### 5.1 Putaran 1 — Fondasi Batch, Enroll, Topik/Proposal Topik, & Seleksi Dospem

| Kode | Branch | Developer | Dependensi / Urutan Merge | Lingkup Fitur | File Owned (HANYA boleh sentuh file ini) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **F1** | `feature/batch-ta-core` | **Joice** | **Urutan 1 (Fondasi)** | Migration & Model `BatchTa`, CRUD ruang eCourse per card (`Daftar TA`, `TA 25/26`, `New TA`), auto-open via `enroll_key` (tanpa dropdown status & tanpa `max_kuota_dospem`), serta tampilan isi periode pada halaman detail. | - `database/migrations/*_create_batch_ta_table.php`<br>- `database/migrations/*_simplify_batch_ta_for_ecourse_model.php`<br>- `app/Models/BatchTa.php`<br>- `app/Http/Controllers/BatchTaController.php`<br>- `app/Http/Requests/*BatchTaRequest.php`<br>- `resources/views/batch-ta/*`<br>- `tests/Feature/BatchTaTest.php`<br>- Append route prefix `/koordinator/batch-ta` (`koordinator.batch-ta.*`) di `routes/web.php` & entry points di `layouts/notion.blade.php`, `koordinator/index.blade.php`, `dashboard/index.blade.php` |
| **F2** | `feature/batch-enroll` | **Ika** | **Urutan 2** *(Blocked by F1)* | Migration & Model `BatchEnrollment`, daftar batch berstatus `buka` di dashboard Mahasiswa TA, modal/form verifikasi `enroll_key`, status enrollment mahasiswa. | - `database/migrations/*_create_batch_enrollments_table.php`<br>- `app/Models/BatchEnrollment.php`<br>- `app/Http/Controllers/BatchEnrollmentController.php`<br>- `app/Http/Requests/*Enroll*`<br>- `resources/views/dashboard/partials/batch-list.blade.php` *(partial terisolasi, di-`@include` di `dashboard/index.blade.php`)*<br>- `tests/Feature/BatchEnrollmentTest.php`<br>- Append relasi di `BatchTa.php` / `MahasiswaProfile.php` & route `/batch/{batch}/enroll` di `routes/web.php` |
| **F3+F4** | `feature/batch-topik-proposal` | **Desnita** | **Urutan 3** *(Blocked by F1; ideal setelah F2 di-merge)* | Alter `topik_ta` (+ `batch_ta_id`), create `topik_ta_dosen` & `anggota_proposal_ta`, alter `proposal_ta`. CRUD Topik + multi-dospem oleh Koordinator di dalam batch. Mahasiswa enrolled pilih 1 topik, bentuk kelompok (1–3 mhs enrolled di batch yg sama), & submit **Proposal Topik**. | - `database/migrations/*_update_topik_and_proposal_for_batch_ta.php`<br>- `app/Models/TopikTa.php`, `app/Models/ProposalTa.php`, `app/Models/AnggotaProposalTa.php`<br>- `app/Http/Controllers/TopikTaController.php`<br>- `app/Http/Controllers/ProposalTaController.php`<br>- `app/Http/Requests/*Topik*`, `*Proposal*`<br>- `resources/views/topik/*`<br>- `tests/Feature/TopikProposalTest.php` *(update terkontrol & terdokumentasi)*<br>- Append route topik/proposal di `routes/web.php` |
| **F5** | `feature/dospem-proposal-review` | **Fredrick** | **Urutan 4** *(Blocked by F3+F4)* | Inbox **Proposal Topik** masuk bagi seluruh calon dospem pemilik topik (`topik_ta_dosen`). Aksi **Accept** / **Reject** (single-decision lock), otomatis create/link `tugas_akhir` + `anggota_tugas_akhir` + alter `tugas_akhir` (`batch_ta_id`, `proposal_ta_id`, `attempt`, `fase`). | - `database/migrations/*_add_batch_fields_to_tugas_akhir_table.php`<br>- `app/Models/TugasAkhir.php`, `app/Models/DosenProfile.php`<br>- `app/Http/Controllers/DospemProposalReviewController.php` *(atau method review di `ProposalTaController.php` jika F3+F4 sudah merge)*<br>- `app/Http/Requests/*ReviewProposal*`<br>- `resources/views/dosen/proposal-review/*` *(atau `resources/views/topik/index-dosen.blade.php`)*<br>- `tests/Feature/DospemProposalReviewTest.php`<br>- Append route review dosen di `routes/web.php` & menu inbox di `layouts/notion.blade.php` |

### 5.2 Putaran 2 — Workspace Pre-TA, Integrasi Pipeline Formal, & Batch 2 Restart

| Kode | Branch | Developer | Dependensi / Urutan Merge | Lingkup Fitur | File Owned (HANYA boleh sentuh file ini) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **F6** | `feature/pre-ta-shell` | **Joice** | **Putaran 2 — Urutan 5** *(Setelah Putaran 1 lengkap)* | Workspace Pre-TA untuk mahasiswa yang Proposal Topiknya sudah `diterima` (`tugas_akhir` aktif): navbar internal (`Kelola TA` \| `Progres TA`) dan **4 card tahap formal** (`Sempro`, `TA 1`, `Semhas`, `Sidang Akhir`) berbasis data aktual. | - `app/Http/Controllers/DashboardController.php` *(bagian workspace TA)*<br>- `resources/views/dashboard/index.blade.php` & `resources/views/dashboard/partials/pre-ta-*.blade.php`<br>- `tests/Feature/PreTaShellTest.php` & penyesuaian `DashboardOfficialStepsTest.php` jika kontrak card berubah eksplisit |
| **F7** | `feature/pre-ta-formal-pipeline` | **Ika** | **Putaran 2 — Urutan 6** *(Blocked by F6)* | Menghubungkan 4 card tahap formal & upload **Proposal Formal** pada fase Sempro ke modul existing `UjianTa`, `Logbook`, `JanjiBimbingan`, serta antrean verifikasi Koordinator/BAAK + update `tugas_akhir.fase`. | - `app/Http/Controllers/UjianController.php` *(hanya hook sinkronisasi `fase` & Proposal Formal)*<br>- `resources/views/ujian/index.blade.php`<br>- `tests/Feature/PreTaFormalPipelineTest.php` |
| **F8** | `feature/batch-2-restart` | **Desnita / Fredrick** | **Putaran 2 — Urutan 7** *(Blocked by F6 & F7)* | Alur gagal/ditolak total di fase formal (`fase = 'gagal_batch_1'`) -> memicu **Batch 2 (`attempt = 2`)** pada `proposal_ta` & `tugas_akhir` di batch yang sama -> mengulang pilih topik tanpa menghapus histori `attempt = 1`. Termasuk relaksasi `unique('mahasiswa_id')` di `tugas_akhir` & `anggota_tugas_akhir`. | - `database/migrations/*_support_multi_attempt_tugas_akhir.php`<br>- `app/Models/User.php` (`tugasAkhir()` aware `attempt` aktif), `app/Models/TugasAkhir.php`<br>- `app/Http/Controllers/BatchRestartController.php`<br>- `resources/views/koordinator/batch/restart*` & UI banner Batch 2 mahasiswa<br>- `tests/Feature/Batch2RestartTest.php` |

### 5.3 Aturan Anti-Konflik Lintasi Branch

1. **DILARANG menyentuh file milik fitur lain.** Jika membutuhkan method/scope dari branch sebelumnya yang belum merge ke `main`, tunggu PR sebelumnya selesai di-merge ke `main` lalu `git pull origin main` / rebase branch Anda.
2. **Aturan Editing Shared Files (`routes/web.php`, `resources/views/layouts/notion.blade.php`, `database/seeders/DatabaseSeeder.php`):**
   - Tambahkan blok baru dengan **komentar pembatas fitur** (contoh: `// === F1: Batch TA Core ===`) di bagian bawah grup middleware terkait agar konflik Git mudah di-resolve secara aditif.
   - **DILARANG memodifikasi blok milik fitur lain atau route existing** di luar lingkup fitur Anda.

---

## 6. Zona Larangan & Anti-Regresi (Putaran 1)

1. **Modul Terlarang untuk Di-rewrite pada Putaran 1 (`F1–F5`):**
   - `app/Http/Controllers/LogbookController.php` (logika multi-bab `bab_progresses` & filter `?bab=`).
   - `app/Http/Controllers/JanjiBimbinganController.php`.
   - `app/Http/Controllers/UjianController.php` (alur Form Siap Maju, penjadwalan BAAK, penguji, & verifikasi).
   - `app/Http/Controllers/ArsipController.php`.
   - `app/Http/Controllers/AuthController.php` (login & demo-login tanpa Kaprodi).
2. **Test Suite Existing Wajib Tetap PASS:**
   - `tests/Feature/NonTaRedirectTest.php` (Mahasiswa Non-TA WAJIB tetap langsung diarahkan ke `route('arsip.index')`).
   - `tests/Feature/LogbookMultiBabTest.php`
   - `tests/Feature/UjianSiapMajuTest.php`
   - `tests/Feature/KaprodiKoordinatorTest.php`
   - `tests/Feature/DashboardOfficialStepsTest.php`
   - `tests/Feature/ViewRenderingTest.php`
   - *Pengecualian Terkontrol:* `tests/Feature/TopikProposalTest.php` boleh dan hanya boleh diperbarui secara eksplisit di fase **F3–F5** untuk menyesuaikan kontrak baru (batch enrollment, multi-dospem, dan alur Proposal Topik Koordinator-centric), dengan perubahan yang didokumentasikan jelas pada pesan commit.
3. **Integritas Data & UI:**
   - **DILARANG** hardcode status progres, badge lolos/gagal, atau data dummy di dalam Blade view (seluruh status harus diturunkan dari data database/Eloquent).
   - **Konsistensi Terminologi UI (WAJIB):**
     - Gunakan istilah **"Proposal Topik"** untuk dokumen & pengajuan di Fase 3–4 (proses seleksi calon dosen pembimbing dalam Batch TA).
     - Gunakan istilah **"Proposal Formal"** (atau **"Proposal Seminar Proposal"**) untuk dokumen & pengajuan di Fase 5 (Workspace Pre-TA / tahap Sempro menuju `ujian_ta`).

---

## 7. Standar Coding, Testing, & Git

- **Validasi Input:** Gunakan class `FormRequest` khusus (`php artisan make:request ...`) pada setiap endpoint `POST`/`PUT`/`PATCH`, termasuk validasi file (`mimes:pdf`, batas ukuran) dan otorisasi `authorize()`.
- **Relasi Eloquent:** Definisikan seluruh `BelongsTo`, `HasMany`, `BelongsToMany`, dan `HasOneThrough` secara eksplisit lengkap dengan return type hint di `app/Models/*`. Hindari N+1 query dengan eager loading (`with(...)` / `loadMissing(...)`).
- **Keamanan Transaksi & Concurrency (`DB::transaction`):** Proses kritis **WAJIB** dibungkus dalam `DB::transaction(function () { ... })` dengan pessimistic locking (`->lockForUpdate()`):
  1. **Enroll Mahasiswa ke Batch (F2):** Cek status batch `buka`, cocokkan `enroll_key`, dan cegah duplikasi record enrollment.
  2. **Submit Proposal Topik & Bentuk Kelompok (F3+F4):** Kunci pengecekan bahwa seluruh anggota kelompok (1–3 mhs) terdaftar di `batch_enrollments` batch yang sama dan tidak memiliki proposal aktif (`diajukan` / `diterima` pada `attempt` yang sama).
  3. **Keputusan Accept/Reject Calon Dospem (F5):** Kunci baris `proposal_ta` (`->lockForUpdate()`), pastikan status masih `diajukan` (single-decision lock) dan dosen berwenang adalah salah satu calon pada `topik_ta_dosen`, lalu buat/aktifkan `tugas_akhir` + `anggota_tugas_akhir` secara atomik.
- **Verifikasi Testing:**
  - Wajib menjalankan `php artisan test` sebelum menyatakan fitur selesai.
  - Setiap fitur (`F1–F8`) wajib memiliki feature test yang mencakup happy path, otorisasi role/middleware, dan edge case aturan bisnis terkunci.
- **Standar Git & Commit:**
  - **Aturan 1 Perubahan = 1 Commit (Granular Commits):** Setiap perubahan logis (mis. ubah skema/model, ubah controller/validasi, ubah tampilan card, ubah form, atau tambah seeder/test) **WAJIB** di-commit terpisah satu per satu secara atomik — dilarang menggabungkan banyak perubahan berbeda ke dalam satu commit besar.
  - Seluruh pekerjaan dilakukan pada **feature branch masing-masing** sesuai tabel Bagian 5, di-branch dari `main` terbaru.
  - Gunakan format **Conventional Commits**: `feat(scope): ...`, `fix(scope): ...`, `refactor(scope): ...`, `test(scope): ...`, `docs(scope): ...`.
  - **DILARANG force-push** (`git push --force`) dan dilarang commit langsung ke `main` untuk fitur F1–F8.
