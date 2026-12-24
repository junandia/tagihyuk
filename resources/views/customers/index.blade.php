@extends('layouts.app')@section('title','Pelanggan')@section('content')
<div class="row between"><h1>Pelanggan</h1><a class="btn" href="{{ route('customers.create') }}">+ Pelanggan baru</a></div>
<form method="get" class="row"><input name="q" value="{{ request('q') }}" placeholder="Cari nama/email/telepon"><button class="btn alt" type="submit">Cari</button></form>
<div class="card"><table><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th></th></tr></thead><tbody>
@forelse($customers as $c)<tr><td><a href="{{ route('customers.show',$c) }}">{{ $c->name }}</a></td><td>{{ $c->email }}</td><td>{{ $c->phone }}</td>
<td><a href="{{ route('customers.edit',$c) }}">Edit</a></td></tr>
@empty<tr><td colspan="4">Belum ada pelanggan.</td></tr>@endforelse
</tbody></table>{{ $customers->links() }}</div>
@endsection
