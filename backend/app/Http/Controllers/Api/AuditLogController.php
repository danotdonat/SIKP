<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Otorisasi: Hanya staf Administrator dan SDM yang berhak mengakses jejak audit sistem
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
            return $this->errorResponse('Hanya staf Bagian SDM dan Superadmin yang berwenang mengakses jejak audit.', 403, 'FORBIDDEN_ACCESS');
        }

        $query = AuditLog::orderBy('created_at', 'desc');

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($tableName = $request->input('table_name')) {
            $query->where('table_name', $tableName);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', (int) $userId);
        }

        // Rentang tanggal untuk penelusuran forensik (FR-83)
        if ($mulai = $request->input('tgl_mulai')) {
            $query->whereDate('created_at', '>=', $mulai);
        }

        if ($selesai = $request->input('tgl_selesai')) {
            $query->whereDate('created_at', '<=', $selesai);
        }

        $perPage = min((int) $request->input('per_page', 20), 100);
        $paginated = $query->paginate($perPage);

        return $this->successResponse($paginated->items(), 'Audit trail berhasil dimuat', 200, [
            'page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
            'total_pages' => $paginated->lastPage(),
        ]);
    }
}
