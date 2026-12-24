<?php
namespace Database\Factories;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
class InvoiceItemFactory extends Factory {
    public function definition(): array {
        return ['invoice_id'=>Invoice::factory(),'description'=>fake()->words(3,true),
            'quantity'=>1,'unit_price'=>100000,'amount'=>100000];
    }
}
