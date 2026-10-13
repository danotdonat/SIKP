# PRD: Sistem Informasi Kenaikan Pangkat Personel (SIKP)

| Item | Isi |
|---|---|
| Versi | 0.2 (diselaraskan dengan tim & arsitektur teknis) |
| Tanggal | 13 Oktober 2026 |
| Penyusun | Tim Pengembang TIK Polres (Danot & Rezal: Backend, Zein: Frontend) |
| Referensi | `brd_sistem_kenaikan_pangkat.md` v0.2 |

Tanda `[ASUMSI]` dan `[PERLU VALIDASI]` sama artinya dengan di BRD.

---

## 1. Ringkasan Produk

SIKP adalah aplikasi web internal Polres untuk mencatat data kepangkatan personel, menghitung jadwal kenaikan pangkat reguler, mengingatkan personel dan SDM menjelang batas pengajuan, dan memproses usulan kenaikan pangkat. Dibangun dengan pendekatan monorepo berbasis REST API (Laravel 12 + PostgreSQL 16) dengan frontend terpisah (Decoupled SPA, default: React + Vite + TypeScript), dibungkus dalam Docker Compose, dan diakses secara aman melalui VPN privat Tailscale di server TIK Polres.

## 2. Peran dan Hak Akses (RBAC)

| Peran | Siapa | Ringkasan hak |
|---|---|---|
| Superadmin | Bagian TIK | Semua hak, manajemen pengguna & peran, konfigurasi sistem, lihat log, backup. Tidak mengentri data personel sehari hari. |
| Admin SDM | Staf Bagian SDM | CRUD data personel, master data aturan, verifikasi pengajuan, proses usulan, dashboard, ekspor |
| Personel | Seluruh anggota | Lihat data sendiri, ubah biodata umum, ajukan perubahan data pendidikan/kejuruan, ajukan usulan, lihat jadwal & notifikasi |
| Pimpinan | Kapolres/Wakapolres/Kabag `[PERLU VALIDASI]` | Hanya lihat: dashboard ringkasan dan daftar usulan. Tidak ada aksi tulis di fase 1 |

### 2.1 Matriks hak akses

| Fungsi | Superadmin | Admin SDM | Personel | Pimpinan |
|---|---|---|---|---|
| Kelola pengguna & peran | Ya | Tidak | Tidak | Tidak |
| Kelola master pangkat & MDDP | Ya | Ya | Tidak | Tidak |
| Lihat semua data personel | Ya | Ya | Tidak | Ringkasan |
| Lihat data sendiri | Ya | Ya | Ya | Ya |
| Ubah biodata umum sendiri | Tidak perlu | Ya (semua) | Ya (sendiri) | Tidak |
| Ubah data krusial (pangkat, TMT, pendidikan) | Ya | Ya | Tidak, hanya lewat pengajuan | Tidak |
| Verifikasi pengajuan perubahan data | Tidak | Ya | Tidak | Tidak |
| Ajukan usulan kenaikan pangkat | Tidak | Atas nama personel `[ASUMSI]` | Ya (sendiri) | Tidak |
| Proses usulan (ubah status) | Tidak | Ya | Tidak | Tidak |
| Lihat audit log | Ya | Terbatas `[ASUMSI]` | Tidak | Tidak |
| Konfigurasi notifikasi & n8n | Ya | Tidak | Tidak | Tidak |
| Jalankan/lihat backup | Ya | Tidak | Tidak | Tidak |

### 2.2 Pembagian field data personel

| Kelompok | Contoh field | Siapa boleh ubah |
|---|---|---|
| Biodata umum | Nama panggilan, alamat, nomor WhatsApp, email, foto, kontak darurat | Personel sendiri, Admin SDM |
| Identitas resmi | Nama lengkap, NRP, tanggal lahir, jenis kelamin | Admin SDM saja `[ASUMSI: nama & tanggal lahir termasuk krusial karena ada di surat resmi]` |
| Kepangkatan | Pangkat saat ini, TMT pangkat, riwayat pangkat, satuan/jabatan | Admin SDM saja |
| Pendidikan & kejuruan | Pendidikan umum (gelar), Dikjur/Dikbangspes | Personel mengajukan dengan lampiran, Admin SDM menyetujui |

