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

        $jadwal = $personel?->jadwalKp;
        if ($notifikasi->isEmpty() && $jadwal && $jadwal->status_kelayakan !== 'MENTOK_JENJANG') {
            // Berikan pengingat dinamis berdasarkan jadwal jika belum ada log statis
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

        // Bentuk respons mengikuti kontrak API_DOCUMENTATION (7.2). Tidak lagi mengembalikan
        // data contoh palsu bila kosong, agar SDM tidak salah membaca status pengiriman.
        $logs = NotifikasiLog::with('personel')
            ->where('saluran', 'WHATSAPP')
            ->orderBy('created_at', 'desc')
            ->limit(500)
            ->get()
            ->map(fn (NotifikasiLog $log) => [
                'id' => $log->id,
                'personel_nama' => $log->personel?->nama_lengkap,
                'no_wa' => $log->no_wa,
                'pesan_terkirim' => $log->pesan,
                'status_kirim' => $log->status,
                'sent_at' => ($log->sent_at ?? $log->created_at)?->toIso8601String(),
                'error_reason' => $log->error_reason,
            ]);

        return $this->successResponse($logs, 'Log notifikasi WhatsApp berhasil dimuat');
    }
}
