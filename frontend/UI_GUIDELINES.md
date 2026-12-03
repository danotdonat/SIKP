# Panduan UI SIKP (UI_GUIDELINES.md)

Panduan ini membuat tampilan SIKP tetap formal, konsisten, dan tidak terlihat seperti template generik. Belum ada design system resmi pemerintah Indonesia yang memuat aturan UI dan tipografi, jadi aturan di bawah diadaptasi dari design system pemerintah yang terdokumentasi publik:

- U.S. Web Design System (USWDS): https://designsystem.digital.gov/components/typography/
- Singapore Government Design System: https://designsystem.tech.gov.sg/foundations/typography
- MYDS (Malaysia Government Design System): https://design.digital.gov.my/en/docs/design/typography
- B.C. Government Design System: https://www2.gov.bc.ca/gov/content/digital/design-system/foundations/typography
- Dokumentasi ikon Lucide: https://lucide.dev/guide/

## 1. Prinsip
1. **Konten dulu, dekorasi belakangan.** Setiap elemen harus membantu personel atau SDM menyelesaikan tugas. Tanpa ilustrasi hiasan, gradien, efek kaca, glow, atau animasi yang tidak perlu.
2. **Satu sistem, dipakai konsisten.** Satu keluarga font, satu set ikon, satu palet warna, dan satu skala jarak.
3. **Bahasa dinas yang jelas.** Gunakan istilah yang dipakai Bagian SDM (TMT, MDDP, Dikjur, usulan KP). Teks memakai huruf kapital di awal kalimat saja (sentence case), bukan Title Case di setiap kata.
4. **Warna punya makna.** Warna status (hijau, kuning, merah, biru) hanya untuk status. Jangan dipakai sebagai hiasan.

## 2. Tipografi
- **Font:** Plus Jakarta Sans (variable, self-hosted lewat `@fontsource-variable`, tanpa CDN, jadi tetap jalan di jaringan Tailscale tanpa internet). Font ini dirancang untuk identitas Kota Jakarta, punya angka yang jelas, dan mendukung bahasa Indonesia.
- **Fallback:** `'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`.
- **Skala ukuran** (rasio Minor Third 1.2, seperti Singapore GDS; dasar 16px):

| Token | Ukuran | Dipakai untuk |
|---|---|---|
| `--fs-xs` | 12px | Label tabel, keterangan kecil |
| `--fs-sm` | 14px | Teks sekunder, tombol kecil, badge |
| `--fs-md` | 16px | Teks isi (body), input |
| `--fs-lg` | 19px | Judul kartu (h2) |
| `--fs-xl` | 23px | Judul halaman (h1) |
| `--fs-2xl` | 28px | Angka KPI |
| `--fs-3xl` | 40px | Hitung mundur jatuh tempo |

- **Ketebalan:** 400 untuk isi, 500 untuk label, 600 untuk judul dan tombol, 700 hanya untuk angka KPI. Jangan pakai ketebalan tipis (300 ke bawah) untuk teks isi.
- **Tinggi baris:** 1.5 untuk isi, 1.25 untuk judul.
- **Angka:** pakai `font-variant-numeric: tabular-nums` di tabel dan KPI agar angka sejajar.
- **Hierarki:** judul tidak boleh melompat level (h1 lalu h2, bukan h1 lalu h3).

## 3. Warna
| Token | Nilai | Peran |
|---|---|---|
| `--navy` | #1e3a5f | Warna utama, tombol primer, tautan aktif |
| `--gold` | #c9a227 | Aksen tipis (garis menu aktif, garis atas login). Bukan untuk teks atau latar besar. |
| `--text` | #111827 | Teks utama |
| `--muted` | #4b5563 | Teks sekunder (kontras minimal 4.5:1 terhadap putih) |
| `--border` | #d9dee6 | Garis pemisah |
| `--bg` | #f3f4f6 | Latar halaman |
| ok/warn/bad/info | hijau/kuning/merah/biru | Hanya untuk status |

## 4. Ikon
- Hanya **Lucide** (`lucide-vue-next`). Emoji tidak dipakai sebagai ikon.
- Ukuran 16px di tombol dan teks, 18px di menu samping, 20px di bilah atas dan menu bawah HP. Stroke 1.75.
- Ikon selalu disertai teks label, kecuali tombol ikon yang punya `aria-label` (misalnya tutup modal, buka menu).

## 5. Komponen
- **Sudut:** 6px untuk kartu, tombol, input; 4px untuk badge.
- **Bayangan:** tidak ada. Pemisahan memakai garis 1px.
- **Tombol:** satu tombol primer per area. Aksi berbahaya (Tolak, Selesai) memakai warna merah/hijau dan konfirmasi.
- **Tabel:** di layar di bawah 720px, setiap baris menjadi kartu berlabel.
- **Jarak:** kelipatan 4px (4, 8, 12, 16, 24, 32).
- **Target sentuh:** minimal 42px tingginya di HP.

## 6. Logo
- Logo instansi diletakkan di `frontend/public/` dan hanya dipakai di sidebar, halaman login, dan kop surat PDF.
- Pakai file resmi dari instansi bila tersedia. Jangan ubah warna, rasio, atau menambah efek pada logo.

## 7. Yang dihindari (ciri tampilan "template AI")
- Gradien ungu/biru, latar mesh, efek glassmorphism, glow.
- Emoji sebagai ikon atau di judul.
- Kartu dengan bayangan tebal dan sudut sangat bulat (16px ke atas).
- Teks pemasaran ("Supercharge", "Seamless", "✨") dan kalimat sapaan berlebihan.
- Terlalu banyak warna aksen dalam satu layar.
