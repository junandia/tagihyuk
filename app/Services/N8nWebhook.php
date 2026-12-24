<?php
namespace App\Services;
use App\Jobs\SendWebhookDelivery;
use App\Models\Invoice;
use App\Models\InvoiceAccessToken;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pengirim event invoice ke n8n (lihat docs/WEBHOOK-N8N.md untuk kontraknya).
 * Event selalu dicatat di webhook_deliveries lebih dulu; pengiriman HTTP
 * berjalan lewat queue job agar kegagalan n8n tidak menggagalkan transaksi
 * invoice/pembayaran. Bila N8N_WEBHOOK_URL/N8N_WEBHOOK_SECRET kosong, event
 * tetap tercatat berstatus pending dan bisa dikirim ulang nanti.
 */
class N8nWebhook {
    public const EVENT_DIBUAT='invoice.dibuat';
    public const EVENT_TERKIRIM='invoice.terkirim';
    public const EVENT_LUNAS='invoice.lunas';
    public const EVENT_JATUH_TEMPO='invoice.jatuh_tempo';

    public static function dispatch(Invoice $invoice, string $event, ?string $dedupeKey=null, array $extra=[]): ?WebhookDelivery {
        try {
            if ($dedupeKey !== null) {
                $existing = WebhookDelivery::where('dedupe_key', $dedupeKey)->first();
                if ($existing) return $existing;
            }
            $invoice->loadMissing(['customer','user']);
            $delivery = WebhookDelivery::create([
                'invoice_id' => $invoice->id,
                'event' => $event,
                'event_id' => (string) Str::uuid(),
                'dedupe_key' => $dedupeKey,
                'payload' => self::payload($invoice, $event, $extra),
                'status' => WebhookDelivery::STATUS_PENDING,
            ]);
            // event_id harus sama di payload dan kolom; payload dibuat sebelum
            // baris ada, jadi sisipkan lalu simpan ulang sekali.
            $payload = $delivery->payload;
            $payload['event_id'] = $delivery->event_id;
            $delivery->update(['payload' => $payload]);

            SendWebhookDelivery::dispatch($delivery->id);
            return $delivery;
        } catch (\Throwable $e) {
            // Webhook tidak boleh menggagalkan alur utama. Kegagalan job di
            // queue database ditangani retry job; di sini cukup dicatat.
            Log::warning('Webhook n8n gagal dijadwalkan', [
                'invoice_id' => $invoice->id, 'event' => $event, 'error' => $e->getMessage(),
            ]);
            return WebhookDelivery::where('invoice_id', $invoice->id)
                ->where('event', $event)->latest('id')->first();
        }
    }

    public static function payload(Invoice $invoice, string $event, array $extra=[]): array {
        $token = InvoiceAccessToken::issue($invoice);
        return array_merge([
            'event' => $event,
            'event_id' => null, // diisi dari kolom event_id saat baris dibuat
            'timestamp' => now()->toIso8601String(),
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status,
                'total' => (int) $invoice->total,
                'sisa' => (int) $invoice->balance,
                'currency' => 'IDR',
                'issue_date' => $invoice->issue_date->toDateString(),
                'due_date' => $invoice->due_date->toDateString(),
                'public_url' => route('invoices.public', ['token' => $token]),
            ],
            'customer' => [
                'name' => $invoice->customer->name,
                'whatsapp' => self::normalizePhone($invoice->customer->phone),
                'email' => $invoice->customer->email ?: null,
            ],
            'business' => [
                'name' => $invoice->user->business_name ?: $invoice->user->name,
            ],
        ], $extra);
    }

    /**
     * Normalisasi nomor Indonesia ke format internasional 62...
     * 0812... -> 62812..., +62 812... -> 62812..., 812... -> 62812...
     * Bila hasilnya tidak masuk akal sebagai nomor Indonesia, kembalikan
     * nilai aslinya apa adanya agar n8n/operator bisa menilai sendiri.
     */
    public static function normalizePhone(?string $phone): ?string {
        if ($phone === null || trim($phone) === '') return null;
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }
        return preg_match('/^62\d{8,13}$/', $digits) ? $digits : trim($phone);
    }
}
