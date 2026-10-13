<?php

namespace Tests\Feature;

use App\Models\Pangkat;
use App\Models\Personel;
use App\Models\RiwayatPangkat;
use App\Services\PromotionCalculationService;
use Carbon\Carbon;
use Tests\TestCase;

class PromotionCalculationTest extends TestCase
{
    protected PromotionCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PromotionCalculationService::class);
    }

    public function test_konversi_tanggal_tmt_ke_indeks_semester(): void
    {
        // 1 Januari 2021 -> 2021-P1
        $p1 = $this->service->dateToPeriod('2021-01-01');
        $this->assertEquals('2021-P1', $p1['code']);
        $this->assertEquals(1, $p1['semester']);

        // 1 Juli 2021 -> 2021-P2
        $p2 = $this->service->dateToPeriod('2021-07-01');
        $this->assertEquals('2021-P2', $p2['code']);
        $this->assertEquals(2, $p2['semester']);
    }

    public function test_simulasi_bripda_ke_briptu_reguler_tanpa_insentif(): void
    {
        $pangkatBripda = Pangkat::where('kode', 'BRIPDA')->first();

        // Bripda TMT 2020-01-01 -> Normal 4 tahun (8 semester) -> Jatuh tempo 2024-01-01 (2024-P1)
        $simulasi = $this->service->simulate($pangkatBripda->id, '2020-01-01', 0, false);

        $this->assertTrue($simulasi['success']);
        $this->assertEquals('2024-P1', $simulasi['periode_jatuh_tempo']);
        $this->assertEquals('2024-01-01', $simulasi['tanggal_jatuh_tempo']);
        $this->assertEquals(0, $simulasi['total_pengurangan_periode']);
    }

    public function test_simulasi_bripda_ke_briptu_dengan_kejuruan_dan_s1(): void
    {
        $pangkatBripda = Pangkat::where('kode', 'BRIPDA')->first();

        // Bripda TMT 2020-01-01 dengan 1 Dikjur (-1) dan 1 S1 (-1) -> Total potong 2 semester (1 tahun)
        // Normal 2024-P1 -> Menjadi 2023-P1 (2023-01-01)
        $simulasi = $this->service->simulate($pangkatBripda->id, '2020-01-01', 1, true);

        $this->assertTrue($simulasi['success']);
        $this->assertEquals(2, $simulasi['total_pengurangan_periode']);
        $this->assertEquals('2023-P1', $simulasi['periode_jatuh_tempo']);
        $this->assertEquals('2023-01-01', $simulasi['tanggal_jatuh_tempo']);
    }

    public function test_pangkat_maksimal_aiptu_ditandai_mentok_jenjang(): void
    {
        $pangkatAiptu = Pangkat::where('kode', 'AIPTU')->first();
        $simulasi = $this->service->simulate($pangkatAiptu->id, '2016-01-01', 0, false);

        $this->assertEquals('MENTOK_JENJANG', $simulasi['status']);
    }
}
