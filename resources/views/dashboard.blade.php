<x-layouts.app>
    <x-slot:header>Dashboard</x-slot:header>
    <x-slot:breadcrumb>Beranda / Dashboard</x-slot:breadcrumb>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="app-card overflow-hidden p-0 xl:col-span-4" data-area="DSH-1">
            <div class="app-welcome p-5">
                <h2 class="m-0 text-lg font-semibold">Selamat datang, {{ auth()->user()->name }}</h2>
                <p class="app-muted m-0 text-sm">Sistem pengolahan data psikotes</p>
            </div>
            <div class="flex items-center gap-4 p-5">
                <span class="app-avatar app-avatar-lg">{{ auth()->user()->initials() }}</span>
                <div>
                    <p class="m-0 font-semibold">{{ auth()->user()->name }}</p>
                    <p class="app-muted m-0 text-sm">{{ auth()->user()->roleLabel() }}</p>
                </div>
            </div>
            <div class="grid grid-cols-3 border-t border-[var(--border)] text-center">
                <div class="p-4"><p class="m-0 font-semibold">—</p><p class="app-muted m-0 text-xs">Siswa</p></div>
                <div class="p-4"><p class="m-0 font-semibold">—</p><p class="app-muted m-0 text-xs">Sesi tes</p></div>
                <div class="p-4"><p class="m-0 font-semibold">—</p><p class="app-muted m-0 text-xs">Menunggu skoring</p></div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-12 xl:col-span-8">
            <div class="app-card flex items-center justify-between sm:col-span-4" data-area="DSH-2">
                <div>
                    <p class="app-muted m-0 text-sm">Siswa</p>
                    <p class="m-0 text-2xl font-semibold">—</p>
                </div>
                <span class="app-stat-icon"><i data-lucide="users"></i></span>
            </div>
            <div class="app-card flex items-center justify-between sm:col-span-4" data-area="DSH-3">
                <div>
                    <p class="app-muted m-0 text-sm">Sesi tes</p>
                    <p class="m-0 text-2xl font-semibold">—</p>
                </div>
                <span class="app-stat-icon"><i data-lucide="clipboard-list"></i></span>
            </div>
            <div class="app-card flex items-center justify-between sm:col-span-4" data-area="DSH-4">
                <div>
                    <p class="app-muted m-0 text-sm">Hasil menunggu skoring</p>
                    <p class="m-0 text-2xl font-semibold">—</p>
                </div>
                <span class="app-stat-icon"><i data-lucide="notebook-pen"></i></span>
            </div>

            <div class="app-card sm:col-span-12" data-area="DSH-5">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="m-0 text-base font-semibold">Hasil tes per bulan</h3>
                    <span class="app-badge">Contoh tampilan</span>
                </div>
                <div data-chart="batang"></div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="app-card lg:col-span-4" data-area="DSH-6">
            <h3 class="m-0 text-base font-semibold">Progres skoring</h3>
            <p class="app-muted text-sm">Contoh tampilan, belum berdasarkan data.</p>
            <div data-chart="donat"></div>
            <p class="app-muted m-0 text-center text-sm">Sudah diskor: 67%</p>
        </div>

        <div class="app-card lg:col-span-4" data-area="DSH-7">
            <h3 class="m-0 text-base font-semibold">Aktivitas</h3>
            <ul class="m-0 mt-4 list-none space-y-4 p-0 text-sm">
                <li class="app-muted">Belum ada aktivitas.</li>
            </ul>
        </div>

        <div class="app-card lg:col-span-4" data-area="DSH-8">
            <h3 class="m-0 text-base font-semibold">Menu cepat</h3>
            <p class="app-muted text-sm">Menu di sebelah kiri hanya menampilkan fitur sesuai peran Anda ({{ auth()->user()->roleLabel() }}).</p>
        </div>
    </div>

    <div class="app-card mt-6 overflow-x-auto" data-area="DSH-9">
        <h3 class="m-0 mb-4 text-base font-semibold">Hasil tes terbaru</h3>
        <table class="w-full text-left text-sm">
            <thead class="app-muted">
                <tr>
                    <th class="py-2">Nama siswa</th>
                    <th class="py-2">Tanggal</th>
                    <th class="py-2">Jenis tes</th>
                    <th class="py-2">Status</th>
                    <th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="app-muted py-6 text-center" colspan="5">Belum ada data. Tabel akan terisi setelah input peserta tersedia.</td>
                </tr>
            </tbody>
        </table>
    </div>
</x-layouts.app>
