# Spesifikasi & Kontrak REST API v1 (API_DOCUMENTATION.md)

> **Sistem Informasi Kenaikan Pangkat Personel (SIKP)**  
> **Versi API**: `v1`  
> **Status**: *Approved & Freeze untuk Pengerjaan Paralel (Backend & Frontend)*  
> **Terakhir Diperbarui**: 19 Oktober 2026

---

## 1. Standar & Konvensi Global

### 1.1 Base URL & Akses Jaringan
* **Lingkungan Development Lokal**: `http://localhost:8000/api/v1`
* **Lingkungan Staging / Produksi (Tailscale VPN)**: `https://sikp.polres.internal/api/v1`

### 1.2 Header Permintaan (Request Headers)
Semua panggilan API wajib menyertakan header standar berikut:
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <sanctum_personal_access_token>
X-Request-Id: <uuid-v4-opsional-untuk-audit-trace>
```
*(Catatan: Untuk endpoint unggah berkas, gunakan `Content-Type: multipart/form-data`)*.

### 1.3 Amplop Format Respons (Response Envelopes)

#### A. Respons Sukses Standar
```json
{
  "success": true,
  "message": "Operasi berhasil dilakukan",
  "data": { ... },
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 142,
    "total_pages": 8
  }
}
```

#### B. Respons Error Standar
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data masukan tidak valid",
    "details": {
      "tmt_pangkat": [
        "Kolom TMT pangkat wajib diisi.",
        "Format tanggal harus YYYY-MM-DD."
      ]
    }
  }
}
```

### 1.4 Kode Status HTTP (HTTP Status Codes)
* `200 OK` : Permintaan berhasil diproses.
* `201 Created` : Entitas baru berhasil dibuat (misal: tambah personel, buat usulan).
* `400 Bad Request` : Parameter atau format request keliru.
* `401 Unauthorized` : Token tidak valid atau sesi login kedaluwarsa.
* `403 Forbidden` : Pengguna tidak memiliki izin RBAC / mencoba mengakses data orang lain.
* `404 Not Found` : Data tidak ditemukan.
* `409 Conflict` : Terjadi benturan data (misal: kejuruan yang sama sudah pernah diajukan).
* `422 Unprocessable Entity` : Gagal validasi data masukan form.
* `429 Too Many Requests` : Melebihi batas rate limit (default: 60 request/menit).
* `500 Internal Server Error` : Terjadi kesalahan server tak terduga.

---

## 2. Katalog Endpoint REST API v1

---

### MODUL 0: DASHBOARD & RINGKASAN METRIK (`/dashboard`)

#### 0.1 Ringkasan Eksekutif KPI & Metrik Antarmuka
* **Endpoint**: `GET /dashboard/summary`
* **Akses**: Semua Pengguna Terotentikasi (Konten respons disesuaikan otomatis berbasis Peran/Role)
* **Deskripsi**: Menyediakan data ringkasan KPI agregat untuk widget halaman muka aplikasi, mengeliminasi kebutuhan komputasi manual di sisi frontend SPA.
* **Respons Sukses - Role Admin SDM / Superadmin / Pimpinan (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Ringkasan dashboard staf SDM berhasil dimuat",
    "data": {
      "role": "admin_sdm",
      "ringkasan": {
        "total_personel_aktif": 1250,
        "personel_siap_diusulkan": 45,
        "usulan_menunggu_verifikasi": 12,
        "pengajuan_data_menunggu": 6
      },
      "usulan_status_breakdown": {
        "draft": 8,
        "diajukan": 12,
        "diperiksa_sdm": 5,
        "perlu_perbaikan": 2,
        "diteruskan": 18,
        "selesai": 95,
        "ditolak": 1
      },
      "jadwal_siap_diusulkan": [
        {
          "personel_id": 14,
          "nrp": "95010234",
          "nama": "Budi Santoso",
          "satuan_kerja": "Satuan Lalu Lintas",
          "pangkat_saat_ini": "Bripda",
          "pangkat_tujuan": "Briptu",
          "batas_pengajuan": "2026-11-30",
          "sisa_hari": 32
        }
      ],
      "aktivitas_terbaru": [
        {
          "id": 105,
          "user_nrp": "95010234",
          "action": "CREATE",
          "table_name": "kejuruan",
          "created_at": "2026-10-29T10:15:00+07:00"
        }
      ]
    }
  }
  ```
* **Respons Sukses - Role Personel (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Ringkasan portal personel berhasil dimuat",
    "data": {
      "role": "personel",
      "personel": {
        "id": 14,
        "nrp": "95010234",
        "nama": "Budi Santoso",
        "pangkat": "Bripda",
        "satuan_kerja": "Satuan Lalu Lintas"
      },
      "jadwal_kp": {
        "pangkat_tujuan": "Briptu",
        "periode_jatuh_tempo": "2027-P1",
        "tgl_jatuh_tempo": "2027-01-01",
        "batas_pengajuan": "2026-11-30",
        "sisa_hari_pengajuan": 32,
        "status_kelayakan": "SIAP_DIUSULKAN"
      },
      "usulan_aktif": {
        "id": 5,
        "status": "DIAJUKAN",
        "nomor_surat": "B/102/X/KEP./2026/Bag SDM",
        "tgl_pengajuan": "2026-10-20 09:30",
        "catatan_sdm": null
      },
      "pengajuan_mandiri_menunggu": 1
    }
  }
  ```

