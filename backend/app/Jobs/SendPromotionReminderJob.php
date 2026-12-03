<?php

namespace App\Jobs;

use App\Models\NotifikasiLog;
use App\Models\Personel;
use App\Services\WhatsAppGatewayService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPromotionReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 60, 180];

    /**
     * @param Personel $personel
     * @param string $pesan
     * @param string $milestone Contoh: 'H-90', 'H-60', 'H-30', 'H-14', 'H-7', 'H-1'
     * @param int|null $notifikasiLogId
     */
    public function __construct(
        public Personel $personel,
        public string $pesan,
        public string $milestone = 'H-30',
        public ?int $notifikasiLogId = null
    ) {}

    public function handle(WhatsAppGatewayService $gateway): void
    {
        // Pastikan personel memiliki nomor WhatsApp
        $noWa = $this->personel->no_wa;
        if (empty($noWa)) {
            Log::warning("Gagal mengirim WhatsApp: Nomor telepon personel {$this->personel->id} kosong.");
            $this->recordLog('GAGAL', 'Nomor telepon personel tidak tersedia');
            return;
        }

        // Gateway hanya menerima nomor, nama panggilan, dan isi pesan sesuai standar privasi (AGENTS.md).
        // DILARANG mengirimkan data sensitif seperti NRP, NIK, pangkat detail, atau foto!
        try {
            $result = $gateway->send($noWa, $this->personel->nama_lengkap, $this->pesan, $this->milestone);
        } catch (Exception $e) {
            Log::error("Exception saat mengirim WhatsApp ({$gateway->driver()}): " . $e->getMessage());
            $this->recordLog('GAGAL', $e->getMessage());

            // Lempar exception agar queue me-retry sesuai backoff
            throw $e;
        }

        if ($result['ok']) {
            $this->recordLog('TERKIRIM', null);
        } else {
            Log::error($result['error']);
            $this->recordLog('GAGAL', $result['error']);
        }
    }

    protected function recordLog(string $status, ?string $errorReason): void
    {
        if ($this->notifikasiLogId) {
            $log = NotifikasiLog::find($this->notifikasiLogId);
            // Hanya perbarui log saluran WHATSAPP agar status kirim tidak menimpa notifikasi in-app.
            if ($log && $log->saluran === 'WHATSAPP') {
                $log->update([
                    'status' => $status,
                    'sent_at' => $status === 'TERKIRIM' ? now() : $log->sent_at,
                    'error_reason' => $errorReason,
                ]);
                return;
            }
        }

        NotifikasiLog::create([
            'personel_id' => $this->personel->id,
            'saluran' => 'WHATSAPP',
            'no_wa' => $this->personel->no_wa,
            'pesan' => $this->pesan,
            'status' => $status,
            'sent_at' => $status === 'TERKIRIM' ? now() : null,
            'error_reason' => $errorReason,
            'is_read' => false,
        ]);
    }
}
