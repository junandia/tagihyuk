<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AuthTest extends TestCase {
    use RefreshDatabase;
    public function test_guest_dialihkan_ke_login(): void {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/invoices')->assertRedirect('/login');
        $this->get('/customers')->assertRedirect('/login');
    }
    public function test_registrasi_lalu_masuk_dashboard(): void {
        $this->post('/register',['name'=>'Budi','business_name'=>'Usaha Budi','email'=>'budi@contoh.local',
            'password'=>'password-rahasia','password_confirmation'=>'password-rahasia'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Total piutang');
    }
    public function test_login_dan_logout(): void {
        $user=User::factory()->create(['email'=>'a@contoh.local']);
        $this->post('/login',['email'=>'a@contoh.local','password'=>'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
    public function test_login_salah_ditolak(): void {
        User::factory()->create(['email'=>'a@contoh.local']);
        $this->post('/login',['email'=>'a@contoh.local','password'=>'salah-sekali'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_profil_usaha_tersimpan(): void {
        $user=User::factory()->create();
        $this->actingAs($user)->put('/profile',['name'=>'Budi','business_name'=>'Budi Jaya',
            'business_address'=>'Jl. Satu','business_phone'=>'0812'])->assertRedirect();
        $this->assertSame('Budi Jaya',$user->fresh()->business_name);
    }
}