---

### MODUL 1: AUTENTIKASI & SESI (`/auth`)

#### 1.1 Login Pengguna
* **Endpoint**: `POST /auth/login`
* **Akses**: Publik
* **Deskripsi**: Autentikasi dengan NRP dan Password. Akun dikunci sementara (15 menit) jika 5x berturut-turut gagal login.
* **Request Body**:
  ```json
  {
    "nrp": "95010234",
    "password": "PasswordAman123!"
  }
  ```
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Login berhasil",
    "data": {
      "token": "1|eXamPLeToKenSanctumRandomString987654321",
      "token_type": "Bearer",
      "expires_at": "2026-10-13T23:59:59Z",
      "user": {
        "id": "usr-01",
        "nrp": "95010234",
        "role": "personel",
        "must_change_password": false,
        "personel": {
          "id": "per-01",
          "nama_lengkap": "Budi Prasetyo",
          "nama_panggilan": "Budi",
          "pangkat_saat_ini": "Bripda",
          "satuan_kerja": "Satuan Reserse Kriminal",
          "jabatan": "Banit Tipidter"
        }
      }
    }
  }
  ```

#### 1.2 Profil Pengguna Aktif
* **Endpoint**: `GET /auth/me`
* **Akses**: Terautentikasi (Semua Peran)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": {
      "user_id": "usr-01",
      "nrp": "95010234",
      "role": "personel",
      "permissions": ["view_own_profile", "create_submission"]
    }
  }
  ```

#### 1.3 Ubah Password Pengguna
* **Endpoint**: `POST /auth/change-password`
* **Akses**: Terautentikasi
* **Request Body**:
  ```json
  {
    "current_password": "PasswordLama123!",
    "new_password": "PasswordBaruPalingAman2026#",
    "new_password_confirmation": "PasswordBaruPalingAman2026#"
  }
  ```
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Password berhasil diperbarui"
  }
  ```

#### 1.4 Logout
* **Endpoint**: `POST /auth/logout`
* **Akses**: Terautentikasi
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Sesi berhasil ditutup"
  }
  ```

---

### MODUL 2: MASTER DATA ATURAN & HIERARKI (`/master`)

#### 2.1 Daftar Master Pangkat
* **Endpoint**: `GET /master/pangkat`
* **Akses**: Terautentikasi
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      { "id": 1, "kode": "BRIPDA", "nama": "Brigadir Polisi Dua", "golongan": "Bintara", "urutan": 7, "is_maks_jenjang": false },
      { "id": 2, "kode": "BRIPTU", "nama": "Brigadir Polisi Satu", "golongan": "Bintara", "urutan": 8, "is_maks_jenjang": false },
      { "id": 3, "kode": "BRIGPOL", "nama": "Brigadir Polisi", "golongan": "Bintara", "urutan": 9, "is_maks_jenjang": false },
      { "id": 4, "kode": "BRIPKA", "nama": "Brigadir Polisi Kepala", "golongan": "Bintara", "urutan": 10, "is_maks_jenjang": false },
      { "id": 5, "kode": "AIPDA", "nama": "Ajun Inspektur Polisi Dua", "golongan": "Bintara", "urutan": 11, "is_maks_jenjang": false },
      { "id": 6, "kode": "AIPTU", "nama": "Ajun Inspektur Polisi Satu", "golongan": "Bintara", "urutan": 12, "is_maks_jenjang": true }
    ]
  }
  ```

#### 2.2 Daftar Master Aturan MDDP
* **Endpoint**: `GET /master/mddp-rules`
* **Akses**: Admin SDM & Superadmin TIK
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": 101,
        "pangkat_asal": { "id": 1, "kode": "BRIPDA", "nama": "Brigadir Polisi Dua" },
        "pangkat_tujuan": { "id": 2, "kode": "BRIPTU", "nama": "Brigadir Polisi Satu" },
        "periode_min": 8,
        "keterangan": "4 Tahun (8 Semester)",
        "sumber_regulasi": "Perkap Nomor 3 Tahun 2016",
        "is_active": true
      }
    ]
  }
  ```

