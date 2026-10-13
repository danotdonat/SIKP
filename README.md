# SIKP — Sistem Informasi Kenaikan Pangkat Personel

> **Platform Terpadu Pengelolaan Kepangkatan, Otomasi Perhitungan MDDP, dan Pengingat Kenaikan Pangkat Personel Kepolisian.**

---

## 📌 Ringkasan Proyek

**SIKP (Sistem Informasi Kenaikan Pangkat)** adalah aplikasi web internal yang dikembangkan untuk memodernisasi tata kelola administrasi kenaikan pangkat personel pada Bagian SDM Polres. 

Sistem ini menggantikan proses pencatatan manual berbasis lembar kerja (spreadsheet) yang rentan terhadap keterlambatan pengajuan, hilangnya riwayat perubahan, dan ketiadaan sinyal otomatis jatuh tempo. SIKP dilengkapi dengan mesin kalkulasi otomatis Masa Dinas Dalam Pangkat (MDDP), penyesuaian masa tunggu berbasis kejuruan dan gelar akademik, integrasi pengingat bertahap (*multi-stage alerts*) via WhatsApp (n8n), serta jejak audit (*audit trail*) yang ketat.

---

## 👥 Tim Pengembang

Proyek ini dibangun dan dikelola secara kolaboratif oleh tim Bagian TIK Polres:

| Nama | Peran | Fokus Tanggung Jawab |
|---|---|---|
| **Danot** | **Backend Engineer (Lead / Core Engine)** | Arsitektur API, Auth & RBAC, Core Personel Data, Engine Perhitungan Jadwal KP, Audit Logging. |
| **Rezal** | **Backend Engineer (Workflow & Integrasi)** | Modul Pengajuan & Verifikasi, Alur Status Usulan KP, Generator Dokumen PDF, Integrasi Webhook n8n/WA, Sistem Backup. |
| **Zein** | **Frontend Engineer** | Arsitektur SPA (React + TypeScript), Integrasi REST API, Dashboard SDM, Portal Mandiri Personel, UI/UX Responsif & Mobile-friendly. |

---

## 🎯 Masalah Utama & Solusi

| Masalah Saat Ini (*As-Is*) | Solusi SIKP (*To-Be*) |
|---|---|
| Perhitungan masa tunggu dihitung manual dengan rumus Excel; sering terjadi human error. | **Automated Calculation Engine**: Menghitung jatuh tempo (P1: 1 Jan & P2: 1 Jul) otomatis berdasarkan tabel master MDDP dinamis. |
| Personel terlambat/lupa mengusulkan kenaikan pangkat sehingga tertunda satu periode. | **Multi-stage WhatsApp Reminders**: Notifikasi proaktif H-90, H-60, H-30, H-14, H-7, H-1 melalui webhook n8n & gateway WA. |
| Penambahan ijazah/kejuruan baru harus dilaporkan manual dan rawan terlewat hitung. | **Online Data Update & Approval**: Pengajuan mandiri dengan bukti lampiran, persetujuan SDM seketika mengkalkulasi ulang sisa masa tunggu. |
| Tidak ada pembagian hak akses (*single file access*) dan tidak ada jejak perubahan data. | **Role-Based Access Control (RBAC) & Audit Trail**: Pembatasan peran (Superadmin TIK, Admin SDM, Personel, Pimpinan) dengan log mutasi tidak terhapuskan. |

---

## 🛠️ Rencana Arsitektur & Tech Stack

```mermaid
graph TD
    Client[Client Browser / Mobile PWA] -->|HTTPS / REST API| Nginx[Nginx Reverse Proxy]
    Nginx --> FE[Frontend: React + Vite + TypeScript]
    Nginx --> BE[Backend API: Laravel 12 / PHP 8.3]
    BE --> DB[(PostgreSQL 16)]
    BE --> Cache[(Redis Cache & Queues)]
    BE -->|Webhook Payload Minimal| n8n[n8n Workflow Automation]
    n8n --> WAGateway[WhatsApp Gateway]
    WAGateway --> PersonelPhone[WhatsApp Anggota]
```

* **Backend / API**: Laravel 12 (PHP 8.3)
  * Autentikasi: Laravel Sanctum (Token-based)
  * Otorisasi: `spatie/laravel-permission` (RBAC)
  * Antrian & Scheduler: Redis Queue & Laravel Horizon / Task Scheduler
  * Export & Dokumen: `barryvdh/laravel-dompdf` / Browsershot
  * OpenAPI Docs: Scribe / L5-Swagger
