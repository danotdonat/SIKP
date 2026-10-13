<?php

namespace App\Services;

use App\Models\MddpRule;
use App\Models\Pangkat;
use App\Models\Personel;
use App\Models\ReductionType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PromotionCalculationService
{
    /**
     * Konversi tanggal TMT menjadi indeks semester dan label periode (misal: 2021-P1).
     */
    public function dateToPeriod(Carbon|string $date): array
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $year = $carbon->year;
        $semester = $carbon->month <= 6 ? 1 : 2;
        $index = ($year * 2) + ($semester - 1);
        $code = "{$year}-P{$semester}";
        $startDate = $semester === 1 ? "{$year}-01-01" : "{$year}-07-01";

        return [
            'year' => $year,
            'semester' => $semester,
            'index' => $index,
            'code' => $code,
            'start_date' => $startDate,
        ];
    }

    /**
     * Konversi indeks semester kembali ke tanggal awal periode (1 Jan / 1 Jul).
     */
    public function periodIndexToDate(int $index): array
    {
        $year = intdiv($index, 2);
        $semester = ($index % 2) + 1;
        $code = "{$year}-P{$semester}";
        $startDate = $semester === 1 ? "{$year}-01-01" : "{$year}-07-01";
        $cutoffDate = Carbon::parse($startDate)->subDays(90)->toDateString();

        return [
            'year' => $year,
            'semester' => $semester,
            'code' => $code,
            'start_date' => $startDate,
            'cutoff_date' => $cutoffDate,
        ];
    }

    /**
     * Menjalankan kalkulasi jatuh tempo kenaikan pangkat untuk satu personel.
     */
    public function calculateForPersonel(Personel $personel, bool $saveToDatabase = true): array
    {
        // 1. Ambil data pangkat dan TMT paling mutakhir
        $pangkatTerakhir = $personel->pangkatTerakhir;
        if (!$pangkatTerakhir) {
            return [
                'success' => false,
                'message' => 'Personel belum memiliki riwayat kepangkatan.',
            ];
        }

        $pangkatSaatIni = $pangkatTerakhir->pangkat;
        $tmtPangkat = Carbon::parse($pangkatTerakhir->tmt_pangkat);

        // 2. Cek apakah personel berada di pangkat maksimal jenjang (misal: Aiptu)
        if ($pangkatSaatIni->is_maks_jenjang) {
            $result = [
                'success' => true,
                'pangkat_asal_id' => $pangkatSaatIni->id,
                'pangkat_tujuan_id' => null,
                'pangkat_tujuan_nama' => null,
                'periode_dasar' => $this->dateToPeriod($tmtPangkat)['code'],
                'periode_jatuh_tempo' => '-',
                'tgl_jatuh_tempo' => null,
                'batas_pengajuan' => null,
                'total_pengurangan_periode' => 0,
                'detail_pengurangan' => ['Pangkat saat ini merupakan batas jenjang (Memerlukan seleksi Dikbang/SIP untuk kenaikan ke Perwira).'],
                'status_kelayakan' => 'MENTOK_JENJANG',
                'rule_version' => 'PERKAP_STANDARD_V1',
            ];

            if ($saveToDatabase) {
                $this->saveJadwalRecord($personel->id, $result);
            }

            return $result;
        }

        // 3. Tarik aturan MDDP aktif dari database
        $mddpRule = MddpRule::where('pangkat_asal_id', $pangkatSaatIni->id)
            ->where('is_active', true)
            ->with('pangkatTujuan')
            ->first();

        if (!$mddpRule) {
            return [
                'success' => false,
                'message' => "Aturan MDDP untuk pangkat {$pangkatSaatIni->nama} belum dikonfigurasi.",
            ];
        }

        $pangkatTujuan = $mddpRule->pangkatTujuan;
        $mddpPeriode = $mddpRule->periode_min; // Contoh: 8 periode (4 tahun)
        $periodeDasarInfo = $this->dateToPeriod($tmtPangkat);
        $indeksDasar = $periodeDasarInfo['index'];

        // 4. Hitung insentif pengurangan yang sah (Dikjur & Gelar S1/S2 yang belum pernah digunakan)
        $penguranganDetail = [];
        $totalPengurangan = 0;

        // Ambil aturan batas pengurangan
        $ruleDikjur = ReductionType::where('kode', 'DIKJUR')->where('is_active', true)->first();
        $ruleGelar = ReductionType::where('kode', 'S1')->where('is_active', true)->first();

        $maksDikjur = $ruleDikjur ? $ruleDikjur->maks_per_pangkat : 1;
        $potonganDikjurPerItem = $ruleDikjur ? $ruleDikjur->periode_dikurangi : 1;

        $maksGelar = $ruleGelar ? $ruleGelar->maks_per_pangkat : 1;
        $potonganGelarPerItem = $ruleGelar ? $ruleGelar->periode_dikurangi : 1;

        // Cek Kejuruan yang disetujui & belum pernah dikonsumsi
        $kejuruanSah = $personel->kejuruan()
            ->where('status', 'DISETUJUI')
            ->whereNull('used_for_reduction_at')
            ->get();

        $countDikjur = 0;
        foreach ($kejuruanSah as $kj) {
            if ($countDikjur < $maksDikjur) {
                $totalPengurangan += $potonganDikjurPerItem;
                $penguranganDetail[] = "Sertifikat Kejuruan: {$kj->nama_kejuruan} (-{$potonganDikjurPerItem} Periode)";
                $countDikjur++;
            }
        }

        // Cek Ijazah yang disetujui & belum pernah dikonsumsi
        $pendidikanSah = $personel->pendidikan()
            ->where('status', 'DISETUJUI')
            ->whereNull('used_for_reduction_at')
            ->get();

        $countGelar = 0;
        foreach ($pendidikanSah as $pd) {
            if ($countGelar < $maksGelar) {
                $totalPengurangan += $potonganGelarPerItem;
                $penguranganDetail[] = "Gelar Akademik: {$pd->jenjang} {$pd->gelar} (-{$potonganGelarPerItem} Periode)";
                $countGelar++;
            }
        }

        // 5. Kalkulasi Indeks Jatuh Tempo Akhir
        $indeksTarget = $indeksDasar + $mddpPeriode - $totalPengurangan;
        $targetInfo = $this->periodIndexToDate($indeksTarget);

        // 6. Tentukan status kelayakan pengajuan saat ini
        $now = Carbon::today();
        $cutoffDate = Carbon::parse($targetInfo['cutoff_date']);
        $targetDate = Carbon::parse($targetInfo['start_date']);

        $statusKelayakan = 'BELUM_WAKTUNYA';
        if ($now->gte($cutoffDate) && $now->lte($targetDate->copy()->addMonths(6))) {
            $statusKelayakan = 'SIAP_DIUSULKAN';
        }

        $result = [
            'success' => true,
            'pangkat_asal_id' => $pangkatSaatIni->id,
            'pangkat_asal_nama' => $pangkatSaatIni->nama,
            'pangkat_tujuan_id' => $pangkatTujuan->id,
            'pangkat_tujuan_nama' => $pangkatTujuan->nama,
            'periode_dasar' => $periodeDasarInfo['code'],
            'periode_jatuh_tempo' => $targetInfo['code'],
            'tgl_jatuh_tempo' => $targetInfo['start_date'],
            'batas_pengajuan' => $targetInfo['cutoff_date'],
            'total_pengurangan_periode' => $totalPengurangan,
            'detail_pengurangan' => $penguranganDetail,
            'status_kelayakan' => $statusKelayakan,
            'rule_version' => $mddpRule->sumber_juklak ?? 'STANDAR_POLRI_2026',
        ];

        if ($saveToDatabase) {
            $this->saveJadwalRecord($personel->id, $result);
        }

        return $result;
    }

    /**
     * Simulasi kalkulasi tanpa menyentuh data personel di basis data.
     */
    public function simulate(int $pangkatAsalId, Carbon|string $tmtPangkat, int $jumlahDikjur = 0, bool $memilikiS1 = false): array
    {
        $pangkatAsal = Pangkat::find($pangkatAsalId);
        if (!$pangkatAsal) {
            return ['success' => false, 'message' => 'Pangkat asal tidak ditemukan.'];
        }

        if ($pangkatAsal->is_maks_jenjang) {
            return [
                'success' => true,
                'pangkat_asal' => $pangkatAsal->nama,
                'pangkat_tujuan' => '-',
                'status' => 'MENTOK_JENJANG',
                'keterangan' => 'Pangkat maksimal golongan.',
            ];
        }

        $rule = MddpRule::where('pangkat_asal_id', $pangkatAsalId)->where('is_active', true)->first();
        if (!$rule) {
            return ['success' => false, 'message' => 'Aturan MDDP tidak ditemukan untuk pangkat ini.'];
        }

        $tmtCarbon = $tmtPangkat instanceof Carbon ? $tmtPangkat : Carbon::parse($tmtPangkat);
        $periodeDasar = $this->dateToPeriod($tmtCarbon);

        $totalPengurangan = 0;
        if ($jumlahDikjur > 0) {
            $totalPengurangan += min($jumlahDikjur, 1);
        }
        if ($memilikiS1) {
            $totalPengurangan += 1;
        }

        $indeksTarget = $periodeDasar['index'] + $rule->periode_min - $totalPengurangan;
        $target = $this->periodIndexToDate($indeksTarget);

        return [
            'success' => true,
            'pangkat_asal' => $pangkatAsal->nama,
            'pangkat_tujuan' => $rule->pangkatTujuan->nama,
            'mddp_standar_periode' => $rule->periode_min,
            'mddp_standar_tahun' => $rule->periode_min / 2,
            'total_pengurangan_periode' => $totalPengurangan,
            'periode_dasar' => $periodeDasar['code'],
            'periode_jatuh_tempo' => $target['code'],
            'tanggal_jatuh_tempo' => $target['start_date'],
            'batas_pengajuan_berkas' => $target['cutoff_date'],
        ];
    }

    /**
     * Simpan hasil kalkulasi ke tabel snapshot jadwal_kp.
     */
    protected function saveJadwalRecord(int $personelId, array $data): void
    {
        DB::table('jadwal_kp')->updateOrInsert(
            ['personel_id' => $personelId],
            [
                'pangkat_asal_id' => $data['pangkat_asal_id'],
                'pangkat_tujuan_id' => $data['pangkat_tujuan_id'],
                'periode_dasar' => $data['periode_dasar'],
                'periode_jatuh_tempo' => $data['periode_jatuh_tempo'],
                'tgl_jatuh_tempo' => $data['tgl_jatuh_tempo'] ?? '1970-01-01',
                'batas_pengajuan' => $data['batas_pengajuan'] ?? '1970-01-01',
                'total_pengurangan_periode' => $data['total_pengurangan_periode'],
                'detail_pengurangan' => json_encode($data['detail_pengurangan']),
                'status_kelayakan' => $data['status_kelayakan'],
                'rule_version' => $data['rule_version'],
                'dihitung_pada' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
