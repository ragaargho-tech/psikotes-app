<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanImporAlatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'alat' => ['required', 'in:cfit,epps'],
            'berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alat.required' => 'Jenis alat tes wajib dipilih.',
            'alat.in' => 'Jenis alat tes tidak dikenal.',
            'berkas.required' => 'Berkas template wajib dipilih.',
            'berkas.mimes' => 'Berkas harus berformat .xlsx atau .xls.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }
}
