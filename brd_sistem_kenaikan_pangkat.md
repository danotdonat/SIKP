# BRD: Sistem Informasi Kenaikan Pangkat Personel (SIKP)

| Item | Isi |
|---|---|
| Versi dokumen | 0.2 (diselaraskan dengan tim & arsitektur teknis) |
| Tanggal | 13 Oktober 2026 |
| Penyusun | Tim Pengembang TIK Polres (Danot, Rezal, Zein) |
| Pemilik bisnis | Bagian SDM Polres |
| Pengembang | Bagian TIK Polres (Danot & Rezal: Backend, Zein: Frontend) |
| Status | Siap Implementasi (Spesifikasi Arsitektur Telah Diselaraskan) |

Keterangan tanda:
* `[ASUMSI]` = belum ada info valid, diisi dengan perkiraan yang masuk akal. Boleh dipakai kalau tidak ada koreksi.
* `[PERLU VALIDASI]` = harus dikonfirmasi ke atasan/SDM sebelum dijadikan dasar pengembangan.

---

## 1. Latar Belakang

Bagian SDM Polres saat ini mencatat data kepangkatan personel di file Excel dan menghitung waktu kenaikan pangkat secara manual dengan rumus di dalamnya. Cara ini punya beberapa kelemahan yang sudah terasa:

1. Tidak ada pengingat. Personel dan SDM sama sama tidak punya sinyal otomatis kapan seseorang sudah memenuhi syarat untuk diusulkan naik pangkat.
2. Data tidak terbarui otomatis. Kalau personel baru mendapat kejuruan atau gelar pendidikan, perubahan itu harus dicari dan diketik ulang ke Excel, dan perhitungannya harus dicek lagi manual.
3. Pernah terjadi kasus personel lupa mengajukan usulan kenaikan pangkat sehingga terlambat atau tertunda satu periode. Ini merugikan personel yang bersangkutan dan menjadi beban administrasi tambahan bagi SDM.
4. Data hanya bisa diakses oleh orang yang memegang file Excel, tidak ada pembagian hak akses, dan tidak ada jejak siapa mengubah apa.

Dari sisi alur, saat ini yang mengetahui jatuh tempo kenaikan pangkat hanya personel sendiri. Personel juga yang menyiapkan berkas (ijazah, sertifikat kejuruan, dan dokumen lain `[PERLU VALIDASI: daftar dokumen lengkap]`) lalu menyerahkannya ke SDM untuk ditindaklanjuti. Artinya risiko lupa ada di dua sisi: personel tidak sadar sudah waktunya, dan SDM tidak punya daftar siapa saja yang seharusnya mengajukan.

## 2. Tujuan Bisnis

| No | Tujuan | Ukuran keberhasilan |
|---|---|---|
| T1 | Tidak ada lagi personel yang terlewat mengajukan kenaikan pangkat karena lupa | Jumlah kasus terlewat per periode = 0 setelah sistem berjalan dua periode |
| T2 | SDM punya daftar personel jatuh tempo setiap periode tanpa menghitung manual | Daftar tersedia otomatis minimal H-90 sebelum periode `[ASUMSI: angka hari]` |
| T3 | Perubahan data pendidikan/kejuruan langsung memengaruhi perhitungan | Waktu dari data disetujui SDM sampai jadwal terhitung ulang: seketika |
| T4 | Data personel tersimpan terpusat, aman, dan bisa dilacak perubahannya | Semua perubahan data krusial tercatat di audit log dengan siapa dan kapan |
| T5 | Mengurangi beban administrasi SDM | Waktu penyiapan usulan per personel turun dibanding cara Excel `[ASUMSI: target 50%]` |

## 3. Ruang Lingkup

