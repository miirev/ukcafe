@extends('layouts.app')
@section('title','Pelanggan')
@section('crumb','Kasir / Pelanggan')
@section('content')
<h1>Pelanggan</h1><p class="sub">Pelanggan yang lupa password: verifikasi nomor HP, lalu reset ke password sementara.</p>
<form class="row" method="GET" style="margin-bottom:14px"><input name="q" value="{{ $q }}" placeholder="Cari nama / nomor HP" style="max-width:320px"><button class="btn sec">Cari</button></form>
<div class="card wrap" style="padding:0"><table><tr><th>Nama</th><th>Nomor HP</th><th>Status password</th><th></th></tr>
@forelse($list as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->phone }}</td><td>@if($p->must_change_password)<span class="badge b-warn">Wajib diganti</span>@else<span class="badge b-ok">Normal</span>@endif</td>
<td><form method="POST" action="{{ route('kasir.pelanggan.reset',$p) }}" data-confirm="Reset password {{ $p->name }} menjadi password sementara?">@csrf<button class="btn sm">Reset password</button></form></td></tr>
@empty<tr><td colspan="4">Belum ada pelanggan.</td></tr>@endforelse</table></div>
@endsection
