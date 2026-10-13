# Aturan Main, Batas Otonomi & SOP Pengembangan (WORKFLOW.md)

> **Proyek**: Sistem Informasi Kenaikan Pangkat Personel (SIKP) — Bagian TIK & SDM Polres  
> **Fungsi Dokumen**: *Standar Operasional Prosedur (SOP) Interaksi Tim & Agen AI: Batas Kewenangan Otonom, Kapan Wajib Minta Izin, Definition of Done, dan Alur Git.*

---

## 1. Prinsip Kolaborasi Developer & Agen AI

Pengembangan SIKP melibatkan 3 developer (Danot, Rezal, Zein) dan asisten AI. Untuk mencegah konflik kode, rusaknya integrasi, atau perubahan sepihak, seluruh kerja sama wajib mengikuti **Prinsip Tiga Zona Kewenangan**:

```mermaid
graph TD
    subgraph ZonaHijau["🟢 ZONA HIJAU (Otonomi Penuh)"]
        H1["Implementasi Fitur Sesuai ARCHITECTURE.md"]
        H2["Menulis Unit Test & Playwright Test"]
        H3["Memperbaiki Bug Sintaks & Linting"]
        H4["Membuat Mock / Database Seeder Dummy"]
        H5["Memperbarui Checklist di TODO.md"]
    end

    subgraph ZonaKuning["🟡 ZONA KUNING (Jalan & Laporkan)"]
        K1["Menambah Field Nullable di Migrasi"]
        K2["Refactoring Struktur Internal Service"]
        K3["Penyesuaian Minor Styling UI"]
    end

    subgraph ZonaMerah["🔴 ZONA MERAH (Hard Stop: Wajib Izin)"]
        M1["Mengubah/Menghapus Kolom Skema DB"]
        M2["Mengubah Kontrak JSON API_DOCUMENTATION.md"]
        M3["Mengubah Rumus Inti Kalkulasi MDDP"]
        M4["Menambah Package Composer/NPM Baru"]
        M5["Menghapus File Kode yang Sudah Ada"]
    end
```

---

## 2. Matriks Batas Kewenangan (Otonomi vs Izin)

| Kategori Aktivitas | Status Kewenangan | Tindakan AI / Developer |
|---|---|---|
| **Menulis Kode Fitur Baru** | 🟢 **Otonomi Penuh** | Langsung kerjakan jika cakupan sudah terdaftar di `ARCHITECTURE.md` dan mematuhi `API_DOCUMENTATION.md`. |
| **Menulis & Menjalankan Tes** | 🟢 **Otonomi Penuh** | Buat unit test (Pest) dan skrip E2E (Playwright) sebanyak mungkin untuk mengamankan fitur. |
| **Bug Fixing & Code Formatting** | 🟢 **Otonomi Penuh** | Langsung perbaiki error, perbaiki pengetikan, bersihkan variabel tidak terpakai, rapikan PSR-12. |
| **Update Dokumen Progres** | 🟢 **Otonomi Penuh** | Tandai task yang selesai di [`TODO.md`](./TODO.md) dan perbarui persentase progres. |
| **Menambah Migration Baru (Aman)** | 🟡 **Informasikan** | Jika butuh tabel pembantu atau indeks performa baru, buat migration baru tanpa mengubah migration lama. |
| **Mengubah Format JSON API** | 🔴 **WAJIB IZIN (STOP)** | **DILARANG KERAS** mengubah nama key, struktur envelope, atau tipe data JSON tanpa konfirmasi Danot & Zein. Ini memutus integrasi frontend! |
| **Menghapus Data / Rollback Migrasi** | 🔴 **WAJIB IZIN (STOP)** | Jangan jalankan `migrate:fresh` atau drop table tanpa konfirmasi pemilik project. |
| **Mengubah Logika Rumus MDDP** | 🔴 **WAJIB IZIN (STOP)** | Logika semesteran P1/P2 dan formula masa dinas adalah aturan mutlak institusi. Wajib konfirmasi jika ada modifikasi rumus. |
| **Install Dependensi Baru** | 🔴 **WAJIB IZIN (STOP)** | Tanyakan terlebih dahulu alasan teknisnya sebelum menjalankan `composer require` atau `npm install` package eksternal baru. |

---

