<table><thead><tr><th>Nomor</th><th>Pelanggan</th><th>Jatuh tempo</th><th>Status</th><th class="num">Total</th><th class="num">Sisa</th></tr></thead><tbody>
@forelse($invoices as $inv)<tr>
<td><a href="{{ route('invoices.show',$inv) }}">{{ $inv->number }}</a></td>
<td>{{ $inv->customer->name }}</td><td>{{ $inv->due_date->format('d-m-Y') }}</td>
<td><span class="badge {{ $inv->is_overdue ? 'overdue' : $inv->status }}">{{ $inv->status_label }}</span></td>
<td class="num">Rp{{ number_format($inv->total,0,',','.') }}</td>
<td class="num">Rp{{ number_format($inv->balance,0,',','.') }}</td></tr>
@empty<tr><td colspan="6">Belum ada invoice.</td></tr>@endforelse
</tbody></table>
