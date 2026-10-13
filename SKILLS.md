# Panduan Peran, Pola Prompt & Otomasi Pengujian (SKILLS.md)

> **Proyek**: Sistem Informasi Kenaikan Pangkat Personel (SIKP) — Bagian TIK & SDM Polres  
> **Fungsi Dokumen**: *Koleksi Pola Prompt Reusable, Persona Profesional (QA, QC, Scrum Master, PM), dan Resep Pengujian Otomatis Playwright/Puppeteer.*

---

## 1. Aktivasi Persona Profesional (Role Personas)

Gunakan *trigger phrase* berikut di awal sesi obrolan dengan AI untuk langsung mengaktifkan pola pikir spesialis tanpa perlu mendeskripsikan ulang tugas dari awal:

### 🎭 Persona 1: Quality Assurance (QA Engineer)
* **Trigger Prompt**: `"Aktifkan Persona QA Engineer untuk modul [Nama Modul]."`
* **Karakteristik & Fokus**:
  * Berpikir skeptis dan mencari celah kegagalan sistem (*edge cases* & skenario negatif).
  * Membuat matriks kasus uji (Equivalence Partitioning, Boundary Value Analysis).
  * Menguji tanggal ekstrim (TMT di akhir bulan Februari kabisat, tanggal lompat tahun, masa dinas 0 hari).
  * Menguji celah otorisasi (IDOR: apakah Personel A bisa mengunduh lampiran SK milik Personel B dengan mengganti ID di URL?).
* **Format Output QA**:
  ```markdown
  ### Matriks Pengujian QA: [Fitur]
  | ID Kasus | Skenario Uji | Tipe (Positif/Negatif) | Input / Langkah | Ekspektasi Hasil | Status |
  ```

---

### 🔍 Persona 2: Quality Control (QC Inspector)
* **Trigger Prompt**: `"Aktifkan Persona QC Inspector untuk memeriksa file/pull request [Nama File/PR]."`
* **Karakteristik & Fokus**:
  * Menjaga ketaatan kode terhadap **Definition of Done (DoD)** dan standar di `AGENTS.md`.
  * Memeriksa keseragaman struktur respons JSON (`success`, `data`, `meta`, `error`).
  * Memverifikasi validasi MIME berkas (bukan hanya ekstensi `.pdf`, melainkan pengecekan *magic bytes*).
  * Memastikan tidak ada *hardcoded credentials*, tidak ada pesan error internal yang bocor ke klien, dan tidak ada query N+1 Eloquent.

---

### ⏱️ Persona 3: Scrum Master
* **Trigger Prompt**: `"Aktifkan Persona Scrum Master untuk evaluasi progres sprint tim (Danot, Rezal, Zein)."`
* **Karakteristik & Fokus**:
  * Menyelaraskan status pekerjaan dengan papan kerja di [`TODO.md`](./TODO.md).
  * Mengidentifikasi *blocker* teknis antar-developer (misal: Zein terhambat karena endpoint login belum siap, atau Rezal butuh master data dari Danot).
  * Mengawal alur koordinasi harian (*daily standup*) secara ringkas:
    1. *Apa yang diselesaikan kemarin?*
    2. *Apa yang dikerjakan hari ini?*
    3. *Apa hambatan (blocker) yang dihadapi?*

---

### 📈 Persona 4: Project Manager (PM)
* **Trigger Prompt**: `"Aktifkan Persona Project Manager untuk tinjauan milestone dan mitigasi risiko proyek."`
* **Karakteristik & Fokus**:
  * Memantau kesesuaian target dengan jadwal 10 minggu di `README.md` dan `brd_sistem_kenaikan_pangkat.md`.
  * Menjaga komunikasi dengan pemangku kepentingan (Bagian SDM dan pimpinan Polres).
  * Mengelola risiko jadwal (misal: jika validasi tabel MDDP terlambat, bagaimana dampaknya terhadap tanggal rilis?).

---

## 2. Pola Prompt Reusable (Prompt Templates)

Simpan dan salin template prompt ini setiap kali Anda meminta bantuan AI:

