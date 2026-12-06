@extends('auth.layout')

@section('title', 'Masuk — Ruang Uang')

@section('content')
  <div class="auth-heading">
    <p class="auth-eyebrow">SELAMAT DATANG KEMBALI</p>
    <h1>Masuk ke akunmu</h1>
    <p>Data keuanganmu hanya terlihat oleh akunmu.</p>
  </div>

  @if (session('status'))
    <div class="auth-notice" role="status">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="auth-errors" role="alert">
      @foreach ($errors->all() as $error)
        <p>{{ $error }}</p>
      @endforeach
    </div>
  @endif

  <form class="auth-form" action="{{ route('login') }}" method="POST">
    @csrf
    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

    <label for="password">Kata sandi</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>

    <label class="auth-remember">
      <input name="remember" type="checkbox" value="1">
      <span>Ingat saya</span>
    </label>

    <button class="auth-submit" type="submit">Masuk</button>
  </form>

  <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
