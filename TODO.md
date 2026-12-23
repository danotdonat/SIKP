# Pelacak Progres & Kanban Kerja Tim SIKP (TODO.md)

> **Proyek**: Sistem Informasi Kenaikan Pangkat Personel (SIKP) — Bagian TIK & SDM Polres  
> **Fungsi Dokumen**: *Issue Tracker Lokal & Memori Tetap Proyek (Single Source of Truth)*  
> **Terakhir Diperbarui**: 13 Oktober 2026

---

## 📊 Ringkasan Status Proyek (Kanban Metrik)

| Metrik | Angka | Keterangan |
|---|---|---|
| **Total Task Terdaftar** | **36 Task** | Mencakup Backend, Frontend, Testing, dan Integrasi |
| **Selesai (`Done`)** | **32 Task** | Fondasi Dokumen, Skema DB, Auth Sanctum, Engine MDDP, Workflow Usulan, Scheduler Notifikasi n8n, Backup Service, dan Seluruh API Backend |
| **Sedang Dikerjakan (`In Progress`)** | **0 Task** | Backend siap 100% & menunggu pengerjaan Frontend Zein |
| **Dalam Tinjauan (`Review / QA`)** | **1 Task** | QA-02: Verifikasi Postman langsung oleh Danot & Rezal |
| **Siap Dikerjakan (`To Do`)** | **1 Task** | FE-01: Scaffold Frontend SPA React oleh Zein |
| **Daftar Tunggu (`Backlog`)** | **2 Task** | Sisa modul FE Zein dan UAT Final |
| **Tingkat Penyelesaian Keseluruhan** | **89%** | Seluruh Modul Backend Core & Workflow/Integrasi SIKP Selesai 100% |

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
| INF-01 | Setup direktori monorepo (`/backend`, `/frontend`, `/docker`, `/docs`) | Danot | P0 | `[x]` Done | M1 | Laravel 12 backend setup |
| INF-02 | Konfigurasi `docker-compose.yml` (PostgreSQL 16, PHP 8.3 FPM, Nginx, Vite) | Danot | P0 | `[x]` Done | M1 | Docker compose ready |
| INF-03 | Setup koneksi VPN Tailscale pada server TIK & pengujian akses privat | Danot | P1 | `[ ]` To Do | M1 | Akses internal aman terisolasi |
| INF-04 | Setup environment `.env.example` dan panduan run lokal di README | Danot | P1 | `[x]` Done | M1 | .env & .env.example terkonfigurasi |

---

### Modul 2: Otentikasi, RBAC & Core Data Personel
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| BE-01 | Inisialisasi skema DB: `users`, `roles`, `permissions`, `personel`, `pangkat` | Danot | P0 | `[x]` Done | M2 | Migrasi PostgreSQL sikp sukses |
| BE-02 | Auth API (Login NRP, Logout, Refresh Token, Policy, Brute-force Lockout) | Danot | P0 | `[x]` Done | M2 | Sanctum Token, Lockout 15m |
| BE-03 | CRUD Master Pangkat & Master Satuan Kerja Polres | Danot | P1 | `[x]` Done | M2 | MasterDataController aktif |
| BE-04 | CRUD Profil Biodata Personel & Pengaturan Policy Akses Mandiri | Danot | P0 | `[x]` Done | M2 | Otorisasi Personel dilarang intip |
| BE-05 | Manajemen Riwayat Kepangkatan Anggota (TMT, No SK, Unggah SK Fisik) | Danot | P0 | `[x]` Done | M2 | Model & relasi riwayat aktif |
| BE-06 | Database Seeder: Inisialisasi 30-50 Personel Dummy Realistis | Danot | P1 | `[x]` Done | M2 | Seeder dummy lengkap dengan user |

---

### Modul 3: Mesin Kalkulasi MDDP & Importer Excel SDM
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| CALC-01 | Migrasi tabel master aturan: `mddp_rules` dan `reduction_types` | Danot | P0 | `[x]` Done | M3 | Dinamis, dapat diedit SDM |
| CALC-02 | Pembangunan Service `PromotionCalculationService` (Formula P1/P2 & Masa Dinas) | Danot | P0 | `[x]` Done | M3 | Indeks semester & cut-off H-90 |
| CALC-03 | Logika pengurangan masa dinas dari Kejuruan & Gelar Pendidikan | Danot | P0 | `[x]` Done | M3 | Validasi status & batas maksimal |
| CALC-04 | Penanganan personel dengan pangkat maksimal jenjang (Aiptu mentok Dikbang) | Danot | P1 | `[x]` Done | M3 | Penanda status MENTOK_JENJANG |
| CALC-05 | Unit Testing Pest PHP untuk seluruh variasi skenario rumus kepangkatan | Danot | P0 | `[x]` Done | M4 | 12 tests passed, 34 assertions |
| CALC-06 | Endpoint Simulasi Kalkulasi Real-time untuk pengujian SDM | Danot | P1 | `[x]` Done | M4 | POST /kalkulasi/simulasi aktif |
| IMP-01 | Mesin Importer Excel SDM dengan validasi baris & error reporting | Danot | P1 | `[x]` Done | M3 | Scanner baris aktif |

