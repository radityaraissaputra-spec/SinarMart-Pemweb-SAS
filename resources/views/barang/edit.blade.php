@extends('layouts.app')

@section('title', 'Ubah Barang')
@section('subtitle', 'Perbarui data barang ' . $barang->kode . '. Stok tidak dapat diubah dari halaman ini.')

@section('content')
    <div class="card identitas-barang">
        <div>
            <span class="muted small">Kode Barang</span>
            <div class="code">{{ $barang->kode }}</div>
        </div>
        <div>
            <span class="muted small">Status</span>
            <div>
                @if ($barang->aktif)
                    <span class="badge badge-ok">Aktif</span>
                @else
                    <span class="badge">Nonaktif</span>
                @endif
            </div>
        </div>
        <div>
            <span class="muted small">Status Stok</span>
            <div>
                @if ($barang->stokMenipis())
                    <span class="badge badge-danger">Stok menipis</span>
                @else
                    <span class="badge badge-ok">Stok aman</span>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        @include('barang._form')
    </div>

    <p class="muted small mt-2">
        Perubahan harga dan data barang dicatat pada tabel <span class="code">jejak_perubahan</span>.
    </p>
@endsection