## 3. User Stories

**Personel**
* US-P1. Sebagai personel, saya ingin melihat kapan saya jatuh tempo naik pangkat dan berapa periode yang sudah dikurangi, supaya saya bisa menyiapkan berkas lebih awal.
* US-P2. Sebagai personel, saya ingin diingatkan lewat WhatsApp beberapa kali sebelum batas pengajuan, supaya tidak lupa.
* US-P3. Sebagai personel, saya ingin mengajukan kejuruan/gelar baru dengan mengunggah bukti, supaya masa tunggu saya dihitung ulang tanpa harus datang ke SDM.
* US-P4. Sebagai personel, saya ingin mengajukan usulan kenaikan pangkat lewat sistem dan melihat statusnya.
* US-P5. Sebagai personel, saya ingin memperbarui nomor WA dan alamat saya sendiri.

**Admin SDM**
* US-S1. Sebagai admin SDM, saya ingin melihat daftar personel yang jatuh tempo pada periode berikutnya, dipisah antara yang sudah dan belum mengajukan.
* US-S2. Sebagai admin SDM, saya ingin memverifikasi pengajuan kejuruan/gelar dengan melihat lampirannya, lalu menyetujui atau menolak dengan alasan.
* US-S3. Sebagai admin SDM, saya ingin mencatat pangkat baru dan TMT baru setelah SK terbit, dan sistem menyimpan riwayatnya.
* US-S4. Sebagai admin SDM, saya ingin mengubah tabel MDDP kalau aturan berubah tanpa minta TIK.
* US-S5. Sebagai admin SDM, saya ingin mengimpor data awal dari Excel dan tahu baris mana yang bermasalah.
* US-S6. Sebagai admin SDM, saya ingin mencetak surat usulan PDF dari data yang sudah ada `[PERLU VALIDASI]`.

**Superadmin TIK**
* US-T1. Sebagai TIK, saya ingin mengelola akun dan peran pengguna, termasuk menonaktifkan akun personel yang pindah/pensiun.
* US-T2. Sebagai TIK, saya ingin melihat log aktivitas dan log error untuk menelusuri masalah.
* US-T3. Sebagai TIK, saya ingin backup database dan lampiran berjalan otomatis dan diberi tahu kalau gagal.

**Pimpinan**
* US-L1. Sebagai pimpinan, saya ingin melihat ringkasan berapa personel akan naik pangkat periode depan dan status usulannya `[PERLU VALIDASI]`.

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi dan pengguna
* FR-01. Login dengan NRP (atau username) dan password. Password minimal 12 karakter `[ASUMSI]`, disimpan dengan Argon2id.
* FR-02. 2FA berbasis TOTP (aplikasi authenticator) wajib untuk Superadmin dan Admin SDM, opsional untuk personel `[ASUMSI, lihat 6.1 untuk skenario VPN]`.
* FR-03. Kunci akun sementara setelah 5 kali gagal login `[ASUMSI]`, buka otomatis setelah 15 menit atau oleh Superadmin.
* FR-04. Akun personel dibuat oleh Admin SDM/TIK (bukan daftar sendiri), aktivasi lewat tautan atau password awal yang wajib diganti saat login pertama.
* FR-05. Sesi/token kedaluwarsa setelah tidak aktif 30 menit `[ASUMSI]`, logout paksa dari semua perangkat oleh Superadmin.
* FR-06. Reset password lewat Admin SDM/TIK atau tautan ke email/WA terverifikasi `[ASUMSI]`.

### 4.2 Master data
* FR-10. Tabel pangkat: kode, nama, golongan (Tamtama/Bintara/Perwira), urutan, pangkat maksimal per jenjang `[PERLU VALIDASI: misal Bintara maksimal Aiptu]`.
* FR-11. Tabel MDDP: pangkat asal, pangkat tujuan, masa minimal dalam periode (bukan tahun, supaya fleksibel), tanggal mulai berlaku, sumber aturan. `[PERLU VALIDASI: isi tabel]`
* FR-12. Tabel jenis pengurangan periode: nama (kejuruan, gelar S1, dst.), jumlah periode dikurangi, apakah bisa ditumpuk, batas maksimal per pangkat `[PERLU VALIDASI]`.
* FR-13. Daftar kejuruan/Dikjur yang diakui dan daftar jenjang pendidikan yang diakui `[PERLU VALIDASI]`.
* FR-14. Master satuan/bagian di Polres.
* FR-15. Semua perubahan master data tercatat di audit log dan punya tanggal mulai berlaku, sehingga perhitungan lama tidak berubah retroaktif tanpa sengaja.

