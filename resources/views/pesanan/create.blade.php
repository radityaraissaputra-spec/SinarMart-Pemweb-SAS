@extends('layouts.app')

@section('title', 'Buat Pesanan Pemasok')
@section('subtitle', 'Pesanan restok satu barang untuk satu pemasok.')

@section('content')
    <section class="card form-card">
        <h2>Form Pesanan Restok</h2>
        <p class="muted small">
            Pesanan dibuat oleh admin gudang dan dikonfirmasi oleh pemasok melalui portal pemasok.
            Nomor pesanan dibuat otomatis.
        </p>

        <form method="POST" action="{{ route('pesanan.store') }}" class="form">
            @csrf

            <div class="form-grid">
                <label class="field">
                    <span>Pemasok</span>
                    <select name="pemasok_id" required>
                        <option value="">-- Pilih pemasok --</option>
                        @foreach ($pemasok as $item)
                            <option value="{{ $item->id }}" @selected((string) old('pemasok_id') === (string) $item->id)>
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pemasok_id') <span class="field-error">{{ $message }}</span> @enderror
                </label>

                <label class="field">
                    <span>Barang</span>
                    <select name="kode_barang" required>
                        <option value="">-- Pilih barang aktif --</option>
                        @foreach ($barang as $item)
                            <option value="{{ $item->kode }}" @selected(old('kode_barang') === $item->kode)>
                                {{ $item->kode }} &mdash; {{ $item->nama }}
                                (stok {{ $item->stok }}/min {{ $item->stok_minimum }} {{ $item->satuan }})
                            </option>
                        @endforeach
                    </select>
                    @error('kode_barang') <span class="field-error">{{ $message }}</span> @enderror
                </label>

                <label class="field">
                    <span>Jumlah Pesanan</span>
                    <input type="number" name="jumlah" min="1" value="{{ old('jumlah', 1) }}" required>
                    @error('jumlah') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="field">
                <span>Catatan (opsional)</span>
                <textarea name="catatan" rows="3" maxlength="1000"
                          placeholder="Contoh: prioritaskan barang stok menipis">{{ old('catatan') }}</textarea>
                @error('catatan') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            @error('pesanan') <span class="field-error">{{ $message }}</span> @enderror

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Pesanan</button>
                <a href="{{ route('pesanan.index') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </section>
@endsection
