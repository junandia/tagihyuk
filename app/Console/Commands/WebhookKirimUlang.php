<?php
namespace App\Console\Commands;
use App\Jobs\SendWebhookDelivery;
use App\Models\WebhookDelivery;
use Illuminate\Console\Command;

class WebhookKirimUlang extends Command {
    protected $signature = 'tagihyuk:webhook-kirim-ulang {--limit=100}';
    protected $description = 'Jadwalkan ulang pengiriman webhook n8n yang pending/gagal (maks 5 percobaan)';

    public function handle(): int {
        $ids = WebhookDelivery::whereIn('status', [WebhookDelivery::STATUS_PENDING, WebhookDelivery::STATUS_FAILED])
            ->where('attempts', '<', 5)
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->pluck('id');
        foreach ($ids as $id) {
            try {
                SendWebhookDelivery::dispatch($id);
            } catch (\Throwable) {
                // Kegagalan tercatat di webhook_deliveries; lanjutkan berikutnya.
            }
        }
        $this->info("Dijadwalkan ulang: {$ids->count()}");
        return self::SUCCESS;
    }
}
