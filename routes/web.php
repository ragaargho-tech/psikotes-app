<?php

use App\Http\Controllers\Asesor\TelaahController;
use App\Http\Controllers\InstitusiController;
use App\Http\Controllers\ProjekController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\NormaController;
use App\Http\Controllers\PengaturanLabController;
use App\Http\Controllers\PesertaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RuangTesController;
use App\Http\Controllers\SesiTesController;
use App\Http\Controllers\SkoringController;
use App\Http\Controllers\SkoringCfitController;
use App\Http\Controllers\SkoringImporController;
use App\Http\Controllers\SkoringEppsController;
use App\Http\Controllers\SkoringPapiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/pengaturan/warna', [PengaturanController::class, 'show'])->name('pengaturan.warna');
    Route::patch('/pengaturan/warna', [PengaturanController::class, 'update'])->name('pengaturan.warna.update');

    Route::get('/panduan', [PanduanController::class, 'index'])->name('panduan.index');
});

require __DIR__.'/auth.php';

// Rute placeholder per peran (halaman admin belum dibuat).
Route::middleware(['auth', 'role:admin'])->get('/admin', fn () => response('Halaman admin (placeholder)'))->name('admin.index');
Route::middleware(['auth', 'role:operator|admin'])->group(function () {
    Route::get('/peserta', [PesertaController::class, 'index'])->name('peserta.index');
    Route::post('/peserta', [PesertaController::class, 'store'])->name('peserta.store');
    Route::get('/peserta/template-impor', [PesertaController::class, 'templateImpor'])->name('peserta.template-impor');
    Route::post('/peserta/impor', [PesertaController::class, 'impor'])->name('peserta.impor');
    Route::post('/peserta/massal/projek', [PesertaController::class, 'projekMassal'])->name('peserta.massal.projek');
    Route::get('/peserta/{student}/ubah', [PesertaController::class, 'edit'])->name('peserta.edit');
    Route::put('/peserta/{student}', [PesertaController::class, 'update'])->name('peserta.update');
    Route::delete('/peserta/{student}', [PesertaController::class, 'destroy'])->name('peserta.destroy');

    Route::get('/institusi', [InstitusiController::class, 'index'])->name('institusi.index');
    Route::post('/institusi', [InstitusiController::class, 'store'])->name('institusi.store');
    Route::get('/institusi/template-impor', [InstitusiController::class, 'templateImpor'])->name('institusi.template-impor');
    Route::post('/institusi/impor', [InstitusiController::class, 'impor'])->name('institusi.impor');
    Route::get('/institusi/{school}/ubah', [InstitusiController::class, 'edit'])->name('institusi.edit');
    Route::put('/institusi/{school}', [InstitusiController::class, 'update'])->name('institusi.update');
    Route::delete('/institusi/{school}', [InstitusiController::class, 'destroy'])->name('institusi.destroy');
    Route::post('/institusi/{school}/kelas', [InstitusiController::class, 'simpanKelas'])->name('institusi.kelas.store');
    Route::post('/institusi/{school}/projek', [ProjekController::class, 'store'])->name('institusi.projek.store');
    Route::put('/projek/{project}', [ProjekController::class, 'update'])->name('projek.update');
    Route::delete('/projek/{project}', [ProjekController::class, 'destroy'])->name('projek.destroy');

    Route::get('/sesi-tes', [SesiTesController::class, 'index'])->name('sesi-tes.index');
    Route::get('/sesi-tes/daftar-hadir', [SesiTesController::class, 'daftarHadir'])->name('sesi-tes.daftar-hadir');
    Route::get('/sesi-tes/excel', [SesiTesController::class, 'excel'])->name('sesi-tes.excel');
    Route::patch('/sesi-tes/{student}/tanggal', [SesiTesController::class, 'aturTanggal'])->name('sesi-tes.tanggal');
    Route::post('/sesi-tes/massal/tanggal', [SesiTesController::class, 'tanggalMassal'])->name('sesi-tes.massal.tanggal');
    Route::post('/sesi-tes/massal/sesi', [SesiTesController::class, 'sesiMassal'])->name('sesi-tes.massal.sesi');
    Route::post('/sesi-tes/massal/ruang', [SesiTesController::class, 'ruangMassal'])->name('sesi-tes.massal.ruang');
    Route::patch('/sesi-tes/{student}/sesi/{nomor}', [SesiTesController::class, 'aturSesi'])->name('sesi-tes.sesi');
    Route::patch('/sesi-tes/{student}/ruang', [SesiTesController::class, 'aturRuang'])->name('sesi-tes.ruang');

    Route::get('/pengaturan/ruang-tes', [RuangTesController::class, 'index'])->name('ruang-tes.index');
    Route::post('/pengaturan/ruang-tes', [RuangTesController::class, 'store'])->name('ruang-tes.store');
    Route::get('/pengaturan/ruang-tes/{ruangTes}/ubah', [RuangTesController::class, 'edit'])->name('ruang-tes.edit');
    Route::put('/pengaturan/ruang-tes/{ruangTes}', [RuangTesController::class, 'update'])->name('ruang-tes.update');
    Route::delete('/pengaturan/ruang-tes/{ruangTes}', [RuangTesController::class, 'destroy'])->name('ruang-tes.destroy');
});

