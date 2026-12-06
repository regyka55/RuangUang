@extends('auth.layout')

@section('title', 'Daftar — Ruang Uang')

@section('content')
  <div class="auth-heading">
    <p class="auth-eyebrow">MULAI MENGELOLA UANG</p>
    <h1>Buat akun baru</h1>
    <p>Setiap akun memiliki dashboard dan data keuangan terpisah.</p>
  </div>

  @if ($errors->any())
    <div class="auth-errors" role="alert">
      @foreach ($errors->all() as $error)
        <p>{{ $error }}</p>
      @endforeach
    </div>
  @endif

  <form class="auth-form" action="{{ route('register') }}" method="POST">
    @csrf
    <label for="name">Nama</label>
    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>

    <label for="password">Kata sandi</label>
    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>

    <label for="password_confirmation">Ulangi kata sandi</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>

    <button class="auth-submit" type="submit">Daftar dan mulai</button>
  </form>

  <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
