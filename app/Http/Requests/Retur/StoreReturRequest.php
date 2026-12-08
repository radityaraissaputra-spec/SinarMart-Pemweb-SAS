<?php

namespace App\Http\Requests\Retur;

use App\Models\DetailTransaksi;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\ReturService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'kasir';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->alasan)) {
            $this->merge(['alasan' => trim($this->alasan)]);
        }
    }

    public function rules(): array
    {
        return [
            'transaksi_id' => ['required', 'integer', 'exists:transaksi,id'],
            'kode_barang' => ['required', 'string', 'max:20', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'alasan' => ['required', 'string', 'max:1000'],
            'tindakan' => ['required', Rule::in(['uang_kembali', 'tukar_barang'])],
            'layak_jual' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaksi_id.required' => 'Transaksi wajib dipilih.',
            'transaksi_id.integer' => 'Transaksi tidak valid.',
            'transaksi_id.exists' => 'Transaksi tidak ditemukan.',
            'kode_barang.required' => 'Barang yang diretur wajib dipilih.',
            'kode_barang.exists' => 'Barang tidak ditemukan.',
            'jumlah.required' => 'Jumlah retur wajib diisi.',
            'jumlah.integer' => 'Jumlah retur harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah retur harus lebih dari nol.',
            'alasan.required' => 'Alasan retur wajib diisi.',
            'alasan.max' => 'Alasan retur maksimal 1000 karakter.',
            'tindakan.required' => 'Tindakan retur wajib dipilih.',
            'tindakan.in' => 'Tindakan retur tidak valid.',
            'layak_jual.required' => 'Status kelayakan barang wajib dipilih.',
            'layak_jual.boolean' => 'Status kelayakan barang tidak valid.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $transaksi = Transaksi::query()
                    ->with('shift')
                    ->find((int) $this->input('transaksi_id'));

                if ($transaksi === null) {
                    return;
                }

                $pengguna = $this->user();

                if ($transaksi->shift === null || (int) $transaksi->shift->kasir_id !== (int) $pengguna->id) {
                    $validator->errors()->add(
                        'transaksi_id',
                        'Transaksi ini bukan milik shift Anda.'
                    );

                    return;
                }

                if (now()->greaterThan($transaksi->waktu->copy()->addDays(2))) {
                    $validator->errors()->add(
                        'transaksi_id',
                        'Pengajuan retur melewati batas 2 hari setelah transaksi.'
                    );

                    return;
                }

                $kodeBarang = (string) $this->input('kode_barang');

                $detail = DetailTransaksi::query()
                    ->where('transaksi_id', $transaksi->id)
                    ->where('kode_barang', $kodeBarang)
                    ->first();

                if ($detail === null) {
                    $validator->errors()->add(
                        'kode_barang',
                        'Barang tersebut tidak ada pada transaksi ini.'
                    );

                    return;
                }

                $sisa = app(ReturService::class)->sisaYangBolehDiretur(
                    $transaksi->id,
                    $kodeBarang,
                    (int) $detail->jumlah
                );

                if ((int) $this->input('jumlah') > $sisa) {
                    $validator->errors()->add(
                        'jumlah',
                        'Jumlah retur melebihi jumlah pembelian dikurangi retur yang sudah disetujui (sisa '
                        . $sisa . ').'
                    );
                }

                $sudahMenunggu = Retur::query()
                    ->where('transaksi_id', $transaksi->id)
                    ->where('kode_barang', $kodeBarang)
                    ->where('status', 'menunggu')
                    ->exists();

                if ($sudahMenunggu) {
                    $validator->errors()->add(
                        'kode_barang',
                        'Sudah ada pengajuan retur yang menunggu verifikasi untuk barang ini.'
                    );
                }
            },
        ];
    }
}
