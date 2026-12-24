<?php
namespace App\Console\Commands;
use App\Models\Invoice;
use App\Services\N8nWebhook;
use Illuminate\Console\Command;

class WebhookJatuhTempo extends Command {
    protected $signature = 'tagihyuk:webhook-jatuh-tempo';
    protected $description = 'Kirim event invoice.jatuh_tempo ke n8n untuk tahap H-3, H-1, dan hari-H';

    public function handle(): int {
        $today = now('Asia/Jakarta')->startOfDay();
        $stages = [3 => 'H-3', 1 => 'H-1', 0 => 'Hari-H'];
        $sent = 0;
        foreach ($stages as $days => $label) {
            $dueDate = $today->copy()->addDays($days)->toDateString();
            Invoice::whereIn('status', [Invoice::STATUS_SENT, Invoice::STATUS_PARTIAL])
                ->whereDate('due_date', $dueDate)
                ->chunkById(100, function ($invoices) use ($label, $days, &$sent) {
                    foreach ($invoices as $invoice) {
                        // dedupe_key membuat command idempoten: jalan dua kali
                        // di hari yang sama tidak mengirim event dobel.
                        $before = \App\Models\WebhookDelivery::where(
                            'dedupe_key', "invoice.jatuh_tempo:{$invoice->id}:{$label}:{$invoice->due_date->toDateString()}"
                        )->exists();
                        N8nWebhook::dispatch($invoice, N8nWebhook::EVENT_JATUH_TEMPO,
                            "invoice.jatuh_tempo:{$invoice->id}:{$label}:{$invoice->due_date->toDateString()}",
                            ['tahap' => $label, 'hari_ke_jatuh_tempo' => $days]);
                        if (!$before) $sent++;
                    }
                });
        }
        $this->info("Event jatuh tempo baru: {$sent}");
        return self::SUCCESS;
    }
}
