<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Invoice extends Model {
    use HasFactory, SoftDeletes;
    public const STATUS_DRAFT='draft', STATUS_SENT='sent', STATUS_PARTIAL='partial', STATUS_PAID='paid';
    protected $fillable=['user_id','customer_id','number','issue_date','due_date','status','discount_type','discount_value','tax_percent','subtotal','discount_amount','tax_amount','total','amount_paid','notes','sent_at','paid_at'];
    protected function casts(): array { return ['issue_date'=>'date','due_date'=>'date','sent_at'=>'datetime','paid_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class)->orderBy('sort')->orderBy('id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->orderByDesc('paid_at')->orderByDesc('id'); }
    public function webhookDeliveries(): HasMany { return $this->hasMany(WebhookDelivery::class)->latest('id'); }
    public function auditLogs(): MorphMany { return $this->morphMany(AuditLog::class,'auditable')->latest(); }
    public function getBalanceAttribute(): int { return max(0, $this->total - $this->amount_paid); }
    public function getIsOverdueAttribute(): bool { return in_array($this->status,[self::STATUS_SENT,self::STATUS_PARTIAL],true) && $this->due_date->isPast(); }
    public function getStatusLabelAttribute(): string {
        if ($this->is_overdue) return 'Jatuh tempo';
        return ['draft'=>'Draft','sent'=>'Terkirim','partial'=>'Sebagian','paid'=>'Lunas'][$this->status] ?? $this->status;
    }
}
