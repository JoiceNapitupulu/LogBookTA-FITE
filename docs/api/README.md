# REST API v1 — LogBookTA-FITE

Dokumentasi endpoint REST API berbasis JSON untuk sistem **LogBookTA-FITE** menggunakan autentikasi **Laravel Sanctum (Bearer Token)**.

## Base URL & Header Wajib

- **Base URL Production (Vercel):** `https://logbook-ta-fite.vercel.app/api/v1`
- **Base URL Lokal:** `http://127.0.0.1:8000/api/v1`
- **Header Umum:**
  - `Accept: application/json`
  - `Content-Type: application/json` *(gunakan `multipart/form-data` untuk endpoint unggah file)*
- **Header Autentikasi** *(untuk semua endpoint kecuali `POST /auth/login`)*:
  - `Authorization: Bearer <token>`

## Format Respons Standar

**Sukses (`200` / `201`):**
```json
{
  "success": true,
  "message": "OK",
  "data": {},
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 10,
    "last_page": 1
  }
}
```
*(Key `meta` hanya muncul pada endpoint yang memakai paginasi.)*

**Error (`401` / `403` / `404` / `409` / `422`):**
```json
{
  "success": false,
  "message": "Pesan kesalahan.",
  "errors": {
    "field": ["Detail validasi."]
  }
}
```

## Akun Uji Default (Seeder)

Gunakan password default seeder proyek (`password123`). Field `username` pada login mendukung **Email**, **NIM** (case-insensitive), **NIDN**, atau **Kode Dosen** (case-insensitive).

> **Identifikasi Tingkat dari NIM FITE IT Del:** `11S` = S1 Informatika, `12S` = S1 Sistem Informasi, `13S` = S1 Teknik Elektro; dua digit setelah `S` adalah tahun angkatan (`20YY`). Respons `mahasiswa_profile` memuat field `angkatan`, `tingkat` (1–4), dan `tingkat_label`. Mahasiswa Tingkat 1–3 otomatis non-TA dan diblokir (`403`) pada endpoint ruang/pengajuan TA.

| Role | Email | Identitas |
| :--- | :--- | :--- |
| Koordinator TA (S1 SI) | `dosen1@del.ac.id` | Chandro Pardede (`CHP`) |
| Dosen Pembimbing | `dosen2@del.ac.id` | Rosni Lumbantoruan (`RLB`) |
| Dosen Penguji / Pembimbing | `dosen3@del.ac.id` | Humasak Simanjuntak (`HST`) |
| Mahasiswa TA | `mhs.ta@students.del.ac.id` | Peserta TA aktif |
| Mahasiswa Enrolled | `mhs.enrolled@students.del.ac.id` | Sudah enroll ruang TA |
| Mahasiswa Baru | `mhs.baru@students.del.ac.id` | Belum enroll ruang TA |
| Teaching Assistant | `ta@del.ac.id` | Pustaka Arsip & Clear Perpustakaan |
| BAAK | `baak@del.ac.id` | Penjadwalan ruangan & Zoom |

## Daftar Endpoint

### 1. Autentikasi & Profil
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/auth/login` | Publik | Login dengan `username` (email/NIM/NIDN/kode dosen) & `password` |
| `GET` | `/auth/me` | Auth | Profil user, TA aktif, & jumlah notifikasi belum dibaca |
| `POST` | `/auth/logout` | Auth | Mencabut Bearer token aktif |

### 2. Notifikasi In-App
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/notifications` | Auth | Daftar notifikasi user (paginated + `unread_count`) |
| `POST` | `/notifications/{id}/read` | Auth | Tandai 1 notifikasi sudah dibaca |
| `POST` | `/notifications/read-all` | Auth | Tandai semua notifikasi sudah dibaca |