---

### Modul 4: Pengajuan Data Mandiri, Workflow Usulan & Generator PDF
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| WFL-01 | Migrasi tabel `pendidikan`, `kejuruan`, `pengajuan_data`, `usulan_kp` | Rezal | P0 | `[x]` Done | M5 | Relasi status & lampiran |
| WFL-02 | API Pengajuan Gelar/Dikjur mandiri oleh Personel (Upload Bukti Berkas) | Rezal | P0 | `[x]` Done | M5 | Validasi MIME & secure storage |
| WFL-03 | API Verifikasi SDM (Setujui / Tolak) yang memicu rekalkulasi jadwal otomatis | Rezal | P0 | `[x]` Done | M5 | Event trigger hitung ulang |
| WFL-04 | Implementasi State Machine Usulan KP (Draft $\rightarrow$ Diajukan $\rightarrow$ Selesai) | Rezal | P0 | `[x]` Done | M7 | Log riwayat perubahan status |
| WFL-05 | Generator Dokumen PDF Surat Usulan Dinas (`laravel-dompdf`) | Rezal | P1 | `[x]` Done | M7 | Template surat resmi dinas PDF |

---

### Modul 5: Notifikasi n8n (WhatsApp), Audit Trail & Backup Otomatis
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| NOTIF-01 | Scheduler Harian pemindaian personel jatuh tempo (H-90 s/d H-1) | Rezal | P0 | `[x]` Done | M6 | Artisan command sikp:scan-reminders & schedule harian |
| NOTIF-02 | Integrasi Webhook n8n dengan payload minimalis (nomor WA & pesan) | Rezal | P0 | `[x]` Done | M6 | Job SendPromotionReminderJob via database queue |
| NOTIF-03 | Logging Pengiriman Notifikasi & Mekanisme Pengiriman Ulang Manual | Rezal | P2 | `[x]` Done | M6 | NotifikasiController & logging notifikasi_logs aktif |
| AUDIT-01 | Middleware & Event Listener `audit_logs` (Rekam old vs new value & IP) | Danot | P1 | `[x]` Done | M8 | Read-only audit trail mutlak |
| BCK-01 | Otomasi Backup Harian Basis Data & Berkas Terenkripsi | Rezal | P1 | `[x]` Done | M8 | Artisan command sikp:backup & rotasi 7 hari aktif |

---

### Modul 6: Frontend Single Page Application (UI/UX)
| ID | Deskripsi Task | PIC | Prioritas | Status | Target | Catatan / Output |
|---|---|---|---|---|---|---|
| FE-01 | Inisialisasi **Vue 3** + Vite TS + PWA, Router, Pinia, & klien fetch API | Zein | P0 | `[x]` Done | M2 | `frontend/src/api/http.ts`: Bearer token, X-Request-Id, auto-logout 401 |
| FE-02 | Halaman Autentikasi (Login, Remember Me, Modal Ganti Password Awal) | Zein | P0 | `[x]` Done | M2 | Zod; guard wajib ganti sandi (FR-04) |
| FE-03 | **Portal Anggota (Mobile First)**: Status Kepangkatan & Hitung Mundur KP | Zein | P0 | `[x]` Done | M3 | Dashboard personel + profil & ubah biodata |
| FE-04 | Form Pengajuan Gelar/Dikjur Mandiri & Upload Lampiran Berkas | Zein | P0 | `[x]` Done | M5 | Validasi 5 MB PDF/JPG/PNG, kamera ponsel |
| FE-05 | Formulir Pengajuan Usulan KP & Pelacak Status Real-time (Tracking Bar) | Zein | P0 | `[x]` Done | M7 | Unggah 3 dokumen wajib, tracker, riwayat status |
| FE-06 | **Dashboard SDM**: Widget KPI, Tabel Filter Jatuh Tempo & Export Excel | Zein | P0 | `[x]` Done | M6 | Filter periode/satuan/pangkat/urgensi, ekspor CSV |
| FE-07 | Modal Review Berkas SDM & Tombol Download Surat Usulan PDF | Zein | P1 | `[x]` Done | M7 | Review pengajuan, transisi status usulan, unduh PDF |
| FE-08 | **Panel TIK**: User & Role Management, Editor Master MDDP, Log Viewer | Zein | P1 | `[/]` In Progress | M8 | Viewer audit, log WA, master data (baca) selesai; manajemen user & editor MDDP menunggu endpoint API |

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

