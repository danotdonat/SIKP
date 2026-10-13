# Pelacak Progres & Kanban Kerja Tim SIKP (TODO.md)

> **Proyek**: Sistem Informasi Kenaikan Pangkat Personel (SIKP) — Bagian TIK & SDM Polres  
> **Fungsi Dokumen**: *Issue Tracker Lokal & Memori Tetap Proyek (Single Source of Truth)*  
> **Terakhir Diperbarui**: 13 Oktober 2026

---

## 📊 Ringkasan Status Proyek (Kanban Metrik)

| Metrik | Angka | Keterangan |
|---|---|---|
| **Total Task Terdaftar** | **36 Task** | Mencakup Backend, Frontend, Testing, dan Integrasi |
| **Selesai (`Done`)** | **8 Task** | Spesifikasi BRD/PRD, AGENTS, ARCHITECTURE, TODO, SKILLS, WORKFLOW, API DOCS, POSTMAN |
| **Sedang Dikerjakan (`In Progress`)** | **0 Task** | Menunggu inisialisasi scaffold kode |
| **Dalam Tinjauan (`Review / QA`)** | **0 Task** | Menunggu hasil unit test/E2E |
| **Siap Dikerjakan (`To Do`)** | **6 Task** | Sprint 1: Setup Docker, Schema DB, Auth Sanctum, Scaffold React |
| **Daftar Tunggu (`Backlog`)** | **22 Task** | Fitur lanjutan modul 3 s/d 6 |
| **Tingkat Penyelesaian Keseluruhan** | **22%** | Fondasi Dokumen & Desain 100% Selesai (Ready for Code) |

---

## 🏷️ Keterangan Simbol Status
* `[ ]` **To Do / Backlog** : Belum dimulai
* `[/]` **In Progress** : Sedang aktif dikerjakan oleh PIC
* `[?]` **Review / QA** : Selesai koding, sedang diuji unit test / dicek tim lain
* `[x]` **Done** : Telah lulus Definition of Done (DoD) & siap rilis

---

## 📋 Papan Kerja Rinci (Issue Tracker)

### Modul 0: Dokumen & Spesifikasi Arsitektur (Fase Persiapan)
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| SPEC-01 | Harmonisasi BRD & PRD dengan temuan arsitektur (Tailscale, single DB Postgres) | Danot | P0 | `[x]` Done | M1 | `brd_...md` & `prd_...md` v0.2 |
| SPEC-02 | Penyusunan file pedoman developer & AI (`AGENTS.md`) | Danot | P0 | `[x]` Done | M1 | `AGENTS.md` v1.0 |
| SPEC-03 | Penyusunan cetak biru arsitektur, ERD, dan modul DoD (`ARCHITECTURE.md`) | Danot | P0 | `[x]` Done | M1 | `ARCHITECTURE.md` v1.0 |
| SPEC-04 | Pembuatan papan pelacak progres proyek lokal (`TODO.md`) | Danot | P0 | `[x]` Done | M1 | `TODO.md` v1.0 |
| SPEC-05 | Penyusunan pola prompt teruji, QA/Scrum persona, & script Playwright (`SKILLS.md`) | Danot | P0 | `[x]` Done | M1 | `SKILLS.md` v1.0 |
| SPEC-06 | Penyusunan aturan main, izin otonom, & alur git (`WORKFLOW.md`) | Danot | P0 | `[x]` Done | M1 | `WORKFLOW.md` v1.0 |
| SPEC-07 | Penyusunan kontrak endpoint REST API v1 lengkap (`API_DOCUMENTATION.md`) | Danot | P0 | `[x]` Done | M1 | `API_DOCUMENTATION.md` v1.0 |
| SPEC-08 | Pembuatan berkas export Postman Collection (`postman_collection.json`) | Danot | P0 | `[x]` Done | M1 | `postman_collection.json` v2.1 |

---

### Modul 1: Fondasi Arsitektur, Kontainerisasi & Setup Repositori
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| INF-01 | Setup direktori monorepo (`/backend`, `/frontend`, `/docker`, `/docs`) | Danot | P0 | `[ ]` To Do | M1 | Struktur folder bersih |
| INF-02 | Konfigurasi `docker-compose.yml` (PostgreSQL 16, PHP 8.3 FPM, Nginx, Vite) | Danot | P0 | `[ ]` To Do | M1 | Docker stack jalan 1 command |
| INF-03 | Setup koneksi VPN Tailscale pada server TIK & pengujian akses privat | Danot | P1 | `[ ]` To Do | M1 | Akses internal aman terisolasi |
| INF-04 | Setup environment `.env.example` dan panduan run lokal di README | Danot | P1 | `[ ]` To Do | M1 | Bebas kendala konfigurasi lokal |

