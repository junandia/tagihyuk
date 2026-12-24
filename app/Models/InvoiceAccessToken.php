<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
class InvoiceAccessToken extends Model {
    protected $fillable=['invoice_id','token_hash','expires_at'];
    protected function casts(): array { return ['expires_at'=>'datetime']; }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }

    /** Buat token baru untuk invoice; kembalikan token mentah (hanya sekali ini terlihat). */
    public static function issue(Invoice $invoice): string {
        $raw = Str::random(64);
        self::create([
            'invoice_id' => $invoice->id,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addDays((int) config('services.n8n.public_link_days', 30)),
        ]);
        return $raw;
    }

    /** Cari token mentah yang masih berlaku; null bila salah/kedaluwarsa. */
    public static function findValid(string $raw): ?self {
        return self::where('token_hash', hash('sha256', $raw))
            ->where('expires_at', '>', now())
            ->first();
    }
}
