@extends('layouts.app')@section('title',$invoice->number)@section('content')
<div class="row between"><h1>{{ $invoice->number }} <span class="badge {{ $invoice->is_overdue ? 'overdue' : $invoice->status }}">{{ $invoice->status_label }}</span></h1>
<span><a class="btn alt" href="{{ route('invoices.print',$invoice) }}" target="_blank">Cetak</a>
@if($invoice->status==='draft')
<a class="btn alt" href="{{ route('invoices.edit',$invoice) }}">Edit</a>
<form method="post" action="{{ route('invoices.mark-sent',$invoice) }}" class="inline">@csrf<button class="btn" type="submit">Tandai terkirim</button></form>
<form method="post" action="{{ route('invoices.destroy',$invoice) }}" class="inline" onsubmit="return confirm('Hapus draft ini?')">@csrf @method('DELETE')<button class="btn danger" type="submit">Hapus</button></form>
@endif</span></div>
<div class="card">
<p><strong>{{ $invoice->customer->name }}</strong> · {{ $invoice->customer->email }} · {{ $invoice->customer->phone }}</p>
<p>Terbit {{ $invoice->issue_date->format('d-m-Y') }} · Jatuh tempo {{ $invoice->due_date->format('d-m-Y') }}</p>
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
<tr class="grand"><td>Sisa</td><td class="num">Rp{{ number_format($invoice->balance,0,',','.') }}</td></tr></table>
@if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif</div>

@if(in_array($invoice->status,['sent','partial']))
<div class="card"><h2>Catat pembayaran</h2>
<form method="post" action="{{ route('payments.store',$invoice) }}">@csrf
<input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="grid3">
<label>Jumlah (Rp)<input type="number" min="1" max="{{ $invoice->balance }}" step="1" name="amount" value="{{ $invoice->balance }}" required></label>
<label>Tanggal<input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" required></label>
<label>Metode<select name="method"><option value="transfer">Transfer bank</option><option value="cash">Tunai</option><option value="qris">QRIS</option><option value="other">Lainnya</option></select></label>
</div><label>Catatan<input name="note"></label>
<button class="btn" type="submit">Catat pembayaran</button></form></div>
@endif

<div class="card"><h2>Riwayat pembayaran</h2>
<table><thead><tr><th>Tanggal</th><th>Metode</th><th>Catatan</th><th class="num">Jumlah</th></tr></thead><tbody>
@forelse($invoice->payments as $p)<tr><td>{{ $p->paid_at->format('d-m-Y') }}</td><td>{{ $p->method_label }}</td><td>{{ $p->note }}</td>
<td class="num">Rp{{ number_format($p->amount,0,',','.') }}</td></tr>
@empty<tr><td colspan="4">Belum ada pembayaran.</td></tr>@endforelse</tbody></table></div>

<div class="card"><h2>Riwayat kirim WhatsApp/email (n8n)</h2>
<table><thead><tr><th>Waktu</th><th>Event</th><th>Status</th><th>Percobaan</th><th>Keterangan</th></tr></thead><tbody>
@forelse($invoice->webhookDeliveries as $d)<tr><td>{{ $d->created_at->format('d-m-Y H:i') }}</td><td>{{ $d->event }}</td>
<td><span class="badge">{{ $d->status_label }}</span></td><td>{{ $d->attempts }}</td>
<td>{{ $d->sent_at ? 'Terkirim '.$d->sent_at->format('d-m-Y H:i') : $d->last_error }}</td></tr>
@empty<tr><td colspan="5">Belum ada event terkirim ke n8n.</td></tr>@endforelse</tbody></table></div>

<div class="card"><h2>Audit trail</h2><ul class="audit">
@forelse($invoice->auditLogs as $log)<li>{{ $log->created_at->format('d-m-Y H:i') }} — {{ $log->description }} <span class="muted">oleh {{ $log->user->name ?? 'sistem' }}</span></li>
@empty<li>Belum ada catatan.</li>@endforelse</ul></div>
@endsection
