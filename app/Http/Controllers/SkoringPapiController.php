<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPapiJawabanRequest;
use App\Models\AuditLog;
use App\Models\PapiJawaban;
use App\Models\TestParticipant;
use App\Support\PapiStandar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Laman input PAPI Kostick per peserta, dibuka dari kolom PAPI Kostick di daftar skor (laman penuh atau pop-up). */
class SkoringPapiController extends Controller
{
    /** Filter daftar skor yang dibawa bolak-balik antara daftar dan laman ini. */
    private function filterDaftar(Request $request): array
    {
        return $request->only(['sekolah', 'kelas', 'projek']);
    }

    public function edit(Request $request, TestParticipant $participant): View
    {
        return view('skoring.papi', $this->datahalaman($request, $participant) + ['dariDaftar' => false]);
    }

    /** Fragmen PAPI untuk pop-up di daftar skor (tanpa kerangka laman). */
    public function panel(Request $request, TestParticipant $participant): View
    {
        return view('skoring.partials.papi-isi', $this->datahalaman($request, $participant) + ['dariDaftar' => true]);
    }

    /** @return array<string, mixed> */
    private function datahalaman(Request $request, TestParticipant $participant): array
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student.school', 'papiJawaban']);

        $jawaban = $participant->papiJawaban?->jawaban ?? str_repeat('.', PapiJawaban::JUMLAH);

        return [
            'participant' => $participant,
            'filter' => $this->filterDaftar($request),
            'siswa' => $participant->student,
            'jawaban' => $jawaban,
            'terisi' => PapiJawaban::JUMLAH - substr_count($jawaban, '.'),
            'belumDiisi' => (int) session('belum_diisi', 0),
            'standar' => PapiStandar::untuk($jawaban),
            'jumlahButir' => PapiJawaban::JUMLAH,
            'kodePapi' => PapiJawaban::KODE,
        ];
    }

    public function update(SimpanPapiJawabanRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $data = $request->validated();

        // Satu angka 0-9 per kode; isian kosong dicatat sebagai '.' (belum diisi).
        $jawaban = '';
        for ($nomor = 1; $nomor <= PapiJawaban::JUMLAH; $nomor++) {
            $angka = (string) ($data['jawaban'][$nomor] ?? '');
            $jawaban .= ctype_digit($angka) ? $angka : '.';
        }

        $hasil = PapiJawaban::updateOrCreate(
            ['test_participant_id' => $participant->id],
            ['jawaban' => $jawaban],
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'simpan_jawaban_papi',
            'tabel' => 'papi_jawaban',
            'record_id' => $hasil->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        $filter = $this->filterDaftar($request);
        $kosong = substr_count($jawaban, '.');

        $tujuan = $request->input('dari') === 'daftar'
            ? redirect()->route('skoring.index', $filter)
            : redirect()->route('skoring.papi', [$participant] + $filter);

        return $tujuan
            ->with('status', $kosong === 0 ? 'papi-lengkap' : 'papi-tersimpan')
            ->with('belum_diisi', $kosong);
    }
}
