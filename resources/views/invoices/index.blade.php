@extends('layouts.app')@section('title','Invoice')@section('content')
<div class="row between"><h1>Invoice</h1><a class="btn" href="{{ route('invoices.create') }}">+ Invoice baru</a></div>
<form method="get" class="row"><input name="q" value="{{ request('q') }}" placeholder="Cari nomor/pelanggan">
<select name="status"><option value="">Semua status</option>
@foreach(['draft'=>'Draft','sent'=>'Terkirim','partial'=>'Sebagian','paid'=>'Lunas','overdue'=>'Jatuh tempo'] as $v=>$l)
<option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>@endforeach</select>
<button class="btn alt" type="submit">Filter</button></form>
<div class="card">@include('invoices._table'){{ $invoices->links() }}</div>
@endsection
