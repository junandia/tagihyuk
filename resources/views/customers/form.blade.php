@extends('layouts.app')@section('title','Pelanggan')@section('content')
<h1>{{ $customer->exists ? 'Edit pelanggan' : 'Pelanggan baru' }}</h1><div class="card">
<form method="post" action="{{ $customer->exists ? route('customers.update',$customer) : route('customers.store') }}">@csrf
@if($customer->exists)@method('PUT')@endif
<label>Nama<input name="name" value="{{ old('name',$customer->name) }}" required autofocus></label>
<label>Email<input type="email" name="email" value="{{ old('email',$customer->email) }}"></label>
<label>Telepon<input name="phone" value="{{ old('phone',$customer->phone) }}"></label>
<label>Alamat<textarea name="address" rows="3">{{ old('address',$customer->address) }}</textarea></label>
<label>Catatan<textarea name="notes" rows="2">{{ old('notes',$customer->notes) }}</textarea></label>
<button class="btn" type="submit">Simpan</button> <a href="{{ route('customers.index') }}">Batal</a></form></div>
@endsection
