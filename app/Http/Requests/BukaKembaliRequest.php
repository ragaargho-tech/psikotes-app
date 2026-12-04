<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Membuka kembali data final: catatan wajib supaya ada jejak alasannya. */
class BukaKembaliRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'versi' => ['required', 'string'],
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'min' => 'Kolom :attribute minimal :min karakter.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'versi' => 'versi data',
            'catatan' => 'catatan pembukaan kembali',
        ];
    }
}
