<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CfitKunci;
use App\Models\CfitScale;
use App\Models\NormCfit;
use App\Services\Psikotes\CfitScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Pengaturan Norma: daftar norma yang digunakan dan rincian norma CFIT (hanya baca). */
class NormaController extends Controller
{
    public function __construct(private CfitScoringService $cfit) {}

    public function index(): View
    {
        $kartu = [];

        foreach (config('norma') as $kode => $norma) {
            $kartu[] = [
                'kode' => $kode,
                'norma' => $norma,
                'ringkasan' => $this->ringkasan($kode),
            ];
        }

        return view('pengaturan.norma.index', ['kartu' => $kartu]);
    }

    public function show(Request $request, string $kode): View
    {
        abort_unless(array_key_exists($kode, config('norma')) && $kode === 'cfit', 404);

        $rincian = $this->skalaCfit()->map(fn (CfitScale $s) => [
            'kode' => Str::after($s->skala, 'skala '),
            'skala' => $s,
            'kelompok' => NormCfit::query()
                ->where('skala', $s->skala)
                ->selectRaw('kelompok, usia_bulan_min, usia_bulan_max, sumber, COUNT(*) AS baris')
                ->groupBy('kelompok', 'usia_bulan_min', 'usia_bulan_max', 'sumber')
                ->orderBy('usia_bulan_min')
                ->get()
                ->map(fn (NormCfit $baris) => [
                    'kelompok' => $baris->kelompok,
                    'usia' => $this->labelUsia((int) $baris->usia_bulan_min, (int) $baris->usia_bulan_max),
                    'baris' => (int) $baris->getAttribute('baris'),
                    'sumber' => $baris->sumber,
                ]),
        ]);

        // Tab dipilih lewat ?skala=2, ?skala=3, atau ?skala=iq. Bila nilainya tidak dikenal, dipakai tab pertama (atau IQ).
        $tabDikenal = [...$rincian->pluck('kode')->all(), 'iq', 'kunci'];
        $tab = in_array($request->query('skala'), $tabDikenal, true)
            ? (string) $request->query('skala')
            : (string) ($rincian->first()['kode'] ?? 'iq');

        return view('pengaturan.norma.show', [
            'kode' => $kode,
            'norma' => config('norma.'.$kode),
            'ringkasan' => $this->ringkasan($kode),
            'rincian' => $rincian,
            'tab' => $tab,
            'tabelSkala3' => $tab === '3' ? $this->tabelSkala3() : null,
            'tabelIq' => $tab === 'iq' ? $this->tabelKategoriIq() : null,
            'kunci' => $tab === 'kunci' ? $this->dataKunci((string) $request->query('jenis')) : null,
        ]);
    }

