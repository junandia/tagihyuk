<?php
namespace Database\Factories;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
class PaymentFactory extends Factory {
    public function definition(): array {
        return ['invoice_id'=>Invoice::factory(),
            'user_id'=>fn(array $a)=>Invoice::find($a['invoice_id'])->user_id,
            'amount'=>50000,'paid_at'=>now(),'method'=>'transfer',
            'idempotency_key'=>(string)Str::uuid()];
    }
}
