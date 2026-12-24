<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CustomerTest extends TestCase {
    use RefreshDatabase;
    public function test_crud_pelanggan_sendiri(): void {
        $user=User::factory()->create();
        $this->actingAs($user)->post('/customers',['name'=>'PT Contoh','email'=>'pt@contoh.local'])
            ->assertRedirect();
        $customer=Customer::firstOrFail();
        $this->actingAs($user)->get('/customers')->assertOk()->assertSee('PT Contoh');
        $this->actingAs($user)->put("/customers/{$customer->id}",['name'=>'PT Contoh Baru'])->assertRedirect();
        $this->assertSame('PT Contoh Baru',$customer->fresh()->name);
        $this->actingAs($user)->delete("/customers/{$customer->id}")->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted($customer);
    }
    public function test_pelanggan_user_lain_tidak_bisa_diakses(): void {
        $owner=User::factory()->create(); $other=User::factory()->create();
        $customer=Customer::factory()->create(['user_id'=>$owner->id,'name'=>'Rahasia Owner']);
        $this->actingAs($other)->get("/customers/{$customer->id}")->assertForbidden();
        $this->actingAs($other)->get("/customers/{$customer->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/customers/{$customer->id}",['name'=>'Dibajak'])->assertForbidden();
        $this->actingAs($other)->delete("/customers/{$customer->id}")->assertForbidden();
        $this->actingAs($other)->get('/customers')->assertOk()->assertDontSee('Rahasia Owner');
        $this->assertSame('Rahasia Owner',$customer->fresh()->name);
    }
    public function test_pencarian_hanya_data_sendiri(): void {
        $a=User::factory()->create(); $b=User::factory()->create();
        Customer::factory()->create(['user_id'=>$a->id,'name'=>'Sama Nama A']);
        Customer::factory()->create(['user_id'=>$b->id,'name'=>'Sama Nama B']);
        $this->actingAs($a)->get('/customers?q=Sama')->assertOk()
            ->assertSee('Sama Nama A')->assertDontSee('Sama Nama B');
    }
}
