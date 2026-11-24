@extends('layouts.app')
@section('title','Bahan baku')
@section('crumb','Manajemen / Bahan baku')
@section('content')
<h1>Bahan baku</h1><p class="sub">Pantau persediaan, atur stok minimum, dan catat bahan masuk.</p>
@include('partials.supplier')
<div class="grid side-r">
  <div>
    <form class="row" method="GET" style="margin-bottom:14px">
      <div style="flex:1"><input name="q" value="{{ $q }}" placeholder="Cari nama bahan..."></div>
      <span class="badge {{ $jumlahMenipis ? 'b-warn':'b-ok' }}">{{ $jumlahMenipis }} stok menipis</span>
    </form>
    <div class="card wrap" style="padding:0">
    <table>
      <tr><th>Bahan baku</th><th>Stok</th><th>Minimum (per satuan dasar)</th><th>Harga/satuan</th><th>Status</th><th></th></tr>
      @forelse($bahan as $b)
      <tr>
        <td><b>{{ $b->nama }}</b><div class="mini">{{ $b->kode }}</div></td>
        <td>{{ angka($b->stok) }} {{ $b->satuan }}</td>
        <td>
          <form method="POST" action="{{ route('manajer.bahan.minimum',$b) }}" class="row" style="flex-wrap:nowrap">@csrf @method('PATCH')
            <input name="stok_minimum" value="{{ $b->stok_minimum + 0 }}" type="number" step="any" min="0" style="width:90px"> <span class="mini">{{ $b->satuan }}</span>
            <button class="btn sec sm">Simpan</button>
          </form>
        </td>
        <td>{{ rp($b->harga_per_satuan) }}/{{ $b->satuan }}<div class="mini">{{ $b->harga_diperbarui ? $b->harga_diperbarui->format('d M Y') : 'data awal' }}</div></td>
        <td><span class="badge {{ $b->menipis() ? 'b-warn':'b-ok' }}">{{ $b->menipis() ? 'Menipis':'Aman' }}</span></td>
        <td class="row" style="flex-wrap:nowrap">
          <button type="button" class="btn sec sm" data-edit-bahan="{{ json_encode(['url'=>route('manajer.bahan.update',$b),'nama'=>$b->nama,'harga'=>$b->harga_per_satuan]) }}">Ubah</button>
          <form method="POST" action="{{ route('manajer.bahan.destroy',$b) }}" data-confirm="Hapus bahan {{ $b->nama }}?">@csrf @method('DELETE')<button class="btn bad sm">Hapus</button></form>
        </td>
      </tr>
      @empty<tr><td colspan="6">Belum ada bahan.</td></tr>@endforelse
    </table></div>
    <p class="mini">Satuan dasar: g, ml, pcs · {{ $bahan->count() }} bahan ditampilkan. Bahan dengan stok ≤ minimum berstatus Menipis.</p>
  </div>
  <div>
    <div class="card">
      <h2>Catat stok masuk</h2><div class="mini">Bahan yang diterima dari pemasok</div>
      <form method="POST" action="{{ route('manajer.stok.masuk') }}">@csrf
        <label>Bahan baku</label>
        <select name="ingredient_id" required>@foreach($semua as $b)<option value="{{ $b->id }}" @selected(old('ingredient_id')==$b->id)>{{ $b->nama }} ({{ $b->satuan }})</option>@endforeach</select>
        <label>Jumlah masuk (satuan dasar bahan)</label><input name="jumlah" type="number" step="any" min="0" value="{{ old('jumlah') }}" required>
        <label>Total biaya (Rp)</label><input name="total_biaya" type="number" min="0" value="{{ old('total_biaya') }}">
        <label>Pemasok</label><input name="pemasok" value="{{ old('pemasok') }}">
        <label>Tanggal penerimaan</label><input name="tanggal" type="date" max="{{ today()->toDateString() }}" value="{{ old('tanggal', today()->toDateString()) }}" required>
        <p><button class="btn block">Simpan stok masuk</button></p>
      </form>
      @if($riwayat->count())<div class="mini"><b>Terakhir dicatat:</b>@foreach($riwayat as $s)<div>{{ $s->tanggal->format('d/m') }} · {{ $s->ingredient->nama }} +{{ angka($s->jumlah) }} {{ $s->ingredient->satuan }}</div>@endforeach</div>@endif
    </div>
    <div class="card">
      <h2 id="judul-bahan">Tambah bahan</h2>
      <form id="form-bahan" method="POST" action="{{ route('manajer.bahan.store') }}">@csrf <input type="hidden" name="_method" value="POST">
        <label>Nama bahan</label><input name="nama" required>
        <div class="only-new"><label>Satuan dasar</label><select name="satuan"><option>g</option><option>ml</option><option>pcs</option></select>
        <label>Stok awal</label><input name="stok" type="number" step="any" min="0" value="0">
        <label>Batas minimum</label><input name="stok_minimum" type="number" step="any" min="0" value="0"></div>
        <label>Harga per satuan dasar (Rp)</label><input name="harga_per_satuan" type="number" step="any" min="0" value="0">
        <p class="row"><button class="btn">Simpan</button><button type="button" id="reset-bahan" class="btn sec">Batal</button></p>
      </form>
    </div>
  </div>
</div>
@endsection
