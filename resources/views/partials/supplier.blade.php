@php $s = \App\Services\SupplierService::status(); @endphp
<div class="row sp" style="margin-bottom:14px">
  <div>
    <span class="badge {{ $s['ok'] ? 'b-ok' : 'b-warn' }}">{{ $s['ok'] ? 'Harga dari Supplier' : 'Memakai harga tersimpan' }}</span>
    <span class="mini">{{ $s['pesan'] }} Tanggal pembaruan harga: {{ $s['tanggal_harga'] ? \Carbon\Carbon::parse($s['tanggal_harga'])->translatedFormat('d M Y') : 'data awal klien' }}.</span>
  </div>
  <form method="POST" action="{{ route('manajer.supplier.sinkron') }}">@csrf<button class="btn sec sm">Perbarui harga dari Supplier</button></form>
</div>
