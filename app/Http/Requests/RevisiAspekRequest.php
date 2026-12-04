<?php

namespace App\Http\Requests;

use App\Services\Psikotes\EppsCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Revisi satu aspek psikogram oleh asesor. Alasan wajib. */
class RevisiAspekRequest extends FormRequest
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
            'kode' => ['required', 'string', Rule::in(array_keys(EppsCalculator::ASPEK))],
            'nilai_baru' => ['required', 'integer', 'between:1,5'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'integer' => 'Kolom :attribute harus berupa angka bulat.',
            'between' => 'Kolom :attribute harus antara :min dan :max.',
            'in' => 'Pilih aspek yang tersedia pada daftar.',
            'min' => 'Kolom :attribute minimal :min karakter.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'versi' => 'versi data',
            'kode' => 'aspek',
            'nilai_baru' => 'nilai baru',
            'alasan' => 'alasan revisi',
        ];
    }
}
