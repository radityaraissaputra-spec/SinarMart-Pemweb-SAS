@php($nilai = is_array($detail) ? $detail : [])
<tr class="detail-row">
    <td>
        <select name="details[{{ $index }}][kode_barang]" class="select-input select-block" required>
            <option value="">Pilih barang</option>
            @foreach ($barang as $itemBarang)
                <option
                    value="{{ $itemBarang->kode }}"
                    @selected(($nilai['kode_barang'] ?? '') === $itemBarang->kode)
                >
                    {{ $itemBarang->kode }} &mdash; {{ $itemBarang->nama }}
                    (stok {{ number_format($itemBarang->stok, 0, ',', '.') }} {{ $itemBarang->satuan }})
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input
            type="number"
            name="details[{{ $index }}][jumlah_faktur]"
            value="{{ $nilai['jumlah_faktur'] ?? '' }}"
            min="1"
            step="1"
            inputmode="numeric"
            class="table-input"
            placeholder="0"
            required
        >
    </td>
    <td>
        <input
            type="number"
            name="details[{{ $index }}][jumlah_baik]"
            value="{{ $nilai['jumlah_baik'] ?? '' }}"
            min="0"
            step="1"
            inputmode="numeric"
            class="table-input"
            placeholder="0"
            required
        >
    </td>
    <td>
        <input
            type="number"
            name="details[{{ $index }}][jumlah_rusak]"
            value="{{ $nilai['jumlah_rusak'] ?? 0 }}"
            min="0"
            step="1"
            inputmode="numeric"
            class="table-input"
            placeholder="0"
            required
        >
    </td>
    <td>
        <input
            type="text"
            name="details[{{ $index }}][catatan]"
            value="{{ $nilai['catatan'] ?? '' }}"
            maxlength="1000"
            class="table-input"
            placeholder="Opsional"
        >
    </td>
    <td>
        <button type="button" class="btn btn-danger-ghost btn-sm hapus-baris">Hapus</button>
    </td>
</tr>
