<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') &mdash; SinarMart</title>
    <link rel="stylesheet" href="{{ asset('css/sinar.css') }}">
</head>
<body class="auth-body">
    <main class="auth-card">
        <div class="brand">
            <span class="brand-mark">SM</span>
            <span>SinarMart</span>
        </div>

        @yield('content')

        <p class="auth-footer">Sistem manajemen SinarMart</p>
    </main>
</body>
</html>
