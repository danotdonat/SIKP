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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PengajuanDataController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PromotionCalculationService $calculationService
    ) {}

    /**
     * Menampilkan daftar pengajuan data mandiri (Kejuruan & Ijazah).
     * Personel hanya melihat miliknya; SDM/Pimpinan melihat seluruh antrean.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isStaff = $user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan']);
        $personelId = $user->personel?->id;

        if (!$isStaff && !$personelId) {
            return $this->errorResponse('Akun Anda belum terhubung dengan data personel.', 404, 'PERSONEL_NOT_FOUND');
        }

        $status = $request->input('status'); // DIAJUKAN, DISETUJUI, DITOLAK
        $jenis = $request->input('jenis');   // KEJURUAN, PENDIDIKAN
        $search = $request->input('search');

        $results = collect();

        // 1. Tarik Data Kejuruan jika jenis kosong atau jenis == KEJURUAN
        if (!$jenis || strtoupper($jenis) === 'KEJURUAN') {
            $kejuruanQuery = Kejuruan::with(['personel.satuanKerja', 'verifikator']);

            if (!$isStaff) {
                $kejuruanQuery->where('personel_id', $personelId);
            }

            if ($status) {
                $kejuruanQuery->where('status', strtoupper($status));
            }

            if ($search) {
                $kejuruanQuery->where(function ($q) use ($search) {
                    $q->where('nama_kejuruan', 'ilike', "%{$search}%")
                      ->orWhere('penyelenggara', 'ilike', "%{$search}%")
                      ->orWhereHas('personel', function ($pq) use ($search) {
                          $pq->where('nama_lengkap', 'ilike', "%{$search}%")
                             ->orWhere('nrp', 'ilike', "%{$search}%");
                      });
                });
            }

            $kejuruanItems = $kejuruanQuery->orderBy('created_at', 'desc')->get()->map(function ($k) {
                return [
                    'id' => $k->id,
                    'jenis' => 'KEJURUAN',
                    'personel' => [
                        'id' => $k->personel_id,
                        'nrp' => $k->personel?->nrp ?? '-',
                        'nama_lengkap' => $k->personel?->nama_lengkap ?? '-',
                        'satuan_kerja' => $k->personel?->satuanKerja?->nama ?? '-',
                    ],
                    'judul' => $k->nama_kejuruan,
                    'institusi_penyelenggara' => $k->penyelenggara,
                    'tanggal_kelulusan' => $k->tanggal_lulus?->format('Y-m-d'),
                    'has_lampiran' => !empty($k->file_sertifikat_path),
                    'lampiran_url' => !empty($k->file_sertifikat_path) ? url("/api/v1/pengajuan-data/{$k->id}/file?jenis=KEJURUAN") : null,
                    'status' => $k->status,
                    'catatan_verifikasi' => $k->catatan_verifikasi,
                    'verified_by' => $k->verifikator?->name,
                    'verified_at' => $k->verified_at?->toIso8601String(),
                    'created_at' => $k->created_at?->toIso8601String(),
                ];
            });

            $results = $results->concat($kejuruanItems);
        }

        // 2. Tarik Data Pendidikan jika jenis kosong atau jenis == PENDIDIKAN / GELAR
        if (!$jenis || in_array(strtoupper($jenis), ['PENDIDIKAN', 'GELAR_PENDIDIKAN', 'GELAR'])) {
            $pendidikanQuery = Pendidikan::with(['personel.satuanKerja', 'verifikator']);

            if (!$isStaff) {
                $pendidikanQuery->where('personel_id', $personelId);
            }

            if ($status) {
                $pendidikanQuery->where('status', strtoupper($status));
            }

            if ($search) {
                $pendidikanQuery->where(function ($q) use ($search) {
                    $q->where('gelar', 'ilike', "%{$search}%")
                      ->orWhere('institusi', 'ilike', "%{$search}%")
                      ->orWhereHas('personel', function ($pq) use ($search) {
                          $pq->where('nama_lengkap', 'ilike', "%{$search}%")
                             ->orWhere('nrp', 'ilike', "%{$search}%");
                      });
                });
            }

            $pendidikanItems = $pendidikanQuery->orderBy('created_at', 'desc')->get()->map(function ($p) {
                return [
                    'id' => $p->id,
                    'jenis' => 'PENDIDIKAN',
                    'personel' => [
                        'id' => $p->personel_id,
                        'nrp' => $p->personel?->nrp ?? '-',
                        'nama_lengkap' => $p->personel?->nama_lengkap ?? '-',
                        'satuan_kerja' => $p->personel?->satuanKerja?->nama ?? '-',
                    ],
                    'judul' => "{$p->jenjang} {$p->gelar}",
                    'institusi_penyelenggara' => $p->institusi,
                    'tanggal_kelulusan' => (string) $p->tahun_lulus,
                    'has_lampiran' => !empty($p->file_ijazah_path),
                    'lampiran_url' => !empty($p->file_ijazah_path) ? url("/api/v1/pengajuan-data/{$p->id}/file?jenis=PENDIDIKAN") : null,
                    'status' => $p->status,
                    'catatan_verifikasi' => $p->catatan_verifikasi,
                    'verified_by' => $p->verifikator?->name,
                    'verified_at' => $p->verified_at?->toIso8601String(),
                    'created_at' => $p->created_at?->toIso8601String(),
                ];
            });

            $results = $results->concat($pendidikanItems);
        }

        // Urutkan berdasarkan created_at desc
        $sorted = $results->sortByDesc('created_at')->values();

        $page = (int) $request->input('page', 1);
        $perPage = min((int) $request->input('per_page', 20), 100);
        $total = $sorted->count();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        return $this->successResponse($items, 'Daftar pengajuan data berhasil dimuat', 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / max($perPage, 1)),
        ]);
    }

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

        [$record, $type] = $this->resolveSubmission($id, $request->input('jenis'));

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
        $jadwalBaru = null;

        DB::transaction(function () use ($record, $newStatus, $user, $request, $type, $oldStatus, &$jadwalBaru) {
            $record->update([
                'status' => $newStatus,
                'verified_by' => $user->id,
                'verified_at' => now(),
                'catatan_verifikasi' => $request->catatan,
            ]);

            // Rekalkulasi otomatis jadwal jika disetujui!
            $personel = Personel::find($record->personel_id);
            if ($personel && $newStatus === 'DISETUJUI') {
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
        });

        return $this->successResponse([
            'pengajuan_id' => $record->id,
            'status' => $newStatus,
            'catatan' => $request->catatan,
            'jadwal_baru' => $jadwalBaru,
        ], 'Pengajuan berhasil ditinjau. Jadwal personel telah disesuaikan otomatis.');
    }

    /**
     * Mengunduh atau menampilkan berkas lampiran ijazah / sertifikat dikjur secara aman.
     */
    public function downloadLampiran(Request $request, $id)
    {
        $user = $request->user();

        [$record, $type] = $this->resolveSubmission($id, $request->query('jenis'));
        $filePath = $type === 'kejuruan' ? $record?->file_sertifikat_path : $record?->file_ijazah_path;

        if (!$record) {
            return $this->errorResponse('Pengajuan tidak ditemukan.', 404, 'SUBMISSION_NOT_FOUND');
        }

        // Kebijakan otorisasi: Pemilik atau Staf SDM/Pimpinan
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            if ($record->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak memiliki hak untuk mengakses berkas lampiran ini.', 403, 'FORBIDDEN_ACCESS');
            }
        }

        if (empty($filePath) || !Storage::disk('local')->exists($filePath)) {
            return $this->errorResponse('Berkas fisik lampiran tidak ditemukan di server.', 404, 'FILE_NOT_FOUND');
        }

        $filename = basename($filePath);
        return Storage::disk('local')->response(
            $filePath,
            $filename,
            ['Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"']
        );
    }

    /**
     * Pengajuan berasal dari dua tabel (kejuruan & pendidikan) dengan ID yang bisa sama.
     * Parameter `jenis` dipakai untuk memilih tabel yang benar; tanpa `jenis` sistem
     * mempertahankan perilaku lama (cari kejuruan dulu, lalu pendidikan) demi kompatibilitas.
     *
     * @return array{0: Kejuruan|Pendidikan|null, 1: string}
     */
    protected function resolveSubmission($id, ?string $jenis): array
    {
        $jenis = strtoupper((string) $jenis);

        if ($jenis === 'KEJURUAN') {
            return [Kejuruan::find($id), 'kejuruan'];
        }

        if (in_array($jenis, ['PENDIDIKAN', 'GELAR_PENDIDIKAN', 'GELAR'], true)) {
            return [Pendidikan::find($id), 'pendidikan'];
        }

        $kejuruan = Kejuruan::find($id);
        if ($kejuruan) {
            return [$kejuruan, 'kejuruan'];
        }

        return [Pendidikan::find($id), 'pendidikan'];
    }
}