### 3.1 Masuk lingkup (fase 1)
* Pendataan biodata dan riwayat kepangkatan personel Polres.
* Master data aturan kenaikan pangkat (tabel MDDP per pangkat, jenis pengurangan periode).
* Mesin perhitungan jadwal kenaikan pangkat reguler.
* Pengajuan perubahan data pendidikan/kejuruan oleh personel dengan lampiran, diverifikasi SDM.
* Pengingat/alert ke personel (WhatsApp lewat n8n) dan dashboard jatuh tempo untuk SDM.
* Pengajuan usulan kenaikan pangkat oleh personel di dalam sistem, diterima dan diproses SDM.
* Pembuatan surat usulan dalam format PDF siap cetak `[PERLU VALIDASI: apakah masuk fase 1]`.
* RBAC, autentikasi, otorisasi, audit log.
* REST API berversi dengan dokumentasi (standar instansi).
* Backup otomatis di level aplikasi `[PERLU VALIDASI: sebagai fitur atau cukup diurus TIK]`.

### 3.2 Di luar lingkup (fase 1)
* Kenaikan jabatan struktural (Kanit, Kasat, dsb.). Sistem ini hanya kenaikan pangkat.
* Kenaikan pangkat luar biasa (KPLB), pengabdian/anumerta, dan jenis nonreguler lain `[PERLU VALIDASI]`.
* Penilaian kinerja (SMK), hukuman disiplin, dan syarat lain di luar MDDP. Sementara diasumsikan diverifikasi manual oleh SDM di luar sistem `[PERLU VALIDASI]`.
* Integrasi dengan SIPP (Sistem Informasi Personel Polri) atau sistem Polda/Mabes `[PERLU VALIDASI: apakah Polres wajib pakai SIPP]`.
* Tanda tangan elektronik. Surat tetap ditandatangani basah.
* Penggajian, cuti, absensi, dan urusan SDM lain.
* Akses multi Polres/Polda. Fase 1 hanya satu Polres.

## 4. Pemangku Kepentingan

| Peran | Siapa | Kepentingan |
|---|---|---|
| Sponsor | Kapolres/Wakapolres `[PERLU VALIDASI]` | Kepatuhan administrasi, tidak ada personel dirugikan |
| Pemilik bisnis | Kabag SDM / Kasubbag `[PERLU VALIDASI]` | Proses lebih rapi, beban kerja turun |
| Pengguna utama | Staf Bagian SDM (admin) | Input dan verifikasi data, memantau jatuh tempo, memproses usulan |
| Pengguna | Seluruh personel Polres | Tahu jadwal, dapat pengingat, mengajukan usulan |
| Pengembang & pemelihara | Bagian TIK Polres | Sistem stabil, aman, mudah dirawat |
| Pengelola infrastruktur | Bagian TIK Polres | Server, jaringan, backup |

Jumlah personel yang dikelola: `[PERLU VALIDASI: angka]`. Angka ini menentukan volume notifikasi dan ukuran data.

## 5. Proses Bisnis

### 5.1 Proses saat ini (as is)
1. SDM menyimpan data personel di Excel, termasuk pangkat dan TMT `[PERLU VALIDASI: kolom apa saja]`.
2. Personel menghitung/mengingat sendiri kapan jatuh tempo pangkatnya.
3. Personel menyiapkan berkas dan menyerahkan ke SDM.
4. SDM memeriksa dan meneruskan usulan ke tingkat berikutnya `[PERLU VALIDASI: ke mana dan lewat apa]`.
5. Kalau ada kejuruan/gelar baru, personel melapor, SDM mengetik ulang ke Excel.

### 5.2 Proses usulan (to be)
1. SDM mengelola data personel di sistem. Data awal dimigrasi dari Excel.
2. Sistem menghitung jadwal jatuh tempo setiap personel dari tabel MDDP dan riwayat pangkat.
3. Personel yang mendapat kejuruan/gelar baru mengajukan perubahan data lewat sistem dengan lampiran bukti. SDM memverifikasi dan menyetujui, jadwal terhitung ulang otomatis.
4. Sistem mengirim pengingat ke personel (WhatsApp) secara bertahap menjelang batas pengajuan, dan menampilkan daftar jatuh tempo di dashboard SDM.
5. Personel mengajukan usulan kenaikan pangkat lewat sistem. Sistem membuat surat usulan PDF `[PERLU VALIDASI]`.
6. SDM menerima usulan, memeriksa kelengkapan, mengubah status, dan melanjutkan ke proses di luar sistem (tanda tangan basah, pengiriman ke tingkat atas).
7. Setelah SK pangkat baru terbit, SDM mencatat pangkat baru dan TMT baru. Sistem menyimpan riwayat dan menghitung jatuh tempo berikutnya.

