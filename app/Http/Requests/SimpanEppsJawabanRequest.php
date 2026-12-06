<?php

namespace App\Http\Requests;

use App\Models\EppsJawaban;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanEppsJawabanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'kode_norma' => ['required', Rule::in([1, 2, 3, 4])],
            // Formulir selalu mengirim 225 butir, kunci 1–225. Butir kosong dikirim sebagai string kosong.
            'jawaban' => ['required', 'array', 'size:'.EppsJawaban::JUMLAH_BUTIR],
            'jawaban.*' => ['nullable', Rule::in(['A', 'B', 'a', 'b'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode_norma.required' => 'Kode norma wajib dipilih.',
            'kode_norma.in' => 'Kode norma harus 1 sampai 4.',
            'jawaban.size' => 'Jumlah butir jawaban harus '.EppsJawaban::JUMLAH_BUTIR.'.',
            'jawaban.*.in' => 'Jawaban butir hanya boleh A atau B.',
        ];
    }
}
