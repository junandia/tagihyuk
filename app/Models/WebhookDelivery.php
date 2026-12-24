<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class WebhookDelivery extends Model {
    public const STATUS_PENDING='pending', STATUS_SENT='sent', STATUS_FAILED='failed', STATUS_SKIPPED='skipped';
    protected $fillable=['invoice_id','event','event_id','dedupe_key','payload','status',
        'http_status','response','attempts','last_error','sent_at'];
    protected function casts(): array { return ['payload'=>'array','sent_at'=>'datetime']; }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function getStatusLabelAttribute(): string {
        return ['pending'=>'Menunggu','sent'=>'Terkirim','failed'=>'Gagal','skipped'=>'Dilewati'][$this->status] ?? $this->status;
    }
}
