# Arsitektur Sistem & Rencana Implementasi (ARCHITECTURE.md)

> **Sistem Informasi Kenaikan Pangkat Personel (SIKP)**  
> **Bagian TIK & Bagian SDM Kepolisian Resor (Polres)**  
> **Versi**: 1.0.0 — Oktober 2026

---

## 1. Ikhtisar Arsitektur & Tech Stack

Aplikasi SIKP dirancang menggunakan pola **Decoupled Architecture** (Pemisahan menyeluruh antara Backend REST API dan Frontend Single Page Application) dalam satu repositori kerja terpadu (**Monorepo**). Seluruh tumpukan aplikasi dikontainerisasi menggunakan **Docker Compose** dan diamankan di balik **Tailscale Mesh VPN**.

```mermaid
graph TB
    subgraph ClientLayer["Perangkat Klien (Tailscale Network)"]
        BrowserLaptop["Laptop / Desktop SDM & TIK"]
        MobilePhone["Smartphone Anggota Polisi"]
    end

    subgraph SecurityLayer["Isolasi Jaringan & Proxy"]
        Tailscale["Tailscale Mesh VPN Daemon"]
        NginxProxy["Nginx Reverse Proxy & SSL"]
    end

    subgraph ContainerStack["Lingkungan Kontainer (Docker Compose)"]
        subgraph FrontendApp["Frontend Service"]
            ReactApp["SPA: React 19 + Vite + TypeScript<br/>(Tailwind CSS, TanStack Query, Axios)"]
        end

        subgraph BackendApp["Backend API Service"]
            LaravelAPI["Core API: Laravel 12 / PHP 8.3<br/>- Sanctum (Token Auth)<br/>- Spatie (RBAC)<br/>- Calculation Engine (MDDP)<br/>- DomPDF (Surat Usulan Dinas)"]
            SchedulerWorker["Laravel Queue & Task Scheduler<br/>(Background Worker: Notifikasi & Recalculate)"]
        end

        subgraph StorageLayer["Data Storage (Native)"]
            PostgresDB[("PostgreSQL 16 Engine<br/>- Tabel Relasional & Audit Log<br/>- Native Queue Driver (jobs)<br/>- Native Cache Store")]
            VolumeStorage[("Volume Berkas Terproteksi<br/>(SK, Ijazah, Sertifikat Dikjur)")]
        end
    end

    subgraph ExternalIntegration["Integrasi Eksternal"]
        n8nEngine["n8n Automation Server (Self-Hosted TIK)"]
        WAGateway["WhatsApp Gateway Provider"]
    end

    BrowserLaptop --> Tailscale
    MobilePhone --> Tailscale
    Tailscale --> NginxProxy
    NginxProxy -->|Routing Path /| ReactApp
    NginxProxy -->|Routing Path /api| LaravelAPI
    LaravelAPI --> PostgresDB
    LaravelAPI --> VolumeStorage
    SchedulerWorker --> PostgresDB
    SchedulerWorker -->|Webhook Minimal HTTP POST| n8nEngine
    n8nEngine --> WAGateway
    WAGateway -.->|Pesan Pengingat WhatsApp| MobilePhone
```

### 1.1 Spesifikasi Tech Stack
* **Backend API**: **Laravel 12 (PHP 8.3)**
  * Autentikasi: Laravel Sanctum (Stateful / Personal Access Token)
  * Otorisasi: `spatie/laravel-permission` (RBAC)
  * Engine Antrean & Cache: **PostgreSQL Database Driver** bawaan Laravel (`jobs`, `cache`, `sessions`). Menghilangkan kebutuhan service Redis eksternal.
  * Dokumen Generator: `barryvdh/laravel-dompdf`
  * Testing Framework: **Pest PHP** / PHPUnit
* **Frontend SPA**: **React 19 + Vite + TypeScript**
  * Desain & UI: Tailwind CSS, Lucide Icons, Headless UI / Radix primitives
  * Manajemen State Server: TanStack Query (React Query)
  * Validasi Klien: React Hook Form + Zod
  * Testing Klien: **Playwright** (End-to-End multi-browser test)