---

### Modul 2: Otentikasi, RBAC & Core Data Personel
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| BE-01 | Inisialisasi skema DB: `users`, `roles`, `permissions`, `personel`, `pangkat` | Danot | P0 | `[ ]` To Do | M2 | Migrasi Laravel sukses |
| BE-02 | Auth API (Login NRP, Logout, Refresh Token, Policy, Brute-force Lockout) | Danot | P0 | `[ ]` To Do | M2 | Token Sanctum & Lockout 15m |
| BE-03 | CRUD Master Pangkat & Master Satuan Kerja Polres | Danot | P1 | `[ ]` To Do | M2 | Dilindungi RBAC Superadmin/SDM |
| BE-04 | CRUD Profil Biodata Personel & Pengaturan Policy Akses Mandiri | Danot | P0 | `[ ]` To Do | M2 | Personel A dilarang intip B |
| BE-05 | Manajemen Riwayat Kepangkatan Anggota (TMT, No SK, Unggah SK Fisik) | Danot | P0 | `[ ]` To Do | M2 | Pangkat aktif = TMT mutakhir |
| BE-06 | Database Seeder: Inisialisasi 30-50 Personel Dummy Realistis | Danot | P1 | `[ ]` To Do | M2 | Data Tamtama, Bintara, Perwira |

---

### Modul 3: Mesin Kalkulasi MDDP & Importer Excel SDM
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| CALC-01 | Migrasi tabel master aturan: `mddp_rules` dan `reduction_types` | Danot | P0 | `[ ]` To Do | M3 | Dinamis, dapat diedit SDM |
| CALC-02 | Pembangunan Service `PromotionCalculationService` (Formula P1/P2 & Masa Dinas) | Danot | P0 | `[ ]` To Do | M3 | Indeks semester & cut-off H-90 |
| CALC-03 | Logika pengurangan masa dinas dari Kejuruan & Gelar Pendidikan | Danot | P0 | `[ ]` To Do | M3 | Validasi status & batas maksimal |
| CALC-04 | Penanganan personel dengan pangkat maksimal jenjang (Aiptu mentok Dikbang) | Danot | P1 | `[ ]` To Do | M3 | Penanda khusus non-otomatis |
| CALC-05 | Unit Testing Pest PHP untuk seluruh variasi skenario rumus kepangkatan | Danot | P0 | `[ ]` To Do | M4 | 100% test coverage rumus |
| CALC-06 | Endpoint Simulasi Kalkulasi Real-time untuk pengujian SDM | Danot | P1 | `[ ]` To Do | M4 | Input TMT $\rightarrow$ Hasil Jadwal |
| IMP-01 | Mesin Importer Excel SDM dengan validasi baris & error reporting | Danot | P1 | `[ ]` To Do | M3 | Parse file xlsx tanpa crash |

---

### Modul 4: Pengajuan Data Mandiri, Workflow Usulan & Generator PDF
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| WFL-01 | Migrasi tabel `pendidikan`, `kejuruan`, `pengajuan_data`, `usulan_kp` | Rezal | P0 | `[ ]` To Do | M5 | Relasi status & lampiran |
| WFL-02 | API Pengajuan Gelar/Dikjur mandiri oleh Personel (Upload Bukti Berkas) | Rezal | P0 | `[ ]` To Do | M5 | Validasi MIME & secure storage |
| WFL-03 | API Verifikasi SDM (Setujui / Tolak) yang memicu rekalkulasi jadwal otomatis | Rezal | P0 | `[ ]` To Do | M5 | Event trigger hitung ulang |
| WFL-04 | Implementasi State Machine Usulan KP (Draft $\rightarrow$ Diajukan $\rightarrow$ Selesai) | Rezal | P0 | `[ ]` To Do | M7 | Log riwayat perubahan status |
| WFL-05 | Generator Dokumen PDF Surat Usulan Dinas (`laravel-dompdf`) | Rezal | P1 | `[ ]` To Do | M7 | Template surat resmi siap cetak |

---

