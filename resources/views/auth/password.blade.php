@extends('layouts.app')

@section('title', 'Ganti password')
@section('crumb', 'Akun / Ganti password')

@section('content')
    <h1>Ganti password</h1>
    <p class="sub">Minimal 8 karakter.</p>

    <form method="POST" action="{{ route('password.update') }}" class="card" style="max-width:420px">
        @csrf

        @if (session('status'))
            <p class="alert success">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul class="alert error">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="form-group">
            <label for="password_lama">Password lama</label>
            <input id="password_lama" type="password" name="password_lama" required>
        </div>

        <div class="form-group">
            <label for="password">Password baru</label>
            <input id="password" type="password" name="password" minlength="8" required>
        </div>

        <div class="form-group">
            <label for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required>
        </div>

        <p>
            <button type="submit" class="btn">Simpan</button>
        </p>
    </form>
@endsection