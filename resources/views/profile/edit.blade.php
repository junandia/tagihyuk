@extends('layouts.app')@section('title','Profil Usaha')@section('content')
<h1>Profil usaha</h1><div class="card">
<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<label>Nama Anda<input name="name" value="{{ old('name',$user->name) }}" required></label>
<label>Nama usaha<input name="business_name" value="{{ old('business_name',$user->business_name) }}"></label>
<label>Alamat usaha<textarea name="business_address" rows="3">{{ old('business_address',$user->business_address) }}</textarea></label>
<label>Telepon usaha<input name="business_phone" value="{{ old('business_phone',$user->business_phone) }}"></label>
@if($user->logo_path)<p><img src="{{ asset('storage/'.$user->logo_path) }}" alt="Logo usaha" style="max-height:64px"></p>@endif
<label>Logo (png/jpg/webp, maks 2 MB)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
<button class="btn" type="submit">Simpan</button></form></div>
@endsection
