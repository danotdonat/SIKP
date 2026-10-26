<?php

namespace Tests\Feature;

use App\Jobs\SendPromotionReminderJob;
use App\Models\JadwalKp;
use App\Models\NotifikasiLog;
use App\Models\Personel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationAndReminderTest extends TestCase
{
    public function test_artisan_scanner_mendeteksi_personel_jatuh_tempo(): void
    {
        Queue::fake();

        $personel = Personel::first();
        if (!$personel) {
            $this->markTestSkipped('Personel dummy belum ada.');
        }

        // Simulasikan jadwal jatuh tempo tepat H-30 dari hari ini
        $batasPengajuan = Carbon::today()->addDays(30);

        JadwalKp::updateOrCreate(
            ['personel_id' => $personel->id],
            [
                'pangkat_tujuan_id' => 2,
                'periode_jatuh_tempo' => '2026-P1',
                'tgl_jatuh_tempo' => $batasPengajuan->copy()->addDays(90)->toDateString(),
                'batas_pengajuan' => $batasPengajuan->toDateString(),
                'total_pengurangan' => 0,
                'status_kelayakan' => 'SIAP_DIUSULKAN',
                'calculated_at' => now(),
            ]
        );

        // Jalankan artisan command scanner
        $this->artisan('sikp:scan-reminders', ['--force' => true])
            ->expectsConfirmation('PERINGATAN: Flag --force akan mengirim notifikasi ke seluruh personel tanpa memeriksa batas milestone & deduplikasi hari ini. Lanjutkan?', 'yes')
            ->assertExitCode(0);

        // Verifikasi in-app log tercatat
        $this->assertDatabaseHas('notifikasi_logs', [
            'personel_id' => $personel->id,
            'saluran' => 'IN_APP',
        ]);

        // Verifikasi Job SendPromotionReminderJob di-dispatch
        Queue::assertPushed(SendPromotionReminderJob::class, function ($job) use ($personel) {
            return $job->personel->id === $personel->id;
        });
    }

    public function test_send_promotion_reminder_job_mengirim_payload_minimalis_ke_webhook_n8n(): void
    {
        $personel = Personel::first();
        if (!$personel) {
            $this->markTestSkipped('Personel dummy belum ada.');
        }

        $personel->update(['no_wa' => '081234567890']);

        Http::fake([
            '*' => Http::response(['status' => 'success'], 200),
        ]);

        $pesan = "Halo Rekan {$personel->nama_lengkap}, pengingat administrasi kepangkatan di SIKP.";
        $job = new SendPromotionReminderJob($personel, $pesan, 'H-30');
        $job->handle();

        // Verifikasi Http::post dipanggil
        Http::assertSent(function ($request) use ($personel, $pesan) {
            $data = $request->data();

            // Aturan privasi mutlak Polri: DILARANG ada NRP, NIK, Foto, atau riwayat pangkat detail
            $this->assertArrayNotHasKey('nrp', $data);
            $this->assertArrayNotHasKey('nik', $data);
            $this->assertArrayNotHasKey('foto_path', $data);

            // Harus memuat data minimalis untuk pengiriman WA
            return $data['phone_number'] === '081234567890' &&
                   $data['recipient_name'] === $personel->nama_lengkap &&
                   $data['message'] === $pesan &&
                   $data['milestone'] === 'H-30';
        });

        // Verifikasi status tercatat TERKIRIM di notifikasi_logs
        $this->assertDatabaseHas('notifikasi_logs', [
            'personel_id' => $personel->id,
            'saluran' => 'WHATSAPP',
            'status' => 'TERKIRIM',
        ]);
    }
}