* **Basis Data**: **PostgreSQL 16**
* **Infrastruktur & Jaringan**:
  * Kontainerisasi: **Docker & Docker Compose** (Multi-stage build)
  * Jaringan Privat: **Tailscale Mesh VPN** (Akses eksklusif personel terdaftar; port publik tidak dibuka)

---

## 2. Model Basis Data Relasional (ERD)

Struktur tabel PostgreSQL dirancang mematuhi normalisasi level 3 (3NF) dan mendukung integritas data historis:

```mermaid
erDiagram
    USERS ||--o| PERSONEL : "memiliki profil"
    USERS }|--|| ROLES : "memiliki peran"
    PERSONEL ||--o{ RIWAYAT_PANGKAT : "memiliki rekam jejak"
    PERSONEL ||--o{ PENDIDIKAN : "memiliki rekam ijazah"
    PERSONEL ||--o{ KEJURUAN : "memiliki sertifikat dikjur"
    PERSONEL ||--o{ PENGAJUAN_DATA : "mengajukan perubahan"
    PERSONEL ||--o{ JADWAL_KP : "memiliki jadwal jatuh tempo"
    PERSONEL ||--o{ USULAN_KP : "mengajukan usulan KP"

    PANGKAT ||--o{ RIWAYAT_PANGKAT : "referensi pangkat"
    PANGKAT ||--o{ MDDP_RULES : "pangkat asal"
    PANGKAT ||--o{ MDDP_RULES : "pangkat tujuan"
    PANGKAT ||--o{ JADWAL_KP : "pangkat tujuan"

    JADWAL_KP ||--o| USULAN_KP : "dasar usulan"
    USULAN_KP ||--o{ USULAN_STATUS_LOGS : "mencatat jejak status"
    USULAN_KP ||--o{ USULAN_DOKUMEN : "lampiran berkas"

    USERS ||--o{ AUDIT_LOGS : "melakukan mutasi data"
```

### 2.1 Definisi Entitas Kunci
1. **`users`**: Akun login kredensial (NRP/Username, Argon2id password hash, role_id, is_active, last_login_at).
2. **`personel`**: Biodata anggota (id, nrp, nama_lengkap, nama_panggilan, tgl_lahir, jk, satuan_kerja, jabatan, status_dinas, no_wa, email, alamat, foto_path).
3. **`pangkat`**: Master hierarki kepangkatan Polri (kode, nama, golongan: Tamtama/Bintara/Perwira, urutan_tingkat, is_maks_jenjang).
4. **`mddp_rules`**: Aturan masa dinas minimal dinamis (pangkat_asal_id, pangkat_tujuan_id, periode_min, berlaku_mulai, sumber_juklak, is_active).
5. **`reduction_types`**: Master jenis insentif pengurangan (nama: S1/S2/Dikjur, jumlah_periode_kurang, is_stackable, maks_periode_per_pangkat).
6. **`riwayat_pangkat`**: Rekam jejak pangkat resmi anggota (personel_id, pangkat_id, tmt_pangkat, no_sk, tgl_sk, file_sk_path). Pangkat aktif adalah rekaman dengan `tmt_pangkat` paling mutakhir.
7. **`pendidikan` & `kejuruan`**: Riwayat gelar dan dikjur (personel_id, detail, file_bukti_path, status: Diajukan/Disetujui/Ditolak, verified_by, used_for_reduction_at).
8. **`jadwal_kp`**: Snapshot hasil komputasi mesin kalkulasi (personel_id, pangkat_tujuan_id, periode_jatuh_tempo, tgl_jatuh_tempo, batas_pengajuan, total_pengurangan, calculated_at).
9. **`usulan_kp`**: Berkas pengajuan kenaikan pangkat semesteran (personel_id, jadwal_id, status: Draft/Diajukan/Diperiksa/Diteruskan/Selesai/Ditolak, nomor_surat_usulan, catatan_sdm).
10. **`audit_logs`**: Log forensik mutasi data (user_id, action: CREATE/UPDATE/DELETE, table_name, record_id, old_values, new_values, ip_address, created_at).

