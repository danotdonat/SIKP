<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kejuruan;
use App\Models\Pendidikan;
use App\Models\Personel;
use App\Models\User;
use App\Models\UsulanDokumen;
use App\Models\UsulanKp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FrontendIntegrationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_dashboard_summary_admin_sdm(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM sdm_operator1 belum ada di database.');
        }

        $response = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'role',
                    'ringkasan' => [
                        'total_personel_aktif',
                        'personel_siap_diusulkan',
                        'usulan_menunggu_verifikasi',
                        'pengajuan_data_menunggu',
                    ],
                    'usulan_status_breakdown' => [
                        'draft',
                        'diajukan',
                        'diperiksa_sdm',
                        'perlu_perbaikan',
                        'diteruskan',
                        'selesai',
                        'ditolak',
                    ],
                    'jadwal_siap_diusulkan',
                    'aktivitas_terbaru',
                ],
                'message',
            ]);
    }

    public function test_dashboard_summary_personel(): void
    {
        $userPersonel = User::where('nrp', '95010234')->first();
        if (!$userPersonel) {
            $this->markTestSkipped('User Personel 95010234 belum ada di database.');
        }

        $response = $this->actingAs($userPersonel, 'sanctum')
            ->getJson('/api/v1/dashboard/summary');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'role' => 'personel',
                    'personel' => [
                        'nrp' => '95010234',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'role',
                    'personel' => ['id', 'nrp', 'nama', 'pangkat', 'satuan_kerja'],
                    'jadwal_kp',
                    'usulan_aktif',
                    'pengajuan_mandiri_menunggu',
                ],
            ]);
    }

    public function test_pengajuan_data_index_admin_dan_personel(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        $userPersonel = User::where('nrp', '95010234')->first();

        if (!$userSdm || !$userPersonel) {
            $this->markTestSkipped('User SDM atau Personel belum lengkap.');
        }

        // Buat pengajuan kejuruan dummy
        Kejuruan::create([
            'personel_id' => $userPersonel->personel->id,
            'nama_kejuruan' => 'DIKJUR INTELKAM TEST',
            'penyelenggara' => 'Pusdik Intelkam Polri',
            'tanggal_lulus' => '2025-06-15',
            'status' => 'DIAJUKAN',
        ]);

        // Staf SDM melihat daftar pengajuan
        $responseSdm = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/pengajuan-data?status=DIAJUKAN');

        $responseSdm->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'jenis',
                        'personel' => ['id', 'nrp', 'nama_lengkap', 'satuan_kerja'],
                        'judul',
                        'institusi_penyelenggara',
                        'status',
                    ],
                ],
                'meta' => ['page', 'per_page', 'total', 'total_pages'],
            ]);

        // Personel melihat riwayatnya sendiri
        $responsePersonel = $this->actingAs($userPersonel, 'sanctum')
            ->getJson('/api/v1/pengajuan-data');

        $responsePersonel->assertStatus(200)
            ->assertJson(['success' => true]);

        // Pastikan semua record milik personel itu sendiri
        $items = $responsePersonel->json('data');
        foreach ($items as $item) {
            $this->assertEquals($userPersonel->personel->id, $item['personel']['id']);
        }
    }

    public function test_download_lampiran_pengajuan_dan_otorisasi(): void
    {
        $userOwner = User::where('nrp', '95010234')->first();
        $userOther = User::where('nrp', '!=', '95010234')->whereHas('personel')->first();
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        if (!$userOwner || !$userOther || !$userSdm) {
            $this->markTestSkipped('User belum lengkap.');
        }

        // Buat file fake di disk local
        $filePath = 'lampiran_pengajuan/test_sertifikat.pdf';
        Storage::disk('local')->put($filePath, '%PDF-1.4 test dummy content');

        $kejuruan = Kejuruan::create([
            'personel_id' => $userOwner->personel->id,
            'nama_kejuruan' => 'DIKJUR LANTAS TEST',
            'penyelenggara' => 'Pusdik Lantas',
            'tanggal_lulus' => '2024-01-10',
            'file_sertifikat_path' => $filePath,
            'status' => 'DIAJUKAN',
        ]);

        // Personel lain mencoba unduh -> 403 Forbidden
        $responseOther = $this->actingAs($userOther, 'sanctum')
            ->get("/api/v1/pengajuan-data/{$kejuruan->id}/file");
        $responseOther->assertStatus(403);

        // Pemilik mengunduh -> 200 OK
        $responseOwner = $this->actingAs($userOwner, 'sanctum')
            ->get("/api/v1/pengajuan-data/{$kejuruan->id}/file");
        $responseOwner->assertStatus(200);

        // Staf SDM mengunduh -> 200 OK
        $responseSdm = $this->actingAs($userSdm, 'sanctum')
            ->get("/api/v1/pengajuan-data/{$kejuruan->id}/file");
        $responseSdm->assertStatus(200);
    }

    public function test_view_dokumen_usulan_dan_otorisasi(): void
    {
        $userOwner = User::where('nrp', '95010234')->first();
        $userOther = User::where('nrp', '!=', '95010234')->whereHas('personel')->first();
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        if (!$userOwner || !$userOther || !$userSdm) {
            $this->markTestSkipped('User belum lengkap.');
        }

        $usulan = UsulanKp::firstOrCreate(
            ['personel_id' => $userOwner->personel->id],
            ['status' => 'DRAFT']
        );

        $filePath = 'lampiran_usulan/test_sk.pdf';
        Storage::disk('local')->put($filePath, '%PDF-1.4 test sk pangkat');

        $dokumen = UsulanDokumen::create([
            'usulan_id' => $usulan->id,
            'jenis_dokumen_kode' => 'doc-sk-pangkat-terakhir',
            'nama_dokumen' => 'SK Pangkat Terakhir',
            'file_path' => $filePath,
            'original_filename' => 'sk_pangkat_terakhir.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'is_valid' => true,
        ]);

        // Personel lain mencoba akses berkas usulan -> 403
        $responseOther = $this->actingAs($userOther, 'sanctum')
            ->get("/api/v1/usulan-kp/dokumen/{$dokumen->id}/file");
        $responseOther->assertStatus(403);

        // Pemilik mengakses berkas usulan -> 200
        $responseOwner = $this->actingAs($userOwner, 'sanctum')
            ->get("/api/v1/usulan-kp/dokumen/{$dokumen->id}/file");
        $responseOwner->assertStatus(200);

        // Staf SDM mengakses berkas usulan -> 200
        $responseSdm = $this->actingAs($userSdm, 'sanctum')
            ->get("/api/v1/usulan-kp/dokumen/{$dokumen->id}/file");
        $responseSdm->assertStatus(200);
    }

    public function test_rbac_audit_logs_dilarang_untuk_personel(): void
    {
        $userPersonel = User::where('nrp', '95010234')->first();
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        if (!$userPersonel || !$userSdm) {
            $this->markTestSkipped('User belum lengkap.');
        }

        // Personel biasa ditolak 403
        $resPersonel = $this->actingAs($userPersonel, 'sanctum')
            ->getJson('/api/v1/audit-logs');
        $resPersonel->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN_ACCESS',
                ],
            ]);

        // Staf SDM diizinkan 200
        $resSdm = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/audit-logs');
        $resSdm->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_rbac_jadwal_kalkulasi_terisolasi_untuk_personel(): void
    {
        $userPersonel = User::where('nrp', '95010234')->first();
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        if (!$userPersonel || !$userSdm) {
            $this->markTestSkipped('User belum lengkap.');
        }

        // Personel biasa hanya mendapatkan jadwal miliknya sendiri
        $resPersonel = $this->actingAs($userPersonel, 'sanctum')
            ->getJson('/api/v1/kalkulasi/jadwal');

        $resPersonel->assertStatus(200);
        $dataPersonel = $resPersonel->json('data');
        foreach ($dataPersonel as $jadwal) {
            $this->assertEquals($userPersonel->personel->id, $jadwal['personel_id']);
        }

        // Admin SDM mendapatkan seluruh jadwal se-Polres
        $resSdm = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/kalkulasi/jadwal');

        $resSdm->assertStatus(200);
        $dataSdm = $resSdm->json('data');
        $this->assertGreaterThanOrEqual(count($dataPersonel), count($dataSdm));
    }

    public function test_rbac_import_excel_dilarang_untuk_personel(): void
    {
        $userPersonel = User::where('nrp', '95010234')->first();
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        if (!$userPersonel || !$userSdm) {
            $this->markTestSkipped('User belum lengkap.');
        }

        $fakeExcel = UploadedFile::fake()->createWithContent(
            'data_sipp.csv',
            "nrp,nama_lengkap,kode_pangkat,tmt_pangkat\n95019999,Uji Impor,BRIPDA,2021-01-01\n"
        );

        // Personel biasa ditolak 403
        $resPersonel = $this->actingAs($userPersonel, 'sanctum')
            ->postJson('/api/v1/personel/import-excel/preview', [
                'file' => $fakeExcel,
            ]);
        $resPersonel->assertStatus(403);

        // Staf SDM diizinkan 200
        $resSdm = $this->actingAs($userSdm, 'sanctum')
            ->postJson('/api/v1/personel/import-excel/preview', [
                'file' => $fakeExcel,
            ]);
        $resSdm->assertStatus(200);
    }
}
