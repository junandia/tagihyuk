<?php
namespace Database\Factories;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class InvoiceFactory extends Factory {
    public function definition(): array {
        return ['user_id'=>User::factory(),
            'customer_id'=>fn(array $a)=>Customer::factory()->create(['user_id'=>$a['user_id']])->id,
            'number'=>'INV/'.fake()->unique()->numerify('2026/12/####'),
            'issue_date'=>now(),'due_date'=>now()->addDays(14),'status'=>'draft',
            'subtotal'=>100000,'total'=>100000];
    }
    public function sent(): static { return $this->state(fn()=>['status'=>'sent','sent_at'=>now()]); }
}
