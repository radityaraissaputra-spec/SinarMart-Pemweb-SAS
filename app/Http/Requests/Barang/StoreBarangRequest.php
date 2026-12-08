<?php

namespace App\Http\Requests\Barang;

use Illuminate\Foundation\Http\FormRequest;

class StoreBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->peran, ['pemilik', 'admin_gudang'], true);
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:barang,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'gte:harga_beli'],
            'stok' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode barang wajib diisi.',
            'kode.unique' => 'Kode barang sudah digunakan.',
            'kode.regex' => 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'nama.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_beli.numeric' => 'Harga beli harus berupa angka.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.gte' => 'Harga jual tidak boleh lebih rendah dari harga beli.',
            'stok.required' => 'Stok awal wajib diisi.',
            'stok.integer' => 'Stok awal harus berupa bilangan bulat.',
            'stok.min' => 'Stok awal tidak boleh negatif.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
        ];
    }
}