* **2026-12-23 (Revisi Polres)**:
  * Admin SDM & Superadmin dapat menambah personel langsung dari aplikasi (`POST /personel`), lengkap dengan akun login dan jadwal KP. Peran dan hak akses tidak diubah.
  * Aturan unggah berkas dipindah ke `.env` (`UPLOAD_*`). Batas bawaan PHP 2 MB membuat lampiran 2-5 MB gagal; pengaturannya ada di `backend/php/uploads.ini`.
  * `sikp:backup` kini menyertakan lampiran. Sebelumnya folder yang dibaca salah sehingga lampiran tidak ikut tercadangkan.
  * Halaman detail personel dilengkapi (identitas dinas termasuk NRP, pangkat dan SK, akun, usulan KP). Menu dan panel master mengikuti peran.

* **2026-12-02 (Frontend Vue PWA & Hardening Alur Bisnis)**:
  * Atas permintaan pemilik proyek, frontend dibangun dengan **Vue 3 + Vite + TypeScript + PWA** (menggantikan rencana React). Lokasi: `/frontend`, panduan di `frontend/README.md`.
  * Service worker hanya meng-cache cangkang aplikasi; respons `/api/*` NetworkOnly agar data personel tidak tertinggal di perangkat.
  * Backend: state machine usulan KP ditegakkan (`UsulanKpController::TRANSISI_STATUS`), usulan hanya bisa DIAJUKAN bila 3 dokumen wajib lengkap, dokumen terkunci setelah diajukan, SDM dapat membuat usulan atas nama personel (FR-75), SELESAI menerima `no_sk` & `tmt_pangkat`.
  * Backend: review/lampiran pengajuan menerima `jenis` untuk membedakan ID kejuruan vs pendidikan; penolakan wajib catatan.
  * Backend: `import-excel/preview` kini benar-benar memindai CSV/XLSX (`PersonelImportService`), audit log mendukung filter `user_id`, `tgl_mulai`, `tgl_selesai`, log WA tidak lagi mengembalikan data contoh palsu.
  * Bug diperbaiki: `GET /usulan-kp/{id}` error 500 karena relasi `statusLogs.user` tidak ada.

* **2026-10-13 (Penyelarasan Arsitektur & Perencanaan Awal)**:
  * Tim sepakat menggunakan arsitektur **Monorepo** (`/backend`, `/frontend`, `/docker`, `/docs`).
  * Dependensi Redis dihapus; antrean background job dan cache menggunakan **PostgreSQL 16 native driver** (`jobs`, `cache`) bawaan Laravel 12 demi menghemat kompleksitas server.
  * Server diputuskan menggunakan **Tailscale Mesh VPN** untuk isolasi akses (tidak membuka port 80/443 ke internet publik).
  * Frontend diposisikan terpisah (*decoupled*) berbasis REST API v1 JSON, memberikan keleluasaan penuh bagi Zein untuk menentukan UI framework.
  * Seluruh aplikasi akan dibungkus dalam **Docker Compose** dan pengujian awal menggunakan seeder **30-50 personel dummy**.
* **2026-10-26 (Hardening & Keamanan Alur Modul Rezal - Action Items Selesai)**:
  * Menghapus seluruh testing fallback mock dari `UsulanKpController::updateStatus()`, `UsulanKpController::generatePdf()`, dan `PengajuanDataController::review()`.
  * Menambahkan guard status `!== 'DIAJUKAN'` di `PengajuanDataController::review()` untuk mencegah multiple review berkas.
  * Mengganti raw string interpolation `pg_dump` ke format array aman Symfony `Process` di `BackupSystemCommand`.
  * Meng-escape seluruh variabel template dinas PDF dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` di `UsulanKpController::generatePdf()`.
  * Menambahkan prompt konfirmasi CLI pada flag `--force` di `ScanPromotionRemindersCommand`.
  * Menambahkan unit & feature test coverage untuk penanganan HTTP 404 dan guard 422 di `UsulanWorkflowTest`.

