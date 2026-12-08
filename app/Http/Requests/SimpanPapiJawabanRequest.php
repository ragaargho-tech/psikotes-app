<?php

namespace App\Http\Requests;

use App\Models\PapiJawaban;
use Illuminate\Foundation\Http\FormRequest;

class SimpanPapiJawabanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // Formulir selalu mengirim 20 isian (urutan kode PAPI). Tiap isian satu angka 0-9; kosong dikirim sebagai string kosong.
            'jawaban' => ['required', 'array', 'size:'.PapiJawaban::JUMLAH],
            'jawaban.*' => ['nullable', 'in:0,1,2,3,4,5,6,7,8,9'],
        ];
    }
}
