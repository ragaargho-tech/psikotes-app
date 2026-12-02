<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanHasilRequest;
use App\Models\EppsScore;
use App\Models\EppsVariable;
use App\Models\TestParticipant;
use App\Services\Psikotes\HasilInputService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SkoringController extends Controller
{
    public function __construct(private HasilInputService $hasil) {}

    public function index(): View
    {
        return view('skoring.index', [
            'peserta' => TestParticipant::with('student')
                ->where('status', TestParticipant::STATUS_DRAF)
                ->orderBy('no_urut')
                ->paginate(15),
        ]);
    }

    public function edit(TestParticipant $participant): View
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student', 'cfitResult', 'eppsResult.scores.variable', 'learningStyleResult', 'interestResult']);

        // Kategori EPPS disimpan sebagai kode (SR, R, ...), form menampilkan label.
        $labelPerKode = array_flip(HasilInputService::KODE_KATEGORI);
        $kategori = $participant->eppsResult?->scores
            ->mapWithKeys(fn (EppsScore $s) => [$s->variable->kode => $labelPerKode[$s->kategori_kode] ?? null])
            ->all() ?? [];

        return view('skoring.edit', [
            'participant' => $participant,
            'variabel' => EppsVariable::orderBy('urutan')->get(),
            'versi' => $participant->updated_at->format('Y-m-d H:i:s'),
            'cfit' => $participant->cfitResult,
            'epps' => $participant->eppsResult,
            'kategori' => $kategori,
            'gaya' => $participant->learningStyleResult,
            'minat' => $participant->interestResult,
            'iqKategori' => $this->hasil->kategoriIq($participant->cfitResult?->iq_manual),
        ]);
    }

    public function update(SimpanHasilRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $this->hasil->simpan($participant, $request->validated(), $request->user());

        return redirect()->route('skoring.edit', $participant)->with('status', 'hasil-tersimpan');
    }
}
