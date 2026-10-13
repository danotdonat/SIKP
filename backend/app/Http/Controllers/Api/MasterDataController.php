<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MddpRule;
use App\Models\Pangkat;
use App\Models\ReductionType;
use App\Models\SatuanKerja;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class MasterDataController extends Controller
{
    use ApiResponse;

    public function pangkat(): JsonResponse
    {
        $data = Pangkat::orderBy('urutan', 'asc')->get();
        return $this->successResponse($data, 'Master pangkat berhasil dimuat');
    }

    public function mddpRules(): JsonResponse
    {
        $data = MddpRule::with('pangkatAsal', 'pangkatTujuan')
            ->where('is_active', true)
            ->get();

        return $this->successResponse($data, 'Master aturan MDDP berhasil dimuat');
    }

    public function reductionTypes(): JsonResponse
    {
        $data = ReductionType::where('is_active', true)->get();
        return $this->successResponse($data, 'Master jenis pengurangan berhasil dimuat');
    }

    public function satuanKerja(): JsonResponse
    {
        $data = SatuanKerja::orderBy('nama', 'asc')->get();
        return $this->successResponse($data, 'Master satuan kerja berhasil dimuat');
    }
}
