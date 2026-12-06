<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanCfitJawabanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        // Jenis soal (config/cfit_kunci.php) menentukan skala, sehingga jumlah isian mengikuti skala itu.
        return [
            'jenis_soal' => ['required', Rule::in(array_keys(config('cfit_kunci.jenis')))],
            // Butir kosong dikirim sebagai string kosong. Kunci bagian dan nomor mengikuti batas soal skala.
            'jawaban' => ['required', 'array'],
            'jawaban.*' => ['array'],
            'jawaban.*.*' => ['nullable', 'string', 'max:1', Rule::in(['A', 'B', 'C', 'D', 'E', 'a', 'b', 'c', 'd', 'e'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jenis_soal.required' => 'Jenis soal wajib dipilih.',
            'jenis_soal.in' => 'Jenis soal tidak tersedia.',
            'jawaban.required' => 'Jawaban wajib dikirim.',
            'jawaban.*.*.in' => 'Jawaban butir hanya boleh A sampai E.',
            'jawaban.*.*.max' => 'Jawaban butir hanya satu huruf.',
        ];
    }
}