* **Frontend**: React + Vite + TypeScript
  * State & API Fetching: TanStack Query (React Query) + Axios
  * UI Library / Styling: Tailwind CSS & Lucide Icons (Responsif Desktop & Mobile)
  * Form Handling & Validation: React Hook Form + Zod
* **Database & Penyimpanan**:
  * DBMS: PostgreSQL 16
  * In-Memory Store: Redis 7
  * File Storage: Local Private Storage (di luar webroot dengan streaming terproteksi)
* **Integrasi & Infrastruktur**:
  * Otomasi Notifikasi: n8n (Self-hosted TIK)
  * Containerization: Docker & Docker Compose
  * Web Server: Nginx (Reverse Proxy, SSL/TLS, Rate Limiter, Security Headers)

---

## 📁 Struktur Dokumen Proyek

Dokumen panduan, spesifikasi, dan pelacakan teknis diletakkan terstruktur untuk menjamin sinkronisasi antar-developer:

* 📄 [`brd_sistem_kenaikan_pangkat.md`](./brd_sistem_kenaikan_pangkat.md) — *Business Requirement Document (BRD)*
* 📄 [`prd_sistem_kenaikan_pangkat.md`](./prd_sistem_kenaikan_pangkat.md) — *Product Requirement Document (PRD)*
* 📄 [`pertanyaan_validasi_atasan.md`](./pertanyaan_validasi_atasan.md) — *Daftar Pertanyaan Validasi Atasan/SDM*
* 🤖 `AGENTS.md` — *Pedoman AI & Rekayasa Konteks Tim (Standard Operating Instructions)*
* 🏛️ `ARCHITECTURE.md` — *Rencana Arsitektur, Dekomposisi Task, & Definition of Done (DoD)*
* 📋 `TODO.md` — *Pelacak Progres, Issue Tracker Lokal, & Kanban Papan Kerja (Danot, Rezal, Zein)*
* 🧠 `SKILLS.md` — *Koleksi Prompt Reusable, QA/QC, Scrum, PM, & Playwright/Puppeteer E2E Testing*
* 🚦 `WORKFLOW.md` — *Aturan Main & SOP Pengembangan (Izin, Autonomi, Standar Git & Testing)*
* 🔌 `API_DOCUMENTATION.md` — *Kontrak Endpoint RESTful API v1 Lengkap (Request/Response & Mock Data)*

---

## 🚀 Rencana Timeline Pengembangan (10 Minggu)

```
[Minggu 1]  Validasi Atasan, Arsitektur, Kontrak API, & Setup Environment
[Minggu 2]  Auth, RBAC, Master Data (Pangkat, MDDP, Pengurangan)
[Minggu 3]  Biodata Personel, Riwayat Pangkat, & Migrasi Excel Importer
[Minggu 4]  Mesin Kalkulasi MDDP (Calculation Engine) & Unit Testing
[Minggu 5]  Pengajuan Perubahan Data (Kejuruan/Gelar) & Verifikasi SDM
[Minggu 6]  Dashboard SDM, Antrian Notifikasi, & Integrasi Webhook n8n (WA)
[Minggu 7]  Usulan Kenaikan Pangkat, Alur Status Approval, & Generator PDF
[Minggu 8]  Audit Logging, Backup Engine, Hardening Keamanan, & OpenAPI
[Minggu 9]  User Acceptance Testing (UAT) dengan SDM & E2E Testing
[Minggu 10] Migrasi Data Final, Pelatihan Operator SDM, & Go-Live
```

---

## 🔒 Standar Keamanan & Kepatuhan Data

1. **Prinsip Hak Akses Minimal (PoLP)**: Seluruh endpoint dilindungi oleh middleware otorisasi; personel hanya memiliki visibilitas atas data miliknya sendiri.
2. **Minimalisasi Data Keluar**: Integrasi WhatsApp via n8n hanya menerima nomor tujuan dan pesan generik tanpa memuat NRP, pangkat sensitif, atau data personal kepolisian lainnya.
3. **Penyimpanan Berkas Terisolasi**: Dokumen SK, ijazah, dan sertifikat diunggah ke direktori privat non-publik dengan validasi MIME-type riil serta disajikan melalui *authorized streaming endpoint*.
4. **Audit Trail Mutlak**: Setiap aksi manipulasi data (*create/update/delete*) dicatat otomatis mencakup `user_id`, `ip_address`, `timestamp`, serta rekaman `old_values` dan `new_values`.

---

&copy; 2026 Bagian TIK Polres. Hak Cipta Dilindungi Undang-Undang.
