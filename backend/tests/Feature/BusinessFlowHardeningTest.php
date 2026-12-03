<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kejuruan;
use App\Models\Pendidikan;
use App\Models\RiwayatPangkat;
use App\Models\User;
use App\Models\UsulanDokumen;
use App\Models\UsulanKp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menguji aturan alur bisnis yang ditegakkan di server:
 * state machine usulan KP, kelengkapan dokumen, penguncian berkas, pengajuan atas nama,
 * disambiguasi ID pengajuan, pemindaian impor, dan filter audit.
 */
class BusinessFlowHardeningTest extends TestCase
{
    protected User $sdm;
    protected User $budi;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sdm = User::where('nrp', 'sdm_operator1')->firstOrFail();
        $this->budi = User::where('nrp', '95010234')->firstOrFail();
        UsulanKp::where('personel_id', $this->budi->personel->id)->delete();
    }

    protected function usulanBudi(string $status, bool $lengkap = false): UsulanKp
    {
        $usulan = UsulanKp::create([
            'personel_id' => $this->budi->personel->id,
            'jadwal_id' => $this->budi->personel->jadwalKp?->id,
            'status' => $status,
        ]);

        if ($lengkap) {
            foreach (['doc-sk-terakhir', 'doc-smk', 'doc-skhp'] as $kode) {
                UsulanDokumen::create([
                    'usulan_id' => $usulan->id,
                    'jenis_dokumen_kode' => $kode,
                    'nama_dokumen' => $kode,
                    'file_path' => "lampiran_usulan/{$kode}.pdf",
                    'original_filename' => "{$kode}.pdf",
                ]);
            }
        }

        return $usulan;
    }

    public function test_status_tidak_boleh_melompat_dari_draft_ke_selesai(): void
    {
        $usulan = $this->usulanBudi('DRAFT', true);
        $jumlahRiwayat = RiwayatPangkat::where('personel_id', $this->budi->personel->id)->count();

        $this->actingAs($this->sdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'SELESAI', 'no_sk' => 'KEP/1/2026'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        $this->assertSame($jumlahRiwayat, RiwayatPangkat::where('personel_id', $this->budi->personel->id)->count());
    }

    public function test_usulan_selesai_tidak_dapat_diselesaikan_dua_kali(): void
    {
        $usulan = $this->usulanBudi('DITERUSKAN', true);

        $this->actingAs($this->sdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'SELESAI', 'no_sk' => 'KEP/77/XII/2026', 'tmt_pangkat' => '2027-01-01'])
            ->assertOk();

        $this->assertDatabaseHas('riwayat_pangkat', [
            'personel_id' => $this->budi->personel->id,
            'no_sk' => 'KEP/77/XII/2026',
        ]);
        $jumlah = RiwayatPangkat::where('personel_id', $this->budi->personel->id)->count();

        $this->actingAs($this->sdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'SELESAI'])
            ->assertStatus(422);

        $this->assertSame($jumlah, RiwayatPangkat::where('personel_id', $this->budi->personel->id)->count());
    }

    public function test_pengajuan_usulan_ditolak_bila_dokumen_wajib_belum_lengkap(): void
    {
        $usulan = $this->usulanBudi('DRAFT');

        $this->actingAs($this->budi, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'DIAJUKAN'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'DOCUMENTS_INCOMPLETE');
    }

    public function test_personel_dapat_mengajukan_usulan_dengan_dokumen_lengkap(): void
    {
        $usulan = $this->usulanBudi('DRAFT', true);

        $this->actingAs($this->budi, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'DIAJUKAN'])
            ->assertOk()
            ->assertJsonPath('data.status', 'DIAJUKAN');
    }

    public function test_perlu_perbaikan_dan_ditolak_wajib_catatan(): void
    {
        $usulan = $this->usulanBudi('DIAJUKAN', true);

        $this->actingAs($this->sdm, 'sanctum')
            ->patchJson("/api/v1/usulan-kp/{$usulan->id}/status", ['status' => 'DITOLAK'])
            ->assertStatus(422);
    }

    public function test_personel_tidak_dapat_mengganti_dokumen_setelah_diajukan(): void
    {
        $usulan = $this->usulanBudi('DIAJUKAN', true);

        $this->actingAs($this->budi, 'sanctum')
            ->postJson("/api/v1/usulan-kp/{$usulan->id}/dokumen", [
                'jenis_dokumen_kode' => 'doc-smk',
                'file' => UploadedFile::fake()->create('smk.pdf', 100, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'DOCUMENT_LOCKED');
    }

    public function test_admin_sdm_dapat_membuat_usulan_atas_nama_personel(): void
    {
        $this->actingAs($this->sdm, 'sanctum')
            ->postJson('/api/v1/usulan-kp', ['personel_id' => $this->budi->personel->id, 'catatan_pemohon' => 'Atas nama'])
            ->assertCreated();

        $this->assertDatabaseHas('usulan_kp', ['personel_id' => $this->budi->personel->id, 'status' => 'DRAFT']);
    }

    public function test_personel_tidak_dapat_membuat_usulan_atas_nama_orang_lain(): void
    {
        $lain = User::where('nrp', '96020111')->firstOrFail();

        $this->actingAs($this->budi, 'sanctum')
            ->postJson('/api/v1/usulan-kp', ['personel_id' => $lain->personel->id])
            ->assertStatus(403);
    }

    public function test_review_memakai_jenis_untuk_membedakan_id_kejuruan_dan_pendidikan(): void
    {
        $personelId = $this->budi->personel->id;
        $kejuruan = Kejuruan::create([
            'personel_id' => $personelId, 'nama_kejuruan' => 'Dikjur A', 'penyelenggara' => 'Lemdiklat',
            'tanggal_lulus' => '2024-01-01', 'status' => 'DIAJUKAN',
        ]);
        $pendidikan = Pendidikan::create([
            'personel_id' => $personelId, 'jenjang' => 'S1', 'gelar' => 'S.H.', 'institusi' => 'Univ',
            'tahun_lulus' => 2024, 'status' => 'DIAJUKAN',
        ]);
        // Paksa ID sama untuk mensimulasikan tabrakan ID antar tabel.
        Pendidikan::whereKey($pendidikan->id)->update(['id' => $kejuruan->id]);

        $this->actingAs($this->sdm, 'sanctum')
            ->postJson("/api/v1/pengajuan-data/{$kejuruan->id}/review", ['action' => 'APPROVE', 'jenis' => 'PENDIDIKAN'])
            ->assertOk();

        $this->assertDatabaseHas('pendidikan', ['id' => $kejuruan->id, 'status' => 'DISETUJUI']);
        $this->assertDatabaseHas('kejuruan', ['id' => $kejuruan->id, 'status' => 'DIAJUKAN']);
    }

    public function test_penolakan_pengajuan_wajib_beralasan(): void
    {
        $kejuruan = Kejuruan::create([
            'personel_id' => $this->budi->personel->id, 'nama_kejuruan' => 'Dikjur B', 'penyelenggara' => 'Lemdiklat',
            'tanggal_lulus' => '2024-01-01', 'status' => 'DIAJUKAN',
        ]);

        $this->actingAs($this->sdm, 'sanctum')
            ->postJson("/api/v1/pengajuan-data/{$kejuruan->id}/review", ['action' => 'REJECT', 'jenis' => 'KEJURUAN'])
            ->assertStatus(422);
    }

    public function test_pratinjau_impor_melaporkan_baris_bermasalah(): void
    {
        $csv = "nrp;nama_lengkap;kode_pangkat;tmt_pangkat;kode_satuan_kerja\n"
            . "95019999;Valid Satu;BRIPDA;2021-01-01;SAT_RESKRIM\n"
            . "95018888;Pangkat Salah;BRIPD;2021-01-01;\n"
            . "95017777;Tanpa TMT;BRIPTU;;\n"
            . "95019999;Ganda;BRIPDA;01/07/2020;\n";

        $res = $this->actingAs($this->sdm, 'sanctum')
            ->postJson('/api/v1/personel/import-excel/preview', [
                'file' => UploadedFile::fake()->createWithContent('impor.csv', $csv),
            ])
            ->assertOk();

        $res->assertJsonPath('data.total_baris', 4)
            ->assertJsonPath('data.baris_valid', 1)
            ->assertJsonPath('data.baris_bermasalah', 3);
        $this->assertSame([3, 4, 5], collect($res->json('data.laporan_error'))->pluck('baris')->unique()->values()->all());
    }

    public function test_pratinjau_impor_menolak_berkas_tanpa_kolom_wajib(): void
    {
        $this->actingAs($this->sdm, 'sanctum')
            ->postJson('/api/v1/personel/import-excel/preview', [
                'file' => UploadedFile::fake()->createWithContent('impor.csv', "nama\nBudi\n"),
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'IMPORT_FILE_INVALID');
    }

    public function test_audit_log_dapat_difilter_per_user_dan_tanggal(): void
    {
        AuditLog::create(['user_id' => $this->budi->id, 'user_nrp' => $this->budi->nrp, 'action' => 'UPDATE', 'table_name' => 'personel', 'created_at' => '2026-01-10 10:00:00']);
        AuditLog::create(['user_id' => $this->sdm->id, 'user_nrp' => $this->sdm->nrp, 'action' => 'UPDATE', 'table_name' => 'personel', 'created_at' => '2026-03-10 10:00:00']);

        $res = $this->actingAs($this->sdm, 'sanctum')
            ->getJson("/api/v1/audit-logs?user_id={$this->budi->id}&tgl_mulai=2026-01-01&tgl_selesai=2026-01-31")
            ->assertOk();

        $this->assertNotEmpty($res->json('data'));
        foreach ($res->json('data') as $row) {
            $this->assertSame($this->budi->id, $row['user_id']);
        }
    }

    public function test_detail_usulan_memuat_riwayat_status_beserta_pengubah(): void
    {
        $this->actingAs($this->budi, 'sanctum')->postJson('/api/v1/usulan-kp', ['catatan_pemohon' => 'Uji'])->assertCreated();
        $usulan = UsulanKp::where('personel_id', $this->budi->personel->id)->latest('id')->firstOrFail();

        $this->actingAs($this->budi, 'sanctum')
            ->getJson("/api/v1/usulan-kp/{$usulan->id}")
            ->assertOk()
            ->assertJsonPath('data.status_logs.0.status_baru', 'DRAFT')
            ->assertJsonPath('data.status_logs.0.user.nrp', '95010234')
            ->assertJsonMissingPath('data.status_logs.0.user.password');
    }
}
