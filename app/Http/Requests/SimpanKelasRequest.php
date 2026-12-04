<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'kelas_nama' => ['required', 'string', 'max:50', Rule::unique('classes', 'nama')->where('school_id', $this->route('school')->id)],
            'kelas_angkatan' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'unique' => 'Kelas dengan nama ini sudah ada di institusi ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'kelas_nama' => 'nama kelas',
            'kelas_angkatan' => 'angkatan',
        ];
    }
}
