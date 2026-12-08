@php($pengguna = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') &mdash; SinarMart</title>
    <link rel="stylesheet" href="{{ asset('css/sinar.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark">SM</span>
                <span>SinarMart</span>
            </div>

            <div class="sidebar-user">
                <div class="avatar">{{ strtoupper(substr($pengguna->nama ?? 'U', 0, 1)) }}</div>
                <div>
                    <strong>{{ $pengguna->nama ?? 'Pengguna' }}</strong>
                    <span class="role-badge">{{ str_replace('_', ' ', $pengguna->peran ?? '') }}</span>
                </div>
            </div>

            <nav class="nav" aria-label="Navigasi utama">
                @if (in_array($pengguna->peran ?? '', ['pemilik', 'admin_gudang'], true))
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('barang.index') }}" class="nav-link {{ request()->routeIs('barang.*') ? 'active' : '' }}">
                        Data Barang
                    </a>
                    <a href="{{ route('penerimaan.index') }}" class="nav-link {{ request()->routeIs('penerimaan.*') ? 'active' : '' }}">
                        Penerimaan
                    </a>
                    <a href="{{ route('pesanan.index') }}" class="nav-link {{ request()->routeIs('pesanan.*') ? 'active' : '' }}">
                        Pesanan Pemasok
                    </a>
                    <a href="{{ route('retur.index') }}" class="nav-link {{ request()->routeIs('retur.*') ? 'active' : '' }}">
                        Retur
                    </a>
                    <a href="{{ route('transaksi.duplikat') }}" class="nav-link {{ request()->routeIs('transaksi.duplikat*') ? 'active' : '' }}">
                        Transaksi Duplikat
                    </a>
                @endif

                @if (($pengguna->peran ?? '') === 'pemilik')
                    <a href="{{ route('shift.index') }}" class="nav-link {{ request()->routeIs('shift.*') ? 'active' : '' }}">
                        Shift
                    </a>
                    <a href="{{ route('pembayaran.index') }}" class="nav-link {{ request()->routeIs('pembayaran.*') ? 'active' : '' }}">
                        Pembayaran
                    </a>
                    <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                        Laporan
                    </a>
                @endif

                @if (($pengguna->peran ?? '') === 'kasir')
                    <a href="{{ route('kasir') }}" class="nav-link {{ request()->routeIs('kasir') ? 'active' : '' }}">
                        Info Kasir
                    </a>
                    <a href="{{ route('shift.index') }}" class="nav-link {{ request()->routeIs('shift.*') ? 'active' : '' }}">
                        Shift
                    </a>
                    <a href="{{ route('retur.index') }}" class="nav-link {{ request()->routeIs('retur.*') ? 'active' : '' }}">
                        Retur
                    </a>
                    <a href="{{ route('transaksi.duplikat') }}" class="nav-link {{ request()->routeIs('transaksi.duplikat*') ? 'active' : '' }}">
                        Transaksi Duplikat
                    </a>
                @endif

                @if (($pengguna->peran ?? '') === 'pemasok')
                    <a href="{{ route('portal') }}" class="nav-link {{ request()->routeIs('portal') ? 'active' : '' }}">
                        Portal Pemasok
                    </a>
                @endif
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="btn btn-ghost btn-block">Keluar</button>
            </form>
        </aside>

        <main class="main">
            <header class="topbar">
                <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                <p class="page-subtitle">@yield('subtitle', '')</p>
            </header>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