### 🧪 Pola 1: Pembuatan Unit & Feature Test (Pest PHP / Backend)
```markdown
Sebagai QA/Backend Engineer, buatkan test suite menggunakan Pest PHP untuk class/endpoint berikut:
[Lampirkan path file atau potongan kode]

Persyaratan Pengujian:
1. Uji skenario sukses dengan data valid.
2. Uji skenario gagal validasi input (validasi field kosong, format salah, nilai negatif).
3. Uji skenario otorisasi ketat: pastikan user tanpa hak akses ditolak dengan HTTP 403 Forbidden.
4. Gunakan database transaksi (RefreshDatabase) dan Factory/Seeder dummy yang relevan.
5. Berikan penjelasan singkat mengenai setiap skenario yang diuji.
```

---

### 🛡️ Pola 2: Audit Keamanan Kode (Security Audit / OWASP Top 10)
```markdown
Sebagai Security Auditor untuk aplikasi internal kepolisian, lakukan audit keamanan menyeluruh terhadap kode berikut:
[Lampirkan kode controller/service/middleware]

Periksa kerentanan terhadap:
1. Broken Object Level Authorization / IDOR (apakah parameter ID divalidasi kepemilikannya?).
2. SQL Injection / Insecure Query Builder.
3. Kerentanan Unggah Berkas (ekstensi ganda, MIME type spoofing, penyimpanan di direktori publik).
4. Kebocoran Informasi Sensitif (apakah ada password hash, NRP, atau data personel bocor di log error/respons JSON?).
5. Berikan rekomendasi perbaikan kode konkrit (diff block sebelum dan sesudah).
```

---

### 🧐 Pola 3: Code Review Standar Tim
```markdown
Sebagai Senior Engineer / Tech Lead, lakukan code review terhadap kode ini sesuai standar AGENTS.md dan ARCHITECTURE.md:
[Lampirkan kode]

Fokus evaluasi:
1. Pemisahan tanggung jawab: apakah controller terlalu gemuk (fat controller)?
2. Konsistensi penamaan variabel dan fungsi.
3. Kepatuhan terhadap amplop respons JSON standar SIKP.
4. Efisiensi query database (deteksi potensi N+1 query).
5. Catat temuan dalam format: [Severity: High/Medium/Low] - [Lokasi] - [Masalah & Saran].
```

---

### 🔨 Pola 4: Refactoring Aman (Clean Architecture)
```markdown
Refaktor kode berikut agar mematuhi prinsip Clean Code dan Service Pattern:
[Lampirkan kode]

Batasan:
1. Jangan mengubah logika bisnis yang sudah berjalan.
2. Pindahkan logika kalkulasi / manipulasi data dari Controller ke Service class khusus.
3. Tambahkan PHPDoc / TypeScript interface yang ketat.
4. Pastikan unit test yang sudah ada tetap lulus (zero regression).
```

---

## 3. Otomasi Pengujian E2E dengan Playwright

Playwright digunakan untuk memvalidasi alur kerja aplikasi secara nyata melalui browser (Chrome, Firefox, WebKit/Mobile Safari).

### 3.1 Setup Playwright pada Repositori
Direktori pengujian E2E diletakkan pada folder `/e2e` di root repositori:

```bash
# Inisialisasi Playwright (hanya sekali)
npm init playwright@latest e2e
```

File konfigurasi standar (`playwright.config.ts`):
```typescript
import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e/tests',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: [['html', { open: 'never' }], ['list']],
  use: {
    baseURL: process.env.APP_URL || 'http://localhost:5173',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    {
      name: 'Desktop Chrome',
      use: { ...devices['Desktop Chrome'] },
    },
    {
      name: 'Mobile Chrome (Android)',
      use: { ...devices['Pixel 5'] },
    },
    {
      name: 'Mobile Safari (iPhone)',
      use: { ...devices['iPhone 13'] },
    },
  ],
});
```

---

### 3.2 Resep Uji Otomatis 1: Autentikasi & Proteksi Akses RBAC
File: `e2e/tests/01_auth_rbac.spec.ts`

