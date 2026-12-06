<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanImporInstitusiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'berkas.required' => 'Pilih berkas Excel terlebih dahulu.',
            'berkas.file' => 'Berkas tidak bisa dibaca.',
            'berkas.mimes' => 'Berkas harus berformat .xlsx, .xls, atau .csv.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }
}