---

## 3. Logika Inti & State Machine

### 3.1 Mesin Perhitungan Jatuh Tempo (Calculation Engine)
Kenaikan pangkat reguler berpatokan pada kalender semester:
* **Periode 1 (P1)**: 1 Januari
* **Periode 2 (P2)**: 1 Juli

**Konversi Indeks Periode ($I$)**:
$$I(\text{Tahun}, \text{Semester}) = (\text{Tahun} \times 2) + (\text{Semester} - 1)$$
* Contoh: 1 Januari 2024 (2024 P1) $\rightarrow (2024 \times 2) + 0 = 4048$.
* Contoh: 1 Juli 2024 (2024 P2) $\rightarrow (2024 \times 2) + 1 = 4049$.

**Formula Komputasi**:
1. Ambil TMT pangkat terakhir $\rightarrow$ Konversi ke $I_{\text{dasar}}$.
2. Ambil nilai MDDP dari `mddp_rules` untuk transisi pangkat $\rightarrow M$ (dalam jumlah periode).
3. Hitung total pengurangan yang sah:
   $$R = \sum \text{Periode Pengurangan Disetujui (belum pernah dipakai)}$$
   *(Dibatasi oleh batas maksimal pada `reduction_types`)*.
4. Hitung indeks jatuh tempo:
   $$I_{\text{target}} = I_{\text{dasar}} + M - R$$
5. Konversi $I_{\text{target}}$ kembali menjadi tanggal nyata (1 Januari atau 1 Juli tahun target).
6. Batas waktu berkas masuk (Cut-off pengajuan): **H-90 sebelum tanggal periode**.

```mermaid
flowchart TD
    Start([Mulai Komputasi]) --> GetTMT[Ambil TMT Pangkat Terakhir]
    GetTMT --> ConvertBase[Konversi TMT ke Periode Dasar P1/P2]
    ConvertBase --> GetRule[Tarik Aturan MDDP dari Master Data]
    GetRule --> CheckMaxRank{Apakah Sudah Pangkat Maksimal Jenjang?}
    CheckMaxRank -- Ya --> MarkDikbang[Tandai: 'Perlu Lulus Seleksi Lanjutan/Dikbang']
    CheckMaxRank -- Tidak --> CheckReduction[Kalkulasi Gelar & Dikjur Disetujui Yang Belum Pernah Digunakan]
    CheckReduction --> CalcTarget["Hitung: Indeks Dasar + MDDP - Pengurangan"]
    CalcTarget --> SaveJadwal[Simpan Snapshot ke Tabel jadwal_kp]
    SaveJadwal --> SetAlertWindow["Jadwalkan Notifikasi H-90, H-60, H-30, H-14, H-7, H-1"]
    SetAlertWindow --> End([Selesai])
```

### 3.2 State Machine Usulan Kenaikan Pangkat

```mermaid
stateDiagram-v2
    [*] --> DRAFT : Personel membuat usulan baru
    DRAFT --> DIAJUKAN : Personel mengunggah berkas lengkap & submit
    DIAJUKAN --> DIPERIKSA_SDM : Staf SDM membuka dan memverifikasi berkas
    DIPERIKSA_SDM --> PERLU_PERBAIKAN : Berkas kurang / ijazah buram (dengan catatan revisi)
    PERLU_PERBAIKAN --> DIAJUKAN : Personel mengunggah perbaikan berkas
    DIPERIKSA_SDM --> DITERUSKAN : Berkas valid & surat usulan dinas dicetak
    DITERUSKAN --> SELESAI : SK Pangkat Baru Terbit (SDM menginput SK)
    DIPERIKSA_SDM --> DITOLAK : Tidak memenuhi syarat administratif
    SELESAI --> [*]
    DITOLAK --> [*]
```

---

## 4. Dekomposisi Task & Rencana Implementasi

Rencana implementasi dibagi menjadi 6 modul terstruktur dengan batasan kriteria selesai (**Definition of Done**) yang tegas.

---