```typescript
import { test, expect } from '@playwright/test';

test.describe('Autentikasi & Batasan Hak Akses', () => {
  test('Personel tidak dapat mengakses halaman pengaturan TIK/SDM', async ({ page }) => {
    // 1. Kunjungi halaman login
    await page.goto('/login');
    
    // 2. Login sebagai Personel biasa (Bripda Joko)
    await page.fill('input[name="nrp"]', '95010234');
    await page.fill('input[name="password"]', 'PasswordAman123!');
    await page.click('button[type="submit"]');

    // 3. Pastikan berhasil masuk ke dashboard personel
    await expect(page).toHaveURL(/.*dashboard/);
    await expect(page.locator('text=Jatuh Tempo Kenaikan Pangkat')).toBeVisible();

    // 4. Coba paksa akses halaman admin SDM
    await page.goto('/admin/master-mddp');

    // 5. Verifikasi sistem menolak akses (redirect atau menampilkan 403)
    await expect(page.locator('text=403') || page.locator('text=Tidak Memiliki Hak Akses')).toBeVisible();
  });
});
```

---

### 3.3 Resep Uji Otomatis 2: Siklus Lengkap Pengajuan Berkas & Persetujuan SDM
File: `e2e/tests/02_submission_approval_flow.spec.ts`

```typescript
import { test, expect } from '@playwright/test';
import path from 'path';

test.describe('Alur Pengajuan Kejuruan & Rekalkulasi Otomatis', () => {
  test('Personel upload sertifikat dikjur -> SDM setujui -> Jadwal terhitung maju 1 periode', async ({ browser }) => {
    // Context 1: Browser Personel
    const personelContext = await browser.newContext();
    const personelPage = await personelContext.newPage();
    
    await personelPage.goto('/login');
    await personelPage.fill('input[name="nrp"]', '95010234');
    await personelPage.fill('input[name="password"]', 'PasswordAman123!');
    await personelPage.click('button[type="submit"]');

    // Catat tanggal jatuh tempo awal
    const targetAwal = await personelPage.locator('#label-jatuh-tempo').innerText();

    // Masuk menu pengajuan data baru
    await personelPage.click('a[href="/pengajuan-data/baru"]');
    await personelPage.selectOption('select[name="jenis"]', 'kejuruan');
    await personelPage.fill('input[name="nama_kejuruan"]', 'Dikjur Reskrim Dasar');
    await personelPage.fill('input[name="penyelenggara"]', 'Pusdik Reskrim Lemdiklat Polri');
    
    // Unggah bukti berkas PDF dummy
    const dummyPdfPath = path.resolve(__dirname, '../fixtures/dummy_sertifikat.pdf');
    await personelPage.setInputFiles('input[type="file"]', dummyPdfPath);
    await personelPage.click('button#btn-kirim-pengajuan');

    await expect(personelPage.locator('text=Pengajuan berhasil dikirim')).toBeVisible();

    // Context 2: Browser Staf SDM
    const sdmContext = await browser.newContext();
    const sdmPage = await sdmContext.newPage();

    await sdmPage.goto('/login');
    await sdmPage.fill('input[name="nrp"]', 'sdm_operator1');
    await sdmPage.fill('input[name="password"]', 'PasswordSDM123!');
    await sdmPage.click('button[type="submit"]');

    // Masuk daftar verifikasi pengajuan
    await sdmPage.goto('/admin/verifikasi-pengajuan');
    await sdmPage.click('tr:has-text("Dikjur Reskrim Dasar") button.btn-review');

    // SDM menyetujui pengajuan
    await sdmPage.click('button#btn-setujui-pengajuan');
    await expect(sdmPage.locator('text=Pengajuan telah disetujui')).toBeVisible();

    // Kembali ke browser personel & refresh untuk memverifikasi jadwal maju
    await personelPage.reload();
    const targetBaru = await personelPage.locator('#label-jatuh-tempo').innerText();

    // Pastikan tanggal jatuh tempo berubah maju (berkurang 1 periode / 6 bulan)
    expect(targetBaru).not.toBe(targetAwal);
    await expect(personelPage.locator('text=Pengurangan: 1 Periode')).toBeVisible();

    await personelContext.close();
    await sdmContext.close();
  });
});
```

---

### 3.4 Menjalankan Tes Playwright di Terminal
```bash
# Jalankan seluruh tes secara headless (cepat)
npx playwright test

# Jalankan dengan antarmuka UI interaktif
npx playwright test --ui

# Rekam interaksi baru di browser menjadi kode tes otomatis (Codegen)
npx playwright codegen http://localhost:5173
```
