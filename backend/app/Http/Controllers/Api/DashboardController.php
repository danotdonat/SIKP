<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\JadwalKp;
use App\Models\Kejuruan;
use App\Models\Pendidikan;
use App\Models\Personel;
use App\Models\UsulanKp;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Menampilkan agregasi data metrik dan status untuk widget antarmuka Dashboard.
     * Mengembalikan data dinamis sesuai dengan peran (Admin SDM/Pimpinan vs Personel).
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $isStaff = $user->hasAnyRole(['superadmin', 'admin_sdm', 'pimpinan']);

        if ($isStaff) {
            $totalPersonel = Personel::where('status_dinas', 'AKTIF')->count();
            $jatuhTempoDepan = JadwalKp::where('status_kelayakan', 'SIAP_DIUSULKAN')->count();
            $usulanMenunggu = UsulanKp::whereIn('status', ['DIAJUKAN', 'DIPERIKSA_SDM'])->count();
            $pengajuanDataMenunggu = Kejuruan::where('status', 'DIAJUKAN')->count() 
                + Pendidikan::where('status', 'DIAJUKAN')->count();

            // Status usulan breakdown
            $statusCounts = UsulanKp::selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            // 5 Jadwal terdekat yang siap diusulkan
            $jadwalTerdekat = JadwalKp::with(['personel.satuanKerja', 'pangkatAsal', 'pangkatTujuan'])
                ->where('status_kelayakan', 'SIAP_DIUSULKAN')
                ->orderBy('batas_pengajuan', 'asc')
                ->limit(5)
                ->get()
                ->map(fn (JadwalKp $j) => [
                    'personel_id' => $j->personel_id,
                    'nrp' => $j->personel?->nrp,
                    'nama' => $j->personel?->nama_lengkap,
                    'satuan_kerja' => $j->personel?->satuanKerja?->nama,
                    'pangkat_saat_ini' => $j->pangkatAsal?->nama,
                    'pangkat_tujuan' => $j->pangkatTujuan?->nama,
                    'batas_pengajuan' => $j->batas_pengajuan?->format('Y-m-d'),
                    'sisa_hari' => $j->batas_pengajuan ? (int) now()->diffInDays($j->batas_pengajuan, false) : 0,
                ]);

            // 5 Log audit aktivitas terbaru
            $recentLogs = AuditLog::orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'user_nrp' => $log->user_nrp,
                    'action' => $log->action,
                    'table_name' => $log->table_name,
                    'created_at' => $log->created_at->toIso8601String(),
                ]);

            return $this->successResponse([
                'role' => $user->getRoleNames()->first() ?? 'admin_sdm',
                'ringkasan' => [
                    'total_personel_aktif' => $totalPersonel,
                    'personel_siap_diusulkan' => $jatuhTempoDepan,
                    'usulan_menunggu_verifikasi' => $usulanMenunggu,
                    'pengajuan_data_menunggu' => $pengajuanDataMenunggu,
                ],
                'usulan_status_breakdown' => [
                    'draft' => (int) ($statusCounts['DRAFT'] ?? 0),
                    'diajukan' => (int) ($statusCounts['DIAJUKAN'] ?? 0),
                    'diperiksa_sdm' => (int) ($statusCounts['DIPERIKSA_SDM'] ?? 0),
                    'perlu_perbaikan' => (int) ($statusCounts['PERLU_PERBAIKAN'] ?? 0),
                    'diteruskan' => (int) ($statusCounts['DITERUSKAN'] ?? 0),
                    'selesai' => (int) ($statusCounts['SELESAI'] ?? 0),
                    'ditolak' => (int) ($statusCounts['DITOLAK'] ?? 0),
                ],
                'jadwal_siap_diusulkan' => $jadwalTerdekat,
                'aktivitas_terbaru' => $recentLogs,
            ], 'Ringkasan dashboard staf SDM berhasil dimuat');
        }

        // Dashboard untuk Personel Biasa
        $personel = $user->personel;
        if (!$personel) {
            return $this->errorResponse('Akun Anda belum terhubung dengan profil personel.', 404, 'PERSONEL_NOT_FOUND');
        }

        $jadwal = $personel->jadwalKp;
        $usulanTerakhir = UsulanKp::where('personel_id', $personel->id)
            ->latest()
            ->first();

        $kejuruanMenunggu = Kejuruan::where('personel_id', $personel->id)->where('status', 'DIAJUKAN')->count();
        $pendidikanMenunggu = Pendidikan::where('personel_id', $personel->id)->where('status', 'DIAJUKAN')->count();

        $sisaHari = $jadwal?->batas_pengajuan ? (int) now()->diffInDays($jadwal->batas_pengajuan, false) : 0;

        return $this->successResponse([
            'role' => 'personel',
            'personel' => [
                'id' => $personel->id,
                'nrp' => $personel->nrp,
                'nama' => $personel->nama_lengkap,
                'pangkat' => $personel->pangkatTerakhir?->pangkat?->nama ?? '-',
                'satuan_kerja' => $personel->satuanKerja?->nama ?? '-',
            ],
            'jadwal_kp' => $jadwal ? [
                'pangkat_tujuan' => $jadwal->pangkatTujuan?->nama ?? '-',
                'periode_jatuh_tempo' => $jadwal->periode_jatuh_tempo,
                'tgl_jatuh_tempo' => $jadwal->tgl_jatuh_tempo?->format('Y-m-d'),
                'batas_pengajuan' => $jadwal->batas_pengajuan?->format('Y-m-d'),
                'sisa_hari_pengajuan' => $sisaHari,
                'status_kelayakan' => $jadwal->status_kelayakan,
            ] : null,
            'usulan_aktif' => $usulanTerakhir ? [
                'id' => $usulanTerakhir->id,
                'status' => $usulanTerakhir->status,
                'nomor_surat' => $usulanTerakhir->nomor_surat_usulan,
                'tgl_pengajuan' => $usulanTerakhir->created_at->format('Y-m-d H:i'),
                'catatan_sdm' => $usulanTerakhir->catatan_sdm,
            ] : null,
            'pengajuan_mandiri_menunggu' => $kejuruanMenunggu + $pendidikanMenunggu,
        ], 'Ringkasan portal personel berhasil dimuat');
    }
}