### MODUL 1: Fondasi Arsitektur, Kontainerisasi & Lingkungan Kerja
* **Penanggung Jawab (PIC)**: **Danot** (dibantu Rezal & Zein)
* **Cakupan Pekerjaan**:
  1. Inisialisasi struktur monorepo (`/backend`, `/frontend`, `/docker`, `/docs`).
  2. Setup `docker-compose.yml` untuk PostgreSQL 16, backend PHP 8.3 FPM, Nginx, dan Vite client dev.
  3. Konfigurasi jaringan privat Tailscale VPN pada server hosting.
  4. Setup environment `.env` seragam di tim.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Perintah `docker compose up -d` berhasil menjalankan seluruh container tanpa error.
  - [ ] Database PostgreSQL 16 dapat diakses dan dihubungkan oleh aplikasi backend.
  - [ ] Web app berhasil dibuka melalui IP Tailscale privat.

---

### MODUL 2: Otentikasi, RBAC & Core Data Personel
* **Penanggung Jawab (PIC)**: **Danot**
* **Cakupan Pekerjaan**:
  1. Migrasi tabel `users`, `roles`, `permissions`, `personel`, `pangkat`, `riwayat_pangkat`.
  2. Implementasi login NRP & Password (Sanctum Token), lockout 5x percobaan gagal, session expiration.
  3. Implementasi RBAC Middleware (Superadmin, Admin SDM, Personel, Pimpinan).
  4. CRUD Biodata Personel & Riwayat Kepangkatan dengan otorisasi Policy (Personel A dilarang intip Personel B).
  5. Pembuatan Seeder Database: **30-50 Personel Dummy Realistis** mencakup jajaran Tamtama, Bintara, dan Perwira.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Endpoint login mengembalikan token Sanctum dan user profile terotorisasi.
  - [ ] Feature test Pest PHP memvalidasi bahwa personel biasa mendapat respons `403 Forbidden` saat mencoba mengakses data anggota lain.
  - [ ] Perintah `php artisan db:seed` berhasil mengisi 30+ personel dummy beserta riwayat pangkat awal.

---

### MODUL 3: Mesin Kalkulasi MDDP & Importer Excel SDM
* **Penanggung Jawab (PIC)**: **Danot**
* **Cakupan Pekerjaan**:
  1. Migrasi tabel `mddp_rules` dan `reduction_types`.
  2. Pembangunan Service Class `PromotionCalculationService.php` (Formula P1/P2, MDDP, komputasi pengurangan kejuruan/gelar).
  3. Endpoint Simulasi Kalkulasi (untuk verifikasi SDM memasukkan pangkat & masa kerja).
  4. Mesin Importer Excel SDM: Validasi tiap baris, deteksi data rusak (TMT null / invalid), dan laporan baris gagal sebelum disimpan.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Unit test formula MDDP lulus 100% pada semua skenario uji (Reguler tanpa insentif, Reguler + 1 Dikjur, Reguler + Gelar Sarjana, Kasus Pangkat Maksimal Aiptu).
  - [ ] Impor file Excel dummy berhasil memasukkan data valid dan mencatat laporan baris bermasalah secara transparan.

---

### MODUL 4: Pengajuan Data Mandiri, Workflow Usulan & Generator PDF
* **Penanggung Jawab (PIC)**: **Rezal**
* **Cakupan Pekerjaan**:
  1. Migrasi tabel `pendidikan`, `kejuruan`, `pengajuan_data`, `usulan_kp`, `usulan_status_logs`, `usulan_dokumen`.
  2. Endpoint pengajuan ijazah/dikjur mandiri dengan unggah berkas PDF/JPG (MIME validation, secure private storage).
  3. Endpoint review SDM (Setujui / Tolak) yang secara otomatis memicu hitung ulang jadwal personel.
  4. State machine Usulan Kenaikan Pangkat (Draft $\rightarrow$ Diajukan $\rightarrow$ Selesai).
  5. Generator Surat Usulan Dinas PDF menggunakan `barryvdh/laravel-dompdf` siap cetak format A4/Folio standar instansi.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Personel dapat mengunggah berkas sertifikat dan menerima notifikasi status pengajuan.
  - [ ] Ketika SDM menekan 'Setujui', masa tunggu berkurang 1 periode seketika di tabel `jadwal_kp`.
  - [ ] Surat usulan PDF ter-*generate* rapi berisi rekapitulasi data anggota, riwayat TMT, dan daftar lampiran dokumen.