### 4.3 Data personel
* FR-20. Data pokok: NRP, nama lengkap, tanggal lahir, jenis kelamin, satuan, jabatan (teks), status aktif/pindah/pensiun, nomor WA, email, alamat, foto.
* FR-21. Riwayat pangkat: setiap baris punya pangkat, TMT, nomor dan tanggal SK, jenis kenaikan (reguler/lainnya), lampiran SK. Pangkat saat ini = baris terbaru.
* FR-22. Riwayat pendidikan umum: jenjang, gelar, institusi, tahun lulus, lampiran ijazah, status verifikasi, tanggal disetujui, apakah sudah dipakai untuk pengurangan periode.
* FR-23. Riwayat kejuruan: nama kejuruan, penyelenggara, tanggal, lampiran sertifikat, status verifikasi, apakah sudah dipakai untuk pengurangan.
* FR-24. Impor Excel: unggah file sesuai template yang disediakan sistem, validasi tiap baris, tampilkan baris gagal dan alasannya, hanya komit kalau pengguna setuju. Kolom template mengikuti Excel SDM sekarang `[PERLU VALIDASI: daftar kolom]`.
* FR-25. Ekspor daftar personel dan daftar jatuh tempo ke Excel/CSV.
* FR-26. Pencarian dan filter: nama, NRP, pangkat, satuan, status, periode jatuh tempo.

### 4.4 Pengajuan perubahan data (kejuruan/gelar)
* FR-30. Personel membuat pengajuan berisi jenis (kejuruan/gelar), detail, dan lampiran (PDF/JPG/PNG, maksimal 5 MB `[ASUMSI]`).
* FR-31. Status: Diajukan, Disetujui, Ditolak (dengan alasan). Personel dapat melihat status dan alasan.
* FR-32. Setelah disetujui, data masuk ke riwayat pendidikan/kejuruan dan sistem menghitung ulang jadwal jatuh tempo personel tersebut.
* FR-33. Admin SDM juga bisa menginput langsung tanpa pengajuan (misal saat migrasi), tetap tercatat di audit log.
* FR-34. Sistem menolak duplikat (kejuruan/gelar yang sama sudah tercatat).

### 4.5 Mesin perhitungan jadwal
* FR-40. Periode didefinisikan sebagai P1 (1 Januari) dan P2 (1 Juli) tiap tahun. Setiap tanggal dikonversi ke indeks periode.
* FR-41. Rumus dasar:
  ```
  periode_dasar     = periode dari TMT pangkat saat ini
  mddp              = MDDP(pangkat saat ini → pangkat berikutnya) dalam periode
  pengurangan       = jumlah periode dari kejuruan/gelar yang disetujui, belum pernah dipakai,
                      dan memenuhi syarat (lihat FR-43), dibatasi batas maksimal jika ada
  periode_jatuh_tempo = periode_dasar + mddp − pengurangan
  tanggal_jatuh_tempo = tanggal awal periode_jatuh_tempo (1 Jan atau 1 Jul)
  batas_pengajuan     = tanggal_jatuh_tempo − X hari   [PERLU VALIDASI: nilai X]
  ```
* FR-42. Konversi TMT ke periode: TMT 1 Januari = P1 tahun itu, TMT 1 Juli = P2 tahun itu. TMT di tanggal lain `[PERLU VALIDASI: dibulatkan ke periode sebelumnya atau sesudahnya]`.
* FR-43. Kejuruan/gelar hanya dihitung jika: statusnya disetujui, belum pernah dipakai untuk pengurangan di pangkat manapun, dan `[ASUMSI]` diperoleh setelah TMT pangkat saat ini. Setelah dipakai, ditandai supaya tidak dihitung dua kali.
* FR-44. Jika pangkat saat ini sudah pangkat maksimal jenjangnya, sistem tidak menghitung jatuh tempo dan tidak mengirim alert, tapi menandai personel sebagai "butuh Dikbang untuk lanjut" `[PERLU VALIDASI]`.
* FR-45. Perhitungan ulang dipicu otomatis saat: pangkat baru dicatat, pengajuan disetujui, master MDDP berubah. Hasil disimpan (bukan dihitung tiap kali dibuka) dengan cap waktu dan versi aturan yang dipakai.
* FR-46. Halaman "simulasi" untuk admin SDM: masukkan pangkat, TMT, dan pengurangan, lihat hasil. Berguna untuk mengecek rumus saat validasi dengan atasan.
* FR-47. Semua kasus di atas harus punya unit test dengan contoh data yang disetujui SDM.

