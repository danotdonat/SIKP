<?php

namespace App\Jobs;

use App\Models\NotifikasiLog;
use App\Models\Personel;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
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

    public function handle(): void
    {
        $webhookUrl = config('services.n8n.webhook_url');
        $token = config('services.n8n.token');

        // Pastikan personel memiliki nomor WhatsApp
        $noWa = $this->personel->no_wa;
        if (empty($noWa)) {
            Log::warning("Gagal mengirim WhatsApp: Nomor telepon personel {$this->personel->id} kosong.");
            $this->recordLog('GAGAL', 'Nomor telepon personel tidak tersedia');
            return;
        }

        // Siapkan payload minimalis sesuai standar privasi data Polri (AGENTS.md)
        // DILARANG mengirimkan data sensitif seperti NRP, NIK, pangkat detail, atau foto!
        $payload = [
            'phone_number' => $noWa,
            'recipient_name' => $this->personel->nama_lengkap,
            'message' => $this->pesan,
            'milestone' => $this->milestone,
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $httpClient = Http::timeout(15);
            if (!empty($token)) {
                $httpClient = $httpClient->withToken($token);
            }

            $response = $httpClient->post($webhookUrl, $payload);

            if ($response->successful()) {
                $this->recordLog('TERKIRIM', null);
            } else {
                $err = "Webhook n8n mengembalikan status {$response->status()}: " . substr($response->body(), 0, 255);
                Log::error($err);
                $this->recordLog('GAGAL', $err);
            }
        } catch (Exception $e) {
            Log::error("Exception saat memanggil Webhook n8n: " . $e->getMessage());
            $this->recordLog('GAGAL', $e->getMessage());

            // Lempar exception agar queue me-retry sesuai backoff
            throw $e;
        }
    }

    protected function recordLog(string $status, ?string $errorReason): void
    {
        if ($this->notifikasiLogId) {
            $log = NotifikasiLog::find($this->notifikasiLogId);
            if ($log) {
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
