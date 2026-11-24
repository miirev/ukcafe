<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'senja.') · Kedai Kopi Senja</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php $u = auth()->user(); $r = request()->route()?->getName(); @endphp
<div class="shell">
  <aside class="side">
    <div class="brand">senja.<small>KEDAI KOPI</small></div>
    <div><span class="chip">{{ strtoupper($u->role) }}</span></div>
    <nav class="nav">
    @if($u->role === 'manajer')
      <a href="{{ route('manajer.dashboard') }}" class="{{ str_starts_with($r,'manajer.dashboard')?'on':'' }}"><span>01</span> Dashboard</a>
      <a href="{{ route('manajer.bahan') }}" class="{{ str_starts_with($r,'manajer.bahan')||str_starts_with($r,'manajer.stok')?'on':'' }}"><span>02</span> Bahan baku</a>
      <a href="{{ route('manajer.menu') }}" class="{{ str_starts_with($r,'manajer.menu')||str_starts_with($r,'manajer.resep')?'on':'' }}"><span>03</span> Menu &amp; resep</a>
      <a href="{{ route('manajer.laporan') }}" class="{{ str_starts_with($r,'manajer.laporan')?'on':'' }}"><span>04</span> Laporan</a>
    @else
      <a href="{{ route('kasir.pesanan.index') }}" class="{{ in_array($r,['kasir.pesanan.index','kasir.pesanan.show'])?'on':'' }}"><span>01</span> Pesanan</a>
      <a href="{{ route('kasir.menu') }}" class="{{ $r==='kasir.menu'?'on':'' }}"><span>02</span> Daftar menu</a>
      <a href="{{ route('kasir.pelanggan') }}" class="{{ str_starts_with($r,'kasir.pelanggan')?'on':'' }}"><span>03</span> Pelanggan</a>
    @endif
    </nav>
    <div class="foot">{{ $u->name }}<br>Kedai Kopi Senja</div>
  </aside>
  <div class="main">
    <div class="top">
      <div>@yield('crumb', 'Kedai Kopi Senja')</div>
      <div class="r">
        <span>{{ now()->translatedFormat('d M Y') }}</span>
        <a href="{{ route('password') }}">Ganti password</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sec sm">Logout</button></form>
      </div>
    </div>
    <div class="pad">
      @include('partials.flash')
      @yield('content')
    </div>
  </div>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
