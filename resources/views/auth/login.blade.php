@extends('layouts.app')
@section('title','Login')
@section('content')
<div class="card authcard">
<h1>Masuk ke TagihYuk</h1>
<form method="post" action="{{ route('login') }}">@csrf
<label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
<label>Password<input type="password" name="password" required></label>
<label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
<button class="btn" type="submit">Masuk</button></form>
<p><a href="{{ route('password.request') }}">Lupa password?</a> · Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
</div>
@endsection