### 4.6 Notifikasi dan pengingat
* FR-50. Jadwal pengingat ke personel relatif terhadap batas pengajuan: H-90, H-60, H-30, H-14, H-7, H-1 `[ASUMSI]`. Jadwal bisa diubah Superadmin.
* FR-51. Pengingat berhenti otomatis setelah personel mengajukan usulan.
* FR-52. Saluran: notifikasi di dalam aplikasi (wajib) dan WhatsApp lewat n8n (jika terkonfigurasi).
* FR-53. Integrasi n8n: sistem memanggil webhook n8n dengan payload minimal, n8n yang mengirim ke gateway WA. Payload hanya berisi: nomor tujuan, nama panggilan, teks pesan yang sudah jadi. Tidak mengirim NRP, pangkat, atau data lain ke n8n/gateway `[ASUMSI, demi membatasi data yang keluar]`.
* FR-54. Isi pesan tidak menyebut detail kepangkatan, cukup semacam: "Ada pengingat administrasi untuk Anda. Silakan cek akun SIKP." `[PERLU VALIDASI: seberapa detail boleh]`
* FR-55. Log pengiriman: status terkirim/gagal per pesan, bisa dikirim ulang manual oleh SDM.
* FR-56. Notifikasi ke Admin SDM: ada pengajuan baru masuk, ada personel H-7 belum mengajukan, ada pengiriman WA gagal.
* FR-57. Pengiriman dijalankan lewat scheduler harian dan antrian (queue), bukan langsung di request.

### 4.7 Dashboard SDM
* FR-60. Ringkasan: jumlah personel jatuh tempo periode depan, sudah mengajukan, belum mengajukan, pengajuan data menunggu verifikasi.
* FR-61. Daftar jatuh tempo per periode (pilih periode), bisa difilter satuan dan pangkat, bisa diekspor.
* FR-62. Daftar personel dengan data tidak lengkap (TMT kosong, nomor WA kosong, dsb.).

### 4.8 Usulan kenaikan pangkat
* FR-70. Personel yang statusnya "layak diusulkan" (sudah masuk jendela pengajuan) dapat membuat usulan. Sistem mengisi otomatis data dari profil.
* FR-71. Personel melampirkan dokumen yang dipersyaratkan `[PERLU VALIDASI: daftar dokumen]`. Daftar dokumen wajib dikelola sebagai master data.
* FR-72. Status usulan: Draft, Diajukan, Diperiksa SDM, Perlu Perbaikan, Diteruskan, Selesai (SK terbit), Ditolak. Setiap perubahan status tercatat siapa dan kapan, boleh ada catatan.
* FR-73. Sistem membuat surat usulan PDF dari template `[PERLU VALIDASI: contoh surat dan apakah masuk fase 1]`. Template disimpan di sistem dan bisa diganti Superadmin. Nomor surat diisi manual oleh SDM `[ASUMSI]`.
* FR-74. Setelah status Selesai, Admin SDM mencatat pangkat baru dan TMT baru (FR-21), sistem menghitung jadwal berikutnya.
* FR-75. Admin SDM dapat membuat usulan atas nama personel `[ASUMSI: untuk kasus personel tidak bisa akses]`.

### 4.9 Audit log
* FR-80. Setiap create/update/delete pada data personel, riwayat pangkat, pendidikan, kejuruan, master data, pengguna, dan status usulan dicatat: siapa, kapan, dari IP mana, tabel/record apa, nilai lama, nilai baru.
* FR-81. Log login berhasil/gagal, logout, perubahan password, aktivasi 2FA.
* FR-82. Audit log hanya bisa dibaca, tidak bisa diubah atau dihapus lewat aplikasi. Disimpan minimal 2 tahun `[ASUMSI]`.
* FR-83. Superadmin dapat mencari dan mengekspor log.

