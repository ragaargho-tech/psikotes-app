<?php

namespace App\Http\Controllers;

use App\Models\LabSetting;
use App\Models\TestParticipant;
use App\Services\Laporan\CetakLaporanService;
use App\Services\Laporan\DataLaporanService;
use App\Services\Laporan\LaporanGagalDibuat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Daftar laporan final dan cetak PDF psikogram (LAP). */
class LaporanController extends Controller
{
    public function __construct(
        private CetakLaporanService $cetak,
        private DataLaporanService $data,
    ) {}

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $peserta = TestParticipant::query()
            ->with(['student.school', 'student.classRoom', 'report.approver'])
            ->where('status', TestParticipant::STATUS_FINAL)
            ->when($cari !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->where('nama', 'like', '%'.$cari.'%')))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $lab = LabSetting::aktif();

        return view('laporan.index', [
            'peserta' => $peserta,
            'peringatan' => $peserta->getCollection()->mapWithKeys(fn (TestParticipant $item) => [$item->id => $this->data->untuk($item)['peringatan']]),
            'labLengkap' => filled($lab->kepala_lab_nama) && filled($lab->kota),
            'cari' => $cari,
        ]);
    }

    public function cetak(Request $request, TestParticipant $participant): StreamedResponse|RedirectResponse
    {
        Gate::authorize('cetakLaporan', $participant);

        try {
            $jalur = $this->cetak->cetak($participant, $request->user());
        } catch (LaporanGagalDibuat $e) {
            return back()->withErrors(['cetak' => $e->getMessage()]);
        }

        return Storage::disk(config('reports.disk'))->download($jalur, $this->cetak->namaUnduhan($participant), [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
