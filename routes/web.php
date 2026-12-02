<?php

use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PesertaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SkoringController;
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
});

require __DIR__.'/auth.php';

// Rute placeholder per peran. Halaman sebenarnya dibangun pada prompt G–I.
Route::middleware(['auth', 'role:admin'])->get('/admin', fn () => response('Halaman admin (placeholder)'))->name('admin.index');
Route::middleware(['auth', 'role:operator|admin'])->group(function () {
    Route::get('/peserta', [PesertaController::class, 'index'])->name('peserta.index');
    Route::post('/peserta', [PesertaController::class, 'store'])->name('peserta.store');
});

Route::middleware(['auth', 'role:skorer|operator|admin'])->prefix('skoring')->name('skoring.')->group(function () {
    Route::get('/', [SkoringController::class, 'index'])->name('index');
    Route::get('/{participant}', [SkoringController::class, 'edit'])->name('edit');
    Route::put('/{participant}', [SkoringController::class, 'update'])->name('update');
});
Route::middleware(['auth', 'role:asesor'])->get('/telaah', fn () => response('Telaah asesor (placeholder)'))->name('telaah.index');
Route::middleware(['auth', 'role:kepala_lab|asesor'])->get('/laporan', fn () => response('Laporan (placeholder)'))->name('laporan.index');
