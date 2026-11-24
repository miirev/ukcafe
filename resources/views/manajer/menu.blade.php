
@extends('layouts.app')
@section('title','Menu & resep')
@section('crumb','Manajemen / Menu & resep')
@section('content')

<h1>Menu &amp; resep</h1>
<p class="sub">Kelola menu aktif dan hitung biaya bahan secara otomatis.</p>

@include('partials.supplier')

<div class="grid menu-grid">
  <div class="card list">
    <h2>Menu kafe</h2>
    <a class="btn sec block" href="{{ route('manajer.menu',['baru'=>1]) }}" style="margin-bottom:10px">+ Tambah menu</a>

    @foreach($menus as $m)
      <a class="item {{ $dipilih && $dipilih->id===$m->id && !$baru ? 'on':'' }}" href="{{ route('manajer.menu',['menu'=>$m->id]) }}">
        <b>{{ $m->nama }}</b>
        <small>{{ $m->aktif ? 'Aktif':'Nonaktif' }} · {{ rp($m->harga_jual) }} · {{ $m->ketersediaan() }}</small>
      </a>
    @endforeach
  </div>

  <div>
  @if($baru)
    <div class="card">
      <h2>Menu baru</h2>
      <form method="POST" action="{{ route('manajer.menu.store') }}">
        @csrf
        <label>Nama menu</label>
        <input name="nama" value="{{ old('nama') }}" required>

        <div class="grid g2">
          <div>
            <label>Kategori</label>
            <select name="category_id">
              @foreach($kategori as $k)
                <option value="{{ $k->id }}">{{ $k->nama }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label>Harga jual (Rp)</label>
            <input type="number" name="harga_jual" min="0" value="{{ old('harga_jual') }}" required>
          </div>
        </div>

        <p><button class="btn">Buat menu</button></p>
      </form>
    </div>

  @elseif($dipilih)
    @php $m = $dipilih; $hpp = $m->hpp(); @endphp

    <div class="card">
      <div class="row sp">
        <h2>{{ $m->nama }}</h2>

        <div class="row">
          <span class="badge {{ $m->aktif ? 'b-ok':'b-mut' }}">{{ $m->aktif ? 'Aktif':'Nonaktif' }}</span>
          <span class="badge {{ $m->ketersediaan()==='Tersedia'?'b-ok':'b-warn' }}">{{ $m->ketersediaan() }}</span>

          <form method="POST" action="{{ route('manajer.menu.toggle',$m) }}">
            @csrf
            @method('PATCH')
            <button class="btn sec sm">{{ $m->aktif ? 'Nonaktifkan':'Aktifkan' }}</button>
          </form>

          <form method="POST" action="{{ route('manajer.menu.destroy',$m) }}" data-confirm="Hapus menu {{ $m->nama }}?">
            @csrf
            @method('DELETE')
            <button class="btn bad sm">Hapus</button>
          </form>
        </div>
      </div>

      <form method="POST" action="{{ route('manajer.menu.update',$m) }}">
        @csrf
        @method('PUT')

        <div class="grid g3">
          <div>
            <label>Nama menu</label>
            <input name="nama" value="{{ $m->nama }}" required>
          </div>

          <div>
            <label>Kategori</label>
            <select name="category_id">
              @foreach($kategori as $k)
                <option value="{{ $k->id }}" @selected($m->category_id===$k->id)>{{ $k->nama }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label>Harga jual (Rp)</label>
            <input type="number" name="harga_jual" min="0" value="{{ $m->harga_jual }}" required>
          </div>
        </div>

        <p><button class="btn">Simpan perubahan</button></p>
      </form>
    </div>

    <div class="card wrap">
      <h2>Resep per porsi</h2>

      <table>
        <tr>
          <th>Bahan</th>
          <th>Takaran</th>
          <th>Harga satuan</th>
          <th>Biaya</th>
          <th></th>
        </tr>

        @forelse($m->recipes as $r)
          <tr>
            <td>{{ $r->ingredient->nama }}</td>

            <td>
              <form method="POST" action="{{ route('manajer.resep.update',$r) }}" class="row" style="flex-wrap:nowrap">
                @csrf
                @method('PUT')
                <input name="takaran" type="number" step="any" min="0" value="{{ $r->takaran + 0 }}" style="width:90px">
                <span class="mini">{{ $r->ingredient->satuan }}</span>
                <button class="btn sec sm">Ubah</button>
              </form>
            </td>

            <td>{{ rp($r->ingredient->harga_per_satuan) }}/{{ $r->ingredient->satuan }}</td>
            <td>{{ rp($r->takaran * $r->ingredient->harga_per_satuan) }}</td>

            <td>
              <form method="POST" action="{{ route('manajer.resep.destroy',$r) }}" data-confirm="Hapus bahan dari resep?">
                @csrf
                @method('DELETE')
                <button class="btn bad sm">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5">Belum ada resep: menu ini belum bisa dipesan.</td>
          </tr>
        @endforelse
      </table>

      <form method="POST" action="{{ route('manajer.resep.store',$m) }}" class="row" style="margin-top:12px">
        @csrf

        <select name="ingredient_id" style="flex:2">
          @foreach($bahan as $b)
            <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->satuan }})</option>
          @endforeach
        </select>

        <input name="takaran" type="number" step="any" min="0" placeholder="Takaran" style="flex:1" required>
        <button class="btn">+ Bahan</button>
      </form>
    </div>

    <div class="card grid g3" style="background:var(--pri-l)">
      <div class="stat">
        <small>HPP / porsi</small>
        <b>{{ rp($hpp) }}</b>
      </div>

      <div class="stat">
        <small>Laba kotor / porsi</small>
        <b>{{ rp($m->margin()) }}</b>
      </div>

      <div class="stat">
        <small>Margin kotor</small>
        <b>{{ number_format($m->marginPersen(),1,',','.') }}%</b>
      </div>

      <div class="mini" style="grid-column:1/-1">
        Margin = (harga jual − HPP) / harga jual × 100%.
        HPP = jumlah (takaran × harga bahan per satuan dasar).
      </div>
    </div>

  @else
    <div class="card">Belum ada menu.</div>
  @endif
  </div>
