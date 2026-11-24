@extends('layouts.app')
@section('title','Buat pesanan')
@section('crumb','Kasir / Buat pesanan')
@section('content')
<h1>Buat pesanan</h1><p class="sub">Pilih menu dan jumlah porsi. Stok bahan terpotong otomatis menurut resep saat pesanan dibuat.</p>
<form method="POST" action="{{ route('kasir.pesanan.store') }}" id="order-form">@csrf
<div class="grid side-r">
  <div class="card">
    <input type="search" id="cari" placeholder="Cari menu..." style="margin-bottom:8px">
    @foreach($menus as $m) @php $s = $m->ketersediaan(); $ok = $s==='Tersedia'; @endphp
    <div class="menu-row" data-nama="{{ mb_strtolower($m->nama) }}">
      <div><b>{{ $m->nama }}</b> <span class="badge {{ $ok?'b-ok':'b-bad' }}">{{ $ok ? $m->category->nama : $s }}</span><div class="mini">{{ rp($m->harga_jual) }}</div></div>
      <div class="qty">
        <button type="button" data-step="-1" data-for="q{{ $m->id }}" @disabled(!$ok)>−</button>
        <input id="q{{ $m->id }}" class="qty-in" type="number" min="0" max="99" name="items[{{ $m->id }}]" value="{{ $ok ? old('items.'.$m->id, 0) : 0 }}" data-harga="{{ $m->harga_jual }}" @disabled(!$ok)>
        <button type="button" data-step="1" data-for="q{{ $m->id }}" @disabled(!$ok)>+</button>
      </div>
    </div>@endforeach
  </div>
  <div>
    <div class="card">
      <h2>Detail pesanan</h2>
      <label>Nomor meja (1–10)</label>
      <select name="meja" required>@for($i=1;$i<=10;$i++)<option value="{{ $i }}" @selected(old('meja')==$i)>{{ str_pad($i,2,'0',STR_PAD_LEFT) }}</option>@endfor</select>
      <label>Nama pelanggan (opsional)</label><input name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" maxlength="100">
      <label>Catatan pesanan</label><input name="catatan" value="{{ old('catatan') }}" maxlength="200">
      <label>Pembayaran</label>
      <select name="metode_bayar"><option @selected(old('metode_bayar')==='Tunai')>Tunai</option><option @selected(old('metode_bayar')==='QRIS')>QRIS</option></select>
      <div class="mini">Metode bayar hanya dicatat; uang diterima di luar sistem.</div>
    </div>
    <div class="card sum">
      <div><span>Item</span><b id="s-item">0</b></div><div><span>Subtotal</span><span id="s-sub">Rp0</span></div>
      <div><span>Service 5%</span><span id="s-svc">Rp0</span></div><div><span>Pajak 10% × (subtotal + service)</span><span id="s-pjk">Rp0</span></div>
      <div class="tot"><span>Total pembayaran</span><span id="s-tot">Rp0</span></div>
      <p><button class="btn block">Buat pesanan</button></p>
    </div>
  </div>
</div></form>
@endsection
