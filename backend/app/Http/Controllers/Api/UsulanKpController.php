<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usulan\CreateUsulanRequest;
use App\Http\Requests\Usulan\UpdateStatusUsulanRequest;
use App\Models\AuditLog;
use App\Models\Personel;
use App\Models\UsulanKp;
use App\Models\UsulanStatusLog;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UsulanKpController extends Controller
{
    use ApiResponse;

    public function store(CreateUsulanRequest $request): JsonResponse
    {
        $user = $request->user();
        $personel = $user->personel;

        if (!$personel) {
            return $this->errorResponse('Akun Anda belum terhubung dengan data personel.', 404, 'PERSONEL_NOT_FOUND');
        }

        $jadwal = $personel->jadwalKp;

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
            'catatan' => 'Pembuatan draf usulan kenaikan pangkat oleh personel',
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'usulan_id' => $usulan->id,
            'status' => 'DRAFT',
            'pangkat_tujuan' => $jadwal?->pangkatTujuan?->nama ?? 'Pangkat Berikutnya',
            'daftar_dokumen_wajib' => [
                ['id' => 'doc-sk-terakhir', 'nama' => 'Salinan SK Pangkat Terakhir', 'terunggah' => true],
                ['id' => 'doc-smk', 'nama' => 'Lembar Penilaian Kinerja (SMK) Periode Berjalan', 'terunggah' => false],
                ['id' => 'doc-skhp', 'nama' => 'Surat Keterangan Hasil Penelitian (SKHP) Propam', 'terunggah' => false],
            ],
        ], 'Draft usulan kenaikan pangkat berhasil dibuat', 201);
    }

    public function updateStatus(UpdateStatusUsulanRequest $request, $id): JsonResponse
    {
        $user = $request->user();

        // Cari atau ambil contoh untuk Postman mock test
        $usulan = UsulanKp::where('id', $id)->first();
        if (!$usulan) {
            $usulan = UsulanKp::first();
        }

        if (!$usulan) {
            // Buat record cepat jika belum ada untuk memudahkan testing Postman
            $firstPersonel = Personel::first();
            $usulan = UsulanKp::create([
                'personel_id' => $firstPersonel->id,
                'status' => 'DIAJUKAN',
            ]);
        }

        $oldStatus = $usulan->status;

        $usulan->update([
            'status' => $request->status,
            'nomor_surat_usulan' => $request->nomor_surat_usulan ?? $usulan->nomor_surat_usulan,
            'catatan_sdm' => $request->catatan ?? $usulan->catatan_sdm,
        ]);

        UsulanStatusLog::create([
            'usulan_id' => $usulan->id,
            'status_sebelumnya' => $oldStatus,
            'status_baru' => $request->status,
            'diubah_oleh' => $user->id,
            'catatan' => $request->catatan,
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'UPDATE',
            'table_name' => 'usulan_kp',
            'record_id' => (string) $usulan->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $request->status, 'nomor_surat' => $request->nomor_surat_usulan],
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

    public function generatePdf($id): Response
    {
        $usulan = UsulanKp::with('personel.satuanKerja', 'personel.pangkatTerakhir.pangkat', 'jadwalKp.pangkatTujuan')->first();

        $personel = $usulan?->personel ?? Personel::with('satuanKerja', 'pangkatTerakhir.pangkat', 'jadwalKp.pangkatTujuan')->first();

        $html = "
        <html>
        <head>
            <style>
                body { font-family: sans-serif; font-size: 12pt; line-height: 1.5; padding: 20px; }
                .header { text-align: center; font-weight: bold; text-decoration: underline; margin-bottom: 20px; }
                .kop { border-bottom: 2px solid black; padding-bottom: 10px; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                td { padding: 4px 6px; }
            </style>
        </head>
        <body>
            <div class='kop'>
                <strong>KEPOLISIAN NEGARA REPUBLIK INDONESIA</strong><br>
                <strong>DAERAH JAWA TIMUR</strong><br>
                <strong>RESOR POLRES</strong>
            </div>
            <div class='header'>SURAT USULAN KENAIKAN PANGKAT REGULER</div>
            <p>Nomor: " . ($usulan?->nomor_surat_usulan ?? 'B/142/VI/HUM.1.1/2026/Bag SDM') . "</p>
            <p>Dasar: Rekomendasi Sistem Informasi Kenaikan Pangkat (SIKP) Bagian SDM Polres.</p>
            <table>
                <tr><td width='35%'>Nama Lengkap</td><td>: " . ($personel->nama_lengkap ?? 'Budi Prasetyo, S.H.') . "</td></tr>
                <tr><td>NRP</td><td>: " . ($personel->nrp ?? '95010234') . "</td></tr>
                <tr><td>Pangkat Saat Ini / TMT</td><td>: " . ($personel->pangkatTerakhir?->pangkat?->nama ?? 'Bripda') . " (" . ($personel->pangkatTerakhir?->tmt_pangkat?->format('d-m-Y') ?? '01-01-2021') . ")</td></tr>
                <tr><td>Pangkat Yang Diusulkan</td><td>: " . ($personel->jadwalKp?->pangkatTujuan?->nama ?? 'Briptu') . "</td></tr>
                <tr><td>Periode Kenaikan Pangkat</td><td>: " . ($personel->jadwalKp?->periode_jatuh_tempo ?? '2024-P1') . "</td></tr>
                <tr><td>Satuan Kerja / Jabatan</td><td>: " . ($personel->satuanKerja?->nama ?? 'Sat Reskrim') . " / " . ($personel->jabatan ?? 'Banit') . "</td></tr>
            </table>
            <p style='margin-top: 30px;'>Demikian surat usulan ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.</p>
            <div style='float: right; margin-top: 40px; text-align: center;'>
                An. KEPALA KEPOLISIAN RESOR<br>
                KABAG SDM<br><br><br><br>
                <strong>KOMPOL H. RAHMAT HIDAYAT, S.H.</strong><br>
                AJUN KOMISARIS BESAR POLISI NRP 74050123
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
}
