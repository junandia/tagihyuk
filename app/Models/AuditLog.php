<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
class AuditLog extends Model {
    protected $fillable=['user_id','auditable_type','auditable_id','action','description','properties','ip_address'];
    protected function casts(): array { return ['properties'=>'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function auditable(): MorphTo { return $this->morphTo(); }
    public static function record(Model $auditable, string $action, string $description, array $properties=[]): void {
        static::create([
            'user_id'=>auth()->id(),
            'auditable_type'=>$auditable::class,
            'auditable_id'=>$auditable->getKey(),
            'action'=>$action,'description'=>$description,'properties'=>$properties ?: null,
            'ip_address'=>request()?->ip(),
        ]);
    }
}
