<?php

namespace App\Http\Requests;

use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanInstitusiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150', Rule::unique('schools', 'nama')->ignore($this->route('school'))],
            'alamat' => ['nullable', 'string', 'max:255'],
            'jenis' => ['nullable', Rule::in(array_keys(School::JENIS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'unique' => 'Institusi dengan nama ini sudah ada.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama' => 'nama institusi',
            'alamat' => 'alamat',
            'jenis' => 'jenis institusi',
        ];
    }
}
