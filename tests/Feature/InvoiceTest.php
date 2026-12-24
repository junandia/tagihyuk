<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class InvoiceTest extends TestCase {
    use RefreshDatabase;
    private function payload(Customer $c, array $over=[]): array {
        return array_merge([
            'customer_id'=>$c->id,'issue_date'=>now()->toDateString(),'due_date'=>now()->addDays(14)->toDateString(),
            'discount_type'=>'percent','discount_value'=>10,'tax_percent'=>11,
            'items'=>[['description'=>'Jasa','quantity'=>2,'unit_price'=>500000]],
        ],$over);
    }
    public function test_buat_invoice_total_dihitung_server_dan_nomor_unik_berurutan(): void {
        $user=User::factory()->create();
        $customer=Customer::factory()->create(['user_id'=>$user->id]);
        $this->actingAs($user)->post('/invoices',$this->payload($customer))->assertRedirect();
        $this->actingAs($user)->post('/invoices',$this->payload($customer))->assertRedirect();
        [$a,$b]=Invoice::orderBy('id')->get();
        // subtotal 1.000.000 - diskon 100.000 + pajak 99.000 = 999.000
        $this->assertSame(999000,$a->total);
        $this->assertSame('draft',$a->status);
        $this->assertNotSame($a->number,$b->number);
        $this->assertStringEndsWith('/0001',$a->number);
        $this->assertStringEndsWith('/0002',$b->number);
        $this->assertDatabaseHas('audit_logs',['auditable_id'=>$a->id,'action'=>'created']);
    }
    public function test_nomor_invoice_terpisah_per_pemilik(): void {
        $a=User::factory()->create(); $b=User::factory()->create();
        $ca=Customer::factory()->create(['user_id'=>$a->id]);
        $cb=Customer::factory()->create(['user_id'=>$b->id]);
        $this->actingAs($a)->post('/invoices',$this->payload($ca));
        $this->actingAs($b)->post('/invoices',$this->payload($cb));
        $numbers=Invoice::pluck('number');
        $this->assertCount(2,$numbers);
        $this->assertTrue($numbers->every(fn($n)=>str_ends_with($n,'/0001')));
    }
    public function test_invoice_user_lain_tidak_bisa_diakses_atau_dibuat_untuk_pelanggan_lain(): void {
        $owner=User::factory()->create(); $other=User::factory()->create();
        $customer=Customer::factory()->create(['user_id'=>$owner->id]);
        $invoice=Invoice::factory()->create(['user_id'=>$owner->id,'customer_id'=>$customer->id]);
        $this->actingAs($other)->get("/invoices/{$invoice->id}")->assertForbidden();
        $this->actingAs($other)->get("/invoices/{$invoice->id}/print")->assertForbidden();
        $this->actingAs($other)->get("/invoices/{$invoice->id}/edit")->assertForbidden();
        $this->actingAs($other)->delete("/invoices/{$invoice->id}")->assertForbidden();
        $this->actingAs($other)->post("/invoices/{$invoice->id}/mark-sent")->assertForbidden();
        $this->actingAs($other)->post('/invoices',$this->payload($customer))->assertSessionHasErrors('customer_id');
        $this->actingAs($other)->get('/invoices')->assertOk()->assertDontSee($invoice->number);
    }
    public function test_transisi_status_dan_invoice_terkirim_tidak_bisa_diedit(): void {
        $user=User::factory()->create();
        $customer=Customer::factory()->create(['user_id'=>$user->id]);
        $this->actingAs($user)->post('/invoices',$this->payload($customer));
        $invoice=Invoice::firstOrFail();
        $this->actingAs($user)->put("/invoices/{$invoice->id}",
            $this->payload($customer,['items'=>[['description'=>'Jasa revisi','quantity'=>1,'unit_price'=>100000]]]))
            ->assertRedirect();
        $this->assertSame(99900,$invoice->fresh()->total); // 100.000-10.000+9.900
        $this->actingAs($user)->post("/invoices/{$invoice->id}/mark-sent")->assertRedirect();
        $this->assertSame('sent',$invoice->fresh()->status);
        $this->actingAs($user)->get("/invoices/{$invoice->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/invoices/{$invoice->id}",$this->payload($customer))->assertForbidden();
        $this->actingAs($user)->delete("/invoices/{$invoice->id}")->assertForbidden();
        $this->actingAs($user)->post("/invoices/{$invoice->id}/mark-sent")->assertForbidden();
    }
    public function test_halaman_cetak_menampilkan_data_usaha_dan_sisa(): void {
        $user=User::factory()->create(['business_name'=>'Usaha Cetak']);
        $customer=Customer::factory()->create(['user_id'=>$user->id,'name'=>'Pelanggan Cetak']);
        $invoice=Invoice::factory()->sent()->create(['user_id'=>$user->id,'customer_id'=>$customer->id,'total'=>250000]);
        $this->actingAs($user)->get("/invoices/{$invoice->id}/print")->assertOk()
            ->assertSee('Usaha Cetak')->assertSee('Pelanggan Cetak')->assertSee('250.000');
    }
}
