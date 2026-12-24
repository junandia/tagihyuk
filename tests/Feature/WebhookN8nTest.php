<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceAccessToken;
use App\Models\User;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookN8nTest extends TestCase {
    use RefreshDatabase;

    private function setupInvoice(array $customerOver=[], array $invoiceOver=[]): array {
        $user = User::factory()->create(['business_name'=>'Usaha Demo']);
        $customer = Customer::factory()->create(array_merge([
            'user_id'=>$user->id,'name'=>'Pelanggan Demo',
            'phone'=>'0812-3456-7890','email'=>'pelanggan@example.com',
        ], $customerOver));
        $invoice = Invoice::factory()->create(array_merge([
            'user_id'=>$user->id,'customer_id'=>$customer->id,'status'=>'draft',
            'total'=>999000,'amount_paid'=>0,'due_date'=>now()->addDays(14)->toDateString(),
        ], $invoiceOver));
        return [$user,$customer,$invoice];
    }

    private function configureN8n(): void {
        config(['services.n8n.webhook_url'=>'https://n8n.example.test/webhook/tagihyuk',
                'services.n8n.webhook_secret'=>'secret-test']);
    }

    public function test_event_terkirim_payload_dan_signature_benar(): void {
        $this->configureN8n();
        Http::fake(['n8n.example.test/*'=>Http::response(['ok'=>true],200)]);
        [$user,, $invoice] = $this->setupInvoice();

        $this->actingAs($user)->post("/invoices/{$invoice->id}/mark-sent")->assertRedirect();

        $delivery = WebhookDelivery::where('event','invoice.terkirim')->firstOrFail();
        $this->assertSame('sent', $delivery->status);
        $this->assertSame(200, $delivery->http_status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertNotNull($delivery->sent_at);

        Http::assertSent(function ($request) use ($delivery, $invoice) {
            $body = $request->body();
            $payload = json_decode($body, true);
            $timestamp = $request->header('X-TagihYuk-Timestamp')[0];
            $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, 'secret-test');
            return $request->header('X-TagihYuk-Signature')[0] === $expected
                && $request->header('X-TagihYuk-Event')[0] === 'invoice.terkirim'
                && $request->header('X-TagihYuk-Event-Id')[0] === $delivery->event_id
                && $payload['event'] === 'invoice.terkirim'
                && $payload['event_id'] === $delivery->event_id
                && $payload['invoice']['number'] === $invoice->number
                && $payload['invoice']['total'] === 999000
                && $payload['invoice']['currency'] === 'IDR'
                && $payload['invoice']['status'] === 'sent'
                && str_contains($payload['invoice']['public_url'], '/i/')
                && $payload['customer']['name'] === 'Pelanggan Demo'
                && $payload['customer']['whatsapp'] === '6281234567890'
                && $payload['customer']['email'] === 'pelanggan@example.com';
        });
    }

    public function test_event_dibuat_saat_invoice_baru_dan_pending_tanpa_konfigurasi(): void {
        config(['services.n8n.webhook_url'=>null,'services.n8n.webhook_secret'=>null]);
        Http::fake();
        $user = User::factory()->create();
        $customer = Customer::factory()->create(['user_id'=>$user->id,'phone'=>'081234567890','email'=>null]);

        $this->actingAs($user)->post('/invoices', [
            'customer_id'=>$customer->id,'issue_date'=>now()->toDateString(),
            'due_date'=>now()->addDays(14)->toDateString(),
            'discount_type'=>'none','discount_value'=>0,'tax_percent'=>0,
            'items'=>[['description'=>'Jasa','quantity'=>1,'unit_price'=>100000]],
        ])->assertRedirect();

        $delivery = WebhookDelivery::where('event','invoice.dibuat')->firstOrFail();
        $this->assertSame('pending', $delivery->status);
        $this->assertStringContainsString('belum diatur', $delivery->last_error);
        Http::assertNothingSent();
    }

    public function test_event_tanpa_kanal_dicatat_skipped_dan_tidak_dikirim(): void {
        $this->configureN8n();
        Http::fake();
        [$user,, $invoice] = $this->setupInvoice(['phone'=>null,'email'=>null]);

        $this->actingAs($user)->post("/invoices/{$invoice->id}/mark-sent")->assertRedirect();

        $delivery = WebhookDelivery::where('event','invoice.terkirim')->firstOrFail();
        $this->assertSame('skipped', $delivery->status);
        $this->assertStringContainsString('tidak punya nomor WhatsApp', $delivery->last_error);
        Http::assertNothingSent();
    }

    public function test_event_lunas_hanya_sekali(): void {
        $this->configureN8n();
        Http::fake(['n8n.example.test/*'=>Http::response([],200)]);
        [$user,, $invoice] = $this->setupInvoice([], ['status'=>'sent']);

        $pay = fn($key,$amount) => $this->actingAs($user)->post("/invoices/{$invoice->id}/payments", [
            'amount'=>$amount,'paid_at'=>now()->toDateString(),'method'=>'transfer','idempotency_key'=>$key,
        ]);
        $pay('k1', 400000)->assertRedirect();
        $this->assertSame(0, WebhookDelivery::where('event','invoice.lunas')->count());
        $pay('k2', 599000)->assertRedirect();
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(1, WebhookDelivery::where('event','invoice.lunas')->count());
        // Submit ulang pembayaran pelunasan tidak membuat event kedua.
        $pay('k2', 599000)->assertRedirect();
        $this->assertSame(1, WebhookDelivery::where('event','invoice.lunas')->count());
    }

    public function test_jatuh_tempo_idempoten_per_tahap(): void {
        $this->configureN8n();
        Http::fake(['n8n.example.test/*'=>Http::response([],200)]);
        $this->setupInvoice([], ['status'=>'sent','due_date'=>now('Asia/Jakarta')->addDays(3)->toDateString()]);
        $this->setupInvoice([], ['status'=>'partial','due_date'=>now('Asia/Jakarta')->toDateString()]);
        $this->setupInvoice([], ['status'=>'paid','due_date'=>now('Asia/Jakarta')->addDays(1)->toDateString()]);
        $this->setupInvoice([], ['status'=>'draft','due_date'=>now('Asia/Jakarta')->addDays(1)->toDateString()]);

        $this->artisan('tagihyuk:webhook-jatuh-tempo')->assertSuccessful();
        $this->artisan('tagihyuk:webhook-jatuh-tempo')->assertSuccessful();

        $deliveries = WebhookDelivery::where('event','invoice.jatuh_tempo')->get();
        $this->assertCount(2, $deliveries);
        $this->assertEqualsCanonicalizing(['H-3','Hari-H'],
            $deliveries->map(fn($d)=>$d->payload['tahap'])->all());
    }

    public function test_n8n_gagal_tercatat_dan_transaksi_tidak_gagal(): void {
        $this->configureN8n();
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            return $calls === 1 ? Http::response('boom',500) : Http::response([],200);
        });
        [$user,, $invoice] = $this->setupInvoice();

        $this->actingAs($user)->post("/invoices/{$invoice->id}/mark-sent")->assertRedirect();
        $this->assertSame('sent', $invoice->refresh()->status);

        $delivery = WebhookDelivery::where('event','invoice.terkirim')->firstOrFail();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame(500, $delivery->http_status);
        $this->assertNotEmpty($delivery->last_error);

        // Retry memakai event_id yang sama.
        $this->artisan('tagihyuk:webhook-kirim-ulang')->assertSuccessful();
        $delivery->refresh();
        $this->assertSame('sent', $delivery->status);
        Http::assertSent(fn($r)=>$r->header('X-TagihYuk-Event-Id')[0] === $delivery->event_id);
    }

    public function test_link_publik_bertoken_valid_kedaluwarsa_dan_salah(): void {
        [,, $invoice] = $this->setupInvoice();
        $raw = InvoiceAccessToken::issue($invoice);
        // Token mentah tidak tersimpan di DB.
        $this->assertDatabaseMissing('invoice_access_tokens', ['token_hash'=>$raw]);

        $this->get("/i/{$raw}")->assertOk()->assertSee($invoice->number)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/i/token-salah')->assertNotFound();

        InvoiceAccessToken::where('invoice_id',$invoice->id)
            ->update(['expires_at'=>now()->subDay()]);
        $this->get("/i/{$raw}")->assertNotFound();
    }

    public function test_riwayat_kirim_hanya_untuk_pemilik(): void {
        [$user,, $invoice] = $this->setupInvoice();
        WebhookDelivery::create([
            'invoice_id'=>$invoice->id,'event'=>'invoice.terkirim',
            'event_id'=>(string) \Illuminate\Support\Str::uuid(),
            'payload'=>['event'=>'invoice.terkirim'],'status'=>'sent','attempts'=>1,
        ]);
        $other = User::factory()->create();
        $this->actingAs($user)->get("/invoices/{$invoice->id}")
            ->assertOk()->assertSee('Riwayat kirim WhatsApp/email')->assertSee('invoice.terkirim');
        $this->actingAs($other)->get("/invoices/{$invoice->id}")->assertForbidden();
    }
}
