<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>senja</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
  <div class="login">
    <div class="logo">senja.</div>
    <span class="chip">KASIR &amp; MANAJER</span>
    <h1>Selamat datang kembali.</h1>
    <p class="sub">Masuk untuk mengelola Kedai Kopi Senja.</p>

    @include('partials.flash')

    <form method="POST" action="{{ route('login') }}" class="card">
      @csrf

      <label>Username</label>
      <input name="username" value="{{ old('username') }}" autofocus required>

      <label>Password</label>
      <input type="password" name="password" required>

      <p>
        <button class="btn block">Masuk</button>
      </p>

      <p class="mini">Pelanggan memesan lewat aplikasi (APK).</p>
    </form>
  </div>
</body>

</html>