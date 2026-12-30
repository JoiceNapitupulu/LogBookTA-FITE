# Dokumentasi Arsitektur LogBookTA-FITE: 6 BPMN To-Be, Use Case Diagram, dan ERD Lengkap

Dokumen ini disusun sebagai acuan tunggal pembuatan diagram untuk laporan dan presentasi proyek **LogBookTA-FITE**, selaras penuh dengan:
- Implementasi aplikasi Laravel aktual pada repository `LogBookTA-FITE` (per commit `23ba4b9`).
- **Buku Pedoman Pelaksanaan Tugas Akhir v3** Program Studi Sarjana Sistem Informasi, FITE – Institut Teknologi Del (22 Juli 2026).

> [!IMPORTANT]
> Seluruh diagram di dokumen ini **bersih dari fitur dan kolom legacy** yang sudah dihapus/tidak dipakai: tidak memuat aktor `Kaprodi` maupun `Guest`, tidak memuat `4 Ronde Seleksi` / `Ronde Extra FIFO` / syarat wajib 3 kandidat, tidak memuat `Batch 2` di ruang yang sama, tidak memuat `BAAK` pada Janji Bimbingan, tidak memuat format `ZIP` pada Logbook, tidak memuat `eCourse` pada tautan pengumpulan proposal, serta tidak mencantumkan kolom legacy (`is_kaprodi`, `ronde_*`, `cetak_h2_*`, `kata_kunci`).

---

## Ringkasan 5 Aktor Aktif

| Aktor | Role di Sistem | Cakupan Wewenang | Rujukan Pedoman TA IT Del v3 |
| :--- | :--- | :--- | :--- |
| **Mahasiswa** | `mahasiswa` | Peserta TA (`is_ta = true`) dapat enroll ruang sesuai prodinya, mengajukan proposal, bimbingan, notula, seminar/sidang, dan ganti judul. Seluruh mahasiswa (termasuk tingkat 3 / belum enroll) dapat mengakses Pustaka Arsip TA. | Bab 2.1 (hal. 3–4) |
| **Dosen** | `dosen` | Menjalankan peran **Calon Pembimbing**, **Dosen Pembimbing (P1 / P2)**, dan **Dosen Penguji (P1 / P2)** lintas prodi sesuai penugasan. | Bab 2.2 & 2.3 (hal. 4–6) |
| **Koordinator TA** | `dosen` + `is_koordinator_ta = true` | Generalisasi dari aktor **Dosen** dengan lingkup manajemen **terbatas pada program studinya sendiri** (maks. 1 Koordinator TA aktif per prodi). | Bab 2.4 (hal. 6–7) |
| **BAAK FITE** | `baak` | Menetapkan tanggal, jam pelaksanaan, ruangan, dan tautan Zoom Seminar/Sidang TA (validasi anti-bentrok) serta memantau kalender jadwal. | Bab 2.7 (hal. 8–9) & Lampiran B (hal. 4) |
| **Teaching Assistant** | `teaching_assistant` | Memverifikasi status Clear Perpustakaan (berkoordinasi dengan Perpustakaan di luar sistem) serta mempublikasikan & mengelola Pustaka Arsip TA. | Bab 2.4 (hal. 6) & Bab 2.7 #5, #7 (hal. 9) |

---

## Bagian 1 — 6 Diagram BPMN To-Be Lengkap

Diagram di bawah menggunakan `flowchart` dengan `subgraph` sebagai representasi **Swimlane / Pool**, node oval/stadion sebagai **Start / End Event**, kotak sebagai **Task**, dan belah ketupat sebagai **Gateway** agar mudah dipindahkan ke Bizagi Modeler atau Draw.io.

### BPMN 1 — Pengelolaan Ruang TA, Kuota Dosen, dan Publikasi Topik

- **Pool / Lane (1):** `Koordinator TA (per Prodi)`
- **Tujuan:** Menyiapkan ruang periode TA per prodi, mengatur status buka/arsip otomatis lewat Enrollment Key, menetapkan kuota bimbingan per tahun ajaran dan ambang minimal notula, serta mempublikasikan daftar topik beserta 1–2 calon dosen pembimbing.

```mermaid
flowchart TD
    subgraph Koor["Lane: Koordinator TA (per Prodi)"]
        S1(["Start: Periode TA Baru"]) --> T1["Membuat Ruang & Periode TA (prodi otomatis sesuai Koordinator)"]
        T1 --> T2["Mengisi Nama, Tahun Ajaran, Deskripsi, & Enrollment Key (opsional)"]
        T2 --> G1{"Enrollment Key diisi? (XOR)"}
        G1 -- "Tidak (kosong)" --> T3["Menutup Ruang TA Otomatis (Mode Arsip)"]
        T3 --> E1(["End: Ruang Arsip Tersimpan"])
        G1 -- "Ya" --> T4["Membuka Ruang TA Otomatis"]
        T4 --> T5["Menetapkan Kuota Bimbingan Dosen per Tahun Ajaran"]
        T5 --> G2{"Cara Input Topik TA? (Inclusive OR)"}
        G2 -- "Manual" --> T7["Memasukkan Topik TA Manual & 1-2 Calon Pembimbing"]
        G2 -- "Impor CSV" --> T8["Mengunduh Template & Mengimpor CSV Topik TA (1-2 Calon)"]
        T7 --> G2M{"Merge (Inclusive OR)"}
        T8 --> G2M
        G2M --> T9["Mempublikasikan Topik TA"]
        T9 --> E2(["End: Ruang TA Siap Dibuka untuk Mahasiswa"])
    end
```

**Langkah Alur:**
1. Koordinator TA membuat ruang & periode TA (atribut `prodi` otomatis mengikuti prodi Koordinator pembuatnya).
2. Jika `enroll_key` diisi, status ruang otomatis `buka`; jika dikosongkan, status ruang otomatis `tutup` (mode arsip periode lalu).
3. Koordinator menetapkan **Kuota Bimbingan Dosen** per ruang TA (`batch_dosen_quotas`). *(Nilai minimal notula disetujui sudah memiliki default otomatis di sistem: Sempro = 4, TA-I/Semhas/Sidang = 8, dan dapat diubah opsional.)*
4. Daftar topik beserta 1–2 calon dosen pembimbing dimasukkan secara **Manual**, **Impor CSV**, atau keduanya (*Inclusive OR Gateway*), lalu dipublikasikan.

---

### BPMN 2 — Pendaftaran Ruang TA (Enroll), Seleksi Proposal Topik, dan Usulan Pembimbing 2

