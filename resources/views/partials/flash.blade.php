@if(session('success'))<div class="alert a-ok">{{ session('success') }}</div>@endif
@if(session('error'))
  <div class="alert a-bad">{{ session('error') }}
    @if(!empty(session('detail')['kekurangan']))
      <ul>@foreach(session('detail')['kekurangan'] as $k)
        <li>{{ $k['bahan'] }}: butuh {{ angka($k['dibutuhkan']) }} {{ $k['satuan'] }}, tersedia {{ angka($k['tersedia']) }} {{ $k['satuan'] }} (kurang {{ angka($k['kurang']) }})</li>
      @endforeach</ul>
    @endif
  </div>
@endif
@if($errors->any())<div class="alert a-bad"><ul style="margin:0 0 0 18px;padding:0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
