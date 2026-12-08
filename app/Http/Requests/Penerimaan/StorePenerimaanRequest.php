<?php

namespace App\Http\Requests\Penerimaan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePenerimaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'admin_gudang';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->no_faktur)) {
            $this->merge(['no_faktur' => trim($this->no_faktur)]);
        }

        $details = $this->input('details');

        if (! is_array($details)) {
            return;
        }

        foreach ($details as $index => $detail) {
            if (! is_array($detail)) {
                continue;
            }

            if (isset($detail['kode_barang']) && is_string($detail['kode_barang'])) {
                $details[$index]['kode_barang'] = trim($detail['kode_barang']);
            }

            if (isset($detail['catatan']) && is_string($detail['catatan'])) {
                $details[$index]['catatan'] = trim($detail['catatan']);
            }
        }

        $this->merge(['details' => $details]);
    }

    public function rules(): array
    {
        return [
            'no_faktur' => ['required', 'string', 'max:50', 'unique:penerimaan,no_faktur'],
            'pemasok_id' => ['required', 'integer', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'status_bayar' => ['required', Rule::in(['tunai', 'utang', 'lunas'])],
            'jatuh_tempo' => ['nullable', 'date', 'after_or_equal:tanggal', 'required_if:status_bayar,utang'],

            'details' => ['required', 'array', 'min:1', 'max:50'],
            'details.*.kode_barang' => [
                'required',
                'string',
                'distinct',
                Rule::exists('barang', 'kode')->where('aktif', 1),
            ],
            'details.*.jumlah_faktur' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'details.*.jumlah_baik' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'details.*.jumlah_rusak' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'details.*.catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_faktur.required' => 'Nomor faktur wajib diisi.',
            'no_faktur.unique' => 'Nomor faktur sudah digunakan pada penerimaan lain.',
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'pemasok_id.exists' => 'Pemasok yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal penerimaan wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal penerimaan tidak boleh melebihi hari ini.',
            'status_bayar.required' => 'Status pembayaran wajib dipilih.',
            'status_bayar.in' => 'Status pembayaran tidak valid.',
            'jatuh_tempo.required_if' => 'Jatuh tempo wajib diisi untuk pembayaran utang.',
            'jatuh_tempo.after_or_equal' => 'Jatuh tempo tidak boleh sebelum tanggal penerimaan.',
            'details.required' => 'Minimal satu barang harus ditambahkan.',
            'details.min' => 'Minimal satu barang harus ditambahkan.',
            'details.max' => 'Maksimal 50 baris barang dalam satu penerimaan.',
            'details.*.kode_barang.required' => 'Barang pada setiap baris wajib dipilih.',
            'details.*.kode_barang.distinct' => 'Barang yang sama tidak boleh muncul lebih dari sekali.',
            'details.*.kode_barang.exists' => 'Barang tidak ditemukan atau sudah nonaktif.',
            'details.*.jumlah_faktur.required' => 'Jumlah faktur wajib diisi.',
            'details.*.jumlah_faktur.min' => 'Jumlah faktur harus lebih dari nol.',
            'details.*.jumlah_baik.required' => 'Jumlah barang baik wajib diisi.',
            'details.*.jumlah_baik.min' => 'Jumlah barang baik tidak boleh negatif.',
            'details.*.jumlah_rusak.required' => 'Jumlah barang rusak wajib diisi.',
            'details.*.jumlah_rusak.min' => 'Jumlah barang rusak tidak boleh negatif.',
            'details.*.catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $details = $this->input('details', []);
                $kodeTerlihat = [];

                foreach ($details as $index => $detail) {
                    $faktur = (int) ($detail['jumlah_faktur'] ?? 0);
                    $baik = (int) ($detail['jumlah_baik'] ?? 0);
                    $rusak = (int) ($detail['jumlah_rusak'] ?? 0);
                    $kode = strtoupper(trim((string) ($detail['kode_barang'] ?? '')));

                    if ($kode !== '' && isset($kodeTerlihat[$kode])) {
                        $validator->errors()->add(
                            "details.$index.kode_barang",
                            'Barang yang sama tidak boleh muncul lebih dari sekali.'
                        );
                    }

                    $kodeTerlihat[$kode] = true;

                    if ($baik + $rusak !== $faktur) {
                        $validator->errors()->add(
                            "details.$index.jumlah_baik",
                            'Jumlah barang baik + rusak harus sama dengan jumlah faktur.'
                        );
                    }
                }
            },
        ];
    }
}
