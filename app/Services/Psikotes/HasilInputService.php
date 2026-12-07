<?php

namespace App\Services\Psikotes;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CfitResult;
use App\Models\EppsResult;
use App\Models\EppsScore;
use App\Models\EppsVariable;
use App\Models\InterestResult;
use App\Models\LearningStyleResult;
use App\Models\NormCfit;
use App\Models\TestParticipant;
use App\Models\User;
use App\Services\Psikotes\Concerns\MemeriksaVersiPeserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HasilInputService
{
    use MemeriksaVersiPeserta;

    /** Kategori EPPS yang dipilih operator dipetakan ke kode yang disimpan di epps_scores. */
    public const KODE_KATEGORI = [
        'Sangat Rendah' => 'SR',
        'Rendah' => 'R',
        'Sedang' => 'C',
        'Tinggi' => 'T',
        'Sangat Tinggi' => 'ST',
    ];

    public const RIASEC = [
        'R' => 'Realistic',
        'I' => 'Investigative',
        'A' => 'Artistic',
        'S' => 'Social',
        'E' => 'Enterprising',
        'C' => 'Conventional',
    ];

    public const KONSISTENSI_MINAT = ['Tinggi', 'Sedang', 'Rendah'];

    public function __construct(private EppsCalculator $epps, private CfitScoringService $cfitScoring) {}

    /**
     * Menyimpan seluruh isian hasil satu peserta dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data  hasil validasi SimpanHasilRequest
     *
     * @throws ValidationException bila data sudah diubah pengguna lain sejak halaman dibuka
     */
    public function simpan(TestParticipant $participant, array $data, User $user): void
    {
        $this->cekVersi($participant, $data['versi']);

        DB::transaction(function () use ($participant, $data, $user) {
            $sebelum = $this->ringkasan($participant);

            $this->simpanCfit($participant, $data['cfit']);
            $this->simpanEpps($participant, $data['epps']);
            $this->simpanGayaBelajar($participant, $data['gaya']);
            $this->simpanMinat($participant, $data['minat']);

            $participant->touch();

            // Log hanya berisi skor dan kode; nama dan NISN siswa tidak ikut dicatat.
            AuditLog::create([
                'user_id' => $user->id,
                'aksi' => 'simpan_hasil',
                'tabel' => 'test_participants',
                'record_id' => $participant->id,
                'data_lama' => $sebelum,
                'data_baru' => $this->ringkasan($participant),
            ]);
        });
    }

    /** Kategori IQ dari rentang Category domain iq; null bila IQ belum diisi. */
    public function kategoriIq(?int $iq): ?string
    {
        if ($iq === null) {
            return null;
        }

        return Category::query()->domain('iq')->get()
            ->first(fn (Category $kategori) => $iq >= $kategori->batas_bawah
                && ($kategori->batas_atas === null || $iq <= $kategori->batas_atas))
            ?->label;
    }

    /**
     * @param  array<string, int|string|null>  $cfit
     * @param  bool  $izinkanTanpaIq  bila true dan IQ tidak bisa dihitung, skor subtes tetap disimpan dengan IQ kosong
     */
    public function simpanCfit(TestParticipant $participant, array $cfit, bool $izinkanTanpaIq = false): CfitResult
    {
        $participant->loadMissing(['student', 'testSession']);

        $skala = $cfit['skala'] ?? CfitScoringService::SKALA_BAWAAN;
        $usiaBulan = $this->cfitScoring->usiaBulanPadaTanggalTes($participant->student?->tanggal_lahir, $participant->testSession->tanggal);
        $totalRs = (int) $cfit['subtes_1'] + (int) $cfit['subtes_2'] + (int) $cfit['subtes_3'] + (int) $cfit['subtes_4'];

        try {
            $iq = $this->tentukanIq($cfit['iq_manual'] ?? null, $totalRs, $usiaBulan, $skala);
        } catch (ValidationException $e) {
            if (! $izinkanTanpaIq) {
                throw $e;
            }
            $iq = ['iq' => null, 'sumber' => null];
        }

        return CfitResult::updateOrCreate(
            ['test_participant_id' => $participant->id],
            [
                'skala' => $skala,
                'subtes_1' => $cfit['subtes_1'],
                'subtes_2' => $cfit['subtes_2'],
                'subtes_3' => $cfit['subtes_3'],
                'subtes_4' => $cfit['subtes_4'],
                'usia_tes' => $usiaBulan === null ? null : intdiv($usiaBulan, 12),
                'usia_bulan_tes' => $usiaBulan,
                'iq_manual' => $iq['iq'],
                'iq_sumber' => $iq['sumber'],
            ],
        );
    }

    /**
     * IQ yang diketik skorer selalu dipakai (sumber "manual"). Bila dikosongkan, IQ diambil dari tabel norma
     * skala CFIT yang dipilih menurut usia saat tes (bulan) dan total RS; bila norma belum bisa dipakai, skorer diminta
     * mengisi manual.
     *
     * @return array{iq: int, sumber: string}
     *
     * @throws ValidationException
     */
    private function tentukanIq(int|string|null $iqManual, int $totalRs, ?int $usiaBulan, string $skala): array
    {
        if ($iqManual !== null && $iqManual !== '') {
            return ['iq' => (int) $iqManual, 'sumber' => CfitResult::IQ_MANUAL];
        }

        $otomatis = $this->cfitScoring->iqOtomatis($totalRs, $usiaBulan, $skala);

        if ($otomatis['iq'] === null) {
            throw ValidationException::withMessages([
                'cfit.iq_manual' => $otomatis['alasan'].' Isi IQ secara manual.',
            ]);
        }

        return [
            'iq' => $otomatis['iq'],
            'sumber' => $otomatis['sumber'] === NormCfit::SUMBER_RESMI ? CfitResult::IQ_NORMA_RESMI : CfitResult::IQ_NORMA_PLACEHOLDER,
        ];
    }

    /** @param  array{kategori: array<string, string>, skor_match: int, kode_norma: int}  $epps */
    private function simpanEpps(TestParticipant $participant, array $epps): void
    {
        $hasil = EppsResult::updateOrCreate(
            ['test_participant_id' => $participant->id],
            [
                'kode_norma' => $epps['kode_norma'],
                'skor_match' => $epps['skor_match'],
                'konsistensi_kategori' => $this->epps->konsistensi($epps['skor_match'], $epps['kode_norma'])['kategori'],
            ],
        );

        $variabel = EppsVariable::all();

        // Kalkulator mengenal variabel lewat nama (mis. "Achievement"), sedangkan form memakai kode (mis. "ach").
        $kategoriPerNama = $variabel->mapWithKeys(fn (EppsVariable $v) => [$v->nama => $epps['kategori'][$v->kode]])->all();
        $skala = $this->epps->skalaPerVariabel($kategoriPerNama);

        foreach ($variabel as $v) {
            EppsScore::updateOrCreate(
                ['epps_result_id' => $hasil->id, 'epps_variable_id' => $v->id],
                [
                    'kategori_kode' => self::KODE_KATEGORI[$epps['kategori'][$v->kode]],
                    'skala' => $skala[$v->nama],
                ],
            );
        }
    }

    /** @param  array<string, int>  $gaya */
    private function simpanGayaBelajar(TestParticipant $participant, array $gaya): void
    {
        LearningStyleResult::updateOrCreate(
            ['test_participant_id' => $participant->id],
            ['visual' => $gaya['visual'], 'auditori' => $gaya['auditori'], 'kinestetik' => $gaya['kinestetik']],
        );
    }

    /** @param  array<string, string|null>  $minat */
    private function simpanMinat(TestParticipant $participant, array $minat): void
    {
        InterestResult::updateOrCreate(
            ['test_participant_id' => $participant->id],
            [
                'minat_1' => $minat['minat_1'],
                'minat_2' => $minat['minat_2'],
                'minat_3' => $minat['minat_3'],
                'konsistensi' => $minat['konsistensi'],
                'gambaran_profil' => $minat['gambaran_profil'] ?? null,
                'contoh_profesi' => $minat['contoh_profesi'] ?? null,
            ],
        );
    }

    /** Ringkasan isian (tanpa nama atau NISN) untuk disimpan di audit log. */
    private function ringkasan(TestParticipant $participant): array
    {
        $p = TestParticipant::with(['cfitResult', 'eppsResult.scores.variable', 'learningStyleResult', 'interestResult'])
            ->findOrFail($participant->id);

        return [
            'cfit' => $p->cfitResult?->only(['skala', 'subtes_1', 'subtes_2', 'subtes_3', 'subtes_4', 'usia_tes', 'usia_bulan_tes', 'iq_manual', 'iq_sumber']),
            'epps' => $p->eppsResult ? [
                'kode_norma' => $p->eppsResult->kode_norma,
                'skor_match' => $p->eppsResult->skor_match,
                'konsistensi_kategori' => $p->eppsResult->konsistensi_kategori,
                'kategori_kode' => $p->eppsResult->scores->mapWithKeys(fn (EppsScore $s) => [$s->variable->kode => $s->kategori_kode])->all(),
                'skala' => $p->eppsResult->scores->mapWithKeys(fn (EppsScore $s) => [$s->variable->kode => $s->skala])->all(),
            ] : null,
            'gaya' => $p->learningStyleResult?->only(['visual', 'auditori', 'kinestetik']),
            'minat' => $p->interestResult?->only(['minat_1', 'minat_2', 'minat_3', 'konsistensi']),
        ];
    }
}