### Modul 5: Notifikasi n8n (WhatsApp), Audit Trail & Backup Otomatis
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| NOTIF-01 | Scheduler Harian pemindaian personel jatuh tempo (H-90 s/d H-1) | Rezal | P0 | `[ ]` To Do | M6 | Database queue worker |
| NOTIF-02 | Integrasi Webhook n8n dengan payload minimalis (nomor WA & pesan) | Rezal | P0 | `[ ]` To Do | M6 | Perlindungan data personel Polri |
| NOTIF-03 | Logging Pengiriman Notifikasi & Mekanisme Pengiriman Ulang Manual | Rezal | P2 | `[ ]` To Do | M6 | Tabel `notifikasi_logs` |
| AUDIT-01 | Middleware & Event Listener `audit_logs` (Rekam old vs new value & IP) | Rezal | P1 | `[ ]` To Do | M8 | Read-only audit trail mutlak |
| BCK-01 | Otomasi Backup Harian Basis Data & Berkas Terenkripsi | Rezal | P1 | `[ ]` To Do | M8 | Uji prosedur restore backup |

---

### Modul 6: Frontend Single Page Application (UI/UX)
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| FE-01 | Inisialisasi React 19 + Vite TS, Routing, Tailwind CSS, & Axios Client | Zein | P0 | `[ ]` To Do | M2 | Interceptor bearer token |
| FE-02 | Halaman Autentikasi (Login, Remember Me, Modal Ganti Password Awal) | Zein | P0 | `[ ]` To Do | M2 | Validasi Zod form |
| FE-03 | **Portal Anggota (Mobile First)**: Status Kepangkatan & Hitung Mundur KP | Zein | P0 | `[ ]` To Do | M3 | UI ringkas & mudah dipahami |
| FE-04 | Form Pengajuan Gelar/Dikjur Mandiri & Upload Lampiran Berkas | Zein | P0 | `[ ]` To Do | M5 | Pratinjau berkas & progres |
| FE-05 | Formulir Pengajuan Usulan KP & Pelacak Status Real-time (Tracking Bar) | Zein | P0 | `[ ]` To Do | M7 | Status visual interaktif |
| FE-06 | **Dashboard SDM**: Widget KPI, Tabel Filter Jatuh Tempo & Export Excel | Zein | P0 | `[ ]` To Do | M6 | Filter periode, satuan, pangkat |
| FE-07 | Modal Review Berkas SDM & Tombol Download Surat Usulan PDF | Zein | P1 | `[ ]` To Do | M7 | Fast verification workflow |
| FE-08 | **Panel TIK**: User & Role Management, Editor Master MDDP, Log Viewer | Zein | P1 | `[ ]` To Do | M8 | Konfigurasi sistem dinamis |

---

### Modul 7: Automated E2E Testing, Postman Verifikasi & Go-Live
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| QA-01 | Pengujian E2E Playwright: Alur Personel ajukan berkas $\rightarrow$ SDM approve | Zein / AI | P0 | `[ ]` To Do | M9 | Otomasi end-to-end multi-role |
| QA-02 | Verifikasi Koleksi Postman menyeluruh untuk seluruh endpoint API v1 | Danot / Rezal | P0 | `[ ]` To Do | M8 | Semua request return 200/201 |
| QA-03 | UAT bersama Staf Bagian SDM Polres (Validasi Hasil Kalkulasi) | Semua Tim | P0 | `[ ]` To Do | M9 | Verifikasi kecocokan rumus |
| DEP-01 | Deployment Final ke Server TIK Polres via Docker Compose & Tailscale | Danot / Rezal | P0 | `[ ]` To Do | M10 | Go-Live Operasional |

---

## 📝 Catatan Perkembangan & Riwayat Keputusan (Memory Log)

* **2026-10-13 (Penyelarasan Arsitektur & Perencanaan Awal)**:
  * Tim sepakat menggunakan arsitektur **Monorepo** (`/backend`, `/frontend`, `/docker`, `/docs`).
  * Dependensi Redis dihapus; antrean background job dan cache menggunakan **PostgreSQL 16 native driver** (`jobs`, `cache`) bawaan Laravel 12 demi menghemat kompleksitas server.
  * Server diputuskan menggunakan **Tailscale Mesh VPN** untuk isolasi akses (tidak membuka port 80/443 ke internet publik).
  * Frontend diposisikan terpisah (*decoupled*) berbasis REST API v1 JSON, memberikan keleluasaan penuh bagi Zein untuk menentukan UI framework.
  * Seluruh aplikasi akan dibungkus dalam **Docker Compose** dan pengujian awal menggunakan seeder **30-50 personel dummy**.
