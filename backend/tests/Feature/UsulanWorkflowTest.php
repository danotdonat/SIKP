<?php

namespace Tests\Feature;

use App\Models\Kejuruan;
use App\Models\Pendidikan;
use App\Models\Personel;
use App\Models\RiwayatPangkat;
use App\Models\User;
use App\Models\UsulanDokumen;
use App\Models\UsulanKp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UsulanWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_personel_dapat_membuat_draft_usulan_kp(): void
    {
        $user = User::where('nrp', '95010234')->first();
        if (!$user) {
            $this->markTestSkipped('User dummy 95010234 belum ada di seeder.');
        }

        // Pastikan tidak ada usulan aktif yang menghalangi
        UsulanKp::where('personel_id', $user->personel->id)->delete();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/usulan-kp', [
                'catatan_pemohon' => 'Usulan kenaikan pangkat reguler semester 1',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'DRAFT',
                ],
            ]);

        $this->assertDatabaseHas('usulan_kp', [
            'personel_id' => $user->personel->id,
            'status' => 'DRAFT',
        ]);
    }

    public function test_personel_dapat_mengunggah_dokumen_persyaratan_usulan(): void
    {
        $user = User::where('nrp', '95010234')->first();
        if (!$user) {
            $this->markTestSkipped('User dummy belum ada.');
        }

        $usulan = UsulanKp::where('personel_id', $user->personel->id)->first();
        if (!$usulan) {
            $usulan = UsulanKp::create([
                'personel_id' => $user->personel->id,
                'status' => 'DRAFT',
            ]);
        }

        $fakeFile = UploadedFile::fake()->create('smk_penilaian.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/usulan-kp/{$usulan->id}/dokumen", [
                'jenis_dokumen_kode' => 'doc-smk',
                'file' => $fakeFile,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'jenis_dokumen_kode' => 'doc-smk',
                ],
            ]);

        $this->assertDatabaseHas('usulan_dokumen', [
            'usulan_id' => $usulan->id,
            'jenis_dokumen_kode' => 'doc-smk',
        ]);
    }

    public function test_personel_lain_dilarang_melihat_usulan_anggota_lain(): void
    {
        $userBudi = User::where('nrp', '95010234')->first();
        $userLain = User::where('nrp', '!=', '95010234')
            ->whereHas('personel')
            ->first();

        if (!$userBudi || !$userLain) {
            $this->markTestSkipped('Perlu minimal 2 personel dummy.');
        }

        $usulanBudi = UsulanKp::firstOrCreate(
            ['personel_id' => $userBudi->personel->id],
            ['status' => 'DRAFT']
        );

        // User lain mencoba mengakses usulan milik Budi
        $response = $this->actingAs($userLain, 'sanctum')
            ->getJson("/api/v1/usulan-kp/{$usulanBudi->id}");

        $response->assertStatus(403);
    }

    public function test_admin_sdm_dapat_melihat_daftar_dan_detail_usulan(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM belum ada.');
        }

        $response = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/usulan-kp');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_transisi_status_usulan_dan_invarian_selesai(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        $userBudi = User::where('nrp', '95010234')->first();

        if (!$userSdm || !$userBudi) {
            $this->markTestSkipped('User dummy belum lengkap.');
        }

        $usulan = UsulanKp::where('personel_id', $userBudi->personel->id)->first();
        if (!$usulan) {
            $usulan = UsulanKp::create([
                'personel_id' => $userBudi->personel->id,
                'status' => 'DIAJUKAN',
            ]);
        }

        // 1. SDM update status ke DIPERIKSA_SDM
        $res1 = $this->actingAs($userSdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", [
                'status' => 'DIPERIKSA_SDM',
                'catatan' => 'Pemeriksaan berkas dimulai',
            ]);
        $res1->assertStatus(200);

        // 2. SDM update status ke DITERUSKAN dengan nomor surat
        $res2 = $this->actingAs($userSdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", [
                'status' => 'DITERUSKAN',
                'nomor_surat_usulan' => 'B/100/X/HUM.1.1/2026/Bag SDM',
                'catatan' => 'Berkas diteruskan ke Biro SDM Polda Jatim',
            ]);
        $res2->assertStatus(200);

        // 3. Tambahkan kejuruan/pendidikan aktif untuk uji One-Time Reduction
        Kejuruan::create([
            'personel_id' => $userBudi->personel->id,
            'nama_kejuruan' => 'Dikjur Reskrim Test',
            'penyelenggara' => 'Lemdiklat',
            'tanggal_lulus' => '2023-01-01',
            'status' => 'DISETUJUI',
            'used_for_reduction_at' => null,
        ]);

        // 4. SK Terbit -> Update status ke SELESAI
        $res3 = $this->actingAs($userSdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", [
                'status' => 'SELESAI',
                'nomor_surat_usulan' => 'KEP/999/X/2026',
                'catatan' => 'SK Kenaikan Pangkat Baru Terbit',
            ]);
        $res3->assertStatus(200);

        // Verifikasi invarian: Kejuruan telah ditandai used_for_reduction_at
        $this->assertDatabaseMissing('kejuruan', [
            'personel_id' => $userBudi->personel->id,
            'nama_kejuruan' => 'Dikjur Reskrim Test',
            'used_for_reduction_at' => null,
        ]);
    }

    public function test_cetak_pdf_surat_usulan_dinas(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM belum ada.');
        }

        $personel = Personel::first();
        $usulan = UsulanKp::firstOrCreate(
            ['personel_id' => $personel->id],
            ['status' => 'DITERUSKAN', 'nomor_surat_usulan' => 'B/142/VI/HUM.1.1/2026/Bag SDM']
        );

        $response = $this->actingAs($userSdm, 'sanctum')
            ->get("/api/v1/usulan-kp/{$usulan->id}/pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_personel_dilarang_menyetujui_pengajuan_kejuruan_sendiri(): void
    {
        $userBudi = User::where('nrp', '95010234')->first();
        $kejuruan = Kejuruan::create([
            'personel_id' => $userBudi->personel->id,
            'nama_kejuruan' => 'Dikjur Mandiri Test',
            'penyelenggara' => 'Lemdiklat',
            'tanggal_lulus' => '2023-01-01',
            'status' => 'DIAJUKAN',
        ]);

        $response = $this->actingAs($userBudi, 'sanctum')
            ->postJson("/api/v1/pengajuan-data/{$kejuruan->id}/review", [
                'action' => 'APPROVE',
                'catatan' => 'Mencoba approve sendiri',
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN_ACTION',
                ],
            ]);
    }

    public function test_personel_dilarang_mengubah_status_usulan_ke_selesai(): void
    {
        $userBudi = User::where('nrp', '95010234')->first();
        $usulan = UsulanKp::firstOrCreate(
            ['personel_id' => $userBudi->personel->id],
            ['status' => 'DRAFT']
        );

        $response = $this->actingAs($userBudi, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", [
                'status' => 'SELESAI',
                'nomor_surat_usulan' => 'KEP/ILLEGAL/2026',
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN_ACTION',
                ],
            ]);
    }

    public function test_update_status_usulan_tidak_ditemukan_mengembalikan_404(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM belum ada.');
        }

        $response = $this->actingAs($userSdm, 'sanctum')
            ->patchJson('/api/v1/usulan-kp/999999/status', [
                'status' => 'DIPERIKSA_SDM',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'USULAN_NOT_FOUND',
                ],
            ]);
    }

    public function test_generate_pdf_usulan_tidak_ditemukan_mengembalikan_404(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM belum ada.');
        }

        $response = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/usulan-kp/999999/pdf');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'USULAN_NOT_FOUND',
                ],
            ]);
    }

    public function test_review_pengajuan_data_tidak_ditemukan_mengembalikan_404(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        if (!$userSdm) {
            $this->markTestSkipped('User SDM belum ada.');
        }

        $response = $this->actingAs($userSdm, 'sanctum')
            ->postJson('/api/v1/pengajuan-data/999999/review', [
                'action' => 'APPROVE',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'SUBMISSION_NOT_FOUND',
                ],
            ]);
    }

    public function test_review_pengajuan_data_yang_bukan_diajukan_mengembalikan_422(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();
        $userBudi = User::where('nrp', '95010234')->first();
        if (!$userSdm || !$userBudi) {
            $this->markTestSkipped('User dummy belum lengkap.');
        }

        $kejuruan = Kejuruan::create([
            'personel_id' => $userBudi->personel->id,
            'nama_kejuruan' => 'Dikjur Sudah Diproses',
            'penyelenggara' => 'Lemdiklat',
            'tanggal_lulus' => '2023-01-01',
            'status' => 'DISETUJUI',
        ]);

        $response = $this->actingAs($userSdm, 'sanctum')
            ->postJson("/api/v1/pengajuan-data/{$kejuruan->id}/review", [
                'action' => 'APPROVE',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_STATUS_TRANSITION',
                ],
            ]);
    }
}

