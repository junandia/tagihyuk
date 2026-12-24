<?php
namespace App\Jobs;
use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendWebhookDelivery implements ShouldQueue {
    use Queueable;

    public int $tries = 3;
    /** Backoff retry dalam detik: 1 menit, 5 menit, 15 menit. */
    public array $backoff = [60, 300, 900];

    public function __construct(public int $deliveryId) {}

    public function handle(): void {
        $delivery = WebhookDelivery::find($this->deliveryId);
        if (!$delivery || $delivery->status === WebhookDelivery::STATUS_SENT) return;

        $customer = $delivery->payload['customer'] ?? [];
        if (empty($customer['whatsapp']) && empty($customer['email'])) {
            // Kontrak n8n: minimal satu kanal terisi. Tanpa kanal event
            // tidak dikirim dan dicatat jelas sebagai skipped.
            $delivery->update([
                'status' => WebhookDelivery::STATUS_SKIPPED,
                'last_error' => 'Pelanggan tidak punya nomor WhatsApp maupun email.',
            ]);
            return;
        }

        $url = config('services.n8n.webhook_url');
        $secret = config('services.n8n.webhook_secret');
        if (!$url || !$secret) {
            // Belum dikonfigurasi: tetap pending, bukan gagal. Kirim ulang
            // lewat command tagihyuk:webhook-kirim-ulang sesudah env terisi.
            $delivery->update([
                'status' => WebhookDelivery::STATUS_PENDING,
                'last_error' => 'N8N_WEBHOOK_URL/N8N_WEBHOOK_SECRET belum diatur.',
            ]);
            return;
        }

        $body = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = (string) now()->timestamp;
        $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        $delivery->increment('attempts');
        try {
            $response = Http::timeout((int) config('services.n8n.timeout', 10))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-TagihYuk-Event' => $delivery->event,
                    'X-TagihYuk-Event-Id' => $delivery->event_id,
                    'X-TagihYuk-Timestamp' => $timestamp,
                    'X-TagihYuk-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (\Throwable $e) {
            $delivery->update([
                'status' => WebhookDelivery::STATUS_FAILED,
                'last_error' => $e->getMessage(),
            ]);
            throw $e; // biarkan queue retry dengan backoff
        }

        if ($response->successful()) {
            $delivery->update([
                'status' => WebhookDelivery::STATUS_SENT,
                'http_status' => $response->status(),
                'response' => mb_substr($response->body(), 0, 1000),
                'last_error' => null,
                'sent_at' => now(),
            ]);
            return;
        }

        $delivery->update([
            'status' => WebhookDelivery::STATUS_FAILED,
            'http_status' => $response->status(),
            'response' => mb_substr($response->body(), 0, 1000),
            'last_error' => 'n8n membalas HTTP '.$response->status(),
        ]);
        throw new \RuntimeException('Webhook n8n gagal: HTTP '.$response->status());
    }
}
