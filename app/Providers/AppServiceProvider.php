<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Laporan\KonverterPdf;
use App\Services\Laporan\LibreOfficeKonverter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Mesin konversi PDF laporan. Saat online cukup ganti LIBREOFFICE_PATH, atau ganti kelas ini.
        $this->app->bind(KonverterPdf::class, fn () => new LibreOfficeKonverter(
            (string) config('reports.libreoffice_path'),
            (int) config('reports.timeout'),
            Storage::disk(config('reports.disk'))->path('laporan/profil-libreoffice'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->izinkanAdminAksesPenuhSaatPengembangan();
    }

    /**
     * Admin lolos semua Gate/Policy hanya saat pengembangan.
     *
     * Aturan proyek: hanya asesor yang boleh merevisi nilai dan menyetujui
     * laporan. Pengecualian ini sengaja dibatasi ke lingkungan local/testing
     * agar tidak ikut aktif di server produksi walau pengaturannya tertinggal.
     * Catatan: hanya berlaku untuk Gate/Policy/@can, bukan middleware `role:`.
     */
    private function izinkanAdminAksesPenuhSaatPengembangan(): void
    {
        Gate::before(function (User $user) {
            $aktif = config('akses.admin_akses_penuh')
                && $this->app->environment(['local', 'testing']);

            return $aktif && $user->hasRole('admin') ? true : null;
        });
    }
}
