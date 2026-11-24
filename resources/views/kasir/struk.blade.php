@extends('layouts.app')
@section('title','Struk '.$order->nomor)
@section('crumb','Kasir / Struk digital')
@section('content')
<div class="row sp noprint"><a href="{{ route('kasir.pesanan.index') }}">← Kembali</a><button class="btn sec" onclick="window.print()">Cetak</button></div>
<div class="card struk" style="margin-top:12px">
  <div class="logo">senja.</div><div class="mini" style="text-align:center">Kedai Kopi Senja</div><hr>
  <div class="mini">#{{ $order->nomor }} · {{ $order->created_at->translatedFormat('d M Y, H:i') }}</div>
  <div><b>{{ $order->nama_pelanggan ?: 'Pelanggan' }}</b> · Meja {{ str_pad($order->meja,2,'0',STR_PAD_LEFT) }}</div>
  <div class="mini">Status: <span class="badge">{{ $order->status }}</span></div>
  @if($order->catatan)<div class="mini">Catatan: {{ $order->catatan }}</div>@endif<hr>
  <table>@foreach($order->items as $i)<tr><td style="border:0;padding:4px 0">{{ $i->nama_menu }}<div class="mini">{{ $i->qty }} × {{ rp($i->harga) }}</div></td><td class="tr" style="border:0">{{ rp($i->subtotal) }}</td></tr>@endforeach</table><hr>
  <div class="sum"><div><span>Subtotal</span><span>{{ rp($order->subtotal) }}</span></div><div><span>Service charge 5%</span><span>{{ rp($order->service) }}</span></div>
  <div><span>Pajak 10% × (subtotal + service)</span><span>{{ rp($order->pajak) }}</span></div><div class="tot"><span>Total</span><span>{{ rp($order->total) }}</span></div></div>
  <div class="mini">{{ $order->metode_bayar }} · Dibuat oleh {{ $order->user_id ? 'pelanggan (APK)' : 'kasir' }}</div>
</div>
@if($n = $order->statusBerikutnya())
<div class="row noprint" style="justify-content:center">
 <form method="POST" action="{{ route('kasir.pesanan.status',$order) }}">@csrf<input type="hidden" name="status" value="{{ $n }}"><button class="btn">→ {{ $n }}</button></form>
 @if($order->status==='Baru')<form method="POST" action="{{ route('kasir.pesanan.batal',$order) }}" data-confirm="Batalkan pesanan ini? Stok akan dikembalikan.">@csrf<button class="btn bad">Batalkan</button></form>@endif
</div>@endif
@endsection