- **Pool / Lane (3):** `Mahasiswa TA (sesuai Prodi)` | `Dosen Pembimbing (P1 / P2)` | `Koordinator TA (sesuai Prodi)`
- **Tujuan:** Memfasilitasi pendaftaran mahasiswa ke ruang prodinya, pengajuan Proposal Topik (Topik Katalog atau Topik Mandiri) berkelompok 1–3 mahasiswa, seleksi *blind proposal* (*single-decision lock*), serta **Flow H** (Usulan Pembimbing 2 dengan penetapan resmi oleh Koordinator TA sesuai Bab 2.2 hak #4 & Bab 4.2 tahap 4).

```mermaid
flowchart TD
    subgraph Mhs["Lane: Mahasiswa TA (sesuai Prodi)"]
        S2(["Start: Mahasiswa TA Login"]) --> M1["Melihat Ruang TA Terbuka (khusus Prodi sendiri)"]
        M1 --> M2["Memasukkan Enrollment Key"]
        M2 --> G_Key{"Key valid & sesuai prodi?"}
        G_Key -- "Tidak" --> M2
        G_Key -- "Ya" --> M3["Mencatat Pendaftaran Mahasiswa (Enrolled)"]
        M3 --> G_Topik{"Sumber Topik?"}
        G_Topik -- "Topik Katalog Dosen" --> M4["Memilih Topik Katalog (1-2 Calon Pembimbing)"]
        G_Topik -- "Topik Mandiri" --> M5["Mengajukan Topik Mandiri (1 Utama + 1 Pendamping)"]
        M4 --> M6["Membentuk Kelompok TA (1-3 Mhs Enrolled)"]
        M5 --> M6
        M6 --> M7["Mengunggah Proposal (PDF/DOCX) & Tautan Google Drive"]
        M7 --> M8["Mengirim Proposal Topik"]
        M_End(["End: Kelompok TA Aktif Terbentuk"])
    end

    subgraph Dsn["Lane: Dosen Pembimbing"]
        D1["Meninjau Proposal secara Anonim (Blind Review)"]
        D1 --> G_Dec{"Keputusan Pertama (Single-Decision Lock)?"}
        G_Dec -- "Ditolak" --> D2["Mencatat Alasan Penolakan & Mengunci Proposal"]
        G_Dec -- "Diterima" --> D3["Membentuk Kelompok TA (kode_ta), Menetapkan P1/P2, & Mengurangi Kuota"]
        D3 --> G_NeedP2{"Perlu Usulkan Pembimbing 2?"}
        G_NeedP2 -- "Tidak (sudah 2 atau cukup 1)" --> M_End
        G_NeedP2 -- "Ya (baru punya P1)" --> D4["Mengusulkan Calon Pembimbing 2"]
        D4 --> D5["Meninjau Usulan Pembimbing 2"]
        D5 --> G_P2{"Calon P2 Bersedia?"}
        G_P2 -- "Tolak" --> D6["Menolak Usulan Pembimbing 2"]
        G_P2 -- "Bersedia" --> D7["Menyatakan Bersedia Menjadi Pembimbing 2"]
    end

    subgraph Koor["Lane: Koordinator TA (sesuai Prodi)"]
        K1["Menerima Notifikasi & Memeriksa Sisa Kuota Calon P2"]
        K1 --> G_Koor{"Tetapkan sebagai Pembimbing 2?"}
        G_Koor -- "Tolak" --> K2["Menolak Usulan Pembimbing 2 (Kuota Utuh)"]
        G_Koor -- "Tetapkan (kuota tersedia)" --> K3["Menetapkan Resmi Pembimbing 2 & Mengurangi Kuota"]
        K3 --> K4["Mengirim Notifikasi Penetapan ke P1, P2, & Mahasiswa"]
    end

    M8 --> D1
    D2 --> M4
    D2 --> M5
    D6 --> D4
    D7 --> K1
    K2 --> D4
    K4 --> M_End
```

**Langkah Alur:**
1. Mahasiswa TA (`is_ta = true`) hanya melihat dan dapat enroll ke ruang TA prodinya sendiri menggunakan Enrollment Key.
2. Kelompok beranggotakan **1–3 mahasiswa** yang sama-sama sudah enrolled di ruang tersebut memilih **Topik Katalog** (calon dosen otomatis) atau **Topik Mandiri** (1 Utama wajib + 1 Pendamping opsional), lalu mengunggah Proposal Topik (PDF/DOCX) dan tautan Google Drive opsional.
3. Proposal masuk ke inbox seluruh calon pembimbing secara *blind*; **keputusan pertama** langsung mengunci proposal. Jika **Ditolak**, mahasiswa langsung memilih/mengajukan topik lain (bukan Batch 2). Jika **Diterima**, `tugas_akhir` (`kode_ta`) terbentuk otomatis dan sisa kuota berkurang.
4. **Sub-alur Usulan Pembimbing 2 (Flow H):** Bila baru ada 1 pembimbing, P1 mengusulkan calon P2 (`menunggu`) -> calon P2 klik **Bersedia** (`menunggu_koordinator`, kuota & P2 belum berubah) -> Koordinator TA seprodi mengecek kuota lalu klik **Tetapkan** (`diterima`, `dosen_pembimbing_2_id` terisi & kuota berkurang 1) atau **Tolak** (`ditolak`, kuota utuh).

---

### BPMN 3 — Penjadwalan Janji Bimbingan dan Notula (Logbook) Bimbingan

- **Pool / Lane (2):** `Mahasiswa TA` | `Dosen Pembimbing (P1 / P2)`
- **Tujuan:** Mengatur pengajuan janji bimbingan satu arah (Mahasiswa -> Pembimbing miliknya tanpa lane BAAK), pencatatan notula *free-text* dengan loop revisi hingga disetujui, serta ekspor/gabung PDF notula disetujui sebagai lampiran **Formulir Bimbingan TA-I / TA-II**.

```mermaid
flowchart TD
    subgraph Mhs3["Lane: Mahasiswa TA"]
        S3(["Start: Kebutuhan Bimbingan"]) --> BM1["Mengajukan Janji Bimbingan ke P1/P2 (lokasi opsional)"]
        BM2["Memperbarui Lokasi Ruangan (via BAAK di luar sistem)"]
        BM3["Mencatat Notula Free-Text (Tahap & Dospem wajib)"]
        BM4["Mengirim Notula Bimbingan"]
        BM5["Memperbaiki Notula & Mengunggah Ulang Dokumen (PDF/Word)"]
        BM6["Mengekspor / Menggabungkan PDF Notula Disetujui"]
        E3(["End: Formulir Bimbingan Siap"])
    end

    subgraph Dsn3["Lane: Dosen Pembimbing (P1 / P2)"]
        BD1["Meninjau Pengajuan Janji Bimbingan"]
        BD1 --> G_Janji{"Janji Disetujui?"}
        G_Janji -- "Tolak (alasan)" --> BM1
        G_Janji -- "Setuju" --> BD2["Menyetujui Janji Bimbingan"]
        BD2 --> BD3["Melaksanakan Bimbingan & Menandai Selesai"]
        BD4["Mengevaluasi Notula (Catatan wajib, lampiran opsional)"]
        BD4 --> G_Notula{"Keputusan Evaluasi?"}
        G_Notula -- "Perlu Revisi" --> BD5["Menetapkan Status Perlu Revisi"]
        G_Notula -- "Disetujui" --> BD6["Menyetujui & Mengunci Notula Permanen"]
    end

    BM1 --> BD1
    BD2 --> BM2
    BM2 --> BD3
    BD3 --> BM3
    BM3 --> BM4
    BM4 --> BD4
    BD5 --> BM5
    BM5 --> BM4
    BD6 --> BM6
    BM6 --> E3
```

**Langkah Alur:**
1. Pengajuan janji bimbingan bersifat satu arah dari Mahasiswa khusus kepada `dosen_pembimbing_1_id` atau `dosen_pembimbing_2_id` miliknya. Lokasi/ruangan bersifat opsional dan dapat diperbarui setelah booking ruangan melalui BAAK di luar sistem.
2. Setelah bimbingan selesai (catatan hasil opsional), mahasiswa membuat notula (dari draf janji atau manual) dengan field **Tahap Seminar `*`**, **Dosen Pembimbing `*`**, **Topik Progres `*`**, **Notula Bimbingan `*`**, **Bab (Opsional)**, dan dokumen **PDF / Word (Opsional)**.
3. Saat dosen mengevaluasi (**Catatan Evaluasi Dosen `*`** wajib, **Unggah Lampiran Revisi Opsional — PDF / Word**):
   - **Perlu Revisi:** tombol evaluasi disembunyikan sampai mahasiswa mengirim ulang perbaikan (status otomatis kembali ke `pending`).
   - **Disetujui:** notula terkunci permanen dan siap digabungkan ke PDF ekspor (`GET /logbook/export`) per tahap seminar atau seluruh tahap.

---

### BPMN 4 — Pendaftaran, Penjadwalan, Pelaksanaan, dan Revisi Seminar/Sidang TA (4 Tahap Formal)

- **Pool / Lane (4):** `Mahasiswa TA` | `Dosen Pembimbing & Penguji` | `Koordinator TA (per Prodi)` | `BAAK FITE`
- **Tujuan:** Mengatur siklus asesmen resmi untuk keempat tahap (**Seminar Proposal**, **Seminar TA-I**, **Seminar Hasil**, dan **Sidang TA-II / Akhir**), termasuk Form Siap Maju 1–2 pembimbing, anti-bentrok jadwal, penilaian, revisi 3 pihak, dan penguncian permanen.

```mermaid
flowchart TD
    subgraph Mhs4["Lane: Mahasiswa TA"]
        S4(["Start: Tahap Formal Terbuka"]) --> U1["Memeriksa Syarat (Min. Notula & Tahap Sebelumnya)"]
        U1 --> U2["Mengunggah Naskah Utama PDF, Artefak, & Similarity/AI"]
        U2 --> U3["Mengirim Pendaftaran & Form Siap Maju"]
        U4["Memperbaiki Berkas & Mengajukan Ulang (jeda 1 minggu)"]
        U5["Mengunggah Berkas / Tautan Revisi Pasca-Ujian"]
        U6["Melanjutkan Tahap Berikutnya / Menyelesaikan TA"]
        E4(["End: Tahap Selesai"])
        E4_Fail(["End: Lanjut BPMN 5 (Carry-Over)"])
    end

    subgraph Dsn4["Lane: Dosen Pembimbing & Penguji"]
        UD1["Meninjau & Menyetujui Form Siap Maju (P1 & P2)"]
        UD1 --> G_FSM{"Semua Pembimbing Mengizinkan?"}
        G_FSM -- "Tidak Diizinkan" --> UD2["Mengirim Umpan Balik & Menetapkan Jeda 1 Minggu"]
        G_FSM -- "Diizinkan" --> UD3["Mengunci Form Siap Maju (Diizinkan)"]
        UD4["Melaksanakan Seminar / Sidang TA"]
        UD4 --> UD5["Memasukkan Nilai & Keputusan (Verdict)"]
        UD5 --> G_Verdict{"Hasil Asesmen (Verdict)?"}
        G_Verdict -- "Tidak Lulus" --> UD6["Menetapkan Status Tidak Lulus"]
        G_Verdict -- "Lulus Tanpa Perbaikan" --> UD7["Menetapkan Status Lulus & Mengunci Hasil Permanen"]
        G_Verdict -- "Perbaikan Minor / Mayor" --> UD8["Menetapkan Status Perlu Revisi"]
        UD9S{"Parallel Split (+)"}
        UD9A["Memverifikasi Revisi (Penguji 1)"]
        UD9B["Memverifikasi Revisi (Penguji 2)"]
        UD9C["Memverifikasi Revisi (Pembimbing)"]
        UD9J{"Parallel Join (+)"}
        UD9S --> UD9A & UD9B & UD9C
        UD9A & UD9B & UD9C --> UD9J
        UD9J --> G_Rev3{"Semua Pihak Menyetujui?"}
        G_Rev3 -- "Ada yang Minta Perbaikan" --> UD10["Mencatat Arahan Perbaikan Ulang"]
        G_Rev3 -- "Semua Setuju" --> UD7
    end

    subgraph Koor4["Lane: Koordinator TA (per Prodi)"]
        UK1["Menetapkan 2 Dosen Penguji Tetap (bukan pembimbing)"]
    end

    subgraph Baak4["Lane: BAAK FITE"]
        UB1["Menentukan Tanggal, Jam, Ruangan, & Link Zoom"]
        UB1 --> UB2["Menerbitkan Jadwal Seminar / Sidang"]
    end

    U3 --> UD1
    UD2 --> U4
    U4 --> U3
    UD3 --> UK1
    UK1 --> UB1
    UB2 --> UD4
    UD6 --> E4_Fail
    UD8 --> U5
    U5 --> UD9S
    UD10 --> U5
    UD7 --> U6
    U6 --> E4
```

**Langkah Alur:**
1. Mahasiswa mendaftar tahap ujian setelah memenuhi minimal notula disetujui dan lulus tahap sebelumnya, mengunggah Naskah Utama (PDF), tautan folder artefak, dan bukti pemeriksaan Turnitin/AI detector (akses file melalui endpoint terautentikasi `GET /ujian/{ujian}/berkas/{type}`).
2. **Form Siap Maju** wajib disetujui seluruh pembimbing aktif (`P1`, dan `P2` bila ada). Setelah keputusan final / terjadwal / lulus, tombol persetujuan terkunci.
3. Koordinator TA prodi menetapkan **2 Dosen Penguji** (tidak boleh sama dengan pembimbing), lalu **BAAK FITE** menetapkan tanggal, jam, ruangan, dan tautan Zoom dengan pengecekan anti-bentrok ruangan maupun penguji.
4. Setelah sidang, verdict dicatat:
   - **Lulus Tanpa Perbaikan** -> langsung dikunci permanen (`is_hasil_terkunci = true`).
   - **Perbaikan Minor / Mayor** -> mahasiswa mengunggah revisi -> wajib disetujui paralel oleh **3 pihak (Penguji 1, Penguji 2, Pembimbing)** sebelum naik menjadi `lulus` dan dikunci permanen.
   - **Tidak Lulus** -> masuk alur daftar ulang atau **Carry-Over (BPMN 5)**.

---

### BPMN 5 — Manajemen Perubahan TA (Ganti Judul, Ganti Pembimbing, dan Carry-Over Lintas Tahun Ajaran)

- **Pool / Lane (2):** `Mahasiswa TA` | `Koordinator TA (sesuai Prodi)`
- **Tujuan:** Menangani perubahan selama pelaksanaan TA tanpa merusak atau menghapus histori tahun ajaran sebelumnya.

```mermaid
flowchart TD
    subgraph Koor5["Lane: Koordinator TA (sesuai Prodi)"]
        S5(["Start: Kebutuhan Perubahan / Kendala TA"]) --> GMain{"Jenis Perubahan TA? (XOR)"}
        CK1["Meninjau Antrean Ganti Judul (khusus Prodi sendiri)"]
        CK1 --> G_Judul{"Disetujui?"}
        G_Judul -- "Tolak" --> CK2["Menolak Permohonan Ganti Judul (judul lama tetap)"]
        G_Judul -- "Setujui" --> CK3["Menyetujui & Memperbarui Judul TA Otomatis"]
        CK2 --> GAM{"XOR Merge"}
        CK3 --> GAM

        CK4["Memperbarui Pembimbing 1 / 2 pada Monitoring TA"]

        CK5["Menandai TA Lama Mengulang (Read-Only, histori utuh)"]
        CK6["Menautkan TA Baru ke TA Lama (previous_tugas_akhir_id)"]
    end

    subgraph Mhs5["Lane: Mahasiswa TA"]
        CM1["Mengajukan Permohonan Ganti Judul (judul baru & alasan)"]
        CM2["Menerima Notifikasi Keputusan Judul"]
        CM3["Mendaftar (Enroll) ke Ruang TA Tahun Ajaran Baru"]
        CM4["Melanjutkan Pengerjaan TA Baru (riwayat lama utuh)"]
        GEnd{"XOR Merge"} --> E5(["End: Perubahan TA Selesai"])
    end

    GMain -- "Ganti Judul" --> CM1
    CM1 --> CK1
    GAM --> CM2
    CM2 --> GEnd

    GMain -- "Ganti Pembimbing" --> CK4
    CK4 --> GEnd

    GMain -- "Carry-Over" --> CK5
    CK5 --> CM3
    CM3 --> CK6
    CK6 --> CM4
    CM4 --> GEnd
```

**Langkah Alur:**
1. **Ganti Judul:** Mahasiswa mengajukan lewat tab **Ganti Judul**, Koordinator seprodi meninjau lewat menu **Permohonan Ganti Judul** (dengan isolasi prodi). Jika disetujui, judul `tugas_akhir` otomatis diperbarui.
2. **Ganti Pembimbing:** Bila terjadi pengunduran diri atau penyesuaian keilmuan, Koordinator memperbarui P1/P2 langsung dari halaman Monitoring Kelompok TA.
3. **Carry-Over Lintas Tahun Ajaran:** Menggantikan pola *Batch 2* di ruang yang sama. TA lama ditandai `mengulang` (*read-only*, seluruh histori proposal, logbook, dan ujian utuh), lalu mahasiswa masuk ke ruang TA tahun ajaran baru dengan tautan `previous_tugas_akhir_id`.

---

### BPMN 6 — Verifikasi Clear Perpustakaan dan Publikasi Pustaka Arsip TA

- **Pool / Lane:** `Perpustakaan IT Del (Eksternal)` | `Teaching Assistant (TA)` | `Mahasiswa (Seluruh Mahasiswa FITE)`
- **Tujuan:** Memastikan hanya naskah TA yang sudah **Lulus Final** dan dinyatakan **Clear Perpustakaan** yang dipublikasikan secara unik (1 TA = 1 arsip) ke katalog **Pustaka Arsip TA**, serta dapat dicari dan diunduh oleh seluruh mahasiswa FITE.

```mermaid
flowchart TD
    subgraph Lib["Pool Eksternal: Perpustakaan IT Del"]
        L1["Menyelesaikan Bebas Tanggungan & Menyerahkan Laporan"]
        L2["Menerbitkan Status / Bukti Clear Perpustakaan"]
    end

    subgraph TA["Lane: Teaching Assistant (TA)"]
        S6A(["Start: TA Lulus Final"]) --> A1["Memeriksa Status TA & Bukti Clear Perpustakaan"]
        A1 --> G_Clear{"Lulus Final, Clear Perpustakaan, & Belum Diarsipkan?"}
        G_Clear -- "Belum Memenuhi" --> A2["Menunda Publikasi Hingga Clear Terverifikasi"]
        A2 --> A1
        G_Clear -- "Ya (Memenuhi)" --> A3["Mencatat Verifikasi Clear Perpustakaan"]
        A3 --> A4["Mengunggah Judul Naskah, Abstrak, & PDF Final"]
        A4 --> A5["Mempublikasikan Naskah ke Pustaka Arsip TA"]
    end

    subgraph Mhs6["Lane: Mahasiswa (Semua Mahasiswa FITE)"]
        AM1["Mencari & Menyaring Arsip TA (Prodi, Tahun, Judul/Penulis)"]
        AM1 --> AM2["Melihat Detail Naskah TA"]
        AM2 --> AM3["Mengunduh Dokumen PDF Naskah"]
        AM3 --> E6B(["End: Arsip Terbit & Dapat Diunduh"])
    end

    L1 --> L2
    L2 --> A1
    A5 -- "Naskah Terbit" --> AM1
```

**Langkah Alur:**
1. Setelah **Lulus Final** pada Sidang TA-II, mahasiswa menyelesaikan bebas tanggungan di Perpustakaan IT Del (proses manual di luar sistem).
2. Teaching Assistant memverifikasi syarat **Lulus Final** (mencakup `lulus_final` dan data legacy `selesai`), menandai status **Clear Perpustakaan**, lalu mengunggah naskah final ke **Pustaka Arsip TA** (dijaga constraint `UNIQUE(tugas_akhir_id)` sehingga 1 TA tidak bisa diarsipkan dua kali).
3. Seluruh mahasiswa FITE (baik peserta TA maupun belum enroll / tingkat 3) dapat mencari, menyaring, melihat detail, dan mengunduh PDF dari Pustaka Arsip TA.

---

## Bagian 2 — Use Case Diagram (UCD) Lengkap

### Diagram Use Case (5 Aktor Aktif)

```mermaid
flowchart LR
    MHS["Aktor: Mahasiswa"]
    DSN["Aktor: Dosen"]
    KOOR["Aktor: Koordinator TA (per Prodi)"]
    BAAK["Aktor: BAAK FITE"]
    TA["Aktor: Teaching Assistant"]

    KOOR -- "generalisasi" --> DSN

    subgraph SYS["Sistem LogBookTA-FITE"]
        subgraph SUB_AUTH["Autentikasi & Profil"]
            UC01(["UC-01: Login & Logout"])
            UC02(["UC-02: Lihat Popover Profil (CIS Read-Only)"])
            UC03(["UC-03: Kelola Notifikasi In-App"])
        end

        subgraph SUB_BATCH["Ruang TA & Seleksi Topik"]
            UC04(["UC-04: Kelola Ruang & Periode TA"])
            UC05(["UC-05: Atur Kuota Dosen & Min. Notula"])
            UC06(["UC-06: Kelola & Impor CSV Topik TA"])
            UC07(["UC-07: Enroll Ruang TA (Enrollment Key)"])
            UC08(["UC-08: Ajukan Proposal Topik (1-3 Mhs)"])
            UC09(["UC-09: Blind Review & Keputusan Proposal"])
            UC10(["UC-10: Usulkan Pembimbing 2"])
            UC11(["UC-11: Konfirmasi Kesediaan Pembimbing 2"])
            UC12(["UC-12: Tetapkan / Tolak Usulan Pembimbing 2"])
        end

        subgraph SUB_BIMB["Bimbingan & Logbook"]
            UC13(["UC-13: Ajukan Janji Bimbingan (ke P1/P2)"])
            UC14(["UC-14: Perbarui Lokasi Ruangan Bimbingan"])
            UC15(["UC-15: Konfirmasi & Selesaikan Janji Bimbingan"])
            UC16(["UC-16: Catat, Edit, & Unggah Ulang Notula (PDF/Word)"])
            UC17(["UC-17: Evaluasi Notula (Catatan Wajib)"])
            UC18(["UC-18: Ekspor / Merge PDF Notula Disetujui"])
        end

        subgraph SUB_UJIAN["Seminar & Sidang TA"]
            UC19(["UC-19: Daftar Seminar/Sidang & Form Siap Maju"])
            UC20(["UC-20: Setujui / Tolak Form Siap Maju (P1 & P2)"])
            UC21(["UC-21: Tetapkan 2 Dosen Penguji"])
            UC22(["UC-22: Jadwalkan Tanggal, Jam, Ruangan, & Zoom"])
            UC23(["UC-23: Input Nilai, Verdict, & Verifikasi Revisi 3 Pihak"])
            UC24(["UC-24: Lihat Berkas Ujian & Unggah Revisi Pasca-Ujian"])
        end

        subgraph SUB_CHG["Manajemen Perubahan TA"]
            UC25(["UC-25: Ajukan Permohonan Ganti Judul"])
            UC26(["UC-26: Putuskan Ganti Judul, Ganti Dospem, & Carry-Over"])
        end

        subgraph SUB_ARSIP["Pustaka Arsip TA"]
            UC27(["UC-27: Verifikasi Clear Perpustakaan & Publikasi Arsip"])
            UC28(["UC-28: Cari, Lihat Detail, & Unduh Arsip TA"])
        end
    end

    %% Autentikasi & Umum
    MHS --- UC01
    DSN --- UC01
    BAAK --- UC01
    TA --- UC01
    MHS --- UC02
    DSN --- UC02
    BAAK --- UC02
    TA --- UC02
    MHS --- UC03
    DSN --- UC03
    BAAK --- UC03
    TA --- UC03

    %% Ruang TA & Topik
    KOOR --- UC04
    KOOR --- UC05
    KOOR --- UC06
    MHS --- UC07
    MHS --- UC08
    DSN --- UC09
    DSN --- UC10
    DSN --- UC11
    KOOR --- UC12

    %% Bimbingan & Logbook
    MHS --- UC13
    MHS --- UC14
    DSN --- UC14
    DSN --- UC15
    MHS --- UC16
    DSN --- UC17
    MHS --- UC18
    DSN --- UC18

    %% Seminar & Sidang
    MHS --- UC19
    DSN --- UC20
    KOOR --- UC21
    BAAK --- UC22
    DSN --- UC23
    KOOR --- UC23
    MHS --- UC24
    DSN --- UC24
    BAAK --- UC24
    TA --- UC24

    %% Perubahan TA
    MHS --- UC25
    KOOR --- UC26

    %% Pustaka Arsip
    TA --- UC27
    MHS --- UC28
    DSN --- UC28
    BAAK --- UC28
    TA --- UC28

    %% Relasi include / extend utama
    UC08 -. "<<include>>" .-> UC07
    UC12 -. "<<extend>>" .-> UC11
    UC11 -. "<<extend>>" .-> UC10
    UC16 -. "<<extend>>" .-> UC15
    UC18 -. "<<include>>" .-> UC17
    UC21 -. "<<include>>" .-> UC20
    UC22 -. "<<include>>" .-> UC21
    UC24 -. "<<extend>>" .-> UC23
    UC27 -. "<<include>>" .-> UC23
```

### Matriks Daftar Use Case (`UC-01` s.d. `UC-28`)

| ID | Nama Use Case | Aktor Utama | Deskripsi Singkat |
| :--- | :--- | :--- | :--- |
| `UC-01` | Login & Logout | Semua Aktor | Masuk menggunakan email / NIM / kode dosen + kata sandi, dilengkapi validasi error tanpa isian otomatis. |
| `UC-02` | Lihat Popover Profil | Semua Aktor | Menampilkan floating profile popover berisi foto profil read-only (CIS), nama, role, email, NIM/NIDN (tanpa kode dosen), prodi/unit. |
| `UC-03` | Kelola Notifikasi In-App | Semua Aktor | Melihat notifikasi melayang (fixed anti-terpotong), membuka tautan tujuan tanpa putus sesi, dan menandai semua dibaca. |
| `UC-04` | Kelola Ruang & Periode TA | Koordinator TA | CRUD ruang eCourse TA khusus prodinya; status otomatis `buka`/`tutup` ditentukan oleh keberadaan `enroll_key`. |
| `UC-05` | Atur Kuota Dosen & Min. Notula | Koordinator TA | Menetapkan `kuota_maks`/`sisa_kuota` dosen per tahun ajaran dan minimal notula disetujui untuk tiap tahap seminar. |
| `UC-06` | Kelola & Impor CSV Topik TA | Koordinator TA | Input manual atau impor CSV daftar topik TA beserta 1–2 calon dosen pembimbing dan publikasinya. |
| `UC-07` | Enroll Ruang TA | Mahasiswa TA | Mendaftar individu ke ruang TA berstatus `buka` khusus prodi yang sama menggunakan Enrollment Key. |
| `UC-08` | Ajukan Proposal Topik | Mahasiswa TA | Membentuk kelompok 1–3 mahasiswa enrolled, memilih Topik Katalog atau Topik Mandiri (1–2 calon pembimbing), unggah PDF/DOCX + tautan Google Drive opsional. |
| `UC-09` | Blind Review & Keputusan Proposal | Dosen | Menilai proposal secara blind dengan aturan *single-decision lock* (Terima membentuk TA & kurangi kuota; Tolak membolehkan pengajuan ulang). |
| `UC-10` | Usulkan Pembimbing 2 | Dosen (P1) | Pembimbing 1 mengusulkan 1 dosen pendamping bila kelompok baru memiliki 1 pembimbing. |
| `UC-11` | Konfirmasi Kesediaan Pembimbing 2 | Dosen (Calon P2) | Calon P2 memilih **Bersedia** (lanjut ke `menunggu_koordinator`, kuota belum berubah) atau **Tolak**. |
| `UC-12` | Tetapkan / Tolak Usulan Pembimbing 2 | Koordinator TA | Koordinator seprodi menetapkan resmi P2 (mengurangi sisa kuota 1) atau menolak (kuota utuh). |
| `UC-13` | Ajukan Janji Bimbingan | Mahasiswa TA | Mengajukan jadwal bimbingan satu arah khusus kepada Pembimbing 1 atau Pembimbing 2 kelompoknya. |
| `UC-14` | Perbarui Lokasi Ruangan Bimbingan | Mahasiswa TA, Dosen | Memperbarui ruangan setelah booking dilakukan melalui staf BAAK di luar sistem. |
| `UC-15` | Konfirmasi & Selesaikan Janji Bimbingan | Dosen | Menyetujui/menolak janji bimbingan dan menandai sesi selesai (catatan hasil opsional). |
| `UC-16` | Catat, Edit, & Unggah Ulang Notula | Mahasiswa TA | Mencatat notula *free-text* (Tahap Seminar & Dosen Pembimbing wajib, Bab opsional, file PDF/Word opsional) dan memperbaiki notula berstatus `revisi`. |
| `UC-17` | Evaluasi Notula | Dosen | Mengevaluasi notula `pending` dengan Catatan Evaluasi Dosen wajib dan lampiran revisi PDF/Word opsional (Disetujui / Perlu Revisi). |
| `UC-18` | Ekspor / Merge PDF Notula Disetujui | Mahasiswa TA, Dosen | Mencetak gabungan seluruh notula berstatus `disetujui` per tahap atau semua tahap sebagai lampiran Formulir Bimbingan. |
| `UC-19` | Daftar Seminar/Sidang & Form Siap Maju | Mahasiswa TA | Mendaftarkan ujian 4 tahap dengan unggahan Naskah Utama PDF, tautan folder artefak, dan bukti similarity/AI. |
| `UC-20` | Setujui / Tolak Form Siap Maju | Dosen (P1 & P2) | Memberi izin/feedback Form Siap Maju; terkunci otomatis setelah diputuskan/terjadwal/lulus. |
| `UC-21` | Tetapkan 2 Dosen Penguji | Koordinator TA | Menunjuk 2 dosen penguji tetap (bukan pembimbing kelompok) setelah Form Siap Maju diizinkan. |
| `UC-22` | Jadwalkan Tanggal, Jam, Ruangan, & Zoom | BAAK FITE | Memplot jadwal dan fasilitas seminar/sidang dengan validasi anti-bentrok ruangan dan penguji. |
| `UC-23` | Input Nilai, Verdict, & Verifikasi Revisi 3 Pihak | Dosen, Koordinator TA | Mencatat nilai & verdict serta memverifikasi revisi pasca-ujian secara paralel (Penguji 1, Penguji 2, Pembimbing) hingga terkunci permanen. |
| `UC-24` | Lihat Berkas Ujian & Unggah Revisi | Mahasiswa TA, Dosen, BAAK, TA | Mengakses berkas ujian secara aman melalui `GET /ujian/{ujian}/berkas/{type}` dan mengunggah revisi pasca-ujian. |
| `UC-25` | Ajukan Permohonan Ganti Judul | Mahasiswa TA | Mengusulkan perubahan judul TA beserta alasan untuk ditinjau Koordinator TA. |
| `UC-26` | Putuskan Ganti Judul, Ganti Dospem, & Carry-Over | Koordinator TA | Menyetujui/menolak ganti judul seprodi, mengganti P1/P2, dan menandai TA lama sebagai `mengulang` untuk carry-over lintas tahun ajaran. |
| `UC-27` | Verifikasi Clear Perpustakaan & Publikasi Arsip | Teaching Assistant | Memastikan TA Lulus Final dan Clear Perpustakaan sebelum mengunggah naskah final (unik 1 TA = 1 arsip). |
| `UC-28` | Cari, Lihat Detail, & Unduh Arsip TA | Semua Aktor | Mencari, menyaring, melihat detail, dan mengunduh PDF naskah TA terdahulu (termasuk oleh mahasiswa tingkat 3). |

---

## Bagian 3 — Entity Relationship Diagram (ERD) Lengkap

ERD berikut mencerminkan seluruh **20 tabel aktif** sesuai struktur database PostgreSQL/Laravel saat ini (tanpa kolom *legacy* yang sudah tidak digunakan).

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar role
        varchar avatar_path
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    MAHASISWA_PROFILES {
        bigint id PK
        bigint user_id FK
        varchar nim UK
        varchar prodi
        int angkatan
        boolean is_ta
        timestamp created_at
        timestamp updated_at
    }

    DOSEN_PROFILES {
        bigint id PK
        bigint user_id FK
        varchar nidn UK
        varchar kode_dosen
        varchar prodi
        boolean is_koordinator_ta
        int sisa_kuota_bimbingan
        timestamp created_at
        timestamp updated_at
    }

    BATCH_TA {
        bigint id PK
        varchar nama
        varchar tahun_ajaran
        varchar prodi
        text deskripsi
        varchar enroll_key UK
        varchar status
        int min_logbook_approved
        int min_notula_sempro
        int min_notula_ta1
        int min_notula_semhas
        int min_notula_sidang
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    BATCH_ENROLLMENTS {
        bigint id PK
        bigint batch_ta_id FK
        bigint mahasiswa_id FK
        timestamp enrolled_at
        timestamp created_at
        timestamp updated_at
    }

    BATCH_DOSEN_QUOTAS {
        bigint id PK
        bigint batch_ta_id FK
        bigint dosen_id FK
        int kuota_maks
        int sisa_kuota
        timestamp created_at
        timestamp updated_at
    }

    TOPIK_TA {
        bigint id PK
        bigint batch_ta_id FK
        bigint dosen_id FK
        varchar judul_topik
        text deskripsi
        varchar bidang
        varchar prodi
        int kuota
        varchar status
        boolean tahap1_selesai
        timestamp created_at
        timestamp updated_at
    }

    TOPIK_TA_DOSEN {
        bigint id PK
        bigint topik_ta_id FK
        bigint dosen_id FK
        int urutan
        timestamp created_at
        timestamp updated_at
    }

    PROPOSAL_TA {
        bigint id PK
        bigint batch_ta_id FK
        bigint topik_ta_id FK
        bigint mahasiswa_id FK
        int attempt
        varchar sumber_topik
        varchar judul_proposal
        text ringkasan
        varchar file_proposal
        varchar link_ecourse
        varchar status
        bigint reviewed_by FK
        text catatan_dosen
        text catatan_review
        timestamp tanggal_keputusan
        timestamp created_at
        timestamp updated_at
    }

    ANGGOTA_PROPOSAL_TA {
        bigint id PK
        bigint proposal_ta_id FK
        bigint mahasiswa_id FK
        varchar peran
        timestamp created_at
        timestamp updated_at
    }

    PROPOSAL_KANDIDAT_DOSEN {
        bigint id PK
        bigint proposal_ta_id FK
        bigint dosen_id FK
        int urutan
        varchar status
        text catatan_review
        timestamp reviewed_at
        timestamp created_at
        timestamp updated_at
    }

    TUGAS_AKHIR {
        bigint id PK
        varchar kode_ta UK
        bigint batch_ta_id FK
        bigint proposal_ta_id FK
        bigint previous_tugas_akhir_id FK
        bigint mahasiswa_id FK
        bigint dosen_pembimbing_1_id FK
        bigint dosen_pembimbing_2_id FK
        varchar judul
        text abstrak
        varchar prodi
        varchar tahun_ajaran
        varchar status
        varchar fase
        int attempt
        boolean is_perpustakaan_clear
        timestamp perpustakaan_clear_at
        bigint perpustakaan_verified_by_user_id FK
        text catatan_perpustakaan
        timestamp created_at
        timestamp updated_at
    }

    ANGGOTA_TUGAS_AKHIR {
        bigint id PK
        bigint tugas_akhir_id FK
        bigint mahasiswa_id FK
        varchar status_keanggotaan
        timestamp created_at
        timestamp updated_at
    }

    PEMBIMBING_INVITATIONS {
        bigint id PK
        bigint tugas_akhir_id FK
        bigint invited_by_dosen_id FK
        bigint invited_dosen_id FK
        varchar status
        text catatan
        timestamp responded_at
        bigint decided_by_user_id FK
        text catatan_koordinator
        timestamp decided_at
        timestamp created_at
        timestamp updated_at
    }

    TUGAS_AKHIR_CHANGE_REQUESTS {
        bigint id PK
        bigint tugas_akhir_id FK
        varchar jenis_perubahan
        varchar judul_lama
        varchar judul_baru
        bigint dosen_pembimbing_baru_id FK
        text alasan
        varchar status
        varchar persetujuan_pembimbing
        bigint disetujui_koordinator_id FK
        timestamp diputuskan_at
        timestamp created_at
        timestamp updated_at
    }

    JANJI_BIMBINGAN {
        bigint id PK
        bigint tugas_akhir_id FK
        bigint dosen_id FK
        varchar inisiator
        timestamp tanggal_waktu
        varchar topik_pembahasan
        varchar metode
        varchar lokasi_atau_link
        varchar status
        text alasan_penolakan
        text catatan_hasil
        timestamp created_at
        timestamp updated_at
    }

    LOGBOOKS {
        bigint id PK
        bigint tugas_akhir_id FK
        bigint janji_bimbingan_id FK
        bigint dosen_id FK
        date tanggal
        varchar topik_progres
        varchar tahap_seminar
        varchar bab_progress
        json bab_progresses
        text deskripsi_kegiatan
        text notula_bimbingan
        text kendala
        text rencana_berikutnya
        varchar file_dokumen_mhs
        text catatan_dosen
        varchar file_revisi_dosen
        varchar status_verifikasi
        bigint verified_by_dosen_id FK
        timestamp created_at
        timestamp updated_at
    }

    UJIAN_TA {
        bigint id PK
        bigint tugas_akhir_id FK
        varchar jenis_ujian
        int batch_pengajuan
        varchar file_persyaratan
        varchar file_bukti_plagiarisme
        varchar file_persetujuan_naskah
        varchar link_artefak
        varchar status_dokumen
        bigint verified_by_ta_id FK
        text catatan_verifikasi_ta
        varchar status_persetujuan_pembimbing
        varchar persetujuan_pembimbing_1
        varchar persetujuan_pembimbing_2
        text catatan_persetujuan_pembimbing
        timestamp pengajuan_ulang_setelah
        bigint dosen_penguji_1_id FK
        bigint dosen_penguji_2_id FK
        date tanggal_ujian
        time jam_mulai
        time jam_selesai
        varchar ruangan
        varchar link_zoom
        varchar status_ujian
        decimal nilai_angka
        varchar nilai_huruf
        boolean is_hasil_terkunci
        varchar tingkat_revisi
        varchar status_revisi
        text catatan_revisi_penguji
        varchar file_revisi_mahasiswa
        varchar link_revisi_mahasiswa
        varchar acc_revisi_penguji_1
        varchar acc_revisi_penguji_2
        varchar acc_revisi_pembimbing
        text catatan_revisi_penguji_1
        text catatan_revisi_penguji_2
        text catatan_revisi_pembimbing
        timestamp created_at
        timestamp updated_at
    }

    ARSIP_TUGAS_AKHIR {
        bigint id PK
        bigint tugas_akhir_id FK
        varchar judul
        varchar penulis
        varchar nim
        varchar prodi
        int tahun_lulus
        varchar nama_dospem_1
        varchar nama_dospem_2
        text abstrak
        varchar file_dokumen
        bigint uploaded_by_user_id FK
        timestamp perpustakaan_clear_at
        timestamp created_at
        timestamp updated_at
    }

    NOTIFICATIONS {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }

    %% Relasi Akun & Profil
    USERS ||--o| MAHASISWA_PROFILES : "has_profile"
    USERS ||--o| DOSEN_PROFILES : "has_profile"
    USERS ||--o{ NOTIFICATIONS : "receives_polymorphic"
    USERS ||--o{ BATCH_TA : "creates"
    USERS ||--o{ PEMBIMBING_INVITATIONS : "decides_as_koordinator"
    USERS ||--o{ TUGAS_AKHIR_CHANGE_REQUESTS : "decides_as_koordinator"
    USERS ||--o{ TUGAS_AKHIR : "verifies_perpustakaan"
    USERS ||--o{ UJIAN_TA : "verifies_as_staff"
    USERS ||--o{ ARSIP_TUGAS_AKHIR : "uploads"

    %% Relasi Ruang TA, Kuota, & Enrollment
    BATCH_TA ||--o{ BATCH_ENROLLMENTS : "has"
    MAHASISWA_PROFILES ||--o{ BATCH_ENROLLMENTS : "enrolls"
    BATCH_TA ||--o{ BATCH_DOSEN_QUOTAS : "defines"
    DOSEN_PROFILES ||--o{ BATCH_DOSEN_QUOTAS : "allocated_in"

    %% Relasi Topik & Multi-Dosen
    BATCH_TA ||--o{ TOPIK_TA : "contains"
    DOSEN_PROFILES ||--o{ TOPIK_TA : "primary_owner"
    TOPIK_TA ||--o{ TOPIK_TA_DOSEN : "assigns"
    DOSEN_PROFILES ||--o{ TOPIK_TA_DOSEN : "proposed_for"

    %% Relasi Proposal Topik, Kelompok, & Kandidat
    BATCH_TA ||--o{ PROPOSAL_TA : "receives"
    TOPIK_TA ||--o{ PROPOSAL_TA : "optional_source"
    MAHASISWA_PROFILES ||--o{ PROPOSAL_TA : "submits_as_lead"
    DOSEN_PROFILES ||--o{ PROPOSAL_TA : "reviews_first"
    PROPOSAL_TA ||--o{ ANGGOTA_PROPOSAL_TA : "has_members"
    MAHASISWA_PROFILES ||--o{ ANGGOTA_PROPOSAL_TA : "joins"
    PROPOSAL_TA ||--o{ PROPOSAL_KANDIDAT_DOSEN : "proposes"
    DOSEN_PROFILES ||--o{ PROPOSAL_KANDIDAT_DOSEN : "candidate_for"

    %% Relasi Tugas Akhir, Kelompok, & Carry-Over
    BATCH_TA ||--o{ TUGAS_AKHIR : "hosts"
    PROPOSAL_TA ||--o| TUGAS_AKHIR : "forms"
    TUGAS_AKHIR ||--o{ TUGAS_AKHIR : "carry_over_from"
    MAHASISWA_PROFILES ||--o{ TUGAS_AKHIR : "leads"
    DOSEN_PROFILES ||--o{ TUGAS_AKHIR : "pembimbing_1"
    DOSEN_PROFILES ||--o{ TUGAS_AKHIR : "pembimbing_2"
    TUGAS_AKHIR ||--o{ ANGGOTA_TUGAS_AKHIR : "has_members"
    MAHASISWA_PROFILES ||--o{ ANGGOTA_TUGAS_AKHIR : "participates"

    %% Relasi Usulan Pembimbing 2 & Perubahan TA
    TUGAS_AKHIR ||--o{ PEMBIMBING_INVITATIONS : "requests_p2"
    DOSEN_PROFILES ||--o{ PEMBIMBING_INVITATIONS : "proposed_by"
    DOSEN_PROFILES ||--o{ PEMBIMBING_INVITATIONS : "candidate_p2"
    TUGAS_AKHIR ||--o{ TUGAS_AKHIR_CHANGE_REQUESTS : "requests_change"
    DOSEN_PROFILES ||--o{ TUGAS_AKHIR_CHANGE_REQUESTS : "new_supervisor"

    %% Relasi Bimbingan, Notula, Ujian, & Arsip
    TUGAS_AKHIR ||--o{ JANJI_BIMBINGAN : "schedules"
    DOSEN_PROFILES ||--o{ JANJI_BIMBINGAN : "guides"
    TUGAS_AKHIR ||--o{ LOGBOOKS : "records"
    JANJI_BIMBINGAN ||--o{ LOGBOOKS : "generates_draft"
    DOSEN_PROFILES ||--o{ LOGBOOKS : "assigned_supervisor"
    DOSEN_PROFILES ||--o{ LOGBOOKS : "verifies"
    TUGAS_AKHIR ||--o{ UJIAN_TA : "registers"
    DOSEN_PROFILES ||--o{ UJIAN_TA : "penguji_1"
    DOSEN_PROFILES ||--o{ UJIAN_TA : "penguji_2"
    TUGAS_AKHIR ||--o| ARSIP_TUGAS_AKHIR : "archived_once"
```

### Kamus Relasi Utama & Aturan Integritas

| Relasi | Kardinalitas | Constraint / Aturan Bisnis Kunci |
| :--- | :---: | :--- |
| `users` ↔ `mahasiswa_profiles` / `dosen_profiles` | `1 : 0..1` | Satu akun hanya memiliki profil sesuai role; `is_koordinator_ta` aktif maksimal 1 dosen per prodi. |
| `batch_ta` ↔ `mahasiswa_profiles` (`batch_enrollments`) | `N : M` | `UNIQUE(batch_ta_id, mahasiswa_id)`; `batch_ta.prodi` harus sama dengan `mahasiswa_profiles.prodi`. |
| `batch_ta` ↔ `dosen_profiles` (`batch_dosen_quotas`) | `N : M` | Kuota bimbingan dosen berlaku **per periode/tahun ajaran** (bukan global). |
| `topik_ta` ↔ `dosen_profiles` (`topik_ta_dosen`) | `N : M` | `UNIQUE(topik_ta_id, dosen_id)`; setiap topik memiliki 1–2 calon dosen pembimbing (`topik_ta.dosen_id` tetap sinkron dengan urutan 1). |
| `proposal_ta` → `topik_ta` | `N : 0..1` | `topik_ta_id` bersifat **nullable** untuk mendukung pengajuan **Topik Mandiri** buatan mahasiswa. |
| `proposal_ta` ↔ `mahasiswa_profiles` (`anggota_proposal_ta`) | `N : M` | Kelompok beranggotakan 1–3 mahasiswa yang sudah enrolled di ruang TA yang sama. |
| `proposal_ta` ↔ `dosen_profiles` (`proposal_kandidat_dosen`) | `N : M` | Menampung 1–2 calon pembimbing yang diusulkan; keputusan pertama langsung mengunci proposal. |
| `tugas_akhir` → `tugas_akhir` (`previous_tugas_akhir_id`) | `0..1 : N` | **Self-referencing FK** untuk mekanisme **Carry-Over Lintas Tahun Ajaran** tanpa menghapus histori TA lama. |
| `tugas_akhir` → `pembimbing_invitations` | `1 : N` | Alur 3 tahap Flow H: `menunggu` (P1 mengusulkan) → `menunggu_koordinator` (P2 bersedia) → `diterima` / `ditolak` (keputusan Koordinator TA prodi). |
| `tugas_akhir` → `tugas_akhir_change_requests` | `1 : N` | Menyimpan riwayat permohonan ganti judul (dengan status `menunggu_persetujuan` / `disetujui` / `ditolak` oleh Koordinator TA seprodi). |
| `janji_bimbingan` → `logbooks` | `0..1 : N` | Satu sesi bimbingan selesai dapat menghasilkan draf notula yang disempurnakan mahasiswa sebelum dikirim. |
| `tugas_akhir` → `ujian_ta` | `1 : N` | Mencakup 4 tahap resmi (`seminar_proposal`, `seminar_ta_1`, `seminar_hasil`, `seminar_skripsi`) dengan penguncian hasil permanen dan verifikasi revisi paralel 3 pihak. |
| `tugas_akhir` ↔ `arsip_tugas_akhir` | `1 : 0..1` | `UNIQUE(tugas_akhir_id)` mencegah duplikasi arsip; hanya terbuka bila TA berstatus lulus final dan `is_perpustakaan_clear = true`. |