## 6. Kebutuhan Bisnis Tingkat Tinggi

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-01 | Sistem menyimpan biodata dan riwayat kepangkatan seluruh personel secara terpusat | Wajib |
| BR-02 | Sistem menghitung tanggal jatuh tempo kenaikan pangkat berdasar aturan MDDP yang bisa dikonfigurasi admin | Wajib |
| BR-03 | Kejuruan dan gelar baru yang disetujui SDM otomatis mengurangi masa tunggu sesuai aturan | Wajib |
| BR-04 | Sistem mengingatkan personel menjelang batas pengajuan lewat WhatsApp | Wajib |
| BR-05 | SDM melihat daftar personel jatuh tempo per periode | Wajib |
| BR-06 | Personel dapat mengajukan usulan kenaikan pangkat lewat sistem | Wajib |
| BR-07 | Sistem membuat surat usulan PDF siap cetak | Diinginkan `[PERLU VALIDASI]` |
| BR-08 | Hak akses dibedakan per peran (TIK, SDM, personel, pimpinan) | Wajib |
| BR-09 | Setiap perubahan data krusial tercatat siapa, kapan, dari apa ke apa | Wajib |
| BR-10 | Semua fungsi tersedia lewat REST API berversi dan terdokumentasi | Wajib (standar instansi) |
| BR-11 | Data dapat dibackup dan dipulihkan dengan mudah | Wajib |
| BR-12 | Sistem aman untuk diakses melalui VPN Mesh Privat (Tailscale) | Wajib (Validasi: akses dibatasi via Tailscale) |

## 7. Aturan Bisnis yang Diketahui Sejauh Ini

1. Kenaikan pangkat reguler dua periode per tahun: 1 Januari dan 1 Juli.
2. Masa dinas minimal per pangkat (MDDP) berbeda tiap pangkat `[PERLU VALIDASI: tabel lengkap sesuai Perkap/Perpol yang berlaku]`. Info awal "5 tahun" tidak dipakai sebagai aturan tunggal.
3. Kejuruan baru mengurangi masa tunggu 1 periode. Gelar sarjana baru mengurangi 1 periode. Keduanya bisa ditumpuk. `[PERLU VALIDASI: dasar aturan, kejuruan/gelar mana saja yang diakui, batas maksimal pengurangan]`
4. Pengurangan hanya berlaku untuk kejuruan/gelar yang belum pernah dihitung sebelumnya `[ASUMSI: dan diperoleh setelah TMT pangkat terakhir]`.
5. Usulan diajukan sebelum periode berjalan `[PERLU VALIDASI: berapa lama sebelumnya, misal berkas masuk 3 bulan sebelum 1 Januari]`.
6. Yang mengajukan adalah personel sendiri, SDM yang memproses.

## 8. Asumsi

* A1. Tabel MDDP dan aturan pengurangan akan tersedia paling lambat minggu ke-2 pengembangan. Kalau lebih lambat, timeline mundur.
* A2. Server, domain/host internal Tailscale, dan SSL disediakan TIK.
* A3. n8n dipasang di server sendiri milik TIK, bukan cloud.
* A4. Pengiriman WhatsApp memakai gateway pihak ketiga. Data yang dikirim dibatasi seminimal mungkin (lihat PRD).
* A5. Nomor WhatsApp diinput oleh personel sendiri dan dijaga akurasinya oleh personel.
* A6. Migrasi data awal dari Excel dilakukan SDM dengan bantuan TIK; fase pengujian memakai data dummy realistis.
* A7. Login memakai akun sendiri (bukan SSO Polri).
* A8. Surat usulan tetap ditandatangani basah.
* A9. Syarat kenaikan pangkat di luar MDDP diverifikasi SDM secara manual.

