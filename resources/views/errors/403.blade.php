<!doctype html><html lang="id"><head><meta charset="utf-8"><title>403 · senja.</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><div class="err403"><div class="brand" style="font-size:48px">senja.</div>
<h1>403 · Akses ditolak</h1>
<p class="sub">{{ $exception->getMessage() ?: 'Anda tidak berhak membuka halaman ini.' }}</p>
<a class="btn" href="{{ url('/') }}">Kembali</a></div></body></html>