### 4.10 Backup (fitur opsional, `[PERLU VALIDASI]`)
* FR-90. Backup otomatis harian: dump database + folder lampiran, dikompres dan dienkripsi.
* FR-91. Disimpan ke lokasi yang dikonfigurasi (folder lokal terpisah dan/atau server lain lewat SFTP/S3 compatible).
* FR-92. Retensi: harian 14 hari, mingguan 8 minggu, bulanan 12 bulan `[ASUMSI]`.
* FR-93. Notifikasi ke Superadmin kalau backup gagal. Halaman daftar backup dengan tombol unduh (Superadmin saja).
* FR-94. Prosedur restore terdokumentasi dan diuji minimal sekali sebelum go live.

## 5. Model Data Awal (entitas utama)

```
users            (id, nrp/username, password_hash, role_id, personel_id?, is_active, 2fa_secret, last_login_at)
roles / permissions (RBAC)
personel         (id, nrp, nama, tgl_lahir, jk, satuan_id, jabatan, status, no_wa, email, alamat, foto)
pangkat          (id, kode, nama, golongan, urutan, is_maks_jenjang)
mddp_rules       (id, pangkat_asal_id, pangkat_tujuan_id, periode_min, berlaku_mulai, sumber, is_active)
reduction_types  (id, nama, periode_dikurangi, stackable, maks_per_pangkat, berlaku_mulai)
riwayat_pangkat  (id, personel_id, pangkat_id, tmt, no_sk, tgl_sk, jenis, lampiran)
pendidikan       (id, personel_id, jenjang, gelar, institusi, thn_lulus, lampiran, status, verified_by, verified_at, used_for_reduction_at)
kejuruan         (id, personel_id, nama, penyelenggara, tanggal, lampiran, status, verified_by, verified_at, used_for_reduction_at)
pengajuan_data   (id, personel_id, jenis, ref_id, status, alasan, created_at, decided_by, decided_at)
jadwal_kp        (id, personel_id, pangkat_tujuan_id, periode_jatuh_tempo, tgl_jatuh_tempo, batas_pengajuan, pengurangan, rule_version, dihitung_at)
usulan_kp        (id, personel_id, jadwal_id, status, nomor_surat, catatan, created_at)
usulan_status_log(id, usulan_id, status, oleh, at, catatan)
usulan_dokumen   (id, usulan_id, jenis_dokumen_id, file)
notifikasi       (id, personel_id, jenis, saluran, pesan, status, sent_at, error)
audit_logs       (id, user_id, action, table, record_id, old, new, ip, at)
backups          (id, file, size, status, created_at)
```

## 6. Kebutuhan Nonfungsional

### 6.1 Keamanan (skenario internet publik, baseline)
* NFR-01. HTTPS wajib, HSTS aktif, TLS 1.2 minimal. HTTP dialihkan.
* NFR-02. Aplikasi di belakang reverse proxy (Nginx) dengan rate limiting per IP dan per akun. Pertimbangkan WAF ringan (ModSecurity/CrowdSec) `[ASUMSI]`.
* NFR-03. Header keamanan: CSP, X-Frame-Options DENY, X-Content-Type-Options, Referrer-Policy.
* NFR-04. Otorisasi selalu dicek di server (policy per resource), tidak mengandalkan frontend. Setiap endpoint punya tes otorisasi (personel A tidak bisa melihat data personel B).
* NFR-05. Validasi semua input di server. Query lewat ORM/parameter binding, tanpa raw query dari input.
* NFR-06. Unggahan: cek tipe MIME sebenarnya (bukan ekstensi), batasi ukuran, ganti nama file, simpan di luar webroot, akses lewat endpoint terotorisasi, pindai antivirus jika tersedia `[ASUMSI]`.
* NFR-07. Rahasia (kunci DB, token n8n, kunci enkripsi) di environment file, tidak di repo. Rotasi kunci terdokumentasi.
* NFR-08. Kolom sensitif tertentu (nomor WA, alamat, 2FA secret) dienkripsi di database `[ASUMSI]`. Backup dienkripsi.
* NFR-09. Database hanya bisa diakses dari host aplikasi, akun DB aplikasi tanpa hak DROP/superuser.
* NFR-10. Server: SSH hanya dengan kunci, firewall hanya buka 80/443 (dan SSH dari IP TIK), update keamanan rutin, fail2ban.
* NFR-11. Dependensi dipantau (composer audit, npm audit) tiap sprint dan sebelum rilis.
* NFR-12. Webhook n8n diamankan dengan token rahasia dan hanya menerima dari IP server aplikasi.
* NFR-13. Uji keamanan minimal: pemindaian otomatis (OWASP ZAP) sebelum go live dan pengujian manual atas OWASP Top 10 oleh anggota tim yang tidak menulis kode fiturnya. `[PERLU VALIDASI: apakah perlu audit eksternal BSSN/Divtik]`
* NFR-14. Data personel yang keluar sistem (WA, ekspor) dibatasi seminimal mungkin. Ekspor tercatat di audit log.