### 3. Ruang & Periode TA (`batches`) & Enrollment
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/batches` | Auth | Daftar ruang TA (Mahasiswa TA hanya melihat ruang `buka` seprodi) |
| `GET` | `/batches/{batchTa}` | Auth | Detail ruang TA & kuota dosen (staff) |
| `POST` | `/batches` | Koordinator | Buat ruang TA baru (prodi otomatis dari Koordinator) |
| `PUT` | `/batches/{batchTa}` | Koordinator pengelola | Perbarui ruang TA |
| `DELETE` | `/batches/{batchTa}` | Koordinator pengelola | Hapus ruang TA kosong (`409` jika sudah berisi data) |
| `PUT` | `/batches/{batchTa}/quotas` | Koordinator pengelola | Atur kuota bimbingan dosen (`quotas[dosen_id]`) |
| `POST` | `/batches/{batchTa}/enroll` | Mahasiswa TA | Daftar ke ruang TA seprodi menggunakan `enroll_key` |

### 4. Topik TA (`topics`)
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/batches/{batchTa}/topics` | Auth | Daftar topik (Mahasiswa hanya melihat `dipublikasikan`) |
| `POST` | `/batches/{batchTa}/topics` | Koordinator pengelola | Tambah topik + 1–2 calon pembimbing (`dosen_ids`) |
| `PUT` | `/batches/{batchTa}/topics/{topik}` | Koordinator pengelola | Perbarui topik & calon pembimbing |
| `DELETE` | `/batches/{batchTa}/topics/{topik}` | Koordinator pengelola | Hapus topik yang belum punya proposal |
| `PATCH` | `/batches/{batchTa}/topics/{topik}/toggle-publish` | Koordinator pengelola | Ubah status `draft` / `dipublikasikan` |

### 5. Proposal Topik & Flow H (Usulan Pembimbing 2)
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/proposals` | Mhs TA / Dosen | Daftar proposal (mode *blind review* aktif untuk dosen non-koordinator) |
| `GET` | `/proposals/{proposal}` | Terkait / Koor | Detail proposal |
| `POST` | `/topics/{topik}/proposals` | Mahasiswa TA | Ajukan proposal berbasis topik katalog (multipart PDF/DOCX) |
| `POST` | `/batches/{batchTa}/proposals/mandiri` | Mahasiswa TA | Ajukan proposal topik mandiri (1–2 `kandidat_dosen_ids`) |
| `PATCH` | `/proposals/{proposal}/decision` | Calon Dospem | Keputusan pertama mengunci proposal (`diterima` / `ditolak`) |
| `GET` | `/pembimbing-invitations` | Dosen | Daftar usulan Pembimbing 2 |
| `POST` | `/tugas-akhir/{tugasAkhir}/invite-pembimbing-2` | Pembimbing 1 | Flow H Tahap 1: Usulkan calon P2 (`menunggu`) |
| `PATCH` | `/pembimbing-invitations/{invitation}/respond` | Calon P2 | Flow H Tahap 2: `diterima` (menjadi `menunggu_koordinator`) / `ditolak` |
| `PATCH` | `/pembimbing-invitations/{invitation}/decide` | Koordinator seprodi | Flow H Tahap 3: Tetapkan resmi P2 & kurangi kuota / tolak |

### 6. Tugas Akhir & Permohonan Ganti Judul
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/tugas-akhir` | Auth | Daftar Tugas Akhir sesuai peran |
| `GET` | `/tugas-akhir/{tugasAkhir}` | Terkait / Staff | Detail TA beserta ringkasan 4 tahap (`stages`) |
| `PATCH` | `/tugas-akhir/{tugasAkhir}/pembimbing` | Koordinator seprodi | Ganti Pembimbing 1 / 2 + sinkronisasi kuota |
| `POST` | `/tugas-akhir/{tugasAkhir}/carry-over` | Koordinator seprodi | Tandai TA mengulang lintas tahun ajaran (histori utuh) |
| `GET` | `/change-requests` | Mhs TA / Dosen | Daftar permohonan ganti judul |
| `POST` | `/change-requests` | Mahasiswa TA | Ajukan permohonan ganti judul |
| `PATCH` | `/change-requests/{changeRequest}/decide` | Koordinator seprodi | Setujui / tolak ganti judul (`keputusan`: `setuju` / `tolak`) |

