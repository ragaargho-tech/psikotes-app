<?php

namespace App\Http\Requests;

use App\Models\EppsVariable;
use App\Services\Psikotes\CfitScoringService;
use App\Services\Psikotes\EppsCalculator;
use App\Services\Psikotes\GayaBelajarCalculator;
use App\Services\Psikotes\HasilInputService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanHasilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $cfit = app(CfitScoringService::class);
        $skalaAktif = $cfit->kodeSkalaAktif();

        // Batas skor tiap subtes mengikuti skala yang dipilih (jumlah soal berbeda per skala).
        $skala = in_array($this->input('cfit.skala'), $skalaAktif, true) ? $this->input('cfit.skala') : CfitScoringService::SKALA_BAWAAN;
        $batas = in_array($skala, $skalaAktif, true) ? $cfit->batasSubtes($skala) : [];

        $rules = [
            'versi' => ['required', 'string'],
            'cfit.skala' => ['nullable', Rule::in($skalaAktif)],
            // Dikosongkan = IQ dihitung dari tabel norma menurut usia saat tes (lihat HasilInputService).
            'cfit.iq_manual' => ['nullable', 'integer', 'between:0,200'],
            'epps.skor_match' => ['required', 'integer', 'between:0,16'],
            'epps.kode_norma' => ['required', 'integer', 'between:1,4'],
            'gaya.visual' => ['required', 'integer', 'between:0,30'],
            'gaya.auditori' => ['required', 'integer', 'between:0,30'],
            'gaya.kinestetik' => ['required', 'integer', 'between:0,30'],
            'minat.minat_1' => ['required', Rule::in(array_keys(HasilInputService::RIASEC))],
            'minat.minat_2' => ['required', Rule::in(array_keys(HasilInputService::RIASEC))],
            'minat.minat_3' => ['required', Rule::in(array_keys(HasilInputService::RIASEC))],
            'minat.konsistensi' => ['required', Rule::in(HasilInputService::KONSISTENSI_MINAT)],
            'minat.gambaran_profil' => ['nullable', 'string', 'max:2000'],
            'minat.contoh_profesi' => ['nullable', 'string', 'max:2000'],
        ];

        foreach ([1, 2, 3, 4] as $nomor) {
            $rules["cfit.subtes_$nomor"] = ['required', 'integer', isset($batas[$nomor]) ? 'between:0,'.$batas[$nomor] : 'min:0'];
        }

        foreach (EppsVariable::query()->pluck('kode') as $kode) {
            $rules["epps.kategori.$kode"] = ['required', Rule::in(EppsCalculator::KATEGORI)];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'integer' => 'Kolom :attribute harus berupa angka bulat.',
            'between' => 'Kolom :attribute harus antara :min dan :max.',
            'in' => 'Pilih nilai yang tersedia pada daftar untuk :attribute.',
            'cfit.skala.in' => 'Skala CFIT yang dipilih belum punya data. Pilih skala yang tersedia.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'epps.kategori.*.in' => 'Pilih kategori EPPS dari daftar yang tersedia.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'versi' => 'versi data',
            'cfit.skala' => 'skala CFIT',
            'cfit.subtes_1' => 'skor subtes 1',
            'cfit.subtes_2' => 'skor subtes 2',
            'cfit.subtes_3' => 'skor subtes 3',
            'cfit.subtes_4' => 'skor subtes 4',
            'cfit.iq_manual' => 'IQ',
            'epps.skor_match' => 'skor match konsistensi',
            'epps.kode_norma' => 'kode norma',
            'gaya.visual' => 'gaya visual',
            'gaya.auditori' => 'gaya auditori',
            'gaya.kinestetik' => 'gaya kinestetik',
            'minat.minat_1' => 'minat 1',
            'minat.minat_2' => 'minat 2',
            'minat.minat_3' => 'minat 3',
            'minat.konsistensi' => 'konsistensi minat',
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $gaya = $this->input('gaya', []);
                $total = (int) ($gaya['visual'] ?? 0) + (int) ($gaya['auditori'] ?? 0) + (int) ($gaya['kinestetik'] ?? 0);

                if ($validator->errors()->has('gaya.visual') || $validator->errors()->has('gaya.auditori') || $validator->errors()->has('gaya.kinestetik')) {
                    return;
                }

                if ($total !== GayaBelajarCalculator::TOTAL) {
                    $validator->errors()->add('gaya', 'Jumlah visual, auditori, dan kinestetik harus '.GayaBelajarCalculator::TOTAL.'. Saat ini '.$total.'.');
                }
            },
            function (Validator $validator) {
                $minat = array_filter([
                    $this->input('minat.minat_1'),
                    $this->input('minat.minat_2'),
                    $this->input('minat.minat_3'),
                ]);

                if (count($minat) === 3 && count(array_unique($minat)) !== 3) {
                    $validator->errors()->add('minat', 'Tiga minat tidak boleh sama.');
                }
            },
        ];
    }
}
