
@extends('layouts.app')
@section('title', 'Laporan')
@section('crumb', 'Manajemen / Laporan penjualan')

@section('content')
<div class="page-head">
  <div>
    <h1>Laporan penjualan</h1>
    <p class="sub">Rekap penjualan, HPP, dan kondisi stok pada periode terpilih.</p>
  </div>
</div>

@include('partials.supplier')

<form method="GET" class="card row" style="gap: 12px; align-items: flex-end;">
  <div>
    <label for="dari">Dari</label>
    <input id="dari" type="date" name="dari" value="{{ $dari->toDateString() }}">
  </div>
  <div>
    <label for="sampai">Sampai</label>
    <input id="sampai" type="date" name="sampai" value="{{ $sampai->toDateString() }}">
  </div>
  <div>
    <label for="status">Pesanan</label>
    <select id="status" name="status">
      <option value="Selesai" @selected($status === 'Selesai')>Selesai saja</option>
      <option value="Semua" @selected($status === 'Semua')>Semua kecuali batal</option>
    </select>
  </div>
  <div class="row" style="gap: 8px;">
    <button type="submit" class="btn">Tampilkan</button>
    <a class="btn sec" href="{{ request()->fullUrlWithQuery(['ekspor' => 1]) }}">Ekspor</a>
  </div>
</form>

<div class="grid g4" style="gap: 12px;">
  <div class="card stat">
    <small>Penjualan bersih</small>
    <b>{{ rp($totalPenjualan) }}</b>
  </div>

  <div class="card stat">
    <small>Total HPP</small>
    <b>{{ rp($totalHpp) }}</b>
  </div>

  <div class="card stat">
    <small>Laba kotor</small>
    <b>{{ rp($totalPenjualan - $totalHpp) }}</b>
  </div>

  <div class="card stat">
    <small>Margin kotor</small>
    <b>{{ $totalPenjualan ? number_format(($totalPenjualan - $totalHpp) / $totalPenjualan * 100, 1, ',', '.') : '0' }}%</b>
  </div>
</div>

<div class="card wrap">
  <h2>Rincian menu terjual</h2>

  <table>
    <thead>
      <tr>
        <th>Menu</th>
        <th class="tr">Terjual</th>
        <th class="tr">Penjualan</th>
        <th class="tr">HPP total</th>
        <th class="tr">Laba kotor</th>
        <th class="tr">Margin</th>
      </tr>
    </thead>

    <tbody>
      @forelse($rincian as $x)
        <tr>
          <td>{{ $x->nama }}</td>
          <td class="tr">{{ $x->terjual }}</td>
          <td class="tr">{{ rp($x->penjualan) }}</td>
          <td class="tr">{{ rp($x->hpp) }}</td>
          <td class="tr">{{ rp($x->laba) }}</td>
          <td class="tr">{{ number_format($x->margin, 1, ',', '.') }}%</td>
        </tr>
      @empty
        <tr>
          <td colspan="6" class="mini">Tidak ada penjualan pada periode ini.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <p class="mini" style="margin-top: 10px;">
    {{ $ringkas->n }} transaksi ·
    Subtotal {{ rp($ringkas->subtotal) }} +
    service 5% {{ rp($ringkas->service) }} +
    pajak 10% (dari subtotal + service) {{ rp($ringkas->pajak) }}
    = penerimaan {{ rp($ringkas->total) }}.
    HPP memakai harga bahan terbaru.
  </p>
</div>

<div class="grid g2" style="gap: 16px; align-items: start;">

  <div class="card wrap">
    <h2>Margin per menu</h2>

    <table>
      <thead>
        <tr>
          <th>Menu</th>
          <th class="tr">Harga jual</th>
          <th class="tr">HPP</th>
          <th class="tr">Margin</th>
          <th class="tr">%</th>
        </tr>
      </thead>

      <tbody>
        @foreach($marginMenu as $m)
          <tr>
            <td>
              {{ $m->nama }}
              @if(!$m->aktif)
                <span class="badge b-mut">nonaktif</span>
              @endif
            </td>
            <td class="tr">{{ rp($m->harga_jual) }}</td>
            <td class="tr">{{ rp($m->hpp()) }}</td>
            <td class="tr">{{ rp($m->margin()) }}</td>
            <td class="tr">{{ number_format($m->marginPersen(), 1, ',', '.') }}%</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="stack" style="display: flex; flex-direction: column; gap: 16px;">

    <div class="card wrap">
      <h2>Bahan menipis</h2>

      <table>
        <thead>
          <tr>
            <th>Bahan</th>
            <th class="tr">Stok</th>
            <th class="tr">Minimum</th>
          </tr>
        </thead>

        <tbody>
          @forelse($menipis as $b)
            <tr>
              <td>{{ $b->nama }}</td>
              <td class="tr">{{ angka($b->stok) }} {{ $b->satuan }}</td>
              <td class="tr">{{ angka($b->stok_minimum) }} {{ $b->satuan }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="3" class="mini">Semua stok aman.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="card">
      <h2>Jam ramai (jumlah pesanan per jam)</h2>

      @forelse($perJam as $jam => $n)
        <div class="row sp" style="padding: 4px 0;">
          <span>{{ str_pad($jam, 2, '0', STR_PAD_LEFT) }}.00–{{ str_pad($jam + 1, 2, '0', STR_PAD_LEFT) }}.00</span>
          <b>{{ $n }} pesanan</b>
        </div>
      @empty
        <span class="mini">Belum ada data.</span>
      @endforelse
    </div>

  </div>
</div>
@endsection
