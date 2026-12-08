@extends('layouts.app')

@section('title', 'Rincian Pesanan ' . $pesanan->no_pesanan)
@section('subtitle', 'Detail barang, status, dan riwayat konfirmasi pesanan pemasok.')

@section('content')
    <section class="card hero">
        <h2>{{ $pesanan->no_pesanan }}</h2>
        <p>
            {{ $pesanan->pemasok?->nama ?? '-' }} &middot;
            {{ $pesanan->barang?->nama ?? $pesanan->kode_barang }} &middot;
            {{ number_format((int) $pesanan->jumlah, 0, ',', '.') }} {{ $pesanan->barang?->satuan ?? 'unit' }}
        </p>
        <span class="badge {{ $pesanan->badgeStatus() }}">{{ $pesanan->labelStatus() }}</span>
    </section>

    <div class="grid">
        <section class="card">
            <h3>Informasi Pesanan</h3>
            <table class="data">
                <tbody>
                    <tr><th>Nomor Pesanan</th><td class="code">{{ $pesanan->no_pesanan }}</td></tr>
                    <tr><th>Pemasok</th><td>{{ $pesanan->pemasok?->nama ?? '-' }}</td></tr>
                    <tr><th>Barang</th><td>{{ $pesanan->kode_barang }} &mdash; {{ $pesanan->barang?->nama ?? '-' }}</td></tr>
                    <tr><th>Jumlah</th><td>{{ number_format((int) $pesanan->jumlah, 0, ',', '.') }}</td></tr>
                    <tr><th>Status</th><td>{{ $pesanan->labelStatus() }}</td></tr>
                    <tr><th>Tanggal Pesan</th><td>{{ $pesanan->tanggal_pesan?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                    <tr><th>Tanggal Konfirmasi</th><td>{{ $pesanan->tanggal_konfirmasi?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                    <tr><th>Dibuat Oleh</th><td>{{ $pesanan->pembuat?->nama ?? '-' }}</td></tr>
                    <tr><th>Dikonfirmasi Oleh</th><td>{{ $pesanan->konfirmator?->nama ?? '-' }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $pesanan->catatan ?: '-' }}</td></tr>
                </tbody>
            </table>
        </section>

        <section class="card">
            <h3>Alur Status</h3>
            <p class="muted small">
                Pesanan dibuat dengan status <strong>diajukan</strong>. Pemasok mengonfirmasi melalui portal,
                lalu menandai <strong>dikirim</strong>. Penerimaan fisik dicatat terpisah pada modul penerimaan.
            </p>
            <ul class="error-list">
                <li>Diajukan &rarr; dikonfirmasi pemasok</li>
                <li>Dikonfirmasi &rarr; dikirim</li>
                <li>Dikirim &rarr; dicatat sebagai penerimaan oleh admin gudang</li>
            </ul>
        </section>
    </div>

    <div class="form-actions mt-2">
        <a href="{{ route('pesanan.index') }}" class="btn btn-ghost">&larr; Kembali ke Daftar</a>
    </div>
@endsection
