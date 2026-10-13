# Panduan Instruksi Agen AI & Standar Tim Pengembang (AGENTS.md)

> **Proyek**: Sistem Informasi Kenaikan Pangkat Personel (SIKP) — Bagian TIK & SDM Polres  
> **Versi**: 1.0.0  
> **Uji Kelayakan (Sanity Test)**: *"Bisakah developer lain (Danot, Rezal, Zein, atau programmer pengganti) langsung memahami konteks, batasan, dan cara kerja sistem hanya dengan membaca dokumen ini?"* — **YA.**

---

## 1. Ikhtisar & Tujuan Sistem

SIKP adalah aplikasi web terpadu untuk mendigitalkan, mengotomasi, dan mengamankan siklus kenaikan pangkat personel kepolisian reguler di tingkat Polres. Sistem ini menggantikan pengelolaan manual berbasis lembar kerja Excel dengan keunggulan:
1. **Zero Missed Promotion**: Mencegah personel terlambat mengusulkan kenaikan pangkat melalui pengingat otomatis berjadwal (H-90, H-60, H-30, H-14, H-7, H-1) via webhook n8n ke WhatsApp.
2. **Automated MDDP Calculation Engine**: Menghitung jatuh tempo kenaikan pangkat semesteran (Periode 1: 1 Januari, Periode 2: 1 Juli) berdasarkan aturan dinamis di database.
3. **Pemberian Insentif Riwayat**: Otomasi pengurangan masa tunggu bagi personel yang memiliki kejuruan dinas (Dikjur) dan gelar akademik (S1/D3/S2) yang disetujui SDM.
4. **Audit Trail Mutlak & Keamanan Data**: Jejak mutasi data tidak dapat dimanipulasi, akses diisolasi di dalam **Tailscale Mesh VPN**, dan seluruh proses dibungkus dalam **Docker Compose**.

---

## 2. Struktur Tim & Pembagian Domain

Proyek ini dibangun secara kolaboratif oleh 3 pengembang dengan pembagian peran terstruktur:

| Nama Pengembang | Peran Utama | Domain Tanggung Jawab Utama |
|---|---|---|
| **Danot** | **Backend Lead (Core & Engine)** | Arsitektur API, Auth (Sanctum), RBAC Policy, Data Personel & Riwayat Pangkat, Impor Excel, **Mesin Kalkulasi MDDP**, Audit Trail Engine. |
| **Rezal** | **Backend Engineer (Workflow & Integrasi)** | Modul Pengajuan Data Mandiri, Workflow Usulan KP (State Machine), Generator Dokumen PDF (Surat Dinas), Integrasi Webhook n8n (WA), Backup Service. |
| **Zein** | **Frontend Engineer** | Arsitektur SPA (React + TypeScript), Client State (TanStack Query), UI/UX Responsif (Desktop & Mobile), Integrasi REST API v1, Mock Testing. |

---

## 3. Tech Stack & Standar Arsitektur

### 3.1 Ringkasan Teknologi
* **Arsitektur Repositori**: **Monorepo**
  * `/backend` — RESTful API (Laravel 12, PHP 8.3)
  * `/frontend` — Decoupled Single Page Application (React + Vite + TypeScript)
  * `/docker` & `docker-compose.yml` — Orkestrasi kontainer aplikasi, web server, dan basis data
  * `/docs` — Spesifikasi kontrak dan dokumentasi sistem
* **Basis Data**: **PostgreSQL 16**
* **Antrian (Queue) & Cache**: **Native PostgreSQL Driver** (Laravel `database` queue & cache driver). *Tidak menggunakan Redis* demi efisiensi operasional dan kesederhanaan setup lokal/server.
* **Jaringan & Keamanan**: **Tailscale VPN** (Aplikasi diakses privat; port server tidak diekspos ke internet publik terbuka).
* **Testing**:
  * Backend: **Pest PHP** / PHPUnit (Unit test formula MDDP, Feature test otorisasi RBAC)
  * Frontend & E2E: **Playwright** (Automated end-to-end testing multi-role)
* **Klien API**: Koleksi Postman (`postman_collection.json`) untuk pengujian langsung oleh backend/QA.

---

## 4. Konvensi Koding & Pola Desain (Coding Standards)

Setiap agen AI dan developer manusia **wajib mematuhi** standar kode berikut:

### 4.1 Backend (Laravel 12 / PHP 8.3)
1. **Prinsip Controller Ramping (Thin Controllers)**:
   * Controller hanya bertugas menerima request, memanggil service/action, dan mengembalikan `JsonResponse` atau `JsonResource`.
   * Logika bisnis kompleks (terutama perhitungan tanggal jatuh tempo dan kalkulasi masa dinas) **wajib berada di direktori `app/Services/`** (contoh: `PromotionCalculationService.php`).
2. **Validasi Request Ketat (FormRequest)**:
   * Jangan melakukan validasi manual `$request->validate()` di dalam controller.
   * Buat class `app/Http/Requests/...` khusus untuk setiap endpoint POST/PUT/PATCH dengan pesan error berbahasa Indonesia yang jelas.
