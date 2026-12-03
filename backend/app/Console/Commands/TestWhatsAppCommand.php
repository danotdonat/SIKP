<?php

namespace App\Console\Commands;

use App\Models\NotifikasiLog;
use App\Services\WhatsAppGatewayService;
use Illuminate\Console\Command;
use Throwable;

class TestWhatsAppCommand extends Command
{
    protected $signature = 'sikp:test-wa {nomor : Nomor WhatsApp tujuan, mis. 081234567890} {--pesan= : Isi pesan uji}';

    protected $description = 'Kirim satu pesan uji WhatsApp lewat gateway aktif (WA_DRIVER) dan catat hasilnya di log notifikasi';

    public function handle(WhatsAppGatewayService $gateway): int
    {
        $nomor = (string) $this->argument('nomor');
        $pesan = (string) ($this->option('pesan') ?: 'Pesan uji SIKP: koneksi gateway WhatsApp berhasil.');

        $this->info("Mengirim via driver '{$gateway->driver()}' ke {$nomor}...");

        try {
            $result = $gateway->send($nomor, 'Uji SIKP', $pesan, 'TEST');
        } catch (Throwable $e) {
            $result = ['ok' => false, 'error' => $e->getMessage()];
        }

        // Dicatat agar uji coba juga terlihat di halaman Log Notifikasi WA milik SDM.
        NotifikasiLog::create([
            'personel_id' => null,
            'saluran' => 'WHATSAPP',
            'no_wa' => $nomor,
            'pesan' => $pesan,
            'status' => $result['ok'] ? 'TERKIRIM' : 'GAGAL',
            'sent_at' => $result['ok'] ? now() : null,
            'error_reason' => $result['error'],
            'is_read' => true,
        ]);

        if ($result['ok']) {
            $this->info('Terkirim.');
            return self::SUCCESS;
        }

        $this->error("Gagal: {$result['error']}");
        return self::FAILURE;
    }
}