**Penyesuaian kalau akses hanya lewat VPN/intranet** (kalau atasan memilih ini):
* 2FA untuk personel bisa dihilangkan, tetap wajib untuk Admin SDM dan Superadmin.
* WAF dan rate limit per IP boleh disederhanakan.
* Sisa NFR tetap berlaku, terutama otorisasi, audit log, enkripsi backup, dan pengamanan unggahan. Risiko dari orang dalam tidak hilang hanya karena pakai VPN.

### 6.2 Kinerja dan skala
* NFR-20. Skala target: sampai 2.000 personel dan 50 pengguna bersamaan `[ASUMSI, sesuaikan dengan jumlah personel Polres]`.
* NFR-21. Halaman utama dan API respons di bawah 1 detik untuk data normal.
* NFR-22. Perhitungan ulang massal (misal setelah ubah MDDP) untuk seluruh personel selesai di bawah 1 menit, dijalankan di background.

### 6.3 Ketersediaan dan pemulihan
* NFR-30. Target tersedia jam kerja; downtime terencana di luar jam kerja dengan pemberitahuan.
* NFR-31. RPO 24 jam (backup harian), RTO 4 jam `[ASUMSI]`. Restore diuji sebelum go live dan tiap 6 bulan.
* NFR-32. Log aplikasi dan log error terpusat, minimal disimpan 90 hari `[ASUMSI]`.

### 6.4 Kemudahan pemeliharaan
* NFR-40. Repo git dengan alur branch sederhana, CI menjalankan tes dan lint tiap push.
* NFR-41. Dokumentasi: README instalasi, cara deploy, cara restore, dokumentasi API (otomatis), panduan singkat pengguna SDM.
* NFR-42. Kode dan komentar berbahasa konsisten (disarankan Inggris untuk kode, Indonesia untuk dokumentasi pengguna).
* NFR-43. Pemisahan lingkungan: development, staging (untuk UAT), production.

### 6.5 Kegunaan
* NFR-50. Responsif di HP karena personel akan membuka lewat ponsel setelah dapat pesan WA.
* NFR-51. Bahasa antarmuka Indonesia. Istilah mengikuti istilah yang dipakai SDM.

## 7. Standar API (usulan, karena belum ada standar instansi)

* API-01. Basis URL: `https://<domain>/api/v1/`. Versi di path. Perubahan yang memutus kompatibilitas → `v2`, `v1` dipertahankan minimal 6 bulan `[ASUMSI]`.
* API-02. Format JSON, snake_case untuk field, plural untuk resource (`/personel`, `/usulan-kp`), kata kerja HTTP standar (GET, POST, PUT/PATCH, DELETE).
* API-03. Autentikasi: bearer token (Laravel Sanctum). Frontend React memakai token dengan masa berlaku singkat. Endpoint untuk sistem lain (jika nanti ada) memakai token per aplikasi dengan scope terbatas.
* API-04. Amplop respons seragam:
  ```json
  { "success": true, "data": {...}, "meta": { "page": 1, "per_page": 20, "total": 135 } }
  { "success": false, "error": { "code": "VALIDATION_ERROR", "message": "…", "details": { "tmt": ["wajib diisi"] } } }
  ```
