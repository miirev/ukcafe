@extends('layouts.app')
@section('title','Pesanan')
@section('crumb','Kasir / Pesanan')
@section('content')
<div class="row sp"><div><h1>Pesanan</h1><p class="sub">Ubah status secara berurutan: Baru → Diproses → Selesai.</p></div></div>
<div class="tabs row" style="margin-bottom:14px">
  @foreach(['Aktif','Baru','Diproses','Selesai','Dibatalkan','Semua'] as $s)<a class="{{ $status===$s?'on':'' }}" href="{{ route('kasir.pesanan.index',['status'=>$s]) }}">{{ $s }}@if(isset($hitung[$s])) ({{ $hitung[$s] }})@endif</a>@endforeach
</div>
<div class="card wrap" style="padding:0"><table>
<tr><th>No.</th><th>Waktu</th><th>Pelanggan</th><th>Meja</th><th>Item</th><th class="tr">Total</th><th>Bayar</th><th>Status</th><th></th></tr>
@forelse($orders as $o)
<tr><td><a href="{{ route('kasir.pesanan.show',$o) }}"><b>{{ $o->nomor }}</b></a></td><td>{{ $o->created_at->format('d/m H:i') }}</td>
<td>{{ $o->nama_pelanggan ?: '-' }} @if($o->user_id)<span class="badge">APK</span>@endif</td><td>{{ str_pad($o->meja,2,'0',STR_PAD_LEFT) }}</td>
<td class="mini">{{ $o->items->map(fn($i)=>$i->qty.'× '.$i->nama_menu)->implode(', ') }}</td><td class="tr">{{ rp($o->total) }}</td><td>{{ $o->metode_bayar }}</td>
<td><span class="badge {{ ['Baru'=>'','Diproses'=>'b-warn','Selesai'=>'b-ok','Dibatalkan'=>'b-bad'][$o->status] }}">{{ $o->status }}</span></td>
<td class="row" style="flex-wrap:nowrap">
 @if($n = $o->statusBerikutnya())<form method="POST" action="{{ route('kasir.pesanan.status',$o) }}">@csrf<input type="hidden" name="status" value="{{ $n }}"><button class="btn sm">→ {{ $n }}</button></form>@endif
 @if($o->status==='Baru')<form method="POST" action="{{ route('kasir.pesanan.batal',$o) }}" data-confirm="Batalkan pesanan {{ $o->nomor }}? Stok bahan akan dikembalikan.">@csrf<button class="btn bad sm">Batalkan</button></form>@endif
</td></tr>
@empty<tr><td colspan="9">Tidak ada pesanan.</td></tr>@endforelse</table></div>
@endsection