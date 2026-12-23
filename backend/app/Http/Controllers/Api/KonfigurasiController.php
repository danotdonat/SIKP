<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UploadRuleService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class KonfigurasiController extends Controller
{
    use ApiResponse;

    /**
     * Batas unggah yang berlaku, supaya formulir di frontend tidak menyimpan angka sendiri.
     * Lokasi penyimpanan di server sengaja tidak ikut dikirim.
     */
    public function unggahan(UploadRuleService $rules): JsonResponse
    {
        return $this->successResponse([
            'lampiran' => $rules->untuk('lampiran'),
            'impor' => $rules->untuk('impor'),
        ], 'Aturan unggah berhasil dimuat');
    }
}
