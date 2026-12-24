@extends('layouts.app')@section('title',$customer->name)@section('content')
<div class="row between"><h1>{{ $customer->name }}</h1><span>
<a class="btn alt" href="{{ route('customers.edit',$customer) }}">Edit</a>
<form method="post" action="{{ route('customers.destroy',$customer) }}" class="inline" onsubmit="return confirm('Hapus pelanggan ini?')">@csrf @method('DELETE')<button class="btn danger" type="submit">Hapus</button></form></span></div>
<div class="card"><p>{{ $customer->email }} · {{ $customer->phone }}</p><p>{{ $customer->address }}</p><p>{{ $customer->notes }}</p></div>
<div class="card"><h2>Invoice pelanggan ini</h2>@include('invoices._table',['invoices'=>$customer->invoices])</div>
@endsection