## 9. Batasan

* Waktu pengembangan 10 minggu, tim 3 orang dari TIK (Danot & Rezal: Backend, Zein: Frontend).
* Anggaran belum diketahui `[PERLU VALIDASI]`. Komponen yang berpotensi butuh dana: langganan gateway WhatsApp, penyimpanan backup offsite.
* Domain & Akses: Jaringan privat internal via Tailscale VPN.
* Server: di TIK Polres, dijalankan dengan Docker Compose, dikelola dan dibackup oleh TIK.
* Belum ada standar API tertulis di instansi. Standar dibuat sendiri dalam PRD & API Documentation.
* Sistem menyimpan data pribadi personel kepolisian, sehingga tunduk pada ketentuan pelindungan data pribadi dan kebijakan keamanan internal Polri.

## 10. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Aturan MDDP/pengurangan terlambat divalidasi | Rumus inti salah, timeline mundur | Aturan dibuat sebagai data master yang bisa diubah tanpa deploy; kejar validasi minggu 1 |
| Data Excel kotor/tidak lengkap (misal TMT kosong) | Perhitungan salah untuk sebagian personel | Validasi impor, laporan data bermasalah, gunakan dummy data terstruktur saat dev |
| Akses data personel polisi tanpa proteksi | Kebocoran data, reputasi instansi | Sistem diisolasi dalam VPN privat Tailscale (tidak terekspos langsung ke internet publik) |
| Gateway WhatsApp pihak ketiga | Data lewat server luar | Pesan hanya berisi info minimal, tanpa NRP/pangkat lengkap; konfirmasi kebijakan ke atasan |
| Koordinasi tim 3 orang (2 BE, 1 FE) | Tumpang tindih tugas atau saling tunggu | Buat AGENTS.md, ARCHITECTURE.md, TODO.md, dan API_DOCUMENTATION.md kontrak di awal |
| Nomor WA personel salah | Alert tidak sampai | Alert juga tampil di dashboard SDM dan di akun personel; SDM bisa tindak lanjut manual |
| Tidak ada template surat resmi | PDF tidak sesuai kebutuhan | Minta contoh surat usulan lama ke SDM sebelum modul PDF dikerjakan |

## 11. Garis Besar Jadwal (10 minggu)

| Minggu | Kegiatan |
|---|---|
| 1 | Validasi aturan ke atasan/SDM, finalisasi BRD/PRD, desain database, setup repo dan server dev |
| 2 | Autentikasi, RBAC, manajemen pengguna, master data (pangkat, MDDP, jenis pengurangan) |
| 3 | Modul biodata dan riwayat pangkat, impor Excel |
| 4 | Mesin perhitungan jadwal, pengujian rumus dengan data contoh |
| 5 | Pengajuan perubahan data (kejuruan/gelar) dengan lampiran dan verifikasi |
| 6 | Dashboard SDM, alert internal, integrasi n8n/WhatsApp |
| 7 | Pengajuan usulan kenaikan pangkat, alur status, PDF surat |
| 8 | Audit log, backup otomatis, dokumentasi API, pengerasan keamanan |
| 9 | Uji coba dengan SDM (UAT), perbaikan |
| 10 | Migrasi data sebenarnya, pelatihan SDM, go live |

## 12. Keputusan yang Masih Tertunda

Daftar lengkap ada di file `pertanyaan_validasi_atasan.md`. Yang paling menentukan:
1. Tabel MDDP resmi.
2. Aturan pengurangan periode (dasar, daftar kejuruan/gelar yang diakui, batas).
3. Batas waktu pengajuan sebelum periode.
4. Internet publik atau VPN.
5. Apakah PDF surat usulan masuk fase 1.
