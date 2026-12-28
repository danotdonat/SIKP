# SIKP: Sistem Informasi Kenaikan Pangkat Personel

Sistem informasi berbasis web dan Progressive Web App (PWA) untuk pengelolaan administrasi kenaikan pangkat reguler personel pada Bagian Sumber Daya Manusia (Bag SDM) Polres Malang. Proyek ini dikembangkan sebagai bagian dari mata kuliah Capstone Design & Project Program Studi S1 Sistem Informasi, Telkom University Surabaya, Semester Ganjil 2026/2027.

SIKP menggantikan pencatatan manual berbasis spreadsheet yang rawan keterlambatan pengajuan dan kesalahan hitung masa tunggu. Sistem menyediakan mesin kalkulasi otomatis Masa Dinas Dalam Pangkat (MDDP) berbasis data master, pengajuan dan verifikasi insentif pendidikan kejuruan (Dikjur) serta gelar akademik, alur verifikasi usulan kenaikan pangkat tujuh tahap lengkap dengan cetak surat dinas PDF, pengingat bertahap melalui WhatsApp Gateway, kendali akses empat peran (RBAC), serta jejak audit read-only.

---

## Tim Pengembang

| Nama Lengkap | NIM | Peran | Fokus Tanggung Jawab |
|---|---|---|---|
| Mochamad Fahrul Firman Dany | 1204230100 | Backend Lead (Core & Infrastructure) | Skema PostgreSQL 16, autentikasi Sanctum & proteksi lockout, RBAC & policy otorisasi, manajemen personel, mesin kalkulasi MDDP, jejak audit, serta kontainerisasi Docker |
| Rezal Ihsanu Mubarok | 1204230070 | Backend Engineer (Workflow & Integration) | Modul pengajuan & verifikasi Dikjur/gelar, state machine usulan KP 7 tahap, generator surat dinas PDF (DomPDF), penjadwal & antrean pengingat WhatsApp, serta pencadangan sistem |
| Zein Kurnia Adika Putra | 1204230130 | Frontend Engineer (PWA & UX) | Aplikasi SPA/PWA Vue 3 + TypeScript (19 halaman), klien HTTP & validasi Zod, penataan panel per peran, pendaftaran personel baru, serta konfigurasi aturan unggah dinamis |

---

## Fitur Utama

1. **Mesin Kalkulasi MDDP Berbasis Data Master**
   Menghitung periode kenaikan pangkat semesteran (1 Januari / P1 dan 1 Juli / P2) serta batas pengajuan H-90 menggunakan indeks semester (`I_target = I_dasar + M - R`). Aturan masa dinas dan pengurangan disimpan di tabel basis data (`mddp_rules`, `reduction_types`), mendukung simulasi interaktif, dan otomatis menandai pangkat batas maksimal golongan (`MENTOK_JENJANG`).
2. **Pengajuan dan Verifikasi Dikjur / Gelar Akademik**
   Personel mengunggah bukti sertifikat kejuruan atau ijazah secara mandiri sesuai batas ukuran dan format pada `.env`. Persetujuan oleh Admin SDM otomatis memajukan jadwal jatuh tempo satu periode (maksimal satu pengurangan per kategori dan ditandai sekali pakai saat SK selesai), sedangkan penolakan mewajibkan catatan alasan.
3. **Alur Verifikasi Usulan KP 7 Tahap dan Cetak Surat Dinas PDF**
   Mengelola siklus status `DRAFT`, `DIAJUKAN`, `DIPERIKSA_SDM`, `PERLU_PERBAIKAN`, `DITOLAK`, `DITERUSKAN`, hingga `SELESAI`. Sistem memvalidasi kelengkapan tiga dokumen wajib (SK Pangkat Terakhir, SMK, dan SKHP), mengunci perubahan dokumen saat diajukan, mencetak surat usulan PDF menggunakan DomPDF, dan memperbarui riwayat pangkat secara atomik saat SK terbit.
4. **Pengingat Bertahap WhatsApp Minimalis**
   Penjadwal harian pukul 07.00 (`sikp:scan-reminders`) memindai jadwal jatuh tempo dan mengirim pengingat pada titik H-90, H-60, H-30, H-14, H-7, dan H-1 melalui antrean basis data PostgreSQL dengan pilihan driver `fonnte` atau webhook `n8n`. Isi pesan hanya memuat sapaan dan tenggat waktu tanpa NRP, NIK, atau data pribadi sensitif.
