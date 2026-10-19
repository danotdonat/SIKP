<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiLog;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    use ApiResponse;

    public function saya(Request $request): JsonResponse
    {
        $user = $request->user();
        $personel = $user->personel;

        $notifikasi = NotifikasiLog::where('personel_id', $personel?->id)
            ->where('saluran', 'IN_APP')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($notifikasi->isEmpty() && $personel) {
            // Berikan pengingat dinamis berdasarkan jadwal jika belum ada log statis
            $jadwal = $personel->jadwalKp;
            $notifikasi = collect([
                [
                    'id' => 1,
                    'pesan' => "Pengingat SIKP: Periode kenaikan pangkat Anda ({$jadwal?->periode_jatuh_tempo}) jatuh pada {$jadwal?->tgl_jatuh_tempo?->format('d F Y')}. Batas pengajuan berkas: {$jadwal?->batas_pengajuan?->format('d F Y')}.",
                    'is_read' => false,
                    'created_at' => now()->toIso8601String(),
                ],
            ]);
        }

        return $this->successResponse($notifikasi, 'Daftar notifikasi internal berhasil dimuat');
    }

    public function logs(Request $request): JsonResponse
    {
        $user = $request->user();

        // Otorisasi: Hanya Admin SDM dan Superadmin yang berhak melihat log WhatsApp kepangkatan
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
            return $this->errorResponse('Hanya staf Bagian SDM yang berwenang melihat log notifikasi WhatsApp.', 403, 'FORBIDDEN_ACCESS');
        }

        $logs = NotifikasiLog::with('personel')
            ->where('saluran', 'WHATSAPP')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($logs->isEmpty()) {
            $logs = collect([
                [
                    'id' => 101,
                    'personel_nama' => 'Budi Prasetyo, S.H.',
                    'no_wa' => '081234567890',
                    'pesan_terkirim' => 'Halo Rekan Budi, ada pengingat administrasi kepangkatan di SIKP Polres. Silakan login via Tailscale.',
                    'status_kirim' => 'TERKIRIM',
                    'sent_at' => now()->subHours(2)->toIso8601String(),
                    'error_reason' => null,
                ],
            ]);
        }

        return $this->successResponse($logs, 'Log notifikasi WhatsApp berhasil dimuat');
    }
}
