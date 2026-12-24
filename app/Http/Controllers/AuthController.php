<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
class AuthController extends Controller {
    public function showLogin() { return view('auth.login'); }
    public function login(Request $request) {
        $credentials=$request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email'=>'Email atau password salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }
    public function showRegister() { return view('auth.register'); }
    public function register(Request $request) {
        $data=$request->validate([
            'name'=>['required','string','max:100'],
            'business_name'=>['nullable','string','max:150'],
            'email'=>['required','email','max:150','unique:users,email'],
            'password'=>['required','confirmed',PasswordRule::min(8)],
        ]);
        $user=User::create(['name'=>$data['name'],'business_name'=>$data['business_name'] ?? null,
            'email'=>$data['email'],'password'=>Hash::make($data['password'])]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success','Selamat datang di TagihYuk. Lengkapi profil usaha Anda.');
    }
    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
    public function showForgot() { return view('auth.forgot'); }
    public function sendResetLink(Request $request) {
        $request->validate(['email'=>['required','email']]);
        Password::sendResetLink($request->only('email'));
        return back()->with('success','Bila email terdaftar, tautan reset password sudah dikirim.');
    }
    public function showReset(string $token) { return view('auth.reset',['token'=>$token]); }
    public function reset(Request $request) {
        $request->validate(['token'=>['required'],'email'=>['required','email'],
            'password'=>['required','confirmed',PasswordRule::min(8)]]);
        $status=Password::reset($request->only('email','password','password_confirmation','token'),
            function (User $user, string $password) { $user->forceFill(['password'=>Hash::make($password)])->save(); });
        return $status===Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success','Password berhasil diubah, silakan login.')
            : back()->withErrors(['email'=>'Tautan reset tidak valid atau kedaluwarsa.']);
    }
}
