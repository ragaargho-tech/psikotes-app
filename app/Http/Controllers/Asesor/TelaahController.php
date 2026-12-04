<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Http\Requests\BukaKembaliRequest;
use App\Http\Requests\FilterTelaahRequest;
use App\Http\Requests\KesimpulanRequest;
use App\Http\Requests\RevisiAspekRequest;
use App\Http\Requests\VersiPesertaRequest;
use App\Models\ClassRoom;
use App\Models\School;
use App\Models\TestParticipant;
use App\Services\Psikotes\AspekPsikogramService;
use App\Services\Psikotes\EppsCalculator;
use App\Services\Psikotes\PenandaJanggalService;
use App\Services\Psikotes\SebaranKelasService;
use App\Services\Psikotes\TelaahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Layar telaah asesor: daftar dan sebaran (TLH), detail peserta, revisi, serta perubahan status (TLD). */
class TelaahController extends Controller
{
    public function __construct(
        private TelaahService $telaah,
        private PenandaJanggalService $penanda,
        private SebaranKelasService $sebaran,
    ) {}

    public function index(FilterTelaahRequest $request): View
    {
        $filter = $request->validated();
        $sekolahId = isset($filter['school_id']) ? (int) $filter['school_id'] : null;
        $kelasId = isset($filter['class_id']) ? (int) $filter['class_id'] : null;

        $query = TestParticipant::query()
            ->with(['student.classRoom', 'cfitResult', 'eppsResult', 'learningStyleResult', 'interestResult'])
            ->whereIn('status', isset($filter['status']) ? [$filter['status']] : TestParticipant::STATUS_UNTUK_ASESOR)
            ->whereHas('student', fn ($siswa) => $siswa
                ->when($sekolahId, fn ($q) => $q->where('school_id', $sekolahId))
                ->when($kelasId, fn ($q) => $q->where('class_id', $kelasId)))
            ->orderBy('no_urut')
            ->orderBy('id');

        if ($request->boolean('perlu_perhatian')) {
            $this->penanda->hanyaYangBerpenanda($query);
        }

        $peserta = $query->paginate(15)->withQueryString();

        return view('telaah.index', [
            'peserta' => $peserta,
            'penanda' => $peserta->getCollection()->mapWithKeys(fn (TestParticipant $item) => [$item->id => $this->penanda->untuk($item)]),
            'sebaran' => $this->sebaran->ringkasan($sekolahId, $kelasId),
            'sekolah' => School::query()->orderBy('nama')->get(['id', 'nama']),
            'kelas' => ClassRoom::query()
                ->when($sekolahId, fn ($q) => $q->where('school_id', $sekolahId))
                ->orderBy('nama')
                ->get(['id', 'school_id', 'nama']),
            'filter' => [
                'school_id' => $sekolahId,
                'class_id' => $kelasId,
                'status' => $filter['status'] ?? null,
                'perlu_perhatian' => $request->boolean('perlu_perhatian'),
            ],
        ]);
    }

    public function show(TestParticipant $participant): View
    {
        Gate::authorize('telaah', $participant);

        $participant->load([
            'student.classRoom',
            'student.school',
            'testSession.psychologist',
            'cfitResult',
            'eppsResult.scores.variable',
            'learningStyleResult',
            'interestResult',
            'report.approver',
        ]);

        $urutanAspek = array_keys(EppsCalculator::ASPEK);

        return view('telaah.show', [
            'participant' => $participant,
            'versi' => $participant->updated_at->format('Y-m-d H:i:s'),
            'penanda' => $this->penanda->untuk($participant),
            'aspek' => $participant->aspectScores()
                ->where('kelompok', AspekPsikogramService::KELOMPOK)
                ->get()
                ->sortBy(fn ($skor) => array_search($skor->kode, $urutanAspek, true))
                ->values(),
            'revisi' => $participant->revisions()->with('user:id,name')->latest('id')->limit(100)->get(),
            'labelTingkat' => AspekPsikogramService::LABEL_TINGKAT,
            'kesimpulanDraf' => $this->telaah->drafKesimpulan($participant),
            'kesimpulanMaks' => (int) config('reports.kesimpulan_maks'),
        ]);
    }

    public function revisi(RevisiAspekRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('revisi', $participant);

        $data = $request->validated();
        $this->telaah->revisi($participant, $request->user(), $data['kode'], (int) $data['nilai_baru'], $data['alasan'], $data['versi']);

        return redirect()->route('telaah.show', $participant)->with('status', 'revisi-tersimpan');
    }

    public function kesimpulan(KesimpulanRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiKesimpulan', $participant);

        $data = $request->validated();
        $this->telaah->simpanKesimpulan($participant, $request->user(), trim($data['kesimpulan']), $data['versi']);

        return redirect()->route('telaah.show', $participant)->with('status', 'kesimpulan-tersimpan');
    }

    public function tandaiDitelaah(VersiPesertaRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('tandaiDitelaah', $participant);

        $this->telaah->tandaiDitelaah($participant, $request->user(), $request->validated('versi'));

        return redirect()->route('telaah.show', $participant)->with('status', 'ditandai-ditelaah');
    }

    public function setujui(VersiPesertaRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('setujui', $participant);

        $this->telaah->setujui($participant, $request->user(), $request->validated('versi'));

        return redirect()->route('telaah.show', $participant)->with('status', 'disetujui');
    }

    public function bukaKembali(BukaKembaliRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('bukaKembali', $participant);

        $data = $request->validated();
        $this->telaah->bukaKembali($participant, $request->user(), $data['catatan'], $data['versi']);

        return redirect()->route('telaah.show', $participant)->with('status', 'dibuka-kembali');
    }
}