#### 2.3 Daftar Master Pengurangan Masa Tunggu
* **Endpoint**: `GET /master/reduction-types`
* **Akses**: Terautentikasi
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      { "id": 1, "nama": "Sertifikat Kejuruan (Dikjur)", "periode_dikurangi": 1, "stackable": true, "maks_per_pangkat": 1 },
      { "id": 2, "nama": "Ijazah Sarjana (S1 Terakreditasi)", "periode_dikurangi": 1, "stackable": true, "maks_per_pangkat": 1 }
    ]
  }
  ```

#### 2.4 Daftar Master Satuan Kerja
* **Endpoint**: `GET /master/satuan-kerja`
* **Akses**: Terautentikasi
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Master satuan kerja berhasil dimuat",
    "data": [
      { "id": 1, "kode": "BAG_SDM", "nama": "Bagian Sumber Daya Manusia" },
      { "id": 2, "kode": "SAT_RESKRIM", "nama": "Satuan Reserse Kriminal" },
      { "id": 3, "kode": "SAT_LANTAS", "nama": "Satuan Lalu Lintas" },
      { "id": 4, "kode": "SI_TIK", "nama": "Seksi Teknologi Informasi dan Komunikasi" }
    ]
  }
  ```

---

### MODUL 3: DATA POKOK & RIWAYAT PERSONEL (`/personel`)

#### 3.1 Daftar Personel (Tabel SDM)
* **Endpoint**: `GET /personel`
* **Akses**: Admin SDM & Superadmin TIK
* **Query Parameters**:
  * `page` (integer, default: 1)
  * `per_page` (integer, default: 20)
  * `search` (string, filter nama atau NRP)
  * `pangkat_id` (integer)
  * `satuan_kerja` (string)
  * `status_dinas` (string: `AKTIF`, `MUTASI`, `PENSIUN`)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": "per-01",
        "nrp": "95010234",
        "nama_lengkap": "Budi Prasetyo, S.H.",
        "pangkat": "Bripda",
        "tmt_pangkat": "2021-01-01",
        "satuan_kerja": "Sat Reskrim",
        "jabatan": "Banit Tipidter",
        "no_wa": "081234567890",
        "status_dinas": "AKTIF",
        "jadwal_kp_berikutnya": {
          "pangkat_tujuan": "Briptu",
          "periode_jatuh_tempo": "2024-P2",
          "tgl_jatuh_tempo": "2024-07-01",
          "batas_pengajuan": "2024-04-01",
          "status_usulan": "BELUM_MENGAJUKAN"
        }
      }
    ],
    "meta": { "page": 1, "per_page": 20, "total": 1, "total_pages": 1 }
  }
  ```

#### 3.2 Detail Personel
* **Endpoint**: `GET /personel/{id}`
* **Akses**: Admin SDM, Superadmin TIK, atau Personel bersangkutan (ID miliknya sendiri)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": {
      "id": "per-01",
      "nrp": "95010234",
      "nama_lengkap": "Budi Prasetyo, S.H.",
      "nama_panggilan": "Budi",
      "tgl_lahir": "1995-01-15",
      "jk": "L",
      "satuan_kerja": "Sat Reskrim",
      "jabatan": "Banit Tipidter",
      "no_wa": "081234567890",
      "email": "budi.prasetyo@polres.internal",
      "alamat": "Asrama Polisi Blok B No 12",
      "pangkat_terkini": {
        "pangkat_id": 1,
        "kode": "BRIPDA",
        "nama": "Brigadir Polisi Dua",
        "tmt_pangkat": "2021-01-01",
        "no_sk": "KEP/12/I/2021",
        "tgl_sk": "2021-01-02"
      },
      "kalkulasi_kp": {
        "pangkat_tujuan": "Briptu",
        "periode_jatuh_tempo": "2024-P2",
        "tgl_jatuh_tempo": "2024-07-01",
        "batas_pengajuan": "2024-04-01",
        "total_pengurangan_periode": 1,
        "detail_pengurangan": ["Sertifikat Dikjur Reskrim Dasar (-1 Periode)"],
        "status_kelayakan": "SIAP_DIUSULKAN"
      }
    }
  }
  ```

