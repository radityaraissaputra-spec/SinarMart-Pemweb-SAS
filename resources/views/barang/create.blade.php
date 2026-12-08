@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('subtitle', 'Masukkan data barang baru. Kode barang harus unik.')

@section('content')
    <div class="card">
        @include('barang._form')
    </div>
@endsection
