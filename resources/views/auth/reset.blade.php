@extends('layouts.app')
@section('title','Reset Password')
@section('content')
<div class="card authcard">
<h1>Password baru</h1>
<form method="post" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>Email<input type="email" name="email" value="{{ old('email', request('email')) }}" required></label>
<label>Password baru<input type="password" name="password" required></label>
<label>Ulangi password<input type="password" name="password_confirmation" required></label>
<button class="btn" type="submit">Simpan password</button></form>
</div>
@endsection
