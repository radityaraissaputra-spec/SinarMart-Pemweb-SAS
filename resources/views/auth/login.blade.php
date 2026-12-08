@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h1 class="auth-title">Masuk</h1>
    <p class="auth-subtitle">Gunakan username dan password akun SinarMart Anda.</p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="form">
        @csrf

        <label class="field">
            <span>Username</span>
            <input
                type="text"
                name="username"
                value="{{ old('username') }}"
                autocomplete="username"
                autofocus
                required
            >
        </label>

        <label class="field">
            <span>Password</span>
            <input
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </label>

        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <div class="auth-note">
        Transaksi kasir dilakukan melalui aplikasi desktop PBTG, bukan melalui aplikasi web ini.
    </div>
@endsection
