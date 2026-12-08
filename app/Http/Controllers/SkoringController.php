<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanHasilRequest;
use App\Http\Requests\VersiPesertaRequest;
use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\CfitJawaban;
use App\Models\CfitResult;
use App\Models\EppsJawaban;
use App\Models\EppsResult;
use App\Models\EppsScore;
use App\Models\EppsVariable;
use App\Models\PapiJawaban;
use App\Models\Project;
use App\Models\School;
use App\Models\TestParticipant;
use App\Services\Psikotes\CfitScoringService;
use App\Services\Psikotes\HasilInputService;
use App\Services\Psikotes\TelaahService;
use App\Support\NotifikasiCfit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class SkoringController extends Controller
{
    public function __construct(
        private HasilInputService $hasil,
        private TelaahService $telaah,
        private CfitScoringService $cfitScoring,
    ) {}

    /**
     * Daftar peserta draf. Daftar baru tampil setelah minimal satu filter dipilih: nama institusi, projek,
     * atau kelas (kelas hanya bisa dipilih bersama institusinya).
     */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'sekolah' => ['nullable', 'integer', 'exists:schools,id'],
            'projek' => ['nullable', 'integer', 'exists:projects,id'],
            'kelas' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $sekolah = isset($filter['sekolah']) ? (int) $filter['sekolah'] : null;
        $kelas = isset($filter['kelas']) ? (int) $filter['kelas'] : null;
        $projek = isset($filter['projek']) ? (int) $filter['projek'] : null;

        // Kelas harus milik institusi yang dipilih.
        if ($kelas !== null && ($sekolah === null || ! ClassRoom::whereKey($kelas)->where('school_id', $sekolah)->exists())) {
            $kelas = null;
        }
        // Projek hanya bisa dipilih untuk institusi yang dipilih.
        if ($projek !== null && ($sekolah === null || ! Project::whereKey($projek)->where('school_id', $sekolah)->exists())) {
            $projek = null;
        }

        // Daftar peserta tampil hanya setelah nama projek dipilih.
        $adaFilter = $projek !== null;

        $peserta = $adaFilter
            ? TestParticipant::with(['student.school', 'student.classRoom', 'student.projek', 'testSession', 'eppsJawaban', 'eppsResult.scores', 'cfitResult', 'cfitJawaban'])
                // Peserta yang sudah final tidak lagi ditampilkan di daftar skor.
                ->where('status', '!=', TestParticipant::STATUS_FINAL)
                ->when($sekolah, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('school_id', $sekolah)))
                ->when($projek, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('project_id', $projek)))
                ->when($kelas, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $kelas)))
                ->orderBy('no_urut')
                ->paginate(15)
                ->withQueryString()
            : null;

        // Kolom PAPI Kostick tampil hanya bila ada peserta di daftar yang proyeknya memilih alat tes itu.
        $tampilPapi = $this->tampilAlat($peserta, 'papi_kostick');
        $tampilCfit = $this->tampilAlat($peserta, 'cfit');
        $tampilEpps = $this->tampilAlat($peserta, 'epps');

        return view('skoring.index', [
            'peserta' => $peserta,
            'tampilPapi' => $tampilPapi,
            'tampilCfit' => $tampilCfit,
            'tampilEpps' => $tampilEpps,
            'sekolah' => $sekolah,
            'kelas' => $kelas,
            'projek' => $projek,
            'jumlahVariabelEpps' => EppsVariable::count(),
            'daftarProjek' => Project::orderBy('nama')->get(),
            'daftarSekolah' => School::orderBy('nama')->get(),
            'daftarKelas' => ClassRoom::orderBy('nama')->get(),
            'notifikasi' => NotifikasiCfit::dari(),
        ]);
    }

    /**
     * Reset semua jawaban peserta draf: jawaban dan hasil CFIT serta EPPS. Hanya bisa setelah pengguna mengetik HAPUS.
     */
    public function resetJawaban(Request $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $request->validate(
            ['konfirmasi' => ['required', 'in:HAPUS']],
            ['konfirmasi.in' => 'Ketik HAPUS untuk mengonfirmasi reset.'],
        );

        DB::transaction(function () use ($participant) {
            CfitJawaban::where('test_participant_id', $participant->id)->delete();
            CfitResult::where('test_participant_id', $participant->id)->delete();
            EppsJawaban::where('test_participant_id', $participant->id)->delete();
            PapiJawaban::where('test_participant_id', $participant->id)->delete();

            $hasilEpps = EppsResult::where('test_participant_id', $participant->id)->first();
            if ($hasilEpps) {
                $hasilEpps->scores()->delete();
                $hasilEpps->delete();
            }
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'reset_jawaban_peserta',
            'tabel' => 'test_participants',
            'record_id' => $participant->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        return redirect()->route('skoring.index', $request->only(['sekolah', 'kelas', 'projek']))->with('status', 'jawaban-direset');
    }

    /** Kolom alat tes tampil bila ada peserta di daftar yang proyeknya memilih alat tes itu. */
    private function tampilAlat(?LengthAwarePaginator $peserta, string $kode): bool
    {
        return $peserta !== null && $peserta->getCollection()->contains(
            fn (TestParticipant $p) => in_array($kode, $p->student?->projek?->alat_tes ?? [], true),
        );
    }

    /** Lihat hasil peserta (hanya baca): status, sesi, dan kelengkapan tiap jenis tes. */
    public function lihat(TestParticipant $participant): View
    {
        $participant->load(['student.school', 'student.classRoom', 'testSession', 'cfitResult', 'eppsResult', 'learningStyleResult', 'interestResult']);

        return view('skoring.lihat', ['participant' => $participant]);
    }

    /**
     * Melepas peserta draf dari sesi tes. Hanya operator dan admin, dan hanya bila belum ada hasil atau revisi.
     * Data siswa tetap ada; yang dihapus hanya pendaftarannya di sesi itu.
     */
    public function hapus(Request $request, TestParticipant $participant): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['operator', 'admin']), 403);
        abort_unless($participant->status === TestParticipant::STATUS_DRAF && ! $participant->punyaHasil(), 403, 'Peserta ini tidak bisa dilepas dari sesi.');

        $id = $participant->id;
        $participant->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'lepas_peserta_sesi',
            'tabel' => 'test_participants',
            'record_id' => $id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        return redirect()->route('skoring.index', $request->only(['sekolah', 'kelas', 'projek']))->with('status', 'peserta-dilepas');
    }

    public function edit(TestParticipant $participant): View
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student', 'testSession', 'cfitResult', 'eppsResult.scores.variable', 'learningStyleResult', 'interestResult']);

        // Kategori EPPS disimpan sebagai kode (SR, R, ...), form menampilkan label.
        $labelPerKode = array_flip(HasilInputService::KODE_KATEGORI);
        $kategori = $participant->eppsResult?->scores
            ->mapWithKeys(fn (EppsScore $s) => [$s->variable->kode => $labelPerKode[$s->kategori_kode] ?? null])
            ->all() ?? [];

        $usiaBulan = $this->cfitScoring->usiaBulanPadaTanggalTes($participant->student?->tanggal_lahir, $participant->testSession->tanggal);
        $dataSkala = $this->cfitScoring->dataUntukFormulir();
        $skalaTerpilih = $participant->cfitResult?->skala ?? CfitScoringService::SKALA_BAWAAN;

        return view('skoring.edit', [
            'participant' => $participant,
            'variabel' => EppsVariable::orderBy('urutan')->get(),
            'versi' => $participant->updated_at->format('Y-m-d H:i:s'),
            'cfit' => $participant->cfitResult,
            'epps' => $participant->eppsResult,
            'kategori' => $kategori,
            'gaya' => $participant->learningStyleResult,
            'minat' => $participant->interestResult,
            'usiaBulan' => $usiaBulan,
            'usiaTeks' => $usiaBulan !== null ? $this->cfitScoring->formatUsia($usiaBulan) : null,
            'skalaTerpilih' => $skalaTerpilih,
            'skalaCfit' => $dataSkala,
            'hasilCfit' => $this->hasilCfitTersimpan($participant, $usiaBulan),
            'klasifikasiCfit' => $this->cfitScoring->daftarKlasifikasi(),
        ]);
    }

    public function update(SimpanHasilRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $this->hasil->simpan($participant, $request->validated(), $request->user());

        return redirect()->route('skoring.edit', $participant)->with('status', 'hasil-tersimpan');
    }

    /** Menyerahkan peserta draf ke asesor. Hasil harus sudah lengkap dan tersimpan. */
    public function serahkan(VersiPesertaRequest $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('serahkan', $participant);

        $this->telaah->serahkan($participant, $request->user(), $request->validated('versi'));

        return redirect()->route('skoring.index')->with('status', 'diserahkan');
    }

    /**
     * Hasil skoring CFIT dari skor yang sudah tersimpan, untuk kartu hasil. Null bila belum ada skor, usia belum
     * memenuhi syarat norma skalanya, atau skalanya belum aktif.
     *
     * @return array<string, mixed>|null
     */
    private function hasilCfitTersimpan(TestParticipant $participant, ?int $usiaBulan): ?array
    {
        $cfit = $participant->cfitResult;

        if ($cfit === null || $usiaBulan === null) {
            return null;
        }

        try {
            return $this->cfitScoring->hitung($usiaBulan, (int) $cfit->subtes_1, (int) $cfit->subtes_2, (int) $cfit->subtes_3, (int) $cfit->subtes_4, $cfit->skala);
        } catch (InvalidArgumentException) {
            // Usia di bawah batas, skala belum aktif, atau data lama di luar batas soal: kartu tidak ditampilkan,
            // formulir tetap bisa dibuka untuk diperbaiki.
            return null;
        }
    }
}
