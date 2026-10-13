<?php

namespace Database\Seeders;

use App\Models\Kejuruan;
use App\Models\Pangkat;
use App\Models\Pendidikan;
use App\Models\Personel;
use App\Models\RiwayatPangkat;
use App\Models\SatuanKerja;
use App\Models\User;
use App\Services\PromotionCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyPersonelSeeder extends Seeder
{
    public function run(): void
    {
        $calcService = app(PromotionCalculationService::class);

        // Ambil ID Satker & Pangkat untuk referensi
        $satkerReskrim = SatuanKerja::where('kode', 'SAT_RESKRIM')->first()->id;
        $satkerLantas = SatuanKerja::where('kode', 'SAT_LANTAS')->first()->id;
        $satkerIntel = SatuanKerja::where('kode', 'SAT_INTELKAM')->first()->id;
        $satkerSamapta = SatuanKerja::where('kode', 'SAT_SAMAPTA')->first()->id;
        $satkerSdm = SatuanKerja::where('kode', 'BAG_SDM')->first()->id;
        $satkerTik = SatuanKerja::where('kode', 'SI_TIK')->first()->id;
        $satkerPropam = SatuanKerja::where('kode', 'SI_PROPAM')->first()->id;

        $pangkatBripda = Pangkat::where('kode', 'BRIPDA')->first();
        $pangkatBriptu = Pangkat::where('kode', 'BRIPTU')->first();
        $pangkatBrigpol = Pangkat::where('kode', 'BRIGPOL')->first();
        $pangkatBripka = Pangkat::where('kode', 'BRIPKA')->first();
        $pangkatAipda = Pangkat::where('kode', 'AIPDA')->first();
        $pangkatAiptu = Pangkat::where('kode', 'AIPTU')->first();
        $pangkatIpda = Pangkat::where('kode', 'IPDA')->first();
        $pangkatIptu = Pangkat::where('kode', 'IPTU')->first();
        $pangkatBharada = Pangkat::where('kode', 'BHARADA')->first();

        // 1. Akun Khusus (Superadmin TIK, Admin SDM, Pimpinan)
        $superadmin = User::updateOrCreate(
            ['nrp' => 'superadmin'],
            [
                'name' => 'Superadmin TIK Polres',
                'email' => 'tik@polres.internal',
                'password' => Hash::make('PasswordTIK123!'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $superadmin->assignRole('superadmin');

        $sdm1 = User::updateOrCreate(
            ['nrp' => 'sdm_operator1'],
            [
                'name' => 'Bripka Rina Melati',
                'email' => 'sdm1@polres.internal',
                'password' => Hash::make('PasswordSDM123!'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $sdm1->assignRole('admin_sdm');

        $sdm2 = User::updateOrCreate(
            ['nrp' => 'sdm_operator2'],
            [
                'name' => 'Aipda Hendra Saputra',
                'email' => 'sdm2@polres.internal',
                'password' => Hash::make('PasswordSDM123!'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $sdm2->assignRole('admin_sdm');

        $kapolres = User::updateOrCreate(
            ['nrp' => 'kapolres'],
            [
                'name' => 'AKBP Dr. Wahyu Prabowo, S.I.K., M.H.',
                'email' => 'kapolres@polres.internal',
                'password' => Hash::make('PasswordKomandan123!'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $kapolres->assignRole('pimpinan');

        // 2. Akun Personel Utama (Bripda Budi Prasetyo - Kasus Demo Postman)
        $userBudi = User::updateOrCreate(
            ['nrp' => '95010234'],
            [
                'name' => 'Budi Prasetyo',
                'email' => 'budi.prasetyo@polres.internal',
                'password' => Hash::make('PasswordAman123!'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $userBudi->assignRole('personel');

        $personelBudi = Personel::updateOrCreate(
            ['nrp' => '95010234'],
            [
                'user_id' => $userBudi->id,
                'nama_lengkap' => 'Budi Prasetyo, S.H.',
                'nama_panggilan' => 'Budi',
                'tgl_lahir' => '1995-01-15',
                'jk' => 'L',
                'satuan_kerja_id' => $satkerReskrim,
                'jabatan' => 'Banit Tipidter Sat Reskrim',
                'status_dinas' => 'AKTIF',
                'no_wa' => '081234567890',
                'email' => 'budi.prasetyo@polres.internal',
                'alamat' => 'Asrama Polisi Blok B No 12',
            ]
        );

        RiwayatPangkat::updateOrCreate(
            ['personel_id' => $personelBudi->id, 'pangkat_id' => $pangkatBripda->id],
            [
                'tmt_pangkat' => '2021-01-01',
                'no_sk' => 'KEP/12/I/2021',
                'tgl_sk' => '2021-01-02',
                'jenis_kenaikan' => 'REGULER',
            ]
        );

        Kejuruan::updateOrCreate(
            ['personel_id' => $personelBudi->id, 'nama_kejuruan' => 'Dikjur Reskrim Dasar'],
            [
                'penyelenggara' => 'Pusdik Reskrim Lemdiklat Polri',
                'tanggal_lulus' => '2022-06-15',
                'status' => 'DISETUJUI',
                'verified_by' => $sdm1->id,
                'verified_at' => now(),
            ]
        );

        Pendidikan::updateOrCreate(
            ['personel_id' => $personelBudi->id, 'gelar' => 'S.H.'],
            [
                'jenjang' => 'S1',
                'institusi' => 'Universitas Bhayangkara',
                'tahun_lulus' => 2020,
                'status' => 'DISETUJUI',
                'verified_by' => $sdm1->id,
                'verified_at' => now(),
            ]
        );

        $calcService->calculateForPersonel($personelBudi);

        // 3. Personel Tambahan (Representasi 30 Anggota Polres)
        $daftarAnggota = [
            // Bintara
            ['nrp' => '96020111', 'nama' => 'Agus Santoso', 'jk' => 'L', 'pangkat' => $pangkatBripda, 'tmt' => '2021-07-01', 'satker' => $satkerSamapta, 'jabatan' => 'Banit Patroli', 'dikjur' => true, 's1' => false],
            ['nrp' => '97030222', 'nama' => 'Dimas Pratama', 'jk' => 'L', 'pangkat' => $pangkatBripda, 'tmt' => '2022-01-01', 'satker' => $satkerLantas, 'jabatan' => 'Banit Turjawali', 'dikjur' => false, 's1' => false],
            ['nrp' => '98040333', 'nama' => 'Fajar Nugroho', 'jk' => 'L', 'pangkat' => $pangkatBripda, 'tmt' => '2022-07-01', 'satker' => $satkerIntel, 'jabatan' => 'Banit Intelkam', 'dikjur' => true, 's1' => true],
            ['nrp' => '94050444', 'nama' => 'Galih Firmansyah', 'jk' => 'L', 'pangkat' => $pangkatBriptu, 'tmt' => '2020-01-01', 'satker' => $satkerReskrim, 'jabatan' => 'Banit Resmob', 'dikjur' => true, 's1' => false],
            ['nrp' => '93060555', 'nama' => 'Hadi Sucipto', 'jk' => 'L', 'pangkat' => $pangkatBriptu, 'tmt' => '2020-07-01', 'satker' => $satkerLantas, 'jabatan' => 'Banit Regident', 'dikjur' => false, 's1' => true],
            ['nrp' => '95070666', 'nama' => 'Irfan Hakim', 'jk' => 'L', 'pangkat' => $pangkatBriptu, 'tmt' => '2021-01-01', 'satker' => $satkerPropam, 'jabatan' => 'Banit Paminal', 'dikjur' => false, 's1' => false],
            ['nrp' => '91080777', 'nama' => 'Joko Widodo', 'jk' => 'L', 'pangkat' => $pangkatBrigpol, 'tmt' => '2019-01-01', 'satker' => $satkerTik, 'jabatan' => 'Bamin Si TIK', 'dikjur' => true, 's1' => true],
            ['nrp' => '92090888', 'nama' => 'Kurniawan Dwi', 'jk' => 'L', 'pangkat' => $pangkatBrigpol, 'tmt' => '2019-07-01', 'satker' => $satkerSdm, 'jabatan' => 'Bamin Bag SDM', 'dikjur' => false, 's1' => false],
            ['nrp' => '90100999', 'nama' => 'Lukman Hakim', 'jk' => 'L', 'pangkat' => $pangkatBripka, 'tmt' => '2018-01-01', 'satker' => $satkerSamapta, 'jabatan' => 'Danru Samapta', 'dikjur' => true, 's1' => false],
            ['nrp' => '89111000', 'nama' => 'Miftahul Huda', 'jk' => 'L', 'pangkat' => $pangkatBripka, 'tmt' => '2018-07-01', 'satker' => $satkerReskrim, 'jabatan' => 'Penyidik Pembantu', 'dikjur' => false, 's1' => true],
            ['nrp' => '87121111', 'nama' => 'Nugroho Susanto', 'jk' => 'L', 'pangkat' => $pangkatAipda, 'tmt' => '2017-01-01', 'satker' => $satkerLantas, 'jabatan' => 'Kanit Lantas Polsek', 'dikjur' => true, 's1' => false],
            ['nrp' => '86131222', 'nama' => 'Oki Setiawan', 'jk' => 'L', 'pangkat' => $pangkatAipda, 'tmt' => '2017-07-01', 'satker' => $satkerPropam, 'jabatan' => 'Ps. Kanit Provos', 'dikjur' => false, 's1' => false],
            // Mentok Jenjang Bintara
            ['nrp' => '84141333', 'nama' => 'Purnomo Sejati', 'jk' => 'L', 'pangkat' => $pangkatAiptu, 'tmt' => '2016-01-01', 'satker' => $satkerSamapta, 'jabatan' => 'Ps. Kasium Polsek', 'dikjur' => false, 's1' => false],
            ['nrp' => '83151444', 'nama' => 'Qomarudin', 'jk' => 'L', 'pangkat' => $pangkatAiptu, 'tmt' => '2015-07-01', 'satker' => $satkerReskrim, 'jabatan' => 'Baur Identifikasi', 'dikjur' => true, 's1' => false],
            // Perwira Pertama
            ['nrp' => '90161555', 'nama' => 'Raden Mas Bagus, S.Tr.K.', 'jk' => 'L', 'pangkat' => $pangkatIpda, 'tmt' => '2022-07-01', 'satker' => $satkerReskrim, 'jabatan' => 'Kanit Pidum', 'dikjur' => true, 's1' => true],
            ['nrp' => '88171666', 'nama' => 'Siti Rohmah, S.H.', 'jk' => 'P', 'pangkat' => $pangkatIpda, 'tmt' => '2021-01-01', 'satker' => $satkerLantas, 'jabatan' => 'Kanit Kamsel', 'dikjur' => false, 's1' => true],
            ['nrp' => '86181777', 'nama' => 'Taufik Hidayat, S.I.K.', 'jk' => 'L', 'pangkat' => $pangkatIptu, 'tmt' => '2020-01-01', 'satker' => $satkerIntel, 'jabatan' => 'KBO Sat Intelkam', 'dikjur' => true, 's1' => true],
            // Tamtama
            ['nrp' => '00191888', 'nama' => 'Umar Said', 'jk' => 'L', 'pangkat' => $pangkatBharada, 'tmt' => '2022-01-01', 'satker' => $satkerSamapta, 'jabatan' => 'Anggota Dalmas', 'dikjur' => false, 's1' => false],
            ['nrp' => '01201999', 'nama' => 'Vicky Prasetya', 'jk' => 'L', 'pangkat' => $pangkatBharada, 'tmt' => '2022-07-01', 'satker' => $satkerSamapta, 'jabatan' => 'Anggota Dalmas', 'dikjur' => true, 's1' => false],
        ];

        foreach ($daftarAnggota as $idx => $item) {
            $user = User::updateOrCreate(
                ['nrp' => $item['nrp']],
                [
                    'name' => $item['nama'],
                    'email' => "user.{$item['nrp']}@polres.internal",
                    'password' => Hash::make('PasswordAman123!'),
                    'is_active' => true,
                    'must_change_password' => false,
                ]
            );
            $user->assignRole('personel');

            $personel = Personel::updateOrCreate(
                ['nrp' => $item['nrp']],
                [
                    'user_id' => $user->id,
                    'nama_lengkap' => $item['nama'],
                    'nama_panggilan' => explode(' ', $item['nama'])[0],
                    'tgl_lahir' => Carbon::now()->subYears(23 + $idx)->format('Y-m-d'),
                    'jk' => $item['jk'],
                    'satuan_kerja_id' => $item['satker'],
                    'jabatan' => $item['jabatan'],
                    'status_dinas' => 'AKTIF',
                    'no_wa' => '0812' . str_pad($idx + 1000, 8, '0', STR_PAD_LEFT),
                    'email' => "user.{$item['nrp']}@polres.internal",
                    'alamat' => "Kompleks Polri Blok " . chr(65 + ($idx % 5)) . " No. " . ($idx + 1),
                ]
            );

            RiwayatPangkat::updateOrCreate(
                ['personel_id' => $personel->id, 'pangkat_id' => $item['pangkat']->id],
                [
                    'tmt_pangkat' => $item['tmt'],
                    'no_sk' => "KEP/" . ($idx + 10) . "/POLRES/" . substr($item['tmt'], 0, 4),
                    'tgl_sk' => Carbon::parse($item['tmt'])->subDays(5)->format('Y-m-d'),
                    'jenis_kenaikan' => 'REGULER',
                ]
            );

            if ($item['dikjur']) {
                Kejuruan::updateOrCreate(
                    ['personel_id' => $personel->id, 'nama_kejuruan' => 'Dikjur Spesialisasi Fungsi'],
                    [
                        'penyelenggara' => 'Lemdiklat Polri',
                        'tanggal_lulus' => Carbon::parse($item['tmt'])->addYear()->format('Y-m-d'),
                        'status' => 'DISETUJUI',
                        'verified_by' => $sdm1->id,
                        'verified_at' => now(),
                    ]
                );
            }

            if ($item['s1']) {
                Pendidikan::updateOrCreate(
                    ['personel_id' => $personel->id, 'gelar' => 'S.H.'],
                    [
                        'jenjang' => 'S1',
                        'institusi' => 'Universitas Negeri',
                        'tahun_lulus' => (int) substr($item['tmt'], 0, 4) - 1,
                        'status' => 'DISETUJUI',
                        'verified_by' => $sdm1->id,
                        'verified_at' => now(),
                    ]
                );
            }

            // Hitung jadwal jatuh tempo otomatis
            $calcService->calculateForPersonel($personel);
        }
    }
}