#### 3.3 Update Biodata Umum Personel
* **Endpoint**: `PUT /personel/{id}`
* **Akses**: Personel (data sendiri) atau Admin SDM
* **Catatan**: Field resmi seperti NRP, Nama Lengkap, dan Tanggal Lahir hanya bisa diubah Admin SDM.
* **Request Body**:
  ```json
  {
    "nama_panggilan": "Budi",
    "no_wa": "081299998888",
    "alamat": "Jl. Bhayangkara No. 45, RT 02/RW 03",
    "email": "budi.baru@polres.internal"
  }
  ```

#### 3.4 Unggah Berkas Excel Impor Awal SDM
* **Endpoint**: `POST /personel/import-excel/preview`
* **Akses**: Admin SDM & Superadmin TIK
* **Format Body**: `multipart/form-data`
  * `file`: (binary, `.xlsx` / `.csv`, max: 10MB)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "File berhasil dipindai",
    "data": {
      "total_baris": 150,
      "baris_valid": 147,
      "baris_bermasalah": 3,
      "laporan_error": [
        { "baris": 14, "nrp": "92010888", "nama": "Ahmad Subagio", "error": "Kolom TMT Pangkat kosong" },
        { "baris": 89, "nrp": "94050111", "nama": "Dedi Kurniawan", "error": "Kode pangkat 'BRIPD' tidak dikenali di master data" }
      ]
    }
  }
  ```

---

### MODUL 4: MESIN KALKULASI & SIMULASI MDDP (`/kalkulasi`)

#### 4.1 Simulasi Kalkulasi Real-Time (Tanpa Menyimpan)
* **Endpoint**: `POST /kalkulasi/simulasi`
* **Akses**: Admin SDM & Superadmin TIK
* **Request Body**:
  ```json
  {
    "pangkat_asal_id": 1,
    "tmt_pangkat": "2021-01-01",
    "jumlah_dikjur": 1,
    "memiliki_gelar_s1": true
  }
  ```
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": {
      "pangkat_tujuan": "Briptu",
      "mddp_standar_periode": 8,
      "mddp_standar_tahun": 4.0,
      "pengurangan_dikjur": 1,
      "pengurangan_ijazah": 1,
      "total_pengurangan": 2,
      "mddp_bersih_periode": 6,
      "periode_dasar": "2021-P1",
      "periode_jatuh_tempo": "2024-P1",
      "tanggal_jatuh_tempo": "2024-01-01",
      "batas_pengajuan_berkas": "2023-10-01"
    }
  }
  ```

#### 4.2 Daftar Jatuh Tempo Periode Depan (Dashboard SDM)
* **Endpoint**: `GET /kalkulasi/jadwal`
* **Akses**: Admin SDM & Pimpinan
* **Query Parameters**:
  * `periode`: (string, contoh: `2025-P1` atau `2025-P2`)
  * `status_usulan`: (`SEMUA`, `SUDAH_MENGAJUKAN`, `BELUM_MENGAJUKAN`)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "personel_id": "per-01",
        "nrp": "95010234",
        "nama": "Budi Prasetyo",
        "pangkat_saat_ini": "Bripda",
        "pangkat_tujuan": "Briptu",
        "tgl_jatuh_tempo": "2025-01-01",
        "batas_pengajuan": "2024-10-01",
        "sisa_hari_pengajuan": 18,
        "status_usulan": "BELUM_MENGAJUKAN"
      }
    ]
  }
  ```

---

### MODUL 5: PENGAJUAN DATA MANDIRI (IJAZAH / DIKJUR) (`/pengajuan-data`)

#### 5.1 Menampilkan Daftar Pengajuan Data Mandiri
* **Endpoint**: `GET /pengajuan-data`
* **Akses**: Semua Pengguna Terotentikasi
* **Query Parameters (Opsional)**:
  * `status`: Filter status (`DIAJUKAN`, `DISETUJUI`, `DITOLAK`)
  * `jenis`: Filter jenis (`KEJURUAN`, `PENDIDIKAN`)
  * `search`: Pencarian nama kegiatan, gelar, institusi, nama personel, atau NRP
  * `page`: Nomor halaman (default: `1`)
  * `per_page`: Jumlah data per halaman (default: `20`, max: `100`)
* **Isolasi RBAC**:
  * Role `personel` hanya menerima riwayat pengajuan miliknya sendiri.
  * Role `admin_sdm`, `superadmin`, dan `pimpinan` melihat antrean global seluruh anggota Polres Malang.
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Daftar pengajuan data berhasil dimuat",
    "data": [
      {
        "id": 12,
        "jenis": "KEJURUAN",
        "personel": {
          "id": 14,
          "nrp": "95010234",
          "nama_lengkap": "Budi Santoso",
          "satuan_kerja": "Satuan Lalu Lintas"
        },
        "judul": "Dikjur Lantas Penindakan",
        "institusi_penyelenggara": "Pusdik Lantas Polri",
        "tanggal_kelulusan": "2024-05-10",
        "has_lampiran": true,
        "lampiran_url": "http://localhost:8000/api/v1/pengajuan-data/12/file",
        "status": "DIAJUKAN",
        "catatan_verifikasi": null,
        "verified_by": null,
        "verified_at": null,
        "created_at": "2026-10-25T08:30:00Z"
      }
    ],
    "meta": {
      "page": 1,
      "per_page": 20,
      "total": 1,
      "total_pages": 1
    }
  }
  ```

