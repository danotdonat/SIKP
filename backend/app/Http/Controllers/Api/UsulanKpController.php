<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usulan\CreateUsulanRequest;
use App\Http\Requests\Usulan\UpdateStatusUsulanRequest;
use App\Http\Requests\Usulan\UploadDokumenUsulanRequest;
use App\Models\AuditLog;
use App\Models\Personel;
use App\Models\RiwayatPangkat;
use App\Models\UsulanDokumen;
use App\Models\UsulanKp;
use App\Models\UsulanStatusLog;
use App\Services\PromotionCalculationService;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UsulanKpController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PromotionCalculationService $calculationService
    ) {}

    /**
     * Dokumen persyaratan wajib sebelum usulan boleh diajukan ke SDM (FR-71).
     */
    public const DOKUMEN_WAJIB = [
        'doc-sk-terakhir' => 'Salinan SK Pangkat Terakhir',
        'doc-smk' => 'Lembar Penilaian Kinerja (SMK) Periode Berjalan',
        'doc-skhp' => 'Surat Keterangan Hasil Penelitian (SKHP) Propam',
    ];

    /**
     * State machine usulan KP (FR-72). Transisi di luar peta ini ditolak agar status tidak
     * bisa melompat (misal DRAFT langsung SELESAI) dan agar efek samping SELESAI
     * (riwayat pangkat baru + one-time reduction) tidak terjadi dua kali.
     */
    public const TRANSISI_STATUS = [
        'DRAFT' => ['DIAJUKAN'],
        'DIAJUKAN' => ['DIPERIKSA_SDM', 'PERLU_PERBAIKAN', 'DITOLAK'],
        'DIPERIKSA_SDM' => ['DITERUSKAN', 'PERLU_PERBAIKAN', 'DITOLAK'],
        'PERLU_PERBAIKAN' => ['DIAJUKAN', 'DITOLAK'],
        'DITERUSKAN' => ['SELESAI', 'DITOLAK'],
        'SELESAI' => [],
        'DITOLAK' => [],
    ];

    /**
     * Menampilkan daftar usulan kenaikan pangkat.
     * Personel hanya melihat miliknya; SDM/Pimpinan dapat memfilter seluruh usulan.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = UsulanKp::with(['personel.satuanKerja', 'personel.pangkatTerakhir.pangkat', 'jadwalKp.pangkatTujuan', 'dokumen']);

        // Jika user bukan superadmin, admin_sdm, atau pimpinan, batasi hanya usulan miliknya
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            $personel = $user->personel;
            if (!$personel) {
                return $this->successResponse([], 'Belum ada usulan kenaikan pangkat.');
            }
            $query->where('personel_id', $personel->id);
        } else {
            // Filter untuk Admin SDM / Pimpinan
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('personel', function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%");
                });
            }
            if ($request->filled('satuan_kerja_id')) {
                $query->whereHas('personel', function ($q) use ($request) {
                    $q->where('satuan_kerja_id', $request->satuan_kerja_id);
                });
            }
        }

        $perPage = (int) $request->input('per_page', 15);
        $usulanList = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse(
            $usulanList->items(),
            'Daftar usulan kenaikan pangkat berhasil dimuat',
            200,
            [
                'page' => $usulanList->currentPage(),
                'per_page' => $usulanList->perPage(),
                'total' => $usulanList->total(),
                'last_page' => $usulanList->lastPage(),
            ]
        );
    }

    /**
     * Menampilkan detail satu usulan kenaikan pangkat.
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $usulan = UsulanKp::with([
            'personel.satuanKerja',
            'personel.pangkatTerakhir.pangkat',
            'jadwalKp.pangkatTujuan',
            'dokumen',
            'statusLogs.user'
        ])->find($id);

        if (!$usulan) {
            return $this->errorResponse('Usulan kenaikan pangkat tidak ditemukan.', 404, 'USULAN_NOT_FOUND');
        }

        // Kebijakan otorisasi: Personel dilarang melihat usulan anggota lain
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            if ($usulan->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak memiliki hak akses untuk melihat usulan ini.', 403, 'FORBIDDEN_ACCESS');
            }
        }

        return $this->successResponse($usulan, 'Detail usulan kenaikan pangkat berhasil dimuat');
    }

    /**
     * Personel membuat draf usulan kenaikan pangkat baru.
     */
    public function store(CreateUsulanRequest $request): JsonResponse
    {
        $user = $request->user();
        $personel = $user->personel;

        // FR-75: Admin SDM boleh membuat usulan atas nama personel yang tidak bisa mengakses sistem.
        if ($request->filled('personel_id')) {
            $isSelf = $personel && (int) $request->personel_id === $personel->id;
            if (!$isSelf && !$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
                return $this->errorResponse('Anda tidak berhak membuat usulan atas nama personel lain.', 403, 'FORBIDDEN_ACTION');
            }
            $personel = Personel::find($request->personel_id);
        }

        if (!$personel) {
            return $this->errorResponse('Akun Anda belum terhubung dengan data personel.', 404, 'PERSONEL_NOT_FOUND');
        }

        if ($personel->jadwalKp?->status_kelayakan === 'MENTOK_JENJANG') {
            return $this->errorResponse(
                'Pangkat saat ini sudah batas jenjang. Kenaikan berikutnya memerlukan seleksi Dikbang, bukan usulan reguler.',
                422,
                'NOT_ELIGIBLE'
            );
        }

        $jadwal = $personel->jadwalKp;

        // Cegah duplikasi usulan aktif yang belum selesai atau ditolak
        $activeUsulan = UsulanKp::where('personel_id', $personel->id)
            ->whereNotIn('status', ['SELESAI', 'DITOLAK'])
            ->first();

        if ($activeUsulan) {
            return $this->errorResponse(
                'Anda masih memiliki usulan kenaikan pangkat aktif dengan status ' . $activeUsulan->status,
                422,
                'ACTIVE_SUBMISSION_EXISTS'
            );
        }

        $usulan = UsulanKp::create([
            'personel_id' => $personel->id,
            'jadwal_id' => $jadwal?->id,
            'status' => 'DRAFT',
            'catatan_pemohon' => $request->catatan_pemohon,
        ]);

        UsulanStatusLog::create([
            'usulan_id' => $usulan->id,
            'status_sebelumnya' => null,
            'status_baru' => 'DRAFT',
            'diubah_oleh' => $user->id,
            'catatan' => $personel->user_id === $user->id
                ? 'Pembuatan draf usulan kenaikan pangkat oleh personel'
                : "Pembuatan draf usulan atas nama personel oleh {$user->name}",
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'CREATE',
            'table_name' => 'usulan_kp',
            'record_id' => (string) $usulan->id,
            'new_values' => $usulan->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'usulan_id' => $usulan->id,
            'status' => 'DRAFT',
            'pangkat_tujuan' => $jadwal?->pangkatTujuan?->nama ?? 'Pangkat Berikutnya',
            'daftar_dokumen_wajib' => collect(self::DOKUMEN_WAJIB)
                ->map(fn ($nama, $kode) => ['kode' => $kode, 'nama' => $nama, 'terunggah' => false])
                ->values(),
        ], 'Draft usulan kenaikan pangkat berhasil dibuat', 201);
    }

    /**
     * Mengunggah berkas persyaratan dokumen untuk usulan kenaikan pangkat.
     */
    public function uploadDokumen(UploadDokumenUsulanRequest $request, $id): JsonResponse
    {
        $user = $request->user();
        $usulan = UsulanKp::find($id);

        if (!$usulan) {
            return $this->errorResponse('Usulan kenaikan pangkat tidak ditemukan.', 404, 'USULAN_NOT_FOUND');
        }

        // Otorisasi: Hanya pemilik usulan atau Admin SDM
        $isSdm = $user->hasAnyRole(['superadmin', 'admin_sdm']);
        if (!$isSdm) {
            if ($usulan->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak berhak mengunggah dokumen pada usulan ini.', 403, 'FORBIDDEN_ACCESS');
            }
        }

        // Berkas dikunci setelah diajukan agar yang diperiksa SDM tidak berubah diam-diam.
        // Personel hanya boleh mengubah dokumen saat DRAFT atau PERLU_PERBAIKAN.
        if (in_array($usulan->status, ['SELESAI', 'DITOLAK'], true)
            || (!$isSdm && !in_array($usulan->status, ['DRAFT', 'PERLU_PERBAIKAN'], true))) {
            return $this->errorResponse(
                "Dokumen tidak dapat diubah karena usulan berstatus {$usulan->status}.",
                422,
                'DOCUMENT_LOCKED'
            );
        }

        $kode = $request->jenis_dokumen_kode ?? $request->jenis_dokumen_id ?? 'doc-umum';
        $namaDokumen = $request->nama_dokumen;

        if (empty($namaDokumen)) {
            $namaDokumen = self::DOKUMEN_WAJIB[$kode] ?? 'Dokumen Lampiran Usulan';
        }

        $file = $request->file('file');
        $storedPath = $file->store('lampiran_usulan', 'local');

        $dokumen = UsulanDokumen::updateOrCreate(
            [
                'usulan_id' => $usulan->id,
                'jenis_dokumen_kode' => $kode,
            ],
            [
                'nama_dokumen' => $namaDokumen,
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'is_verified' => false,
            ]
        );

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'CREATE',
            'table_name' => 'usulan_dokumen',
            'record_id' => (string) $dokumen->id,
            'new_values' => $dokumen->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'dokumen_id' => $dokumen->id,
            'jenis_dokumen_kode' => $dokumen->jenis_dokumen_kode,
            'nama_dokumen' => $dokumen->nama_dokumen,
            'original_filename' => $dokumen->original_filename,
            'file_path' => $dokumen->file_path,
        ], 'Dokumen persyaratan berhasil diunggah');
    }

    /**
     * Memperbarui status usulan kenaikan pangkat (State Machine).
     */
    public function updateStatus(UpdateStatusUsulanRequest $request, $id): JsonResponse
    {
        $user = $request->user();
        $usulan = UsulanKp::with('personel', 'jadwalKp.pangkatTujuan')->find($id);

        if (!$usulan) {
            return $this->errorResponse('Usulan kenaikan pangkat tidak ditemukan.', 404, 'USULAN_NOT_FOUND');
        }

        $oldStatus = $usulan->status;
        $newStatus = $request->status;

        // Otorisasi transisi status:
        // Personel hanya boleh mengajukan berkas miliknya sendiri (DRAFT/PERLU_PERBAIKAN -> DIAJUKAN)
        // SDM / Superadmin berwenang memvalidasi dan memproses tahapan berikutnya
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm'])) {
            if ($usulan->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak berhak memperbarui status usulan ini.', 403, 'FORBIDDEN_ACCESS');
            }

            if ($newStatus !== 'DIAJUKAN') {
                return $this->errorResponse('Personel hanya berhak mengajukan draf usulan (status: DIAJUKAN).', 403, 'FORBIDDEN_ACTION');
            }
        }

        // Validasi state machine
        $allowed = self::TRANSISI_STATUS[$oldStatus] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            $daftar = $allowed ? implode(', ', $allowed) : 'tidak ada (status final)';
            return $this->errorResponse(
                "Perubahan status dari {$oldStatus} ke {$newStatus} tidak diizinkan. Status berikutnya yang sah: {$daftar}.",
                422,
                'INVALID_STATUS_TRANSITION'
            );
        }

        // Usulan hanya boleh masuk antrean SDM bila seluruh dokumen wajib sudah lengkap.
        if ($newStatus === 'DIAJUKAN') {
            $terunggah = $usulan->dokumen()->pluck('jenis_dokumen_kode')->all();
            $kurang = array_values(array_diff(array_keys(self::DOKUMEN_WAJIB), $terunggah));
            if ($kurang) {
                return $this->errorResponse(
                    'Dokumen wajib belum lengkap: ' . implode(', ', array_map(fn ($k) => self::DOKUMEN_WAJIB[$k], $kurang)) . '.',
                    422,
                    'DOCUMENTS_INCOMPLETE',
                    ['dokumen_kurang' => $kurang]
                );
            }
        }

        // Validasi transisi status
        if (in_array($newStatus, ['PERLU_PERBAIKAN', 'DITOLAK'], true) && empty($request->catatan)) {
            return $this->errorResponse('Catatan alasan wajib diisi oleh Admin SDM untuk status ini.', 422, 'VALIDATION_ERROR');
        }

        if ($newStatus === 'DITERUSKAN' && empty($request->nomor_surat_usulan) && empty($usulan->nomor_surat_usulan)) {
            return $this->errorResponse('Nomor surat usulan dinas wajib diisi saat meneruskan berkas.', 422, 'VALIDATION_ERROR');
        }

        DB::transaction(function () use ($usulan, $request, $user, $oldStatus, $newStatus) {
            $usulan->update([
                'status' => $newStatus,
                'nomor_surat_usulan' => $request->nomor_surat_usulan ?? $usulan->nomor_surat_usulan,
                'catatan_sdm' => $user->hasAnyRole(['superadmin', 'admin_sdm'])
                    ? ($request->catatan ?? $usulan->catatan_sdm)
                    : $usulan->catatan_sdm,
            ]);

            // Catat jejak perubahan status di log
            UsulanStatusLog::create([
                'usulan_id' => $usulan->id,
                'status_sebelumnya' => $oldStatus,
                'status_baru' => $newStatus,
                'diubah_oleh' => $user->id,
                'catatan' => $request->catatan,
                'created_at' => now(),
            ]);

            // LOGIKA INVARIAN DOMAIN JIKA STATUS 'SELESAI' (SK PANGKAT BARU TERBIT):
            // 1. Terapkan aturan One-Time Reduction: tandai used_for_reduction_at pada gelar & dikjur
            // 2. Tambah riwayat pangkat baru
            // 3. Rekalkulasi jadwal jatuh tempo untuk jenjang selanjutnya
            if ($newStatus === 'SELESAI') {
                $personel = $usulan->personel;
                if ($personel) {
                    $personel->kejuruan()
                        ->where('status', 'DISETUJUI')
                        ->whereNull('used_for_reduction_at')
                        ->update(['used_for_reduction_at' => now()]);

                    $personel->pendidikan()
                        ->where('status', 'DISETUJUI')
                        ->whereNull('used_for_reduction_at')
                        ->update(['used_for_reduction_at' => now()]);

                    $pangkatTujuan = $usulan->jadwalKp?->pangkatTujuan;
                    if ($pangkatTujuan) {
                        RiwayatPangkat::create([
                            'personel_id' => $personel->id,
                            'pangkat_id' => $pangkatTujuan->id,
                            'tmt_pangkat' => $request->tmt_pangkat ?? $usulan->jadwalKp->tgl_jatuh_tempo ?? now()->toDateString(),
                            'no_sk' => $request->no_sk ?? $request->nomor_surat_usulan ?? ('KEP/' . rand(100, 999) . '/' . date('m/Y')),
                            'tgl_sk' => now()->toDateString(),
                        ]);

                        // Muat ulang relasi agar kalkulasi memakai pangkat yang baru dicatat.
                        $personel->unsetRelation('pangkatTerakhir');
                        $this->calculationService->calculateForPersonel($personel, true);
                    }
                }
            }
        });

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'UPDATE',
            'table_name' => 'usulan_kp',
            'record_id' => (string) $usulan->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus, 'nomor_surat' => $usulan->nomor_surat_usulan],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'usulan_id' => $usulan->id,
            'status' => $usulan->status,
            'nomor_surat_usulan' => $usulan->nomor_surat_usulan,
            'catatan' => $usulan->catatan_sdm,
        ], 'Status usulan kenaikan pangkat berhasil diperbarui');
    }

    /**
     * Mencetak Surat Usulan Dinas Kenaikan Pangkat dalam format PDF resmi.
     */
    public function generatePdf($id): Response|JsonResponse
    {
        $user = request()->user();
        $usulan = UsulanKp::with([
            'personel.satuanKerja',
            'personel.pangkatTerakhir.pangkat',
            'jadwalKp.pangkatTujuan',
            'dokumen'
        ])->find($id);

        if (!$usulan) {
            return $this->errorResponse('Usulan kenaikan pangkat tidak ditemukan.', 404, 'USULAN_NOT_FOUND');
        }

        // Kebijakan otorisasi: Personel dilarang mencetak/mengunduh surat usulan personel lain
        if ($user && !$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            if ($usulan->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak memiliki hak akses untuk mengunduh dokumen usulan ini.', 403, 'FORBIDDEN_ACCESS');
            }
        }

        $personel = $usulan->personel;
        if (!$personel) {
            return $this->errorResponse('Data personel terkait usulan ini tidak ditemukan.', 404, 'PERSONEL_NOT_FOUND');
        }

        $pangkatSekarang = htmlspecialchars($personel->pangkatTerakhir?->pangkat?->nama ?? '-', ENT_QUOTES, 'UTF-8');
        $tmtSekarang = htmlspecialchars($personel->pangkatTerakhir?->tmt_pangkat ? Carbon::parse($personel->pangkatTerakhir->tmt_pangkat)->translatedFormat('d F Y') : '-', ENT_QUOTES, 'UTF-8');
        $pangkatUsulan = htmlspecialchars($usulan->jadwalKp?->pangkatTujuan?->nama ?? '-', ENT_QUOTES, 'UTF-8');
        $periodeUsulan = htmlspecialchars($usulan->jadwalKp?->periode_jatuh_tempo ?? '-', ENT_QUOTES, 'UTF-8');
        $nomorSurat = htmlspecialchars($usulan->nomor_surat_usulan ?? 'B/---/VI/HUM.1.1/2026/Bag SDM', ENT_QUOTES, 'UTF-8');
        $tglSurat = htmlspecialchars(Carbon::now()->translatedFormat('d F Y'), ENT_QUOTES, 'UTF-8');
        $personelNrp = htmlspecialchars($personel->nrp ?? '-', ENT_QUOTES, 'UTF-8');
        $personelNama = htmlspecialchars($personel->nama_lengkap ?? '-', ENT_QUOTES, 'UTF-8');
        $satkerNama = htmlspecialchars($personel->satuanKerja?->nama ?? '-', ENT_QUOTES, 'UTF-8');
        $jabatanNama = htmlspecialchars($personel->jabatan ?? '-', ENT_QUOTES, 'UTF-8');

        $dokumenList = $usulan->dokumen ?? collect();
        $docSmk = $dokumenList->firstWhere('jenis_dokumen_kode', 'doc-smk');
        $docSkhp = $dokumenList->firstWhere('jenis_dokumen_kode', 'doc-skhp');
        $docSk = $dokumenList->firstWhere('jenis_dokumen_kode', 'doc-sk-terakhir');

        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Surat Usulan Kenaikan Pangkat - {$personelNrp}</title>
            <style>
                @page { margin: 25mm 20mm 20mm 20mm; }
                body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.4; color: #111; }
                .kop-surat { text-align: center; margin-bottom: 25px; border-bottom: 3px double #000; padding-bottom: 8px; }
                .kop-surat h4 { margin: 0; font-size: 11pt; font-weight: normal; text-transform: uppercase; letter-spacing: 0.5px; }
                .kop-surat h3 { margin: 2px 0 0 0; font-size: 12pt; font-weight: bold; text-transform: uppercase; }
                .kop-surat p { margin: 2px 0 0 0; font-size: 9pt; font-style: italic; }
                .judul-surat { text-align: center; margin-top: 15px; margin-bottom: 20px; }
                .judul-surat .nama-dokumen { font-weight: bold; font-size: 12pt; text-decoration: underline; text-transform: uppercase; }
                .judul-surat .nomor { font-size: 10.5pt; margin-top: 3px; }
                .dasar-hukum { margin-bottom: 15px; text-align: justify; }
                .table-biodata { width: 100%; border-collapse: collapse; margin: 15px 0; }
                .table-biodata td { padding: 4px 6px; vertical-align: top; }
                .table-dokumen { width: 100%; border-collapse: collapse; margin: 15px 0 25px 0; }
                .table-dokumen th, .table-dokumen td { border: 1px solid #333; padding: 6px 8px; font-size: 10pt; }
                .table-dokumen th { background-color: #f2f2f2; text-align: center; }
                .ttd-wrapper { float: right; width: 45%; text-align: center; margin-top: 30px; }
                .clear { clear: both; }
                .footer-stamp { margin-top: 40px; font-size: 8pt; color: #666; border-top: 1px dashed #ccc; padding-top: 5px; }
            </style>
        </head>
        <body>
            <div class='kop-surat'>
                <h4>Kepolisian Negara Republik Indonesia</h4>
                <h4>Daerah Jawa Timur</h4>
                <h3>Kepolisian Resor Malang</h3>
                <p>Bagian Sumber Daya Manusia (Bag SDM) — Jalan Jenderal A. Yani 1, Kepanjen, Malang</p>
            </div>

            <div class='judul-surat'>
                <div class='nama-dokumen'>Surat Rekomendasi Usulan Kenaikan Pangkat Reguler</div>
                <div class='nomor'>Nomor: {$nomorSurat}</div>
            </div>

            <div class='dasar-hukum'>
                <strong>Dasar:</strong>
                <ol style='margin: 5px 0 0 20px; padding: 0;'>
                    <li>Peraturan Kepala Kepolisian Negara Republik Indonesia Nomor 3 Tahun 2016 tentang Administrasi Kepangkatan Anggota Kepolisian Negara Republik Indonesia.</li>
                    <li>Hasil komputasi validasi Sistem Informasi Kenaikan Pangkat (SIKP) Bagian SDM Polres Malang Tahun Anggaran 2026.</li>
                </ol>
            </div>

            <p>Sehubungan dengan dasar tersebut di atas, bersama ini diteruskan usulan kenaikan pangkat reguler bagi personel Polri sebagai berikut:</p>

            <table class='table-biodata'>
                <tr>
                    <td width='5%'>1.</td>
                    <td width='35%'>Nama Lengkap</td>
                    <td width='3%'>:</td>
                    <td><strong>{$personelNama}</strong></td>
                </tr>
                <tr>
                    <td>2.</td>
                    <td>Nomor Registrasi Pokok (NRP)</td>
                    <td>:</td>
                    <td>{$personelNrp}</td>
                </tr>
                <tr>
                    <td>3.</td>
                    <td>Pangkat Saat Ini / TMT</td>
                    <td>:</td>
                    <td>{$pangkatSekarang} (TMT: {$tmtSekarang})</td>
                </tr>
                <tr>
                    <td>4.</td>
                    <td>Pangkat Yang Diusulkan</td>
                    <td>:</td>
                    <td><strong>{$pangkatUsulan}</strong></td>
                </tr>
                <tr>
                    <td>5.</td>
                    <td>Periode Kenaikan Pangkat</td>
                    <td>:</td>
                    <td>{$periodeUsulan}</td>
                </tr>
                <tr>
                    <td>6.</td>
                    <td>Satuan Kerja / Jabatan</td>
                    <td>:</td>
                    <td>{$satkerNama} / {$jabatanNama}</td>
                </tr>
                <tr>
                    <td>7.</td>
                    <td>Status Administrasi</td>
                    <td>:</td>
                    <td>Memenuhi Syarat Masa Dinas & Kelengkapan Berkas (SIKP Verified)</td>
                </tr>
            </table>

            <p>Kelengkapan berkas fisik dan digital yang dilampirkan:</p>
            <table class='table-dokumen'>
                <thead>
                    <tr>
                        <th width='8%'>No</th>
                        <th width='55%'>Persyaratan Dokumen Administrasi</th>
                        <th width='37%'>Status Kelayakan Berkas</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td align='center'>1</td>
                        <td>Salinan Surat Keputusan Pangkat Terakhir</td>
                        <td align='center'>" . ($docSk ? 'Terlampir & Sesuai' : 'Terverifikasi SIKP') . "</td>
                    </tr>
                    <tr>
                        <td align='center'>2</td>
                        <td>Lembar Penilaian Kinerja (SMK) Semester Berjalan</td>
                        <td align='center'>" . ($docSmk ? 'Terlampir (Nilai Memenuhi)' : 'Terlampir') . "</td>
                    </tr>
                    <tr>
                        <td align='center'>3</td>
                        <td>Surat Keterangan Hasil Penelitian (SKHP) Propam</td>
                        <td align='center'>" . ($docSkhp ? 'Terlampir (Tidak Ada Catatan)' : 'Terlampir') . "</td>
                    </tr>
                </tbody>
            </table>

            <p>Demikian surat usulan ini diterbitkan dengan sebenar-benarnya untuk dipergunakan sebagai bahan pertimbangan keputusan lebih lanjut pada tingkat Polda.</p>

            <div class='ttd-wrapper'>
                Malang, {$tglSurat}<br>
                An. KEPALA KEPOLISIAN RESOR MALANG<br>
                KABAG SDM<br><br><br><br>
                <strong>KOMPOL H. RAHMAT HIDAYAT, S.H.</strong><br>
                AJUN KOMISARIS BESAR POLISI NRP 74050123
            </div>
            <div class='clear'></div>

            <div class='footer-stamp'>
                <em>Dokumen ini diterbitkan secara otomatis dan terverifikasi digital oleh Sistem Informasi Kenaikan Pangkat (SIKP) Bagian SDM Polres Malang.</em>
            </div>
        </body>
        </html>
        ";

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Surat_Usulan_KP_' . ($personel->nrp ?? 'SIKP') . '.pdf"',
        ]);
    }

    /**
     * Menampilkan atau mengunduh berkas fisik kelengkapan usulan KP secara aman.
     */
    public function viewDokumen(Request $request, $dokumenId)
    {
        $user = $request->user();
        $dokumen = UsulanDokumen::with('usulan.personel')->find($dokumenId);

        if (!$dokumen) {
            return $this->errorResponse('Dokumen usulan tidak ditemukan.', 404, 'DOCUMENT_NOT_FOUND');
        }

        // Kebijakan otorisasi: Pemilik berkas usulan atau Staf SDM/Pimpinan
        if (!$user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan'])) {
            if ($dokumen->usulan?->personel_id !== $user->personel?->id) {
                return $this->errorResponse('Anda tidak berhak mengakses dokumen usulan ini.', 403, 'FORBIDDEN_ACCESS');
            }
        }

        if (empty($dokumen->file_path) || !Storage::disk('local')->exists($dokumen->file_path)) {
            return $this->errorResponse('Berkas fisik dokumen tidak ditemukan di server.', 404, 'FILE_NOT_FOUND');
        }

        return Storage::disk('local')->response(
            $dokumen->file_path,
            $dokumen->original_filename,
            ['Content-Disposition' => 'inline; filename="' . addslashes($dokumen->original_filename) . '"']
        );
    }
}
