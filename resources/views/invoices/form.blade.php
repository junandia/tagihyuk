@extends('layouts.app')@section('title','Invoice')@section('content')
<h1>{{ $invoice->exists ? 'Edit invoice '.$invoice->number : 'Invoice baru' }}</h1><div class="card">
<form method="post" action="{{ $invoice->exists ? route('invoices.update',$invoice) : route('invoices.store') }}">@csrf
@if($invoice->exists)@method('PUT')@endif
<label>Pelanggan<select name="customer_id" required><option value="">— pilih —</option>
@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id',$invoice->customer_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
<div class="grid2">
<label>Tanggal terbit<input type="date" name="issue_date" value="{{ old('issue_date', optional($invoice->issue_date)->format('Y-m-d')) }}" required></label>
<label>Jatuh tempo<input type="date" name="due_date" value="{{ old('due_date', optional($invoice->due_date)->format('Y-m-d')) }}" required></label>
</div>
<h2>Item</h2>
<table id="items"><thead><tr><th>Deskripsi</th><th>Qty</th><th>Harga satuan (Rp)</th><th></th></tr></thead><tbody>
@php $rows=old('items', $invoice->exists ? $invoice->items->map(fn($i)=>['description'=>$i->description,'quantity'=>$i->quantity,'unit_price'=>$i->unit_price])->all() : [['description'=>'','quantity'=>1,'unit_price'=>0]]); @endphp
@foreach($rows as $i=>$row)<tr class="itemrow">
<td><input name="items[{{ $i }}][description]" value="{{ $row['description'] }}" required></td>
<td><input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] }}" required></td>
<td><input type="number" min="0" step="1" name="items[{{ $i }}][unit_price]" value="{{ $row['unit_price'] }}" required></td>
<td><button type="button" class="btn alt small" onclick="this.closest('tr').remove()">Hapus</button></td></tr>@endforeach
</tbody></table>
<button type="button" class="btn alt" id="additem">+ Tambah item</button>
<div class="grid3">
<label>Diskon<select name="discount_type">
@foreach(['none'=>'Tidak ada','percent'=>'Persen (%)','fixed'=>'Nominal (Rp)'] as $v=>$l)
<option value="{{ $v }}" @selected(old('discount_type',$invoice->discount_type)===$v)>{{ $l }}</option>@endforeach</select></label>
<label>Nilai diskon<input type="number" min="0" step="1" name="discount_value" value="{{ old('discount_value',$invoice->discount_value ?? 0) }}" required></label>
<label>Pajak (%)<input type="number" min="0" max="100" step="1" name="tax_percent" value="{{ old('tax_percent',$invoice->tax_percent ?? 0) }}" required></label>
</div>
<label>Catatan<textarea name="notes" rows="2">{{ old('notes',$invoice->notes) }}</textarea></label>
<button class="btn" type="submit">Simpan draft</button> <a href="{{ route('invoices.index') }}">Batal</a></form></div>
<script>
document.getElementById('additem').addEventListener('click',function(){
 var tb=document.querySelector('#items tbody');var i=tb.rows.length;
 var tr=document.createElement('tr');tr.className='itemrow';
 tr.innerHTML='<td><input name="items['+i+'][description]" required></td><td><input type="number" min="1" name="items['+i+'][quantity]" value="1" required></td><td><input type="number" min="0" step="1" name="items['+i+'][unit_price]" value="0" required></td><td><button type="button" class="btn alt small" onclick="this.closest(\'tr\').remove()">Hapus</button></td>';
 tb.appendChild(tr);});
</script>
@endsection
