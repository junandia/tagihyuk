<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class PaymentTest extends TestCase {
    use RefreshDatabase;
    private function sentInvoice(User $user, int $total=1000000): Invoice {
        $customer=Customer::factory()->create(['user_id'=>$user->id]);
        return Invoice::factory()->sent()->create(['user_id'=>$user->id,'customer_id'=>$customer->id,
            'subtotal'=>$total,'total'=>$total]);
    }
    private function pay(User $user, Invoice $invoice, int $amount, ?string $key=null) {
        return $this->actingAs($user)->post("/invoices/{$invoice->id}/payments",[
            'amount'=>$amount,'paid_at'=>now()->toDateString(),'method'=>'transfer',
            'idempotency_key'=>$key ?? (string)Str::uuid()]);
    }
    public function test_pembayaran_sebagian_lalu_lunas(): void {
        $user=User::factory()->create(); $invoice=$this->sentInvoice($user);
        $this->pay($user,$invoice,400000)->assertRedirect();
        $invoice->refresh();
        $this->assertSame('partial',$invoice->status);
        $this->assertSame(600000,$invoice->balance);
        $this->pay($user,$invoice,600000)->assertRedirect();
        $invoice->refresh();
        $this->assertSame('paid',$invoice->status);
        $this->assertSame(0,$invoice->balance);
        $this->assertNotNull($invoice->paid_at);
        $this->assertDatabaseHas('audit_logs',['auditable_id'=>$invoice->id,'action'=>'payment']);
    }
    public function test_pembayaran_melebihi_sisa_ditolak(): void {
        $user=User::factory()->create(); $invoice=$this->sentInvoice($user,500000);
        $this->pay($user,$invoice,500001)->assertSessionHasErrors('amount');
        $this->assertSame(0,Payment::count());
        $this->assertSame('sent',$invoice->fresh()->status);
    }
    public function test_pembayaran_draft_dan_lunas_ditolak(): void {
        $user=User::factory()->create();
        $customer=Customer::factory()->create(['user_id'=>$user->id]);
        $draft=Invoice::factory()->create(['user_id'=>$user->id,'customer_id'=>$customer->id,'total'=>100000]);
        $this->pay($user,$draft,100000)->assertSessionHasErrors('amount');
        $paid=$this->sentInvoice($user,100000);
        $this->pay($user,$paid,100000);
        $this->pay($user,$paid->fresh(),1000)->assertSessionHasErrors('amount');
        $this->assertSame(1,Payment::count());
    }
    public function test_submit_ganda_idempotency_key_sama_tidak_menggandakan(): void {
        $user=User::factory()->create(); $invoice=$this->sentInvoice($user);
        $key=(string)Str::uuid();
        $this->pay($user,$invoice,250000,$key)->assertRedirect();
        $this->pay($user,$invoice->fresh(),250000,$key)->assertRedirect();
        $this->assertSame(1,Payment::count());
        $this->assertSame(250000,$invoice->fresh()->amount_paid);
    }
    public function test_pembayaran_invoice_user_lain_ditolak(): void {
        $owner=User::factory()->create(); $other=User::factory()->create();
        $invoice=$this->sentInvoice($owner);
        $this->pay($other,$invoice,100000)->assertForbidden();
        $this->assertSame(0,Payment::count());
    }
}
