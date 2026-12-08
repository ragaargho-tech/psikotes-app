<?php

namespace App\Http\Requests;

use App\Models\PapiJawaban;
use App\Models\PapiKamus;
use App\Support\PapiKamus as Aturan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Simpan perubahan kamus norma PAPI.
 *  - kamus: semua baris yang sudah ada (kunci = id baris), boleh diubah simbol dan nilainya.
 *  - kamus_baru: isian baru untuk kode yang belum punya kamus, per kode dan per nomor baris (kunci = kode, lalu 0-4).
 *    Baris yang simbolnya kosong dilewati.
 * Dijaga: format simbol, nilai 1-5, dan satu angka mentah tidak boleh bernilai berbeda di dua simbol dalam kode yang sama.
 */
class SimpanKamusPapiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'kamus' => ['required', 'array'],
            'kamus.*.simbol' => ['required', 'string', 'max:20'],
            'kamus.*.nilai' => ['required', 'integer', 'between:'.Aturan::NILAI_MIN.','.Aturan::NILAI_MAX],
            'kamus_baru' => ['nullable', 'array'],
            'kamus_baru.*.*.simbol' => ['nullable', 'string', 'max:20'],
            'kamus_baru.*.*.nilai' => ['nullable', 'integer', 'between:'.Aturan::NILAI_MIN.','.Aturan::NILAI_MAX],
        ];
    }

    /**
     * Baris baru yang terisi (simbol tidak kosong), dengan kunci error-nya.
     *
     * @return list<array{kunci: string, kode: string, simbol: string, nilai: ?int, kunciNilai: string}>
     */
    public static function barisBaruTerisi(array $kamusBaru): array
    {
        $hasil = [];
        foreach ($kamusBaru as $kode => $rows) {
            foreach ((array) $rows as $nomor => $isi) {
                $simbol = trim((string) ($isi['simbol'] ?? ''));
                if ($simbol === '') {
                    continue;
                }
                $hasil[] = [
                    'kunci' => "kamus_baru.{$kode}.{$nomor}.simbol",
                    'kunciNilai' => "kamus_baru.{$kode}.{$nomor}.nilai",
                    'kode' => (string) $kode,
                    'simbol' => $simbol,
                    'nilai' => ($isi['nilai'] ?? '') === '' ? null : (int) $isi['nilai'],
                ];
            }
        }

        return $hasil;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $kamus = (array) $this->input('kamus', []);
            $baris = PapiKamus::query()->orderBy('urutan')->get();

            // Semua baris yang ada harus ikut dikirim, supaya tidak ada baris yang tertinggal dari formulir lama.
            if (count($kamus) !== $baris->count() || $baris->pluck('id')->diff(array_keys($kamus))->isNotEmpty()) {
                $v->errors()->add('kamus', 'Daftar norma sudah berubah. Muat ulang halaman lalu coba lagi.');

                return;
            }

            // Semua baris (lama dan baru) yang terisi: cek format, nilai, dan bentrok angka per kode.
            $daftar = [];
            foreach ($baris as $b) {
                $daftar[] = [
                    'kunci' => "kamus.{$b->id}.simbol",
                    'kode' => $b->kode,
                    'simbol' => trim((string) $kamus[$b->id]['simbol']),
                    'nilai' => (int) $kamus[$b->id]['nilai'],
                ];
            }

            foreach (self::barisBaruTerisi((array) $this->input('kamus_baru', [])) as $item) {
                if (! in_array($item['kode'], PapiJawaban::KODE, true)) {
                    $v->errors()->add($item['kunci'], 'Kode PAPI tidak dikenali.');

                    continue;
                }
                if ($item['nilai'] === null) {
                    $v->errors()->add($item['kunciNilai'], 'Pilih nilai untuk simbol ini.');

                    continue;
                }
                $daftar[] = $item;
            }

            $nilaiPerAngka = [];
            foreach ($daftar as $item) {
                $angka = Aturan::angka($item['simbol']);
                if ($angka === null) {
                    $v->errors()->add($item['kunci'], 'Simbol tidak dikenali. Pakai angka (4), rentang (0-2), atau daftar (2/3/8); angka 0 sampai 10.');

                    continue;
                }

                foreach ($angka as $a) {
                    $kunci = $item['kode'].':'.$a;
                    if (isset($nilaiPerAngka[$kunci]) && $nilaiPerAngka[$kunci] !== $item['nilai']) {
                        $v->errors()->add($item['kunci'], "Angka {$a} di PAPI_{$item['kode']} sudah bernilai {$nilaiPerAngka[$kunci]} pada simbol lain.");
                        break;
                    }
                    $nilaiPerAngka[$kunci] = $item['nilai'];
                }
            }
        });
    }
}
