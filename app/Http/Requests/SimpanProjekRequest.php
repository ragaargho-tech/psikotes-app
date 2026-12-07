<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanProjekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Nama projek unik dalam satu institusi; alat tes wajib dipilih minimal satu dari daftar baku. */
    public function rules(): array
    {
        $sekolahId = $this->route('school')?->id ?? $this->route('project')?->school_id;
        $projekId = $this->route('project')?->id;

        return [
            'nama' => [
                'required', 'string', 'max:100',
                Rule::unique('projects', 'nama')->where('school_id', $sekolahId)->ignore($projekId),
            ],
            'alat_tes' => ['required', 'array', 'min:1'],
            'alat_tes.*' => ['string', Rule::in(array_keys(Project::ALAT_TES))],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama projek', 'alat_tes' => 'alat tes'];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Nama projek sudah dipakai di institusi ini.',
            'alat_tes.required' => 'Pilih minimal satu alat tes.',
        ];
    }
}