* API-05. Kode HTTP: 200/201 sukses, 400 validasi, 401 belum login, 403 tidak berhak, 404 tidak ada, 409 konflik, 422 validasi field, 429 terlalu banyak permintaan, 500 kesalahan server (tanpa detail internal ke klien).
* API-06. Paginasi lewat `page` dan `per_page` (maksimal 100), filter lewat query string, sort lewat `sort=-created_at`.
* API-07. Setiap request punya `X-Request-Id` yang ikut ke log untuk penelusuran.
* API-08. Rate limit default 60 permintaan/menit per pengguna, lebih ketat untuk endpoint login `[ASUMSI]`.
* API-09. Dokumentasi otomatis format OpenAPI 3 (misal lewat paket Scribe atau L5 Swagger), tersedia di `/api/docs`, hanya untuk pengguna login `[ASUMSI]`.
* API-10. Changelog API dicatat per versi di repo.

## 8. Rekomendasi Tech Stack dan Alasannya

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Backend/API | Laravel 12 (PHP 8.3) | Standar backend tim, dilengkapi Laravel Sanctum (Token Auth), spatie/permission (RBAC), database queue/scheduler bawaan, generator PDF, dan pengujian Pest/PHPUnit. |
| Frontend | Decoupled SPA (Default: React + Vite, TypeScript) | Terpisah sepenuhnya dari API backend. Fleksibel bagi Zein untuk menentukan UI framework (Tailwind/Shadcn/dll.) selama mematuhi kontrak API JSON. |
| Database | PostgreSQL 16 | ACID compliant, sangat andal untuk audit log, riwayat mutasi pangkat, dan menangani queue & cache secara native tanpa service eksternal tambahan. |
| Antrian & Cache | Native PostgreSQL Database Driver | Menggunakan driver database bawaan Laravel 12 (`jobs`, `job_batches`, `cache`). Cepat, ringan, dan zero-operational headache untuk tim (menghilangkan dependensi Redis). |
| Web Server & Kontainerisasi | Docker Compose (Nginx + PHP-FPM + Postgres) | Membungkus seluruh aplikasi ke dalam kontainer seragam untuk development lokal dan server produksi TIK Polres. |
| Jaringan & Keamanan Akses | Tailscale Mesh VPN | Mengisolasi akses server aplikasi hanya untuk perangkat yang terotorisasi di jaringan Tailscale Polres; server tidak terekspos ke internet publik. |
| Otomasi Notifikasi | n8n (Self-hosted TIK) → Gateway WA | Menangani webhook notifikasi berkala; payload data dibatasi minimalis demi privasi. |
| Generator PDF | Barryvdh Laravel DomPDF | Pembuatan surat usulan PDF dinas siap cetak. |
| Dokumentasi API & Testing | OpenAPI Spec / Scribe & Postman Collection | Memungkinkan Zein koding paralel dan Danot/Rezal melakukan testing endpoint langsung di Postman. |

Catatan: Database diisi dengan data dummy realistis (representasi struktur kepangkatan Polres) pada fase pengujian dan pengembangan awal sebelum data Excel resmi dimigrasikan oleh SDM.

## 9. Kriteria Penerimaan (fase 1)

1. Semua contoh kasus perhitungan yang disetujui SDM lulus unit test.
2. Personel A tidak dapat mengakses data personel B lewat UI maupun API (tes otomatis).
3. Pengajuan kejuruan yang disetujui menggeser jatuh tempo sesuai aturan, terlihat di dashboard SDM.
4. Alert WA terkirim sesuai jadwal ke nomor uji dan tercatat di log.
5. Impor Excel contoh dari SDM berhasil dengan laporan baris bermasalah.
6. Backup dibuat dan berhasil direstore ke server staging.
7. Dokumentasi API dapat diakses dan sesuai dengan endpoint nyata.
8. Pemindaian OWASP ZAP tanpa temuan tingkat tinggi.

## 10. Fase Berikutnya (di luar fase 1)
* Integrasi SIPP atau sistem Polda.
* Tanda tangan elektronik.
* Kenaikan pangkat nonreguler.
* Multi Polres.
* Pengingat untuk administrasi lain (KGB, pensiun) memakai mesin yang sama.
