<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\EppsVariable;
use App\Services\Psikotes\CfitScoringService;
use Illuminate\View\View;

/** Halaman panduan alat tes: menjelaskan cara tiap alat tes dihitung oleh program. Dapat dibuka semua peran. */
class PanduanController extends Controller
{
    public function __construct(private CfitScoringService $cfit) {}

    public function index(): View
    {
        return view('panduan.index', [
            'skalaCfit' => $this->cfit->dataUntukFormulir(),
            'klasifikasiCfit' => $this->cfit->daftarKlasifikasi(),
            'variabelEpps' => EppsVariable::query()->orderBy('urutan')->get(['kode', 'nama', 'jenis_skala']),
            'kategoriEpps' => Category::query()->domain('epps')->get(['kode', 'label', 'batas_bawah', 'batas_atas', 'skala_normal', 'skala_tengah']),
        ]);
    }
}
