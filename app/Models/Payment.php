<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Payment extends Model {
    use HasFactory;
    protected $fillable=['user_id','invoice_id','amount','paid_at','method','note','idempotency_key'];
    protected function casts(): array { return ['paid_at'=>'date']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function getMethodLabelAttribute(): string { return ['cash'=>'Tunai','transfer'=>'Transfer bank','qris'=>'QRIS','other'=>'Lainnya'][$this->method] ?? $this->method; }
}
