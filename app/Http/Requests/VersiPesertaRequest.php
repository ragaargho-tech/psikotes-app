<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aksi alur status yang hanya butuh versi data (serahkan, tandai ditelaah, setujui). */
class VersiPesertaRequest extends FormRequest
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
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => 'Kolom :attribute wajib diisi.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['versi' => 'versi data'];
    }
}
