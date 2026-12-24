<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>{{ $invoice->number }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}"></head><body class="printbody">
<div class="printsheet">
<div class="row between"><div>
@if($invoice->user->logo_path)<img src="{{ asset('storage/'.$invoice->user->logo_path) }}" style="max-height:56px" alt="">@endif
<h1>{{ $invoice->user->business_name ?: $invoice->user->name }}</h1>
<p>{{ $invoice->user->business_address }}<br>{{ $invoice->user->business_phone }} · {{ $invoice->user->email }}</p></div>
<div class="right"><h2>INVOICE</h2><p>{{ $invoice->number }}<br>Terbit {{ $invoice->issue_date->format('d-m-Y') }}<br>Jatuh tempo {{ $invoice->due_date->format('d-m-Y') }}<br>Status: {{ $invoice->status_label }}</p></div></div>
<p><strong>Tagihan untuk:</strong><br>{{ $invoice->customer->name }}<br>{{ $invoice->customer->address }}<br>{{ $invoice->customer->email }} · {{ $invoice->customer->phone }}</p>
<table><thead><tr><th>Deskripsi</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Jumlah</th></tr></thead><tbody>
@foreach($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="num">{{ $item->quantity }}</td>
<td class="num">Rp{{ number_format($item->unit_price,0,',','.') }}</td><td class="num">Rp{{ number_format($item->amount,0,',','.') }}</td></tr>@endforeach
</tbody></table>
<table class="totals">
<tr><td>Subtotal</td><td class="num">Rp{{ number_format($invoice->subtotal,0,',','.') }}</td></tr>
@if($invoice->discount_amount)<tr><td>Diskon</td><td class="num">−Rp{{ number_format($invoice->discount_amount,0,',','.') }}</td></tr>@endif
@if($invoice->tax_amount)<tr><td>Pajak {{ $invoice->tax_percent }}%</td><td class="num">Rp{{ number_format($invoice->tax_amount,0,',','.') }}</td></tr>@endif
<tr class="grand"><td>Total</td><td class="num">Rp{{ number_format($invoice->total,0,',','.') }}</td></tr>
<tr><td>Sudah dibayar</td><td class="num">Rp{{ number_format($invoice->amount_paid,0,',','.') }}</td></tr>
<tr class="grand"><td>Sisa tagihan</td><td class="num">Rp{{ number_format($invoice->balance,0,',','.') }}</td></tr></table>
@if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
<p class="muted">Terima kasih atas kepercayaan Anda.</p>
<button class="btn noprint" onclick="window.print()">Cetak / simpan PDF</button>
</div></body></html>