### 7. Janji Bimbingan & Notula Logbook
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/appointments` | Mhs TA / Dosen | Daftar janji bimbingan |
| `POST` | `/appointments` | Mhs TA / Dosen | Ajukan janji bimbingan |
| `PATCH` | `/appointments/{janjiBimbingan}/location` | Terkait | Perbarui lokasi ruangan / tautan meeting |
| `PATCH` | `/appointments/{janjiBimbingan}/status` | Dosen pemilik | `disetujui`, `ditolak` (+ alasan), atau `selesai` |
| `GET` | `/logbooks` | Mhs TA / Dosen | Daftar notula (filter: `?status=`, `?tahap=`, `?bab=`) |
| `GET` | `/logbooks/{logbook}` | Terkait | Detail notula |
| `POST` | `/logbooks` | Mahasiswa TA | Tambah notula (lampiran opsional PDF / Word, tanpa ZIP) |
| `PUT` | `/logbooks/{logbook}` | Mahasiswa TA | Perbaiki & kirim ulang notula revisi / pending |
| `PATCH` | `/logbooks/{logbook}/review` | Dospem | Evaluasi notula (`catatan_dosen` wajib, lampiran opsional) |

### 8. Seminar & Sidang TA (`exams`)
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/exams` | Auth | Daftar ujian sesuai peran |
| `GET` | `/exams/{ujian}` | Terkait / Staff | Detail ujian & URL berkas terautentikasi |
| `POST` | `/exams` | Mahasiswa TA | Daftar tahap ujian & Form Siap Maju |
| `PATCH` | `/exams/{ujian}/verify` | Dospem | Persetujuan paralel Form Siap Maju (`diizinkan` / `tidak_diizinkan`) |
| `PATCH` | `/exams/{ujian}/assign-examiners` | Koordinator seprodi | Tetapkan 2 dosen penguji tetap |
| `PATCH` | `/exams/{ujian}/schedule` | BAAK | Plot tanggal, jam, ruangan, & link Zoom (anti-bentrok) |
| `PATCH` | `/exams/{ujian}/result` | Penguji / Koor | Simpan nilai & verdict ujian |
| `POST` | `/exams/{ujian}/revision` | Mahasiswa TA | Unggah berkas / tautan revisi pasca-ujian |
| `PATCH` | `/exams/{ujian}/revision/review` | Penguji / Dospem | Verifikasi revisi paralel 3 pihak |

### 9. Clear Perpustakaan & Pustaka Arsip TA (`archives`)
| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/archives` | Semua Role | Katalog arsip TA (filter: `?q=`, `?prodi=`, `?tahun=`) |
| `GET` | `/archives/{arsip}` | Semua Role | Detail naskah arsip |
| `GET` | `/archives/{arsip}/download` | Semua Role | Unduh dokumen PDF arsip |
| `PATCH` | `/tugas-akhir/{tugasAkhir}/library-clear` | TA / Koordinator | Tandai status Clear Perpustakaan |
| `POST` | `/archives` | Teaching Assistant | Publikasikan naskah final ke Pustaka Arsip TA |

## Postman Collection

Impor file [LogBookTA_FITE_Postman_Collection.json](LogBookTA_FITE_Postman_Collection.json) ke Postman. Setiap request sudah dilengkapi **Pre-request Auto-Auth** per role (`token_koordinator`, `token_dosen2`, `token_dosen10`, `token_mhs_baru`, `token_mhs_ta`, `token_mhs_tk3`, `token_ta`, `token_baak`) sehingga dapat langsung diklik **Send** dalam urutan apa pun tanpa perlu login manual atau mengganti body/URL.
