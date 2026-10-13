# Daftar Pertanyaan Validasi ke Atasan / Bagian SDM

Proyek: Sistem Informasi Kenaikan Pangkat Personel (SIKP)
Tanggal: 12 September 2026
Cara pakai: isi kolom jawaban setelah konsultasi, lalu bawa kembali ke sesi penyusunan BRD/PRD. Prioritas A = menentukan rumus/arsitektur, harus dijawab minggu 1. B = penting tapi bisa menyusul. C = pelengkap.

## A. Aturan Kenaikan Pangkat (paling mendesak)

| No | Pertanyaan | Jawaban |
|---|---|---|
| A1 | Regulasi apa yang dipakai sebagai dasar (Perkap/Perpol nomor berapa, juklak SSDM mana)? Bisa minta salinannya? | |
| A2 | Tabel MDDP lengkap: dari pangkat apa ke pangkat apa, berapa tahun minimal. Untuk semua pangkat yang ada di Polres (Tamtama, Bintara, Perwira). | |
| A3 | Benar periode kenaikan pangkat hanya 1 Januari dan 1 Juli? | |
| A4 | Kalau TMT pangkat seseorang bukan tepat 1 Januari/1 Juli, dihitung masuk periode yang mana? | |
| A5 | Kejuruan baru mengurangi 1 periode: apa dasarnya (aturan pusat atau kebijakan satker)? Kejuruan mana saja yang diakui (semua Dikjur/Dikbangspes atau daftar tertentu)? | |
| A6 | Gelar sarjana mengurangi 1 periode: gelar apa saja yang diakui (S1 saja? D3? S2?), apakah harus sudah disetarakan/diakui Polri dulu? | |
| A7 | Pengurangan bisa ditumpuk? Ada batas maksimal (misal maksimal 2 periode per pangkat)? | |
| A8 | Kejuruan/gelar yang diperoleh sebelum TMT pangkat saat ini, apakah masih bisa dihitung untuk pangkat sekarang? | |
| A9 | Satu kejuruan/gelar hanya bisa dipakai sekali seumur karier, atau bisa dipakai lagi di pangkat berikutnya? | |
| A10 | Pangkat maksimal per jenjang (misal Bintara mentok di Aiptu tanpa SIP). Bagaimana sistem harus memperlakukan personel yang sudah di pangkat maksimal? | |
| A11 | Syarat lain selain MDDP (penilaian kinerja, tidak sedang hukuman disiplin, usia pensiun): apakah sistem perlu mencatat/mengecek, atau cukup SDM cek manual? | |
| A12 | Kenaikan pangkat nonreguler (KPLB, pengabdian) perlu ditangani sistem atau di luar? | |

## B. Alur dan Dokumen

| No | Pertanyaan | Jawaban |
|---|---|---|
| B1 | Berapa lama sebelum tanggal periode berkas usulan harus sudah masuk ke SDM? (misal 3 bulan sebelum 1 Januari) | |
| B2 | Dari SDM Polres, usulan diteruskan ke mana (Polda?) dan lewat apa (surat fisik, sistem lain)? | |
| B3 | Daftar dokumen yang wajib dilampirkan personel saat mengajukan usulan. | |
| B4 | Ada contoh surat usulan yang selama ini dipakai? Boleh minta salinannya (boleh disamarkan)? | |
| B5 | Apakah PDF surat usulan otomatis perlu ada di fase 1, atau cukup personel input data dan SDM yang membuat suratnya? | |
| B6 | Nomor surat diisi manual oleh SDM atau perlu penomoran otomatis? | |
| B7 | Setelah SK pangkat baru terbit, siapa yang menginput ke sistem dan dari dokumen apa? | |
| B8 | Berapa jumlah personel Polres saat ini? Berapa yang naik pangkat per periode kira kira? | |
| B9 | Kolom apa saja yang ada di Excel SDM sekarang? Apakah ada kolom TMT pangkat? Apakah riwayat pangkat lama juga tersimpan atau hanya pangkat saat ini? | |
| B10 | Siapa yang akan membersihkan dan mengimpor data Excel ke sistem: SDM sendiri atau dibantu TIK? | |

## C. Peran, Akses, dan Keamanan

| No | Pertanyaan | Jawaban |
|---|---|---|
| C1 | Apakah Kapolres/Wakapolres/Kabag SDM perlu akun di sistem? Kalau ya, hanya lihat atau juga menyetujui sesuatu? | |
| C2 | Sistem diakses dari internet publik atau hanya jaringan internal/VPN Polres? | |
| C3 | Apakah ada kewajiban audit/asesmen keamanan sebelum go live (Divtik Polri, BSSN, atau internal)? Apakah ada standar keamanan internal yang harus diikuti? | |
| C4 | Apakah Polres wajib atau sudah memakai SIPP (Sistem Informasi Personel Polri)? Kalau ya, sistem baru ini boleh berdiri sendiri atau harus terhubung? | |
| C5 | Login pakai akun sendiri sudah pasti, atau ada kemungkinan harus SSO dengan sistem Polri? | |
| C6 | Nama, tanggal lahir, dan data identitas resmi: boleh diubah personel sendiri atau hanya SDM? | |
| C7 | Apakah SDM boleh melihat audit log, atau hanya TIK? | |

## D. Notifikasi WhatsApp

| No | Pertanyaan | Jawaban |
|---|---|---|
| D1 | Boleh pakai gateway WhatsApp pihak ketiga (Fonnte/Wablas/sejenis) untuk data personel? Ada preferensi penyedia? | |
| D2 | Seberapa detail isi pesan WA boleh dibuat? Boleh menyebut nama dan "kenaikan pangkat", atau cukup "ada pengingat, cek aplikasi"? | |
| D3 | n8n benar akan dipasang di server sendiri milik TIK? | |
| D4 | Siapa yang menginput dan menjaga nomor WA personel? | |
| D5 | Jadwal pengingat yang diinginkan (usulan: H-90, H-60, H-30, H-14, H-7, H-1 sebelum batas pengajuan). | |
| D6 | Apakah admin SDM juga perlu pengingat lewat WA, atau cukup di dashboard? | |

## E. Infrastruktur, Tim, dan Anggaran

| No | Pertanyaan | Jawaban |
|---|---|---|
| E1 | Spesifikasi server yang disediakan (CPU, RAM, disk, OS)? Server dev/staging terpisah atau satu server? | |
| E2 | Subdomain apa yang akan dipakai dan siapa yang mengatur DNS/SSL? | |
| E3 | Apakah backup otomatis boleh dijadikan fitur di dalam aplikasi, atau cukup TIK yang mengurus di level server? Ada lokasi backup offsite? | |
| E4 | Ada anggaran untuk: langganan gateway WA, penyimpanan backup, audit keamanan? Atau anggaran nol? | |
| E5 | Siapa saja 4 orang di tim dan peran masing masing (backend, frontend, database, tester)? Pengalaman di Laravel/React? | |
| E6 | Deadline 10 minggu sudah disetujui atasan? Ada tanggal go live yang dikejar (misal sebelum periode Januari 2027)? | |
| E7 | Apakah ada standar API tertulis di instansi? Kalau tidak, apakah usulan standar di PRD bab 7 bisa diterima? | |
| E8 | Siapa yang menandatangani/mengesahkan BRD dan PRD ini sebagai pemilik proyek? | |

## Catatan setelah konsultasi

(tulis di sini info tambahan yang muncul di luar daftar pertanyaan)