#### 5.2 Mengunduh / Preview Lampiran Berkas Pengajuan
* **Endpoint**: `GET /pengajuan-data/{id}/file`
* **Akses**: Pemilik Pengajuan ATAU Staf SDM / Superadmin / Pimpinan
* **Deskripsi**: Menyajikan berkas PDF atau gambar lampiran ijazah / sertifikat dikjur secara aman (*inline streaming*). Akses anggota lain otomatis ditolak dengan status **403 Forbidden (`FORBIDDEN_ACCESS`)**.
* **Respons Sukses (200 OK)**: File stream (MIME: `application/pdf`, `image/jpeg`, dsb) dengan header `Content-Disposition: inline`.

#### 5.3 Personel Mengajukan Ijazah / Dikjur Baru
* **Endpoint**: `POST /pengajuan-data`
* **Akses**: Personel
* **Format Body**: `multipart/form-data`
  * `jenis`: `KEJURUAN` atau `GELAR_PENDIDIKAN`
  * `nama`: "Dikjur Reskrim Tindak Pidana Korupsi"
  * `penyelenggara_institusi`: "Lemdiklat Polri"
  * `tanggal_lulus`: "2023-08-15"
  * `lampiran_file`: (binary file, PDF/JPG/PNG, max 5MB)
* **Respons Sukses (201 Created)**:
  ```json
  {
    "success": true,
    "message": "Pengajuan data berhasil dikirim dan menunggu verifikasi SDM",
    "data": {
      "pengajuan_id": "req-99",
      "status": "DIAJUKAN",
      "created_at": "2026-10-13T10:00:00Z"
    }
  }
  ```

#### 5.4 SDM Memverifikasi Pengajuan Data
* **Endpoint**: `POST /pengajuan-data/{id}/review`
* **Akses**: Admin SDM
* **Request Body**:
  ```json
  {
    "action": "APPROVE", 
    "catatan": "Sertifikat terverifikasi valid di database Lemdiklat"
  }
  // Atau jika tolak:
  // { "action": "REJECT", "catatan": "Bukti ijazah buram dan tidak terbaca" }
  ```
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Pengajuan berhasil disetujui. Jadwal jatuh tempo personel telah dihitung ulang otomatis.",
    "data": {
      "pengajuan_id": "req-99",
      "status": "DISETUJUI",
      "jadwal_baru": {
        "periode_jatuh_tempo": "2024-P2",
        "tgl_jatuh_tempo": "2024-07-01"
      }
    }
  }
  ```

---

### MODUL 6: WORKFLOW USULAN KENAIKAN PANGKAT (`/usulan-kp`)

#### 6.1 Daftar Usulan Kenaikan Pangkat
* **Endpoint**: `GET /usulan-kp`
* **Akses**: Terautentikasi (Personel melihat usulan miliknya; Admin SDM & Pimpinan dapat melihat seluruh usulan)
* **Query Parameters** (Khusus Admin SDM / Pimpinan):
  * `page` (integer, default: 1)
  * `per_page` (integer, default: 15)
  * `status` (string: `DRAFT`, `DIAJUKAN`, `DIPERIKSA_SDM`, `PERLU_PERBAIKAN`, `DITERUSKAN`, `SELESAI`, `DITOLAK`)
  * `search` (string: filter nama atau NRP personel)
  * `satuan_kerja_id` (integer)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Daftar usulan kenaikan pangkat berhasil dimuat",
    "data": [
      {
        "id": 1,
        "personel_id": 1,
        "jadwal_id": 1,
        "status": "DIAJUKAN",
        "nomor_surat_usulan": null,
        "catatan_pemohon": "Mengajukan usulan kenaikan pangkat periode 2026-P1",
        "catatan_sdm": null,
        "personel": {
          "id": 1,
          "nrp": "95010234",
          "nama_lengkap": "Bripda Budi Prasetyo, S.H.",
          "satuan_kerja": { "id": 1, "nama": "Satuan Reserse Kriminal" }
        },
        "jadwal_kp": {
          "id": 1,
          "periode_jatuh_tempo": "2026-P1",
          "pangkat_tujuan": { "id": 2, "nama": "Brigadir Polisi Satu" }
        },
        "dokumen": [
          {
            "id": 1,
            "jenis_dokumen_kode": "doc-smk",
            "nama_dokumen": "Lembar Penilaian Kinerja (SMK)",
            "original_filename": "smk_penilaian.pdf",
            "is_verified": false
          }
        ],
        "created_at": "2026-10-19T03:00:00Z"
      }
    ],
    "meta": {
      "page": 1,
      "per_page": 15,
      "total": 1,
      "last_page": 1
    }
  }
  ```