Route::middleware(['auth', 'role:skorer|operator|admin'])->prefix('skoring')->name('skoring.')->group(function () {
    Route::get('/', [SkoringController::class, 'index'])->name('index');
    Route::get('/{participant}/lihat', [SkoringController::class, 'lihat'])->name('lihat');
    Route::get('/impor/template', [SkoringImporController::class, 'templateCfit'])->name('impor.template');
    Route::post('/impor', [SkoringImporController::class, 'store'])->name('impor');
    Route::get('/{participant}/epps', [SkoringEppsController::class, 'edit'])->name('epps');
    Route::get('/{participant}/epps/panel', [SkoringEppsController::class, 'panel'])->name('epps.panel');
    Route::get('/{participant}/papi', [SkoringPapiController::class, 'edit'])->name('papi');
    Route::get('/{participant}/papi/panel', [SkoringPapiController::class, 'panel'])->name('papi.panel');
    Route::put('/{participant}/papi', [SkoringPapiController::class, 'update'])->name('papi.simpan');
    Route::put('/{participant}/epps', [SkoringEppsController::class, 'update'])->name('epps.simpan');
    Route::get('/{participant}/cfit', [SkoringCfitController::class, 'edit'])->name('cfit');
    Route::put('/{participant}/cfit', [SkoringCfitController::class, 'update'])->name('cfit.simpan');
    Route::get('/{participant}/cfit/panel', [SkoringCfitController::class, 'panel'])->name('cfit.panel');
    Route::put('/{participant}/cfit/hasil', [SkoringCfitController::class, 'hasil'])->name('cfit.hasil');
    Route::delete('/{participant}/cfit', [SkoringCfitController::class, 'reset'])->name('cfit.reset');
    Route::delete('/{participant}/reset', [SkoringController::class, 'resetJawaban'])->name('reset');
    Route::delete('/{participant}', [SkoringController::class, 'hapus'])->name('hapus');
    Route::get('/{participant}', [SkoringController::class, 'edit'])->name('edit');
    Route::put('/{participant}', [SkoringController::class, 'update'])->name('update');
    Route::post('/{participant}/serahkan', [SkoringController::class, 'serahkan'])->name('serahkan');
});

// Layar telaah asesor. Admin ikut di middleware selama masa pengembangan (lihat config/akses.php);
// aksi di dalamnya dijaga Policy, jadi hanya asesor yang lolos saat saklar akses penuh dimatikan.
Route::middleware(['auth', 'role:asesor|admin'])->prefix('telaah')->name('telaah.')->group(function () {
    Route::get('/', [TelaahController::class, 'index'])->name('index');
    Route::get('/{participant}', [TelaahController::class, 'show'])->name('show');
    Route::post('/{participant}/revisi', [TelaahController::class, 'revisi'])->name('revisi');
    Route::post('/{participant}/kesimpulan', [TelaahController::class, 'kesimpulan'])->name('kesimpulan');
    Route::post('/{participant}/ditelaah', [TelaahController::class, 'tandaiDitelaah'])->name('ditelaah');
    Route::post('/{participant}/setujui', [TelaahController::class, 'setujui'])->name('setujui');
    Route::post('/{participant}/buka-kembali', [TelaahController::class, 'bukaKembali'])->name('buka-kembali');
});
// Laporan psikogram: daftar laporan final dan cetak PDF (hanya status final, dijaga Policy dan layanan cetak).
Route::middleware(['auth', 'role:kepala_lab|asesor|admin'])->prefix('laporan')->name('laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'index'])->name('index');
    Route::get('/{participant}/pdf', [LaporanController::class, 'cetak'])->name('cetak');
});

// Pengaturan Norma: daftar norma yang digunakan dan rincian norma CFIT (hanya baca).
Route::middleware(['auth', 'role:admin|operator'])->group(function () {
    Route::get('/pengaturan/norma', [NormaController::class, 'index'])->name('pengaturan.norma.index');
    Route::get('/pengaturan/norma/{kode}', [NormaController::class, 'show'])->name('pengaturan.norma.show');
    Route::put('/pengaturan/norma/{kode}/kunci', [NormaController::class, 'simpanKunci'])->name('pengaturan.norma.kunci.simpan');
    Route::put('/pengaturan/norma/papi/kamus', [NormaController::class, 'simpanKamusPapi'])->name('pengaturan.norma.papi.simpan');
});

// Pengaturan lab (data penutup laporan): admin dan kepala lab.
Route::middleware(['auth', 'role:admin|kepala_lab'])->group(function () {
    Route::get('/pengaturan/lab', [PengaturanLabController::class, 'show'])->name('pengaturan.lab');
    Route::patch('/pengaturan/lab', [PengaturanLabController::class, 'update'])->name('pengaturan.lab.update');
});
