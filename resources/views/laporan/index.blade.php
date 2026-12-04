<x-layouts.app>
    <x-slot:header>Laporan psikogram</x-slot:header>
    <x-slot:breadcrumb>Beranda / Laporan</x-slot:breadcrumb>

    <div class="space-y-6">
        @error('cetak')
            <div class="app-card"><p class="app-danger text-sm">{{ $message }}</p></div>
        @enderror

        @unless ($labLengkap)
            <div class="app-card">
                <p class="app-danger text-sm">
                    Nama kepala lab dan kota belum diisi, sehingga bagian penutup laporan akan kosong.
                    @if (Route::has('pengaturan.lab') && auth()->user()->hasAnyRole(['admin', 'kepala_lab']))
                        <a href="{{ route('pengaturan.lab') }}" class="underline">Isi di Pengaturan lab</a>.
                    @else
                        Minta admin atau kepala lab mengisinya di Pengaturan lab.
                    @endif
                </p>
            </div>
        @endunless

        {{-- LAP-1: pencarian --}}
        <section class="app-card" data-area="LAP-1">
            <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1">
                    <label for="cari" class="mb-1 block text-sm font-semibold">Cari nama siswa</label>
                    <input id="cari" name="cari" type="search" value="{{ $cari }}" class="w-full rounded border px-3 py-2">
                </div>
                <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Cari</button>
                @if ($cari !== '')
                    <a href="{{ route('laporan.index') }}" class="app-muted text-sm">Hapus pencarian</a>
                @endif
            </form>
        </section>

        {{-- LAP-2: daftar laporan final --}}
        <section class="app-card space-y-3" data-area="LAP-2">
            <h2>Laporan final</h2>
            <p class="app-muted text-sm">Hanya peserta berstatus Final yang bisa dicetak. PDF dibuat dari template laporan memakai LibreOffice; pembuatan pertama bisa memakan waktu beberapa detik.</p>

            @if ($peserta->isEmpty())
                <p class="app-muted text-sm">Belum ada laporan final{{ $cari !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Nama</th>
                                <th class="py-2 pr-3">Sekolah / kelas</th>
                                <th class="py-2 pr-3">Disetujui</th>
                                <th class="py-2 pr-3">Catatan</th>
                                <th class="py-2 pr-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peserta as $item)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-3 font-semibold">{{ $item->student?->nama }}</td>
                                    <td class="py-2 pr-3">{{ $item->student?->school?->nama }} · {{ $item->student?->classRoom?->nama ?? '-' }}</td>
                                    <td class="py-2 pr-3">
                                        {{ $item->report?->approved_at?->format('d-m-Y') ?? '-' }}
                                        <span class="app-muted">{{ $item->report?->approver?->name }}</span>
                                    </td>
                                    <td class="py-2 pr-3">
                                        @forelse ($peringatan[$item->id] ?? [] as $pesan)
                                            <p class="app-danger">• {{ $pesan }}</p>
                                        @empty
                                            <span class="app-muted">Lengkap</span>
                                        @endforelse
                                    </td>
                                    <td class="py-2 pr-3 whitespace-nowrap">
                                        @can('cetakLaporan', $item)
                                            <a href="{{ route('laporan.cetak', $item) }}" class="rounded px-3 py-1 font-semibold text-white" style="background: var(--primary);">Cetak PDF</a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $peserta->links() }}
            @endif
        </section>
    </div>
</x-layouts.app>
