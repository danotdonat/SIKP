<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Personel\StorePersonelRequest;
use App\Http\Requests\Personel\UpdateBiodataRequest;
use App\Models\AuditLog;
use App\Models\Personel;
use App\Services\PersonelImportService;
use App\Services\PersonelRegistrationService;
use App\Services\UploadRuleService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PersonelController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PersonelImportService $importService,
        protected PersonelRegistrationService $registrationService,
        protected UploadRuleService $uploadRules
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Personel::with([
            'satuanKerja',
            'pangkatTerakhir.pangkat',
            'jadwalKp.pangkatTujuan',
        ]);

        // Pembatasan RBAC: Personel biasa hanya boleh melihat data miliknya sendiri
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            $query->where('user_id', $user->id);
        }

        // Filter pencarian nama / NRP
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'ilike', "%{$search}%")
                  ->orWhere('nrp', 'ilike', "%{$search}%");
            });
        }

        // Filter satuan kerja
        if ($satkerId = $request->input('satuan_kerja_id')) {
            $query->where('satuan_kerja_id', $satkerId);
        }

        // Filter status dinas
        if ($statusDinas = $request->input('status_dinas')) {
            $query->where('status_dinas', $statusDinas);
        }

        $perPage = min((int) $request->input('per_page', 20), 100);
        $paginated = $query->orderBy('nama_lengkap', 'asc')->paginate($perPage);

        $transformed = $paginated->getCollection()->map(function (Personel $p) {
            return [
                'id' => $p->id,
                'nrp' => $p->nrp,
                'nama_lengkap' => $p->nama_lengkap,
                'pangkat' => $p->pangkatTerakhir?->pangkat?->nama ?? '-',
                'tmt_pangkat' => $p->pangkatTerakhir?->tmt_pangkat?->format('Y-m-d') ?? '-',
                'satuan_kerja' => $p->satuanKerja?->nama ?? '-',
                'jabatan' => $p->jabatan,
                'no_wa' => $p->no_wa,
                'status_dinas' => $p->status_dinas,
                'jadwal_kp_berikutnya' => $p->jadwalKp ? [
                    'pangkat_tujuan' => $p->jadwalKp->pangkatTujuan?->nama ?? '-',
                    'periode_jatuh_tempo' => $p->jadwalKp->periode_jatuh_tempo,
                    'tgl_jatuh_tempo' => $p->jadwalKp->tgl_jatuh_tempo?->format('Y-m-d'),
                    'batas_pengajuan' => $p->jadwalKp->batas_pengajuan?->format('Y-m-d'),
                    'status_kelayakan' => $p->jadwalKp->status_kelayakan,
                ] : null,
            ];
        });

        return $this->successResponse($transformed, 'Daftar personel berhasil dimuat', 200, [
            'page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
            'total_pages' => $paginated->lastPage(),
        ]);
    }

    /**
     * Menambah satu personel langsung dari aplikasi, tanpa berkas impor.
     */
    public function store(StorePersonelRequest $request): JsonResponse
    {
        $user = $request->user();
        $hasil = $this->registrationService->register($request->validated());
        $personel = $hasil['personel'];

        // Kata sandi awal sengaja tidak ikut dicatat di jejak audit.
        foreach ([
            'personel' => $personel,
            'riwayat_pangkat' => $hasil['riwayat'],
            'users' => $personel->user,
        ] as $tabel => $record) {
            AuditLog::create([
                'user_id' => $user->id,
                'user_nrp' => $user->nrp,
                'action' => 'CREATE',
                'table_name' => $tabel,
                'record_id' => (string) $record->id,
                'new_values' => $record->withoutRelations()->toArray(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        return $this->successResponse([
            'id' => $personel->id,
            'nrp' => $personel->nrp,
            'nama_lengkap' => $personel->nama_lengkap,
            'kata_sandi_awal' => $hasil['kata_sandi_awal'],
        ], 'Personel berhasil ditambahkan', 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        // Cari berdasarkan ID atau NRP
        $personel = Personel::with([
            'satuanKerja',
            'riwayatPangkat.pangkat',
            'pendidikan',
            'kejuruan',
            'jadwalKp.pangkatTujuan',
            'usulanKp',
            'user',
        ])->where(function ($q) use ($id) {
            if (is_numeric($id)) {
                $q->where('id', $id)->orWhere('nrp', (string) $id);
            } else {
                $q->where('nrp', $id);
            }
        })->first();

        if (!$personel) {
            return $this->errorResponse('Data personel tidak ditemukan.', 404, 'PERSONEL_NOT_FOUND');
        }

        // Keamanan Otorisasi: Personel biasa HANYA boleh melihat profil miliknya sendiri
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan']) && $personel->user_id !== $user->id) {
            return $this->errorResponse('Anda tidak memiliki izin untuk melihat profil personel lain.', 403, 'FORBIDDEN_ACCESS');
        }

        $pangkatTerbaru = $personel->riwayatPangkat->first();

        return $this->successResponse([
            'id' => $personel->id,
            'nrp' => $personel->nrp,
            'nama_lengkap' => $personel->nama_lengkap,
            'nama_panggilan' => $personel->nama_panggilan,
            'tgl_lahir' => $personel->tgl_lahir?->format('Y-m-d'),
            'jk' => $personel->jk,
            'satuan_kerja' => $personel->satuanKerja?->nama,
            'jabatan' => $personel->jabatan,
            'status_dinas' => $personel->status_dinas,
            'no_wa' => $personel->no_wa,
            'email' => $personel->email,
            'alamat' => $personel->alamat,
            'pangkat_terkini' => $pangkatTerbaru ? [
                'pangkat_id' => $pangkatTerbaru->pangkat_id,
                'kode' => $pangkatTerbaru->pangkat->kode,
                'nama' => $pangkatTerbaru->pangkat->nama,
                'golongan' => $pangkatTerbaru->pangkat->golongan,
                'tmt_pangkat' => $pangkatTerbaru->tmt_pangkat->format('Y-m-d'),
                'no_sk' => $pangkatTerbaru->no_sk,
                'tgl_sk' => $pangkatTerbaru->tgl_sk->format('Y-m-d'),
            ] : null,
            'kalkulasi_kp' => $personel->jadwalKp ? [
                'pangkat_tujuan' => $personel->jadwalKp->pangkatTujuan?->nama ?? '-',
                'periode_dasar' => $personel->jadwalKp->periode_dasar,
                'periode_jatuh_tempo' => $personel->jadwalKp->periode_jatuh_tempo,
                'tgl_jatuh_tempo' => $personel->jadwalKp->tgl_jatuh_tempo?->format('Y-m-d'),
                'batas_pengajuan' => $personel->jadwalKp->batas_pengajuan?->format('Y-m-d'),
                'total_pengurangan_periode' => $personel->jadwalKp->total_pengurangan_periode,
                'detail_pengurangan' => $personel->jadwalKp->detail_pengurangan,
                'status_kelayakan' => $personel->jadwalKp->status_kelayakan,
            ] : null,
            'akun' => $personel->user ? [
                'aktif' => $personel->user->is_active,
                'terakhir_login' => $personel->user->last_login_at?->toIso8601String(),
            ] : null,
            'usulan_kp' => $personel->usulanKp->map(fn ($u) => [
                'id' => $u->id,
                'status' => $u->status,
                'nomor_surat_usulan' => $u->nomor_surat_usulan,
                'created_at' => $u->created_at?->toIso8601String(),
            ]),
            'riwayat_pangkat' => $personel->riwayatPangkat,
            'pendidikan' => $personel->pendidikan,
            'kejuruan' => $personel->kejuruan,
        ], 'Detail personel berhasil dimuat');
    }

    public function update(UpdateBiodataRequest $request, $id): JsonResponse
    {
        $user = $request->user();

        $personel = Personel::where(function ($q) use ($id) {
            if (is_numeric($id)) {
                $q->where('id', $id)->orWhere('nrp', (string) $id);
            } else {
                $q->where('nrp', $id);
            }
        })->first();

        if (!$personel) {
            return $this->errorResponse('Data personel tidak ditemukan.', 404, 'PERSONEL_NOT_FOUND');
        }

        // Keamanan Otorisasi: Personel biasa HANYA boleh memperbarui biodata miliknya sendiri
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm']) && $personel->user_id !== $user->id) {
            return $this->errorResponse('Anda tidak memiliki hak untuk mengubah data personel lain.', 403, 'FORBIDDEN_ACCESS');
        }

        $oldValues = $personel->only(['nama_panggilan', 'no_wa', 'email', 'alamat']);

        $personel->update($request->only([
            'nama_panggilan',
            'no_wa',
            'email',
            'alamat',
        ]));

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'UPDATE',
            'table_name' => 'personel',
            'record_id' => (string) $personel->id,
            'old_values' => $oldValues,
            'new_values' => $personel->only(['nama_panggilan', 'no_wa', 'email', 'alamat']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse($personel, 'Biodata personel berhasil diperbarui');
    }

    public function importPreview(Request $request): JsonResponse
    {
        $user = $request->user();

        // Otorisasi: Hanya Admin SDM dan Superadmin yang berhak mengimpor data personel
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
            return $this->errorResponse('Hanya staf Bagian SDM yang berwenang mengunggah data personel.', 403, 'FORBIDDEN_ACCESS');
        }

        $aturan = $this->uploadRules->untuk('impor');
        $ukuran = $this->uploadRules->labelUkuran($aturan['maks_kb']);

        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', "max:{$aturan['maks_kb']}", 'extensions:' . implode(',', $aturan['format'])],
        ], [
            'file.required' => 'Berkas impor wajib diunggah.',
            'file.uploaded' => "Berkas gagal diunggah. Ukuran maksimal {$ukuran}.",
            'file.max' => "Ukuran berkas maksimal {$ukuran}.",
            'file.extensions' => 'Format berkas harus .xlsx atau .csv.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Terdapat data masukan yang tidak valid.', 422, 'VALIDATION_ERROR', $validator->errors());
        }

        try {
            $hasil = $this->importService->preview($request->file('file'));
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422, 'IMPORT_FILE_INVALID');
        }

        return $this->successResponse($hasil, 'File berhasil dipindai');
    }
}