## 3. Definition of Done (DoD) — Kapan Sebuah Fitur Dianggap Selesai?

Sebuah task/fitur **HANYA BOLEH** dipindahkan statusnya menjadi `[x] Done` di `TODO.md` jika memenuhi **7 Pintu Gerbang Kualitas (DoD)** berikut:

```
[ ] Pintu 1: Fungsional Sesuai Spesifikasi (Memenuhi skenario di PRD & ARCHITECTURE.md)
[ ] Pintu 2: Validasi Input Ketat (Menggunakan FormRequest / Zod Schema dengan pesan bahasa Indonesia)
[ ] Pintu 3: Lolos Uji Otorisasi (Policy diperiksa; user lain dilarang intip/edit -> return 403)
[ ] Pintu 4: Respons API Seragam (Format JSON envelope standar { success, data, meta } / { success, error })
[ ] Pintu 5: Test Suite Lulus Hijau (Unit test rumus atau E2E Playwright berjalan tanpa error)
[ ] Pintu 6: Kode Bersih (Tidak ada 'dd()', 'dump()', 'console.log' tertinggal, lolos linting)
[ ] Pintu 7: Pelacak Terbarui (Checkbox di TODO.md dicentang & catatan hasil kerja didokumentasikan)
```

---

## 4. Alur Kerja Git & Kolaborasi Tim (Git SOP)

### 4.1 Strategi Penamaan Branch
Model percabangan menggunakan variasi *Trunk-based with Feature Branches*:
* `main` : Kode produksi stabil (siap deploy di server TIK Polres).
* `develop` : Integrasi fitur harian tim.
* `feat/<nama-fitur>` : Fitur baru (misal: `feat/danot-calc-engine`, `feat/rezal-usulan-workflow`, `feat/zein-portal-ui`).
* `fix/<nama-bug>` : Perbaikan bug (misal: `fix/tmt-leap-year`, `fix/login-lockout`).

### 4.2 Standar Pesan Commit (Conventional Commits)
Setiap commit wajib mencerminkan aksi yang dilakukan dengan format terstruktur:
* `feat(calc): implementasi formula indeks semesteran P1 dan P2`
* `fix(auth): perbaiki durasi timeout session pada token sanctum`
* `docs(api): perbarui contoh payload response endpoint /personel`
* `test(e2e): tambahkan skenario playwright penolakan akses 403`
* `refactor(services): pisahkan kalkulasi insentif dikjur ke sub-service`

### 4.3 Alur Kerja Pembuatan Fitur (Step-by-Step Cycle)
1. **Pilih Task**: Ambil task dari [`TODO.md`](./TODO.md), ubah status menjadi `[/] In Progress`.
2. **Periksa Kontrak**: Buka [`API_DOCUMENTATION.md`](./API_DOCUMENTATION.md) untuk memastikan format input/output yang diharapkan.
3. **Koding & Buat Tes**: Tulis kode implementasi beserta unit test (Pest) atau Playwright test.
4. **Verifikasi Mandiri**: Pastikan seluruh tes lokal berjalan hijau (`php artisan test` atau `npx playwright test`).
5. **Verifikasi Postman**: Jalankan request di Postman Collection untuk memastikan endpoint mengembalikan HTTP status dan format JSON yang benar.
6. **Tandai Selesai**: Ubah status task di `TODO.md` menjadi `[x] Done`.
7. **Buat Pull Request / Merge ke Develop**: Lakukan review ringkas sebelum digabungkan.

---

## 5. Rencana Tanggap Darurat & Rollback (Incident Handling)

Jika terjadi kesalahan teknis kritis saat pengembangan:
1. **Migrasi Database Rusak**:
   * Jangan panik menjalankan perintah destruktif.
   * Buat migration koreksi baru (misal: `2026_10_13_fix_column_name_in_personel_table.php`).
2. **Integrasi Frontend Rusak (Breaking Change)**:
   * Zein segera laporkan endpoint mana yang tidak sesuai dengan `API_DOCUMENTATION.md`.
   * Danot / Rezal mengembalikan format JSON backend sesuai dengan kontrak dokumen.
3. **Kegagalan Background Queue (Antrean Macet)**:
   * Periksa tabel `failed_jobs` di PostgreSQL.
   * Jalankan `php artisan queue:retry all` setelah memperbaiki bug pada job handler.
