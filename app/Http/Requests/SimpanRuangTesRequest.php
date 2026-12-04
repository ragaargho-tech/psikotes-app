<?php

namespace App\Http\Requests;

use App\Models\TestRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanRuangTesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $ruang = $this->route('ruangTes');

        return [
            'nama' => [
                'required', 'string', 'max:100',
                Rule::unique(TestRoom::class, 'nama')->ignore($ruang?->id),
            ],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique' => 'Nama ruang tes sudah dipakai.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'integer' => 'Kolom :attribute harus berupa angka.',
            'min' => 'Kolom :attribute minimal :min.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama' => 'nama ruang',
            'kapasitas' => 'kapasitas',
            'keterangan' => 'keterangan',
        ];
    }
}
