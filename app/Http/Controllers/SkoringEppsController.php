<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanEppsJawabanRequest;
use App\Models\AuditLog;
use App\Models\EppsJawaban;
use App\Models\TestParticipant;
use App\Services\Psikotes\CfitScoringService;
use App\Services\Psikotes\EppsCalculator;
use App\Services\Psikotes\EppsPenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Laman input jawaban butir EPPS (225 pasangan A/B) per peserta, dibuka dari kolom EPPS di daftar skor. */
class SkoringEppsController extends Controller
{
    public function __construct(
        private CfitScoringService $cfitScoring,
        private EppsCalculator $epps,
        private EppsPenilaianService $penilaian,
    ) {}

    /** Filter daftar skor (institusi, kelas) yang dibawa bolak-balik antara daftar dan laman ini. */
    private function filterDaftar(Request $request): array
    {
        return $request->only(['sekolah', 'kelas', 'projek']);
    }

    public function edit(Request $request, TestParticipant $participant): View
    {
        return view('skoring.epps', $this->datahalaman($request, $participant) + ['dariDaftar' => false]);
    }

    /** Fragmen EPPS untuk pop-up di daftar skor (tanpa kerangka laman). */
    public function panel(Request $request, TestParticipant $participant): View
    {
        return view('skoring.partials.epps-isi', $this->datahalaman($request, $participant) + ['dariDaftar' => true]);
    }

    /** Data yang dipakai laman penuh dan pop-up: identitas, jawaban, kode norma, dan hasil bila sudah lengkap. */
    private function datahalaman(Request $request, TestParticipant $participant): array
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student.school', 'testSession', 'eppsJawaban']);

        $siswa = $participant->student;
        $usiaBulan = $this->cfitScoring->usiaBulanPadaTanggalTes($siswa?->tanggal_lahir, $participant->testSession->tanggal);
        $usiaTahun = $usiaBulan !== null ? intdiv($usiaBulan, 12) : null;
        $kodeDefault = $this->epps->kodeNormaDefault($usiaTahun, $siswa?->jenis_kelamin);

        $jawaban = $participant->eppsJawaban?->jawaban ?? str_repeat('.', EppsJawaban::JUMLAH_BUTIR);
        $terisi = substr_count($jawaban, 'A') + substr_count($jawaban, 'B');
        $kodeTersimpan = $participant->eppsJawaban?->kode_norma ?? $kodeDefault;

        // Hasil hanya dihitung bila 225 butir sudah terisi dan kode norma sudah ada.
        $hasil = ($terisi === EppsJawaban::JUMLAH_BUTIR && $kodeTersimpan !== null)
            ? $this->penilaian->hitung($jawaban, $kodeTersimpan)
            : null;

        return [
            'participant' => $participant,
            'filter' => $this->filterDaftar($request),
            'jawaban' => $jawaban,
            'terisi' => $terisi,
            'belumDiisi' => EppsJawaban::JUMLAH_BUTIR - $terisi,
            'hasil' => $hasil,
            'siswa' => $participant->student,
            'kodeTersimpan' => $kodeTersimpan,
            'kodeDefault' => $kodeDefault,
            'usiaTeks' => $usiaBulan !== null ? $this->cfitScoring->formatUsia($usiaBulan) : null,
            'labelKode' => EppsCalculator::LABEL_KODE_NORMA,
            'batasUsia' => EppsCalculator::BATAS_USIA_MAHASISWA,
        ];
    }

    public function update(SimpanEppsJawabanRequest $request, TestParticipant $participant): RedirectResponse
    {
        $filter = $this->filterDaftar($request);

        Gate::authorize('isiHasil', $participant);

        $data = $request->validated();

        // Hanya A dan B yang disimpan (huruf kecil dinormalkan); selain itu dicatat sebagai belum diisi.
        $jawaban = '';
        for ($nomor = 1; $nomor <= EppsJawaban::JUMLAH_BUTIR; $nomor++) {
            $huruf = strtoupper((string) ($data['jawaban'][$nomor] ?? ''));
            $jawaban .= in_array($huruf, ['A', 'B'], true) ? $huruf : '.';
        }

        $hasil = EppsJawaban::updateOrCreate(
            ['test_participant_id' => $participant->id],
            ['kode_norma' => (int) $data['kode_norma'], 'jawaban' => $jawaban],
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'simpan_jawaban_epps',
            'tabel' => 'epps_jawaban',
            'record_id' => $hasil->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        // Jawaban lengkap (225 butir terisi A/B): kembali ke daftar skor dengan filter yang sama.
        if (! str_contains($jawaban, '.')) {
            return redirect()->route('skoring.index', $filter)->with('status', 'epps-lengkap');
        }

        // Masih ada butir kosong: jawaban tetap tersimpan, dan nomor yang kosong ditandai di laman ini.
        $kosong = [];
        for ($nomor = 1; $nomor <= EppsJawaban::JUMLAH_BUTIR; $nomor++) {
            if ($jawaban[$nomor - 1] === '.') {
                $kosong[] = $nomor;
            }
        }

        // Dari pop-up daftar skor: kembali ke daftar, dan jumlah butir kosong ditampilkan sebagai notifikasi.
        if ($request->input('dari') === 'daftar') {
            return redirect()->route('skoring.index', $filter)
                ->with('status', 'epps-tersimpan')
                ->with('belum_diisi', count($kosong));
        }

        return redirect()->route('skoring.epps', [$participant] + $filter)
            ->with('status', 'epps-tersimpan')
            ->with('butir_kosong', $kosong);
    }
}
