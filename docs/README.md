# Dokumentasi Arsitektur LogBookTA-FITE

Folder ini berisi dokumentasi arsitektur, alur proses bisnis (BPMN), Use Case Diagram, dan Entity Relationship Diagram (ERD) untuk sistem **LogBookTA-FITE**.

## Struktur Folder

- `dokumentasi-arsitektur.md` — Dokumentasi lengkap (narasi, tabel spesifikasi, dan diagram Mermaid) untuk seluruh BPMN To-Be, Use Case Diagram, dan ERD.
- `LogBookTA_FITE_All_Diagrams.drawio` — File master Draw.io berisi 9 tab (6 BPMN To-Be, 1 Use Case Diagram, 1 ERD Relational, dan 1 ERD Physical).
- `bpmn/`
  - `as-is/` — Placeholder untuk file BPMN As-Is milik tim (`.bpm` / `.bpmn` / `.drawio`) sebagai pembanding terhadap To-Be.
  - `to-be/bizagi/` — 6 file OMG BPMN 2.0 XML (`.bpmn`) siap impor langsung ke Bizagi Modeler.
  - `to-be/drawio/` — 1 file Draw.io gabungan (`BPMN_To_Be_LogBookTA_FITE.drawio`) berisi seluruh 6 tab BPMN To-Be (dengan simbol gateway `X`, `O`, dan `+` eksplisit).
- `erd/`
  - `01_ERD_Relational_LogBookTA_FITE.drawio` — Skema relasional (3NF) tanpa tipe data DBMS.
  - `02_ERD_Physical_LogBookTA_FITE.drawio` — Physical Data Model (PDM) sesuai skema PostgreSQL aktif.
- `use-case/`
  - `Use_Case_Diagram_LogBookTA_FITE.drawio` — Diagram Use Case lengkap dengan relasi `«include»` dan `«extend»`.
- `api/`
  - `README.md` — Dokumentasi lengkap REST API v1 (Sanctum Bearer Token, daftar endpoint, format respons, & akun uji).
  - `LogBookTA_FITE_Postman_Collection.json` — Koleksi Postman v2.1 siap impor (auto-save Bearer token saat login).

## Cara Impor BPMN ke Bizagi Modeler

1. Buka **Bizagi Modeler**.
2. Pilih menu **Export/Import -> Import -> BPMN**.
3. Pilih salah satu file `.bpmn` di dalam folder `bpmn/to-be/bizagi/`.