#### 6.2 Detail Usulan Kenaikan Pangkat
* **Endpoint**: `GET /usulan-kp/{id}`
* **Akses**: Terautentikasi (Personel pemilik usulan atau Admin SDM/Pimpinan)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Detail usulan kenaikan pangkat berhasil dimuat",
    "data": {
      "id": 1,
      "personel_id": 1,
      "status": "DIAJUKAN",
      "nomor_surat_usulan": null,
      "catatan_pemohon": "Usulan reguler semester 1",
      "catatan_sdm": null,
      "personel": {
        "id": 1,
        "nrp": "95010234",
        "nama_lengkap": "Bripda Budi Prasetyo, S.H."
      },
      "dokumen": [
        {
          "id": 1,
          "jenis_dokumen_kode": "doc-smk",
          "nama_dokumen": "Lembar Penilaian Kinerja (SMK)",
          "file_path": "lampiran_usulan/smk.pdf",
          "is_verified": false
        }
      ],
      "status_logs": [
        {
          "id": 1,
          "status_sebelumnya": "DRAFT",
          "status_baru": "DIAJUKAN",
          "catatan": "Pengajuan berkas usulan oleh personel",
          "created_at": "2026-10-19T03:15:00Z"
        }
      ]
    }
  }
  ```

#### 6.3 Personel Membuat Usulan Kenaikan Pangkat
* **Endpoint**: `POST /usulan-kp`
* **Akses**: Personel yang memenuhi kualifikasi jendela waktu
* **Request Body**:
  ```json
  {
    "catatan_pemohon": "Mengusulkan kenaikan pangkat periode 1 Juli 2026"
  }
  ```
* **Respons Sukses (201 Created)**:
  ```json
  {
    "success": true,
    "message": "Draft usulan berhasil dibuat",
    "data": {
      "usulan_id": 1,
      "status": "DRAFT",
      "pangkat_tujuan": "Briptu",
      "daftar_dokumen_wajib": [
        { "kode": "doc-sk-terakhir", "nama": "Salinan SK Pangkat Terakhir", "terunggah": false },
        { "kode": "doc-smk", "nama": "Lembar Penilaian Kinerja (SMK) Periode Berjalan", "terunggah": false },
        { "kode": "doc-skhp", "nama": "Surat Keterangan Hasil Penelitian (SKHP) Propam", "terunggah": false }
      ]
    }
  }
  ```

#### 6.4 Unggah Dokumen Persyaratan Usulan
* **Endpoint**: `POST /usulan-kp/{id}/dokumen`
* **Akses**: Personel pemilik usulan atau Admin SDM
* **Format Body**: `multipart/form-data`
  * `jenis_dokumen_kode`: "doc-smk" (atau "doc-skhp", "doc-sk-terakhir")
  * `nama_dokumen`: "Lembar Penilaian Kinerja (SMK)" (opsional)
  * `file`: (binary, PDF/JPG/PNG, max 5MB)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "message": "Dokumen persyaratan berhasil diunggah",
    "data": {
      "dokumen_id": 1,
      "jenis_dokumen_kode": "doc-smk",
      "nama_dokumen": "Lembar Penilaian Kinerja (SMK)",
      "original_filename": "smk_penilaian.pdf",
      "file_path": "lampiran_usulan/hash_random.pdf"
    }
  }
  ```

