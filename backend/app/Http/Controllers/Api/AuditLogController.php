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
        $query = AuditLog::orderBy('created_at', 'desc');

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($tableName = $request->input('table_name')) {
            $query->where('table_name', $tableName);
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
