<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengajuan\ReviewDataRequest;
use App\Http\Requests\Pengajuan\SubmitDataRequest;
use App\Models\AuditLog;
use App\Models\Kejuruan;
use App\Models\Pendidikan;
use App\Models\Personel;
use App\Services\PromotionCalculationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanDataController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PromotionCalculationService $calculationService
    ) {}

    public function store(SubmitDataRequest $request): JsonResponse
    {
        $user = $request->user();
        $personel = $user->personel;

        if (!$personel) {
            return $this->errorResponse('Akun Anda belum terhubung dengan data personel.', 404, 'PERSONEL_NOT_FOUND');
        }

        $filePath = null;
        if ($request->hasFile('lampiran_file')) {
            $filePath = $request->file('lampiran_file')->store('lampiran_pengajuan', 'local');
        }

        if ($request->jenis === 'KEJURUAN') {
            $record = Kejuruan::create([
                'personel_id' => $personel->id,
                'nama_kejuruan' => $request->nama,
                'penyelenggara' => $request->penyelenggara_institusi,
                'tanggal_lulus' => $request->tanggal_lulus,
                'file_sertifikat_path' => $filePath,
                'status' => 'DIAJUKAN',
            ]);
        } else {
            $record = Pendidikan::create([
                'personel_id' => $personel->id,
                'jenjang' => $request->jenjang ?? 'S1',
                'gelar' => $request->nama,
                'institusi' => $request->penyelenggara_institusi,
                'tahun_lulus' => (int) substr($request->tanggal_lulus, 0, 4),
                'file_ijazah_path' => $filePath,
                'status' => 'DIAJUKAN',
            ]);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'CREATE',
            'table_name' => $request->jenis === 'KEJURUAN' ? 'kejuruan' : 'pendidikan',
            'record_id' => (string) $record->id,
            'new_values' => $record->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'pengajuan_id' => $record->id,
            'jenis' => $request->jenis,
            'status' => 'DIAJUKAN',
            'created_at' => $record->created_at->toIso8601String(),
        ], 'Pengajuan data berhasil dikirim dan menunggu verifikasi SDM', 201);
    }

    public function review(ReviewDataRequest $request, $id): JsonResponse
    {
        $user = $request->user();

        // Kebijakan otorisasi: Hanya Admin SDM atau Superadmin yang berwenang meninjau pengajuan
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
            return $this->errorResponse('Hanya staf Bagian SDM yang berwenang meninjau pengajuan data.', 403, 'FORBIDDEN_ACTION');
        }

        // Cari di kejuruan atau pendidikan
        $kejuruan = Kejuruan::find($id);
        $record = $kejuruan;
        $type = 'kejuruan';

        if (!$record) {
            $pendidikan = Pendidikan::find($id);
            $record = $pendidikan;
            $type = 'pendidikan';
        }

        if (!$record) {
            return $this->errorResponse('Pengajuan tidak ditemukan.', 404, 'SUBMISSION_NOT_FOUND');
        }

        // Guard status: hanya pengajuan berstatus DIAJUKAN yang dapat ditinjau
        if ($record->status !== 'DIAJUKAN') {
            return $this->errorResponse(
                "Pengajuan ini tidak dapat ditinjau lagi karena sudah berstatus '{$record->status}'.",
                422,
                'INVALID_STATUS_TRANSITION'
            );
        }

        $newStatus = $request->action === 'APPROVE' ? 'DISETUJUI' : 'DITOLAK';
        $oldStatus = $record->status;

        $record->update([
            'status' => $newStatus,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $request->catatan,
        ]);

        // Rekalkulasi otomatis jadwal jika disetujui!
        $personel = Personel::find($record->personel_id);
        $jadwalBaru = null;
        if ($personel) {
            $hasilCalc = $this->calculationService->calculateForPersonel($personel, true);
            $jadwalBaru = [
                'periode_jatuh_tempo' => $hasilCalc['periode_jatuh_tempo'] ?? null,
                'tgl_jatuh_tempo' => $hasilCalc['tgl_jatuh_tempo'] ?? null,
                'total_pengurangan' => $hasilCalc['total_pengurangan_periode'] ?? 0,
            ];
        }

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'UPDATE',
            'table_name' => $type,
            'record_id' => (string) $record->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus, 'verified_by' => $user->id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'pengajuan_id' => $record->id,
            'status' => $newStatus,
            'catatan' => $request->catatan,
            'jadwal_baru' => $jadwalBaru,
        ], 'Pengajuan berhasil ditinjau. Jadwal personel telah disesuaikan otomatis.');
    }
}
