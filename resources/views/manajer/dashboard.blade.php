@extends('layouts.app')
@section('title','Dashboard')
@section('crumb','Manajemen / Dashboard')
@section('content')
<h1>Dashboard</h1><p class="sub">Selamat datang, {{ auth()->user()->name }}. Ringkasan operasional kafe hari ini.</p>
@include('partials.supplier')
<div class="grid g3">
  <div class="card stat"><small>Penjualan bersih</small><b>{{ rp($penjualan) }}</b><small>Hari ini {{ $jumlah }} transaksi selesai</small></div>
  <div class="card stat"><small>Pesanan aktif</small><b>{{ $baru + $diproses }} pesanan</b><small>{{ $baru }} Baru · {{ $diproses }} Diproses</small></div>
  <div class="card stat"><small>Rata-rata transaksi</small><b>{{ rp($rata) }}</b><small>Sebelum service &amp; pajak</small></div>
</div>
<div class="card">
  <h2>Penjualan per jam</h2><div class="mini" style="margin-bottom:10px">Nilai menu sebelum biaya tambahan (pesanan selesai)</div>
  @php $maks = max(1, (int) $perJam->max()); @endphp
  @if($perJam->isEmpty())<p class="mini">Belum ada penjualan selesai hari ini.</p>
  @else
  <div class="bars" style="margin-bottom:26px">@foreach($perJam as $jam => $nilai)<div style="height:{{ max(2, $nilai/$maks*100) }}%" title="{{ rp($nilai) }}"><i>{{ str_pad($jam,2,'0',STR_PAD_LEFT) }}.00</i></div>@endforeach</div>
  @endif
</div>
<div class="card" style="background:var(--pri-l)">
  <h2 style="color:var(--pri-d)">{{ $menipis->count() }} bahan di bawah / sama dengan batas minimum</h2>
  <div class="mini" style="margin-bottom:8px">Stok berkurang otomatis saat pesanan dibuat.</div>
  <div class="grid g3">@forelse($menipis as $b)<div><b>{{ $b->nama }}</b><br><span style="color:var(--pri-d)">{{ angka($b->stok) }} / {{ angka($b->stok_minimum) }} {{ $b->satuan }}</span></div>@empty<div>Semua stok aman.</div>@endforelse</div>
</div>
@endsection
