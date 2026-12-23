<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pangkat;
use App\Models\Personel;
use App\Models\SatuanKerja;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisiPolresTest extends TestCase
{
    private function user(string $nrp): User
    {
        return User::where('nrp', $nrp)->firstOrFail();
    }

    private function payload(array $ubah = []): array
    {
        return array_merge([
            'nrp' => '99010777',
            'nama_lengkap' => 'Rizky Ramadhan',
            'tgl_lahir' => '1999-01-10',
            'jk' => 'L',
            'satuan_kerja_id' => SatuanKerja::where('kode', 'SAT_LANTAS')->value('id'),
            'jabatan' => 'Banit Turjawali',
            'no_wa' => '081234567899',
            'pangkat_id' => Pangkat::where('kode', 'BRIPDA')->value('id'),
            'tmt_pangkat' => '2023-01-01',
            'no_sk' => 'KEP/99/I/2023',
            'tgl_sk' => '2023-01-02',
        ], $ubah);
    }

    public function test_sdm_menambah_personel_lengkap_dengan_akun_dan_jadwal(): void
    {
        $response = $this->actingAs($this->user('sdm_operator1'), 'sanctum')
            ->postJson('/api/v1/personel', $this->payload())
            ->assertCreated();

        $sandi = $response->json('data.kata_sandi_awal');
        $personel = Personel::where('nrp', '99010777')->firstOrFail();

        $this->assertSame('BRIPDA', $personel->pangkatTerakhir->pangkat->kode);
        $this->assertNotNull($personel->jadwalKp);
        $this->assertTrue($personel->user->must_change_password);
        $this->assertSame(['personel'], $personel->user->getRoleNames()->all());

        // Kata sandi awal tidak boleh tertinggal di jejak audit.
        $log = AuditLog::where('action', 'CREATE')->whereIn('table_name', ['personel', 'riwayat_pangkat', 'users'])->get();
        $this->assertCount(3, $log);
        $this->assertStringNotContainsString($sandi, $log->toJson());
        $this->assertStringNotContainsString('password":"', $log->toJson());

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', ['nrp' => '99010777', 'password' => $sandi])
            ->assertOk()
            ->assertJsonPath('data.user.must_change_password', true);
    }

    public function test_hanya_pemilik_hak_create_personel_yang_boleh_menambah(): void
    {
        foreach (['95010234', 'kapolres'] as $nrp) {
            $this->actingAs($this->user($nrp), 'sanctum')
                ->postJson('/api/v1/personel', $this->payload())
                ->assertForbidden()
                ->assertJsonPath('error.code', 'FORBIDDEN_ACCESS');
        }
        $this->actingAs($this->user('superadmin'), 'sanctum')
            ->postJson('/api/v1/personel', $this->payload())
            ->assertCreated();
    }

    public function test_data_personel_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->user('sdm_operator1'), 'sanctum')
            ->postJson('/api/v1/personel', $this->payload([
                'nrp' => '95010234',
                'tmt_pangkat' => now()->addMonth()->format('Y-m-d'),
                'no_sk' => '',
            ]))
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['nrp', 'tmt_pangkat', 'no_sk']]]);
    }

    public function test_detail_personel_memuat_data_lengkap(): void
    {
        $id = Personel::where('nrp', '95010234')->value('id');

        $this->actingAs($this->user('kapolres'), 'sanctum')
            ->getJson("/api/v1/personel/{$id}")
            ->assertOk()
            ->assertJsonPath('data.nrp', '95010234')
            ->assertJsonPath('data.pangkat_terkini.golongan', 'Bintara')
            ->assertJsonPath('data.akun.aktif', true)
            ->assertJsonPath('data.usulan_kp', [])
            ->assertJsonMissingPath('data.user');
    }

    public function test_batas_unggah_mengikuti_konfigurasi(): void
    {
        Storage::fake('local');
        config(['uploads.lampiran' => ['maks_kb' => 100, 'format' => ['pdf']]]);
        $this->actingAs($this->user('95010234'), 'sanctum');

        $this->getJson('/api/v1/konfigurasi/unggahan')
            ->assertOk()
            ->assertJsonPath('data.lampiran', ['maks_kb' => 100, 'format' => ['pdf']]);

        $kirim = fn (UploadedFile $f) => $this->postJson('/api/v1/pengajuan-data', [
            'jenis' => 'KEJURUAN',
            'nama' => 'Dikjur Lantas',
            'penyelenggara_institusi' => 'Pusdik Lantas',
            'tanggal_lulus' => '2023-05-01',
            'lampiran_file' => $f,
        ]);

        $kirim(UploadedFile::fake()->create('besar.pdf', 101, 'application/pdf'))
            ->assertStatus(422)
            ->assertJsonPath('error.details.lampiran_file.0', 'Ukuran berkas maksimal 100 KB.');
        $kirim(UploadedFile::fake()->create('foto.png', 10, 'image/png'))->assertStatus(422);
        $kirim(UploadedFile::fake()->create('kecil.pdf', 50, 'application/pdf'))->assertCreated();
    }

    public function test_backup_menyertakan_lampiran_dari_disk_unggahan(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lampiran_usulan/uji-backup.pdf', 'isi');

        $sebelum = File::glob(storage_path('app/backups/*'));
        $this->artisan('sikp:backup', ['--only-files' => true])->assertExitCode(0);
        $baru = array_values(array_diff(File::glob(storage_path('app/backups/*')), $sebelum));

        $zip = new ZipArchive();
        $this->assertCount(1, $baru);
        $this->assertTrue($zip->open($baru[0]));
        $this->assertNotFalse($zip->locateName('lampiran_usulan/uji-backup.pdf'));
        $zip->close();
        File::delete($baru);
    }
}