#### 6.5 SDM Mengubah Status Usulan Kenaikan Pangkat
* **Endpoint**: `PATCH /usulan-kp/{id}/status`
* **Akses**: Admin SDM
* **Request Body**:
  ```json
  {
    "status": "DITERUSKAN",
    "nomor_surat_usulan": "B/142/VI/HUM.1.1/2026/Bag SDM",
    "catatan": "Berkas lengkap dan diteruskan ke Biro SDM Polda"
  }
  ```
* **Pilihan Status**:
  * `DIPERIKSA_SDM`
  * `PERLU_PERBAIKAN` (wajib isi catatan)
  * `DITERUSKAN` (wajib isi nomor surat usulan)
  * `SELESAI` (SK terbit, otomatis memicu One-Time Reduction & penambahan riwayat pangkat baru)
  * `DITOLAK` (wajib isi catatan)

#### 6.6 Cetak Surat Usulan Dinas PDF
* **Endpoint**: `GET /usulan-kp/{id}/pdf`
* **Akses**: Admin SDM & Personel pemilik usulan
* **Respons**: Stream file PDF (`application/pdf`, attachment: `Surat_Usulan_KP_95010234.pdf`)
* **Format**: Dokumen resmi dinas standar A4 ber-kop Kepolisian Resor Malang (Bagian SDM).

#### 6.7 Preview Berkas Fisik Persyaratan Usulan
* **Endpoint**: `GET /usulan-kp/dokumen/{dokumenId}/file`
* **Akses**: Pemilik Usulan ATAU Staf SDM / Superadmin / Pimpinan
* **Deskripsi**: Menyajikan berkas PDF atau gambar persyaratan usulan (SMK, SKHP, SK Pangkat Terakhir, dll) secara aman (*inline streaming*). Akses anggota lain otomatis ditolak dengan status **403 Forbidden (`FORBIDDEN_ACCESS`)**.
* **Respons Sukses (200 OK)**: File stream (MIME: `application/pdf`, `image/jpeg`, dsb) dengan header `Content-Disposition: inline`.

---

### MODUL 7: NOTIFIKASI & LOG DISPATCH (`/notifikasi`)

#### 7.1 Daftar Notifikasi Saya (In-App)
* **Endpoint**: `GET /notifikasi/saya`
* **Akses**: Terautentikasi
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": "notif-01",
        "pesan": "Jatuh tempo usulan kenaikan pangkat Anda tersisa 30 hari lagi (Batas: 01 April 2024). Segera lengkapi berkas Anda.",
        "is_read": false,
        "created_at": "2024-03-01T08:00:00Z"
      }
    ]
  }
  ```

#### 7.2 Log Notifikasi WhatsApp SDM
* **Endpoint**: `GET /notifikasi/logs`
* **Akses**: Admin SDM & Superadmin TIK
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": "log-77",
        "personel_nama": "Budi Prasetyo",
        "no_wa": "081234567890",
        "pesan_terkirim": "Halo Rekan Budi, ada pengingat administrasi kepangkatan di SIKP. Silakan login.",
        "status_kirim": "TERKIRIM",
        "sent_at": "2024-03-01T08:01:23Z",
        "error_reason": null
      }
    ]
  }
  ```

---

### MODUL 8: AUDIT TRAIL LOGS (`/audit-logs`)

#### 8.1 Rekam Jejak Forensik Mutasi Data
* **Endpoint**: `GET /audit-logs`
* **Akses**: Superadmin TIK & Admin SDM (Personel biasa ditolak `403 Forbidden`)
* **Query Parameters**:
  * `user_id` (string)
  * `table_name` (string)
  * `action` (`CREATE`, `UPDATE`, `DELETE`)
  * `tgl_mulai` & `tgl_selesai` (YYYY-MM-DD)
