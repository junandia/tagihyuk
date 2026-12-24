@extends('layouts.app')
@section('title','Daftar')
@section('content')
<div class="card authcard">
<h1>Daftar TagihYuk</h1>
<form method="post" action="{{ route('register') }}">@csrf
<label>Nama Anda<input name="name" value="{{ old('name') }}" required autofocus></label>
<label>Nama usaha<input name="business_name" value="{{ old('business_name') }}"></label>
<label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
<label>Password<input type="password" name="password" required></label>
<label>Ulangi password<input type="password" name="password_confirmation" required></label>
<button class="btn" type="submit">Buat akun</button></form>
<p>Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
