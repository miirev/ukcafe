@extends('layouts.app')
@section('title','Daftar menu')
@section('crumb','Kasir / Daftar menu')
@section('content')
<h1>Daftar menu</h1><p class="sub">Menu aktif dan ketersediaannya.</p>
<div class="card wrap" style="padding:0"><table><tr><th>Menu</th><th>Kategori</th><th class="tr">Harga</th><th>Status</th></tr>
@foreach($menus as $m) @php $s=$m->ketersediaan(); @endphp
<tr><td>{{ $m->nama }}</td><td>{{ $m->category->nama }}</td><td class="tr">{{ rp($m->harga_jual) }}</td><td><span class="badge {{ $s==='Tersedia'?'b-ok':'b-bad' }}">{{ $s }}</span></td></tr>@endforeach</table></div>
@endsection
