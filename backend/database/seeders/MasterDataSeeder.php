<?php

namespace Database\Seeders;

use App\Models\MddpRule;
use App\Models\Pangkat;
use App\Models\ReductionType;
use App\Models\SatuanKerja;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Satuan Kerja Polres
        $satkers = [
            ['kode' => 'BAG_OPS', 'nama' => 'Bagian Operasi (Bag Ops)'],
            ['kode' => 'BAG_REN', 'nama' => 'Bagian Perencanaan (Bag Ren)'],
            ['kode' => 'BAG_SDM', 'nama' => 'Bagian Sumber Daya Manusia (Bag SDM)'],
            ['kode' => 'BAG_LOG', 'nama' => 'Bagian Logistik (Bag Log)'],
            ['kode' => 'SAT_RESKRIM', 'nama' => 'Satuan Reserse Kriminal (Sat Reskrim)'],
            ['kode' => 'SAT_LANTAS', 'nama' => 'Satuan Lalu Lintas (Sat Lantas)'],
            ['kode' => 'SAT_INTELKAM', 'nama' => 'Satuan Intelijen Keamanan (Sat Intelkam)'],
            ['kode' => 'SAT_SAMAPTA', 'nama' => 'Satuan Samapta (Sat Samapta)'],
            ['kode' => 'SAT_NARKOBA', 'nama' => 'Satuan Reserse Narkoba (Sat Resnarkoba)'],
            ['kode' => 'SI_PROPAM', 'nama' => 'Seksi Profesi dan Pengamanan (Si Propam)'],
            ['kode' => 'SI_TIK', 'nama' => 'Seksi Teknologi Informasi & Komunikasi (Si TIK)'],
            ['kode' => 'SI_HUMAS', 'nama' => 'Seksi Hubungan Masyarakat (Si Humas)'],
            ['kode' => 'POLSEK_KOTA', 'nama' => 'Kepolisian Sektor (Polsek) Kota'],
        ];

        foreach ($satkers as $satker) {
            SatuanKerja::updateOrCreate(['kode' => $satker['kode']], $satker);
        }

        // 2. Hierarki Pangkat Polri
        $pangkats = [
            // Tamtama
            ['kode' => 'BHARADA', 'nama' => 'Bhayangkara Dua', 'golongan' => 'Tamtama', 'urutan' => 1, 'is_maks_jenjang' => false],
            ['kode' => 'BHARATU', 'nama' => 'Bhayangkara Satu', 'golongan' => 'Tamtama', 'urutan' => 2, 'is_maks_jenjang' => false],
            ['kode' => 'BHARAKA', 'nama' => 'Bhayangkara Kepala', 'golongan' => 'Tamtama', 'urutan' => 3, 'is_maks_jenjang' => false],
            ['kode' => 'ABRIPDA', 'nama' => 'Ajun Brigadir Polisi Dua', 'golongan' => 'Tamtama', 'urutan' => 4, 'is_maks_jenjang' => false],
            ['kode' => 'ABRIPTU', 'nama' => 'Ajun Brigadir Polisi Satu', 'golongan' => 'Tamtama', 'urutan' => 5, 'is_maks_jenjang' => false],
            ['kode' => 'ABRIP', 'nama' => 'Ajun Brigadir Polisi', 'golongan' => 'Tamtama', 'urutan' => 6, 'is_maks_jenjang' => true],
            // Bintara
            ['kode' => 'BRIPDA', 'nama' => 'Brigadir Polisi Dua', 'golongan' => 'Bintara', 'urutan' => 7, 'is_maks_jenjang' => false],
            ['kode' => 'BRIPTU', 'nama' => 'Brigadir Polisi Satu', 'golongan' => 'Bintara', 'urutan' => 8, 'is_maks_jenjang' => false],
            ['kode' => 'BRIGPOL', 'nama' => 'Brigadir Polisi', 'golongan' => 'Bintara', 'urutan' => 9, 'is_maks_jenjang' => false],
            ['kode' => 'BRIPKA', 'nama' => 'Brigadir Polisi Kepala', 'golongan' => 'Bintara', 'urutan' => 10, 'is_maks_jenjang' => false],
            ['kode' => 'AIPDA', 'nama' => 'Ajun Inspektur Polisi Dua', 'golongan' => 'Bintara', 'urutan' => 11, 'is_maks_jenjang' => false],
            ['kode' => 'AIPTU', 'nama' => 'Ajun Inspektur Polisi Satu', 'golongan' => 'Bintara', 'urutan' => 12, 'is_maks_jenjang' => true],
            // Perwira Pertama (Pama)
            ['kode' => 'IPDA', 'nama' => 'Inspektur Polisi Dua', 'golongan' => 'Perwira Pertama', 'urutan' => 13, 'is_maks_jenjang' => false],
            ['kode' => 'IPTU', 'nama' => 'Inspektur Polisi Satu', 'golongan' => 'Perwira Pertama', 'urutan' => 14, 'is_maks_jenjang' => false],
            ['kode' => 'AKP', 'nama' => 'Ajun Komisaris Polisi', 'golongan' => 'Perwira Pertama', 'urutan' => 15, 'is_maks_jenjang' => false],
            // Perwira Menengah (Pamen)
            ['kode' => 'KOMPOL', 'nama' => 'Komisaris Polisi', 'golongan' => 'Perwira Menengah', 'urutan' => 16, 'is_maks_jenjang' => false],
            ['kode' => 'AKBP', 'nama' => 'Ajun Komisaris Besar Polisi', 'golongan' => 'Perwira Menengah', 'urutan' => 17, 'is_maks_jenjang' => false],
        ];

        $pangkatMap = [];
        foreach ($pangkats as $p) {
            $created = Pangkat::updateOrCreate(['kode' => $p['kode']], $p);
            $pangkatMap[$p['kode']] = $created->id;
        }

        // 3. Aturan MDDP Standar (Peraturan Kapolri)
        $mddpList = [
            // Tamtama
            ['asal' => 'BHARADA', 'tujuan' => 'BHARATU', 'periode' => 8], // 4 thn
            ['asal' => 'BHARATU', 'tujuan' => 'BHARAKA', 'periode' => 8],
            ['asal' => 'BHARAKA', 'tujuan' => 'ABRIPDA', 'periode' => 8],
            ['asal' => 'ABRIPDA', 'tujuan' => 'ABRIPTU', 'periode' => 8],
            ['asal' => 'ABRIPTU', 'tujuan' => 'ABRIP', 'periode' => 8],
            // Bintara
            ['asal' => 'BRIPDA', 'tujuan' => 'BRIPTU', 'periode' => 8], // 4 thn
            ['asal' => 'BRIPTU', 'tujuan' => 'BRIGPOL', 'periode' => 8], // 4 thn
            ['asal' => 'BRIGPOL', 'tujuan' => 'BRIPKA', 'periode' => 8], // 4 thn
            ['asal' => 'BRIPKA', 'tujuan' => 'AIPDA', 'periode' => 8], // 4 thn
            ['asal' => 'AIPDA', 'tujuan' => 'AIPTU', 'periode' => 8], // 4 thn
            // Perwira Pertama
            ['asal' => 'IPDA', 'tujuan' => 'IPTU', 'periode' => 6], // 3 thn
            ['asal' => 'IPTU', 'tujuan' => 'AKP', 'periode' => 6], // 3 thn
            ['asal' => 'AKP', 'tujuan' => 'KOMPOL', 'periode' => 8], // 4 thn
        ];

        foreach ($mddpList as $m) {
            if (isset($pangkatMap[$m['asal']]) && isset($pangkatMap[$m['tujuan']])) {
                MddpRule::updateOrCreate(
                    [
                        'pangkat_asal_id' => $pangkatMap[$m['asal']],
                        'pangkat_tujuan_id' => $pangkatMap[$m['tujuan']],
                        'berlaku_mulai' => '2016-01-01',
                    ],
                    [
                        'periode_min' => $m['periode'],
                        'sumber_juklak' => 'Perkap No 3 Th 2016',
                        'is_active' => true,
                    ]
                );
            }
        }

        // 4. Jenis Pengurangan Masa Tunggu
        $reductions = [
            [
                'kode' => 'DIKJUR',
                'nama' => 'Pendidikan Kejuruan / Dikbangspes Polri',
                'periode_dikurangi' => 1, // 1 semester (6 bulan)
                'is_stackable' => true,
                'maks_per_pangkat' => 1,
                'berlaku_mulai' => '2016-01-01',
                'is_active' => true,
            ],
            [
                'kode' => 'S1',
                'nama' => 'Ijazah Sarjana (S1 / D-IV Terakreditasi)',
                'periode_dikurangi' => 1,
                'is_stackable' => true,
                'maks_per_pangkat' => 1,
                'berlaku_mulai' => '2016-01-01',
                'is_active' => true,
            ],
            [
                'kode' => 'S2',
                'nama' => 'Ijazah Magister (S2 Terakreditasi)',
                'periode_dikurangi' => 1,
                'is_stackable' => true,
                'maks_per_pangkat' => 1,
                'berlaku_mulai' => '2016-01-01',
                'is_active' => true,
            ],
        ];

        foreach ($reductions as $red) {
            ReductionType::updateOrCreate(['kode' => $red['kode']], $red);
        }
    }
}
