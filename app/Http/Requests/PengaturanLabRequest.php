<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Data penutup laporan yang berlaku untuk seluruh lab. */
class PengaturanLabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'kepala_lab_nama' => ['required', 'string', 'max:150'],
            'kepala_lab_nip' => ['nullable', 'string', 'max:50'],
            'kota' => ['required', 'string', 'max:100'],
            'tujuan_tes_bawaan' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'kepala_lab_nama' => 'nama kepala lab',
            'kepala_lab_nip' => 'NIP kepala lab',
            'kota' => 'kota',
            'tujuan_tes_bawaan' => 'tujuan tes bawaan',
        ];
    }
}