5. **Pendaftaran Personel, Pratinjau Impor Excel, dan Pencadangan Harian**
   Admin SDM dapat mendaftarkan personel baru (otomatis membentuk akun bersandi awal acak 14 karakter wajib ganti dan jadwal KP pertama) serta memindai pratinjau berkas CSV/XLSX sebelum impor. Perintah `sikp:backup` menjalankan pencadangan basis data PostgreSQL (`pg_dump`) dan arsip ZIP lampiran privat setiap pukul 01.00 dengan retensi 7 hari.
6. **Keamanan RBAC 4 Peran, Jejak Audit, dan PWA Mobile-First**
   Memisahkan hak akses untuk `superadmin` (Seksi TIK), `admin_sdm` (Bagian SDM), `personel` (anggota Polri), dan `pimpinan` (supervisi read-only). Seluruh mutasi data terekam kronologis pada `audit_logs` (read-only), akun terkunci 15 menit setelah 5 kali gagal login (HTTP 423), dan service worker PWA menerapkan strategi `NetworkOnly` untuk seluruh rute `/api`.

---

## Arsitektur dan Tech Stack

```mermaid
graph LR
    Client["Browser Desktop / Smartphone PWA"] --> Web["Nginx / Vite Dev Proxy"]
    Web --> FE["Frontend SPA: Vue 3 + TypeScript + PWA"]
    Web --> API["Backend REST API: Laravel 13 (PHP 8.4)"]
    API --> DB[("PostgreSQL 16\nData, Queue, Cache")]
    API --> Storage[("Private Storage\nUPLOAD_ROOT")]
    Scheduler["Scheduler & Queue Worker"] --> DB
    Scheduler --> WA["WhatsApp Gateway\n(Fonnte / Webhook n8n)"]
```

| Lapisan | Teknologi |
|---|---|
| Backend REST API | PHP 8.3+ (Docker: PHP 8.4-FPM Alpine), Laravel 13, Sanctum 4, Spatie Laravel Permission 8, Laravel DomPDF 3 |
| Basis Data, Antrean & Cache | PostgreSQL 16 (driver `database` native untuk queue, cache, dan session tanpa Redis) |
| Frontend SPA & PWA | Vue 3.5, Vite 8, TypeScript 6, Pinia 4, Vue Router 5, Zod 4, `vite-plugin-pwa` 2 |
| Gateway Notifikasi | `WhatsAppGatewayService` (konfigurasi `.env`: `WA_DRIVER=fonnte` atau `n8n`) |
| Pengujian & Dokumentasi API | PHPUnit 12.5 (58 kasus uji otomatis, 230 asersi), `vue-tsc`, Postman Collection v2.1 |
| Kontainerisasi | Docker & Docker Compose (5 container: `sikp_db`, `sikp_backend`, `sikp_worker`, `sikp_scheduler`, `sikp_web`) |

---

## Struktur Direktori

```text
.
├── backend/                   # Source code REST API Laravel 13, migrasi, seeder, dan uji PHPUnit
├── frontend/                  # Source code SPA/PWA Vue 3 + TypeScript + Vite
├── docker/                    # Dockerfile dan konfigurasi Nginx/PHP-FPM untuk deployment produksi
├── API_DOCUMENTATION.md       # Spesifikasi kontrak 31 endpoint REST API v1
├── postman_collection.json    # Koleksi Postman siap impor untuk pengujian API
├── docker-compose.yml         # PostgreSQL 16 untuk kebutuhan pengembangan lokal
├── docker-compose.prod.yml    # Stack produksi/staging lengkap (5 container Docker)
├── .env.docker.example        # Templat variabel lingkungan untuk Docker Compose produksi
└── run-ngrok.sh               # Skrip bantu menjalankan full-stack lokal dengan tunnel ngrok
```

---

## Panduan Menjalankan Aplikasi

### Opsi A: Mode Pengembangan Lokal (PHP + Node.js + PostgreSQL)

**Prasyarat:** PHP 8.3+ (ekstensi `pdo_pgsql`, `pgsql`, `zip`, `gd`, `mbstring`, `intl`), Composer 2, Node.js 20+, dan PostgreSQL 16.

1. **Siapkan database PostgreSQL** (bisa memakai PostgreSQL lokal atau lewat Docker):
   ```bash
   docker compose up -d
   ```
2. **Konfigurasi dan jalankan Backend Laravel** (pada terminal pertama):
   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `backend/.env`, lalu jalankan migrasi, data simulasi, dan server API:
   ```bash
   php artisan migrate --seed
   PHP_INI_SCAN_DIR=":$PWD/php" php artisan serve --no-reload --host 127.0.0.1 --port 8000
   ```
   *(Opsional untuk menguji antrean dan penjadwal pengingat di terminal terpisah: `php artisan queue:work` dan `php artisan schedule:work`.)*
3. **Jalankan Frontend PWA Vue 3** (pada terminal kedua):
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
   Buka aplikasi di browser melalui `http://localhost:5173`. Server Vite memproksikan seluruh permintaan `/api` ke `http://127.0.0.1:8000`.

