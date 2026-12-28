# SIKP Backend (Laravel 13 REST API)

Layanan REST API v1 untuk Sistem Informasi Kenaikan Pangkat Personel (SIKP) menggunakan Laravel 13, PostgreSQL 16, Sanctum 4, Spatie Permission 8, dan DomPDF 3.

## Pengaturan Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Jalankan server pengembangan dengan konfigurasi batas unggah khusus (`php/uploads.ini`):

```bash
PHP_INI_SCAN_DIR=":$PWD/php" php artisan serve --no-reload --host 127.0.0.1 --port 8000
```

Untuk pemrosesan latar belakang (antrean WhatsApp dan penjadwal harian):

```bash
php artisan queue:work
php artisan schedule:work
```

## Pengujian Otomatis

```bash
php artisan test
```

## Perintah Artisan Khusus

| Perintah | Fungsi |
|---|---|
| `php artisan sikp:scan-reminders` | Memindai jadwal jatuh tempo H-90 sampai H-1 dan mengirim ke antrean pengingat |
| `php artisan sikp:test-wa <no_wa>` | Uji pengiriman pesan langsung melalui driver `WA_DRIVER` aktif (`fonnte` / `n8n`) |
| `php artisan sikp:backup` | Mencadangkan database PostgreSQL (`pg_dump`) dan lampiran privat (`UPLOAD_ROOT`) |

Spesifikasi lengkap 31 endpoint tersedia pada `../API_DOCUMENTATION.md` dan `../postman_collection.json`.
