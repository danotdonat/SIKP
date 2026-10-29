<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kalkulasi\SimulasiRequest;
use App\Models\JadwalKp;
use App\Services\PromotionCalculationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KalkulasiController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PromotionCalculationService $calculationService
    ) {}

    public function simulasi(SimulasiRequest $request): JsonResponse
    {
        $hasil = $this->calculationService->simulate(
            $request->pangkat_asal_id,
            $request->tmt_pangkat,
            $request->jumlah_dikjur ?? 0,
            (bool) $request->memiliki_gelar_s1
        );

        if (!$hasil['success']) {
            return $this->errorResponse($hasil['message'], 400, 'SIMULATION_ERROR');
        }

        return $this->successResponse($hasil, 'Simulasi kalkulasi kenaikan pangkat berhasil');
    }

    public function jadwal(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = JadwalKp::with([
            'personel.satuanKerja',
            'pangkatAsal',
            'pangkatTujuan',
        ]);

        // Pembatasan RBAC: Personel biasa hanya boleh melihat jadwal miliknya sendiri
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            $query->whereHas('personel', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        if ($periode = $request->input('periode')) {
            $query->where('periode_jatuh_tempo', $periode);
        }

        if ($statusKelayakan = $request->input('status_kelayakan')) {
            $query->where('status_kelayakan', $statusKelayakan);
        }

        $list = $query->orderBy('tgl_jatuh_tempo', 'asc')->get();

        $transformed = $list->map(function (JadwalKp $j) {
            $sisaHari = now()->diffInDays($j->batas_pengajuan, false);
            return [
                'personel_id' => $j->personel_id,
                'nrp' => $j->personel?->nrp,
                'nama' => $j->personel?->nama_lengkap,
                'satuan_kerja' => $j->personel?->satuanKerja?->nama,
                'pangkat_saat_ini' => $j->pangkatAsal?->nama,
                'pangkat_tujuan' => $j->pangkatTujuan?->nama ?? '-',
                'tgl_jatuh_tempo' => $j->tgl_jatuh_tempo?->format('Y-m-d'),
                'batas_pengajuan' => $j->batas_pengajuan?->format('Y-m-d'),
                'sisa_hari_pengajuan' => (int) $sisaHari,
                'status_kelayakan' => $j->status_kelayakan,
            ];
        });

        return $this->successResponse($transformed, 'Daftar jadwal jatuh tempo berhasil dimuat');
    }
}
