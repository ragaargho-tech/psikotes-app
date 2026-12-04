<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Kesimpulan asesor untuk laporan psikogram. */
class KesimpulanRequest extends FormRequest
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
            'kesimpulan' => ['required', 'string', 'min:20', 'max:'.config('reports.kesimpulan_maks')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'min' => 'Kolom :attribute minimal :min karakter.',
            'max' => 'Kolom :attribute maksimal :max karakter agar laporan tidak bertambah halaman.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['versi' => 'versi data', 'kesimpulan' => 'kesimpulan'];
    }
}