    /**
     * Data tab Kunci soal: pilihan jenis tes, dan kunci jenis yang dipilih (bila belum dipilih, jenis pertama).
     *
     * @return array{pilihan: array<string, string>, jenis: string, batas: array<int, int>, isian: array<int, array<int, string>>, terisi: int, jumlah: int}
     */
    private function dataKunci(string $jenisDipilih): array
    {
        $daftar = config('cfit_kunci.jenis');
        $jenis = array_key_exists($jenisDipilih, $daftar) ? $jenisDipilih : (string) array_key_first($daftar);
        $batas = $this->cfit->batasSubtes($daftar[$jenis]['skala']);
        $simpan = (string) CfitKunci::where('jenis_tes', $jenis)->value('kunci');

        // Tiap butir punya dua slot kunci (kunci pertama dan kedua) di dalam string: slot 2i dan 2i+1.
        $isian = [];
        $terisi = 0;
        $butir = 0;
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $pertama = $this->hurufKunci($simpan[$butir * 2] ?? null) ?? '';
                $kedua = $this->hurufKunci($simpan[$butir * 2 + 1] ?? null) ?? '';
                $isian[$bagian][$nomor] = [0 => $pertama, 1 => $kedua];
                if ($pertama !== '' || $kedua !== '') {
                    $terisi++;
                }
                $butir++;
            }
        }

        $pilihan = array_map(fn ($j) => $j['label'], $daftar);

        return [
            'pilihan' => $pilihan,
            'jenis' => $jenis,
            'batas' => $batas,
            'isian' => $isian,
            'terisi' => $terisi,
            'jumlah' => array_sum($batas),
        ];
    }

    /** Simpan kunci jawaban satu jenis tes. Tiap jenis tes punya kunci sendiri. */
    public function simpanKunci(Request $request, string $kode): RedirectResponse
    {
        abort_unless($kode === 'cfit', 404);

        $daftar = config('cfit_kunci.jenis');
        $data = $request->validate([
            'jenis' => ['required', 'string', 'in:'.implode(',', array_keys($daftar))],
            'kunci' => ['required', 'array'],
            'kunci.*' => ['array'],
            'kunci.*.*' => ['array'],
            'kunci.*.*.*' => ['nullable', 'string', 'max:1'],
        ]);

        // Tiap butir: kunci pertama dan kedua. Kunci kedua dikosongkan bila sama dengan yang pertama,
        // supaya satu jawaban tidak dihitung dua kali.
        $batas = $this->cfit->batasSubtes($daftar[$data['jenis']]['skala']);
        $kunci = '';
        $belumDiisi = 0;
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $pilihan = $data['kunci'][$bagian][$nomor] ?? [];
                $pertama = $this->hurufKunci($pilihan[0] ?? null) ?? '.';
                $kedua = $this->hurufKunci($pilihan[1] ?? null) ?? '.';
                if ($kedua === $pertama) {
                    $kedua = '.';
                }
                if ($pertama === '.' && $kedua === '.') {
                    $belumDiisi++;
                }
                $kunci .= $pertama.$kedua;
            }
        }

        $hasil = CfitKunci::updateOrCreate(['jenis_tes' => $data['jenis']], ['kunci' => $kunci]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'simpan_kunci_cfit',
            'tabel' => 'cfit_kunci',
            'record_id' => $hasil->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        return redirect()->route('pengaturan.norma.show', ['kode' => $kode, 'skala' => 'kunci', 'jenis' => $data['jenis']])
            ->with('status', 'kunci-tersimpan')
            ->with('belum_diisi', $belumDiisi);
    }

    /** Huruf kunci A–E (huruf besar), atau null bila kosong atau tidak valid. */
    private function hurufKunci(?string $isi): ?string
    {
        $huruf = strtoupper((string) $isi);

        return in_array($huruf, ['A', 'B', 'C', 'D', 'E'], true) ? $huruf : null;
    }

    /** Tabel kategori IQ CFIT (referensi tampilan) dari database/seeders/data. */
    private function tabelKategoriIq(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/cfit_kategori_iq.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Tabel B (norma manual Skala 3, Bentuk A dan B) dari database/seeders/data. Hanya untuk tampilan. */
    private function tabelSkala3(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/cfit_tabel_b_skala3.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Usia dalam bulan (tahun x 12 + bulan) ditampilkan sebagai "tahun;bulan". Batas atas sangat besar berarti tanpa batas. */
    private function labelUsia(int $bulanMin, int $bulanMax): string
    {
        $dari = intdiv($bulanMin, 12).';'.($bulanMin % 12);

        if ($bulanMax >= 1199) {
            return $dari.' ke atas';
        }

        return $dari.' – '.intdiv($bulanMax, 12).';'.($bulanMax % 12);
    }

    /** @return array{skala: list<string>, kelompok: int, baris: int, sumber: string} */
    private function ringkasan(string $kode): array
    {
        return match ($kode) {
            'cfit' => [
                'skala' => $this->skalaCfit()->map(fn (CfitScale $s) => $s->label)->values()->all(),
                'kelompok' => NormCfit::query()->distinct()->count('kelompok'),
                'baris' => NormCfit::count(),
                'sumber' => $this->sumberCfit(),
            ],
            default => ['skala' => [], 'kelompok' => 0, 'baris' => 0, 'sumber' => 'belum dimuat'],
        };
    }

    /** @return \Illuminate\Support\Collection<int, CfitScale> */
    private function skalaCfit()
    {
        return CfitScale::where('aktif', true)->orderBy('skala')->get();
    }

    /** "sementara" bila masih ada norma placeholder (rumus Z-score), "resmi" bila semuanya resmi, "belum dimuat" bila kosong. */
    private function sumberCfit(): string
    {
        $sumber = NormCfit::query()->distinct()->pluck('sumber')->all();

        if ($sumber === []) {
            return 'belum dimuat';
        }

        return in_array(NormCfit::SUMBER_PLACEHOLDER, $sumber, true) ? 'sementara' : 'resmi';
    }
}
