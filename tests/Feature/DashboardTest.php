<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class DashboardTest extends TestCase {
    use RefreshDatabase;
    public function test_dashboard_hanya_menghitung_data_sendiri(): void {
        $a=User::factory()->create(); $b=User::factory()->create();
        $ca=Customer::factory()->create(['user_id'=>$a->id]);
        $cb=Customer::factory()->create(['user_id'=>$b->id]);
        $mine=Invoice::factory()->sent()->create(['user_id'=>$a->id,'customer_id'=>$ca->id,
            'number'=>'INV/MILIK-SAYA','total'=>1000000,'amount_paid'=>250000,'due_date'=>now()->subDay()]);
        Invoice::factory()->sent()->create(['user_id'=>$b->id,'customer_id'=>$cb->id,
            'number'=>'INV/MILIK-LAIN','total'=>9000000,'due_date'=>now()->subDay()]);
        Payment::factory()->create(['user_id'=>$a->id,'invoice_id'=>$mine->id,'amount'=>250000,'paid_at'=>now()]);
        $this->actingAs($a)->get('/dashboard')->assertOk()
            ->assertSee('750.000')->assertSee('INV/MILIK-SAYA')->assertDontSee('INV/MILIK-LAIN');
    }
}