* **Respons Sukses (200 OK)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": 1052,
        "user_nrp": "sdm_operator1",
        "action": "UPDATE",
        "table_name": "pengajuan_data",
        "record_id": "req-99",
        "old_values": { "status": "DIAJUKAN" },
        "new_values": { "status": "DISETUJUI", "decided_by": "sdm_operator1" },
        "ip_address": "100.64.0.15",
        "created_at": "2026-10-13T10:15:32Z"
      }
    ],
    "meta": { "page": 1, "per_page": 20, "total": 1 }
  }
  ```

---

## 3. Perubahan Kontrak v1 (2026-12-02, aditif & kompatibel mundur)

| Endpoint | Perubahan |
|---|---|
| `POST /pengajuan-data/{id}/review` | Field opsional `jenis` (`KEJURUAN` / `PENDIDIKAN`) untuk membedakan ID dari dua tabel. `catatan` wajib bila `action=REJECT`. |
| `GET /pengajuan-data/{id}/file` | Query opsional `?jenis=KEJURUAN|PENDIDIKAN`. `lampiran_url` di daftar pengajuan sudah menyertakannya. |
| `POST /usulan-kp` | Field opsional `personel_id` (khusus Admin SDM/Superadmin, FR-75). Personel di pangkat maksimal jenjang ditolak `422 NOT_ELIGIBLE`. |
| `POST /usulan-kp/{id}/dokumen` | `422 DOCUMENT_LOCKED` bila personel mengubah dokumen di luar status `DRAFT`/`PERLU_PERBAIKAN`, atau siapa pun setelah `SELESAI`/`DITOLAK`. |
| `PATCH /usulan-kp/{id}/status` | Transisi wajib mengikuti state machine: DRAFT→DIAJUKAN; DIAJUKAN→DIPERIKSA_SDM/PERLU_PERBAIKAN/DITOLAK; DIPERIKSA_SDM→DITERUSKAN/PERLU_PERBAIKAN/DITOLAK; PERLU_PERBAIKAN→DIAJUKAN/DITOLAK; DITERUSKAN→SELESAI/DITOLAK. Pelanggaran: `422 INVALID_STATUS_TRANSITION`. Ke DIAJUKAN butuh 3 dokumen wajib (`422 DOCUMENTS_INCOMPLETE`). `DITOLAK` wajib catatan. Field opsional `no_sk` dan `tmt_pangkat` (YYYY-MM-DD) untuk status SELESAI. |
| `POST /personel/import-excel/preview` | Memindai berkas nyata (`.csv` / `.xlsx`). Kolom wajib: `nrp, nama_lengkap, kode_pangkat, tmt_pangkat`; opsional `tgl_lahir, jk, kode_satuan_kerja, jabatan, no_wa`. Berkas tidak terbaca/kolom kurang: `422 IMPORT_FILE_INVALID`. |
| `GET /audit-logs` | Filter `user_id`, `tgl_mulai`, `tgl_selesai` kini diterapkan. |
| `GET /notifikasi/logs` | Bentuk item sesuai 7.2; daftar kosong bila belum ada log (tidak ada data contoh). |

---

## 4. Perubahan Kontrak v1 (2026-12-23, revisi Polres, aditif & kompatibel mundur)

| Endpoint | Perubahan |
|---|---|
| `POST /personel` | **Baru.** Menambah satu personel. Butuh hak `create_personel` (Admin SDM & Superadmin), selain itu `403 FORBIDDEN_ACCESS`. Wajib: `nrp` (6-20 digit, unik), `nama_lengkap`, `tgl_lahir`, `jk` (`L`/`P`), `satuan_kerja_id`, `jabatan`, `pangkat_id`, `tmt_pangkat`, `no_sk`, `tgl_sk`. Opsional: `nama_panggilan`, `status_dinas` (bawaan `AKTIF`), `no_wa`, `email`, `alamat`. Respons `201` berisi `id`, `nrp`, `nama_lengkap`, `kata_sandi_awal`. Akun login (NRP) dibuat otomatis, kata sandi awal hanya dikirim sekali dan wajib diganti saat login pertama (FR-04). |
| `GET /personel/{id}` | Tambahan `pangkat_terkini.golongan`, `akun` (`aktif`, `terakhir_login`, atau `null`), dan `usulan_kp` (daftar usulan personel). |
| `GET /konfigurasi/unggahan` | **Baru.** Batas unggah yang berlaku: `lampiran` dan `impor`, masing-masing `maks_kb` dan `format`. Nilainya dari `.env`, dibatasi oleh `upload_max_filesize` PHP. |
| Semua endpoint unggah | Ukuran dan format mengikuti `.env` (`UPLOAD_MAX_KB`, `UPLOAD_ALLOWED_TYPES`, `UPLOAD_IMPORT_MAX_KB`), lokasi penyimpanan mengikuti `UPLOAD_ROOT`. Permintaan di atas `post_max_size`: `413 FILE_TOO_LARGE`. |
