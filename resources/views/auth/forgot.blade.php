@extends('layouts.app')
@section('title','Lupa Password')
@section('content')
<div class="card authcard">
<h1>Lupa password</h1>
<form method="post" action="{{ route('password.email') }}">@csrf
<label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
<button class="btn" type="submit">Kirim tautan reset</button></form>
<p><a href="{{ route('login') }}">Kembali masuk</a></p>
</div>
@endsection