### Opsi B: Mode Produksi / Staging dengan Docker Compose

**Prasyarat:** Docker Engine dan Docker Compose plugin.

1. **Salin dan isi variabel lingkungan:**
   ```bash
   cp .env.docker.example .env.docker
   ```
   Isi `APP_KEY` (format `base64:...`) dan `DB_PASSWORD` di dalam `.env.docker`. Jika mengaktifkan pengiriman WhatsApp nyata, isi `WA_DRIVER=fonnte` dan `FONNTE_TOKEN`.
2. **Build dan jalankan 5 container:**
   ```bash
   docker compose --env-file .env.docker -f docker-compose.prod.yml up -d --build
   ```
3. **Jalankan migrasi basis data dan seeder awal:**
   ```bash
   docker exec sikp_backend php artisan migrate --force --seed
   ```
4. **Akses aplikasi:**
   - HTTP: `http://localhost:8081`
   - HTTPS (self-signed untuk uji PWA): `https://localhost:8444`

---

## Akun Uji (Data Simulasi)

Demi menjaga kerahasiaan data pribadi anggota Polri, seluruh rekaman personel yang dimuat oleh `DummyPersonelSeeder` merupakan data simulasi (20 personel lintas 13 satuan kerja dan 24 akun uji).

| Peran | NRP / Username | Kata Sandi | Hak Akses Utama |
|---|---|---|---|
| Superadmin TIK | `superadmin` | `PasswordTIK123!` | Pemantauan Log WA, Jejak Audit, Master Data & aturan unggah `.env`, backup |
| Admin SDM | `sdm_operator1` | `PasswordSDM123!` | Kelola & tambah personel, pratinjau impor Excel, verifikasi Dikjur & usulan KP 7 tahap, cetak PDF |
| Pimpinan | `kapolres` | `PasswordKomandan123!` | Supervisi ringkasan eksekutif, daftar personel, jadwal, dan usulan (read-only) |
| Personel | `95010234` | `PasswordAman123!` | Portal mobile pribadi, ubah kontak, ajukan Dikjur/gelar, ajukan usulan KP & unduh PDF |

---

## Pengujian dan Perintah Operasional

### Pengujian Otomatis

```bash
# Backend: 58 kasus uji fitur & unit (230 asersi)
cd backend && php artisan test

# Frontend: pemeriksaan tipe TypeScript dan kompilasi PWA
cd frontend && npm run build
```

### Dokumentasi dan Pengujian API

- Spesifikasi lengkap 31 endpoint REST API v1 tersedia pada [API_DOCUMENTATION.md](./API_DOCUMENTATION.md).
- Koleksi pengujian siap pakai dapat diimpor ke Postman melalui [postman_collection.json](./postman_collection.json).

### Perintah CLI Operasional Backend

```bash
php artisan sikp:scan-reminders          # Memindai jatuh tempo dan mengantrekan pengingat WA (H-90 s.d. H-1)
php artisan sikp:test-wa 081234567890    # Menguji pengiriman satu pesan ke nomor WhatsApp uji
php artisan sikp:backup                  # Membuat arsip backup PostgreSQL (.sql) dan lampiran privat (.zip)
```

---

## Standar Keamanan dan Privasi Data

1. **Autentikasi dan Lockout:** Menggunakan token Bearer Laravel Sanctum dengan penguncian akun otomatis selama 15 menit (HTTP 423) setelah 5 kali percobaan kata sandi gagal.
2. **Isolasi Kepemilikan Data:** Penegakan RBAC (`spatie/laravel-permission`) dipadukan dengan pengecekan kepemilikan objek di sisi server sehingga personel tidak dapat membaca profil atau berkas anggota lain (HTTP 403) dan pengguna tidak dapat menyetujui pengajuan miliknya sendiri.
3. **Penyimpanan Lampiran Privat:** Seluruh dokumen pendukung disimpan di luar direktori publik (`UPLOAD_ROOT` / `storage/app/private`), divalidasi ukuran serta daftar putih ekstensi dari `.env`, dan diakses melalui endpoint streaming terotorisasi.
4. **Minimalisasi Data Eksternal dan Cache:** Pesan WhatsApp tidak pernah menyertakan NRP, NIK, atau dokumen, sementara service worker PWA menerapkan kebijakan `NetworkOnly` pada rute `/api` agar data kepangkatan tidak tersimpan di cache perangkat.
5. **Audit Trail Read-Only:** Seluruh aksi login, mutasi data, perubahan status usulan, dan pencadangan terekam di tabel `audit_logs` tanpa endpoint ubah maupun hapus.
