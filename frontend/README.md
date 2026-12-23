# SIKP Frontend (Vue 3 + PWA)

SPA untuk Portal Personel, Dashboard SDM, dan Panel TIK. Memakai REST API v1 di `/backend`.

## Stack
- Vue 3 + TypeScript + Vite
- Vue Router (guard per peran), Pinia (sesi login)
- Zod (validasi form sebelum dikirim ke API)
- vite-plugin-pwa (installable, update prompt, offline shell)

## Menjalankan lokal
```bash
cp .env.example .env    # opsional
npm install
npm run dev             # http://localhost:5173
```
Backend harus berjalan di `http://127.0.0.1:8000` (di folder backend: `PHP_INI_SCAN_DIR=":$PWD/php" php artisan serve --no-reload`, agar lampiran di atas 2 MB tidak ditolak PHP). Dev server memproksikan `/api` ke backend, jadi tidak perlu konfigurasi CORS.

Build produksi: `npm run build` (hasil di `dist/`, sajikan lewat Nginx dengan fallback ke `index.html` dan proxy `/api` ke backend).

## Struktur
| Folder | Isi |
|---|---|
| `src/api/` | Klien HTTP terpusat (`http.ts`) dan service per resource. Komponen tidak boleh memanggil `fetch` langsung. |
| `src/stores/` | Sesi login (`auth.ts`) dan notifikasi toast. |
| `src/router/` | Rute + guard peran dan wajib ganti sandi. |
| `src/views/` | Halaman. |
| `src/components/` | Layout, badge status, modal, pelacak status usulan, prompt PWA. |
| `src/utils/` | Format tanggal/label, skema Zod, ekspor CSV, unduh berkas. |

## Peta halaman ke endpoint
| Halaman | Endpoint |
|---|---|
| Login / Ganti sandi / Akun | `POST /auth/login`, `POST /auth/change-password`, `GET /auth/me`, `POST /auth/logout` |
| Beranda | `GET /dashboard/summary` (staf dan personel) |
| Data Personel, Detail, Profil | `GET /personel`, `GET /personel/{id}`, `PUT /personel/{id}` |
| Impor Excel | `POST /personel/import-excel/preview` |
| Jatuh Tempo | `GET /kalkulasi/jadwal` |
| Simulasi MDDP | `POST /kalkulasi/simulasi` |
| Dikjur & Gelar | `GET/POST /pengajuan-data`, `POST /pengajuan-data/{id}/review`, `GET /pengajuan-data/{id}/file` |
| Usulan KP | `GET/POST /usulan-kp`, `GET /usulan-kp/{id}`, `POST /usulan-kp/{id}/dokumen`, `PATCH /usulan-kp/{id}/status`, `GET /usulan-kp/{id}/pdf`, `GET /usulan-kp/dokumen/{id}/file` |
| Notifikasi / Log WA | `GET /notifikasi/saya`, `GET /notifikasi/logs` |
| Jejak Audit | `GET /audit-logs` |
| Master Data | `GET /master/pangkat`, `/master/mddp-rules`, `/master/reduction-types`, `/master/satuan-kerja` |

## Catatan keamanan
- Token disimpan di `sessionStorage` (hilang saat tab ditutup), atau `localStorage` hanya bila "Ingat saya" dicentang.
- Service worker tidak meng-cache respons API, jadi data personel tidak tersimpan offline.
- Pembatasan menu per peran hanya untuk kenyamanan; otorisasi tetap ditegakkan backend.
