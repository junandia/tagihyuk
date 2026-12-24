@extends('layouts.app')@section('title','Dashboard')@section('content')
<h1>Dashboard</h1>
<div class="grid3">
 <div class="card stat"><span>Total piutang</span><strong>Rp{{ number_format($piutang,0,',','.') }}</strong></div>
 <div class="card stat"><span>Invoice jatuh tempo</span><strong>{{ $jatuhTempo }}</strong></div>
 <div class="card stat"><span>Pembayaran masuk bulan ini</span><strong>Rp{{ number_format($lunasBulanIni,0,',','.') }}</strong></div>
</div>
<div class="card"><div class="row between"><h2>Invoice terbaru</h2><a class="btn" href="{{ route('invoices.create') }}">+ Invoice baru</a></div>
@include('invoices._table',['invoices'=>$terbaru])</div>
@endsection
