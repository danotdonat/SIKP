<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Satu pintu pengiriman WhatsApp SIKP.
 *
 * Driver dipilih lewat WA_DRIVER agar Polres bisa memakai Fonnte (langsung, tanpa server n8n)
 * atau tetap memakai webhook n8n tanpa mengubah job/command pemanggil.
 * Hanya nomor tujuan dan isi pesan yang dikirim keluar (aturan privasi AGENTS.md §5.5).
 */
class WhatsAppGatewayService
{
    /**
     * @return array{ok: bool, error: ?string}
     *
     * @throws ConnectionException Gangguan jaringan dilempar agar antrean bisa me-retry.
     */
    public function send(string $noWa, string $recipientName, string $message, ?string $milestone = null): array
    {
        return match ($this->driver()) {
            'fonnte' => $this->sendViaFonnte($noWa, $message),
            default => $this->sendViaN8n($noWa, $recipientName, $message, $milestone),
        };
    }

    public function driver(): string
    {
        return strtolower((string) config('services.whatsapp.driver', 'n8n'));
    }

    /**
     * Normalisasi nomor lokal (08xx / +62xx / 62xx) ke format internasional tanpa '+'
     * karena Fonnte menolak nomor berawalan 0 bila countryCode tidak cocok.
     */
    public function normalizeNumber(string $noWa): string
    {
        $digits = preg_replace('/\D+/', '', $noWa) ?? '';
        $cc = (string) config('services.fonnte.country_code', '62');

        if (str_starts_with($digits, '0')) {
            return $cc . substr($digits, 1);
        }

        return $digits;
    }

    protected function sendViaFonnte(string $noWa, string $message): array
    {
        $token = config('services.fonnte.token');
        if (empty($token)) {
            return ['ok' => false, 'error' => 'FONNTE_TOKEN belum diisi di .env'];
        }

        // Fonnte memakai header Authorization berisi token mentah (bukan "Bearer ...").
        $response = Http::timeout(20)
            ->asForm()
            ->withHeaders(['Authorization' => $token])
            ->post(config('services.fonnte.url'), [
                'target' => $this->normalizeNumber($noWa),
                'message' => $message,
                'countryCode' => (string) config('services.fonnte.country_code', '62'),
            ]);

        // Fonnte tetap membalas HTTP 200 walau gagal; status sebenarnya ada di field "status".
        $body = $response->json();
        if ($response->successful() && is_array($body) && ($body['status'] ?? false) === true) {
            return ['ok' => true, 'error' => null];
        }

        $reason = is_array($body) ? ($body['reason'] ?? $body['detail'] ?? null) : null;

        return [
            'ok' => false,
            'error' => 'Fonnte: ' . ($reason ?: "HTTP {$response->status()} " . substr($response->body(), 0, 200)),
        ];
    }

    protected function sendViaN8n(string $noWa, string $recipientName, string $message, ?string $milestone): array
    {
        $httpClient = Http::timeout(15);
        $token = config('services.n8n.token');
        if (!empty($token)) {
            $httpClient = $httpClient->withToken($token);
        }

        $response = $httpClient->post(config('services.n8n.webhook_url'), [
            'phone_number' => $noWa,
            'recipient_name' => $recipientName,
            'message' => $message,
            'milestone' => $milestone,
            'timestamp' => now()->toIso8601String(),
        ]);

        if ($response->successful()) {
            return ['ok' => true, 'error' => null];
        }

        return [
            'ok' => false,
            'error' => "Webhook n8n mengembalikan status {$response->status()}: " . substr($response->body(), 0, 255),
        ];
    }
}
