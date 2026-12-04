<?php

namespace App\Http\Requests;

use App\Models\TestParticipant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter daftar telaah (TLH-1). Semua isian opsional. */
class FilterTelaahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'school_id' => ['nullable', 'integer', Rule::exists('schools', 'id')],
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')],
            'status' => ['nullable', Rule::in(TestParticipant::STATUS_UNTUK_ASESOR)],
            'perlu_perhatian' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'integer' => 'Pilihan :attribute tidak valid.',
            'exists' => 'Pilihan :attribute tidak ditemukan.',
            'in' => 'Pilihan :attribute tidak valid.',
            'boolean' => 'Pilihan :attribute tidak valid.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'school_id' => 'sekolah',
            'class_id' => 'kelas',
            'status' => 'status',
            'perlu_perhatian' => 'penanda',
        ];
    }
}