---

### MODUL 5: Notifikasi n8n (WhatsApp), Audit Logging & Backup Otomatis
* **Penanggung Jawab (PIC)**: **Rezal**
* **Cakupan Pekerjaan**:
  1. Laravel Scheduled Task harian: scan personel pada jendela H-90, H-60, H-30, H-14, H-7, H-1.
  2. Job antrean PostgreSQL: memanggil Webhook n8n dengan payload minimalis (nomor telepon & pesan pengingat generik).
  3. Middleware & Event Subscriber `audit_logs`: mencatat setiap perubahan data krusial (siapa, kapan, IP, nilai lama, nilai baru).
  4. Layanan backup terenkripsi database & berkas terkompresi harian.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Scheduler berhasil memicu webhook n8n dan tercatat di tabel `notifikasi_logs`.
  - [ ] Perubahan pangkat atau persetujuan berkas tercatat rinci di tabel `audit_logs` dan tidak bisa diubah lewat UI/API.
  - [ ] Prosedur pencadangan dan pemulihan (restore) database berhasil diuji di lingkungan staging.

---

### MODUL 6: Frontend SPA (Portal Personel & Dashboard SDM)
* **Penanggung Jawab (PIC)**: **Zein**
* **Cakupan Pekerjaan**:
  1. Setup React 19 + Vite TS, Routing, API client Axios dengan Bearer token interceptor.
  2. Halaman Login & Ganti Password wajib pertama kali.
  3. **Portal Mandiri Anggota (Mobile First)**: Ringkasan masa dinas, hitung mundur jatuh tempo, form pengajuan gelar/dikjur, tracking status usulan.
  4. **Dashboard SDM**: Widget KPI jatuh tempo periode depan, tabel filter personel per satuan/pangkat, modal verifikasi berkas, tombol download PDF usulan dinas.
  5. **Panel Superadmin TIK**: Manajemen user/role, konfigurasi master MDDP, viewer audit logs.
* **Kriteria Selesai (Definition of Done - DoD)**:
  - [ ] Seluruh halaman responsif di layar ponsel (viewport 375px) dan desktop.
  - [ ] Personel dapat melakukan pengajuan berkas dari browser HP tanpa hambatan UI.
  - [ ] SDM dapat memfilter daftar jatuh tempo H-90 dan mengekspor data ke Excel/PDF.
  - [ ] Pengujian E2E Playwright berjalan sukses dari login sampai usulan terkirim.

---

## 5. Strategi Data Dummy (Seeding Plan)

Untuk mendukung pengerjaan paralel backend dan frontend sebelum data riil Excel dimigrasikan, sistem dilengkapi seeder dummy komprehensif:

| Kategori Data | Volume Data Dummy | Karakteristik Contoh |
|---|---|---|
| Akun Admin & Pimpinan | 4 Akun | 1 Superadmin TIK (`superadmin`), 2 Staf SDM (`sdm_operator1`, `sdm_operator2`), 1 Pimpinan (`kapolres`). |
| Personel Golongan Bintara | 25 Anggota | Bripda, Briptu, Brigpol, Bripka, Aipda, Aiptu. Variasi TMT 2018–2024. |
| Personel Golongan Perwira Pertama | 10 Anggota | Ipda, Iptu, AKP. |
| Personel Golongan Tamtama | 5 Anggota | Bharada, Bharatu, Bharaka. |
| Sertifikat Dikjur & Ijazah | 20 Catatan | Dikjur Reskrim, Dikjur Lantas, Ijazah S1 Hukum, S1 Ilmu Kepolisian, S2 Magister Hukum. |
| Kasus Uji Khusus | 5 Kasus Ekstrem | Personel H-5 jatuh tempo belum ajukan, personel sudah mentok pangkat Aiptu, personel punya 2 kejuruan sekaligus, dsb. |
