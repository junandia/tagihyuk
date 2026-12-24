<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title','TagihYuk') — TagihYuk</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@auth
<div class="shell">
 <aside class="sidebar">
  <a class="brand" href="{{ route('dashboard') }}">TagihYuk</a>
  <div class="biz">{{ auth()->user()->business_name ?: auth()->user()->name }}</div>
  <nav>
   <a href="{{ route('dashboard') }}">Dashboard</a>
   <a href="{{ route('invoices.index') }}">Invoice</a>
   <a href="{{ route('customers.index') }}">Pelanggan</a>
   <a href="{{ route('profile.edit') }}">Profil Usaha</a>
  </nav>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">Keluar ({{ auth()->user()->name }})</button></form>
 </aside>
 <main class="main">
@else
<main class="authmain">
@endauth
  @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @yield('content')
 </main>
@auth</div>@endauth
</body></html>