</div>

<div class="card" style="margin-top:16px;">

  <h2>Impor data (menu, bahan &amp; resep)</h2>

  <p class="sub mini">
    Unggah berkas CSV untuk mengimpor data menu, bahan dan resep.
  </p>

  @if(session('sukses'))
    <p class="mini" style="color:green; margin-bottom:10px;">
      {{ session('sukses') }}
    </p>
  @endif

  @if($errors->any())
    <div class="mini" style="color:red; margin-bottom:10px;">
      @foreach($errors->all() as $error)
        <p>{{ $error }}</p>
      @endforeach
    </div>
  @endif

  <form method="POST"
        action="{{ route('manajer.impor.store') }}"
        enctype="multipart/form-data"
        class="row"
        style="gap:12px; align-items:flex-end;">

    @csrf

    <div>
      <label for="file_menu">CSV Menu (menu.csv)</label>
      <input
        type="file"
        id="file_menu"
        name="file_menu"
        accept=".csv"
        required>
    </div>

    <div>
      <label for="file_bahan">CSV Bahan (bahan.csv)</label>
      <input
        type="file"
        id="file_bahan"
        name="file_bahan"
        accept=".csv"
        required>
    </div>

    <div>
      <label for="file_resep">CSV Resep (resep.csv)</label>
      <input
        type="file"
        id="file_resep"
        name="file_resep"
        accept=".csv"
        required>
    </div>

    <div>
      <button type="submit" class="btn">
        Impor &amp; Simpan
      </button>
    </div>

  </form>

</div>

@endsection