3. **Format Respons Standar (Unified JSON Envelope)**:
   Semua endpoint API v1 **wajib** mengembalikan format respons terpadu:
   ```json
   // Respons Sukses
   {
     "success": true,
     "message": "Data berhasil dimuat",
     "data": { ... },
     "meta": { "page": 1, "per_page": 20, "total": 135 } // opsional jika paginasi
   }

   // Respons Error
   {
     "success": false,
     "error": {
       "code": "VALIDATION_ERROR",
       "message": "Terdapat data yang tidak valid",
       "details": {
         "tmt_pangkat": ["Format tanggal harus YYYY-MM-DD"]
       }
     }
   }
   ```
4. **Keamanan Otorisasi (Policy & Gates)**:
   * Setiap aksi data personel harus melalui Policy: `Gate::authorize('view', $personel)`.
   * Aturan: **Personel biasa HANYA boleh melihat dan mengubah data biodata umum miliknya sendiri.** Mengakses data personel lain wajib ditolak dengan HTTP `403 Forbidden`.

### 4.2 Frontend (React + Vite + TypeScript)
1. **Decoupled API Layer**:
   * Jangan menulis pemanggilan `fetch` atau `axios` langsung di dalam komponen UI.
   * Kumpulkan semua pemanggilan API di dalam `src/services/api/` atau `src/api/` berbasis resource (misal: `personelService.ts`, `promotionService.ts`).
2. **Validasi Skema Form**:
   * Gunakan kombinasi **React Hook Form** + **Zod** untuk validasi form sebelum data dikirim ke backend.
3. **Responsif & Mobile-Friendly**:
   * Antarmuka wajib nyaman digunakan di layar smartphone (viewport 360px–420px) karena anggota polisi sering mengakses sistem melalui tautan WhatsApp di ponsel.

---

## 5. Aturan Invarian Domain (Domain Invariants & Business Logic)

Agen AI atau programmer dilarang keras mengubah aturan inti berikut tanpa konfirmasi pemilik proyek:

1. **Periode Reguler Bersifat Semesteran**:
   * Kenaikan pangkat reguler Polri hanya terjadi dua kali setahun:
     * **Periode 1 (P1)**: 1 Januari
     * **Periode 2 (P2)**: 1 Juli
2. **Formula Baku Perhitungan**:
   $$\text{Periode Jatuh Tempo} = \text{Periode Dasar (dari TMT)} + \text{MDDP} - \text{Total Pengurangan Disetujui}$$
3. **Tabel Aturan Bersifat Dinamis (Master Data Driven)**:
   * Jangan pernah meng-*hardcode* angka masa dinas (misal: `if ($pangkat == 'Bripda') return 4;`).
   * Seluruh angka MDDP dan kuota pengurangan periode harus ditarik dari tabel `mddp_rules` dan `reduction_types` agar dapat dikonfigurasi melalui dashboard jika regulasi institusi berubah.
4. **Prinsip Sekali Pakai (One-Time Reduction)**:
   * Satu sertifikat kejuruan atau satu ijazah sarjana hanya dapat digunakan untuk mengurangi masa tunggu **satu kali** seumur dinas personel. Tandai flag `used_for_reduction_at` saat SK kenaikan pangkat berikutnya terbit.
5. **Kerahasiaan Data Personel pada Webhook Eksternal**:
   * Saat mengirim event notifikasi ke webhook n8n, **DILARANG MENGIRIM DATA SENSITIF** seperti NRP lengkap, riwayat pangkat, NIK, atau foto. Cukup kirimkan:
     ```json
     {
       "phone_number": "081234567890",
       "recipient_name": "Pak Budi",
       "message": "Halo Pak Budi, ada pengingat administrasi kepangkatan untuk Anda di SIKP. Silakan login ke aplikasi via Tailscale."
     }
     ```

---

## 6. Protokol Perilaku Agen AI (AI Rules of Engagement)

Saat membantu mengembangkan atau merefaktor kode di repositori ini, Agen AI **wajib mengikuti aturan ini**:

1. **Selalu Baca Dokumen Sebelum Bertindak**:
   * Cek `ARCHITECTURE.md` untuk memahami batas modul.
   * Cek `API_DOCUMENTATION.md` sebelum membuat/mengubah endpoint.
   * Cek `TODO.md` sebelum dan sesudah mengerjakan task untuk memperbarui status.
2. **Kapan Boleh Berjalan Otomatis (Autonomous)**:
   * Menulis unit test & feature test (Pest/Playwright).
   * Menulis kode implementasi fitur yang sudah disepakati di `ARCHITECTURE.md`.
   * Memperbaiki bug kode, error sintaks, atau issue linting.
   * Menyiapkan dummy data / database seeder.
3. **Kapan Wajib Meminta Izin / Konfirmasi Developer (Stop & Ask)**:
   * Mengubah struktur skema basis data utama (`migrations`) yang berpotensi menghilangkan data.
   * Mengubah kontrak format JSON respons API yang berpotensi merusak integrasi frontend Zein.
   * Menambahkan dependensi berat atau library pihak ketiga baru.
   * Mengubah formula inti kalkulasi kenaikan pangkat.
4. **Dokumentasi Komit & Komentar**:
   * Tulis komentar kode yang berfokus pada **alasan bisnis (Why)**, bukan sekadar apa yang dilakukan kode (What).
   * Format commit mengikuti Conventional Commits: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`.
