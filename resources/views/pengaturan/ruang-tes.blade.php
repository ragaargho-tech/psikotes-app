<x-layouts.app>
    <x-slot:header>Pengaturan ruang tes</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan / Ruang tes</x-slot:breadcrumb>

    @php($pesanStatus = [
        'ruang-tersimpan' => 'Ruang tes berhasil ditambahkan.',
        'ruang-diubah' => 'Ruang tes berhasil diubah.',
        'ruang-dihapus' => 'Ruang tes berhasil dihapus.',
    ])
    @if (isset($pesanStatus[session('status')]))
        <p class="mb-4 text-sm" style="color: var(--success);">{{ $pesanStatus[session('status')] }}</p>
    @endif
    @error('hapus') <p class="app-danger mb-4 text-sm">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="app-card lg:col-span-4" data-area="RTS-1">
            <h2 class="mb-4">{{ $ubah ? 'Ubah ruang tes' : 'Tambah ruang tes' }}</h2>

            <form method="POST" action="{{ $ubah ? route('ruang-tes.update', $ubah) : route('ruang-tes.store') }}" class="space-y-4">
                @csrf
                @if ($ubah) @method('PUT') @endif

                <div>
                    <label for="nama" class="mb-1 block text-sm font-semibold">Nama ruang</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $ubah?->nama) }}" class="w-full rounded border px-3 py-2" placeholder="mis. Lab 1">
                    @error('nama') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="kapasitas" class="mb-1 block text-sm font-semibold">Kapasitas (opsional)</label>
                    <input id="kapasitas" name="kapasitas" type="number" min="1" max="999" value="{{ old('kapasitas', $ubah?->kapasitas) }}" class="w-full rounded border px-3 py-2">
                    @error('kapasitas') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="keterangan" class="mb-1 block text-sm font-semibold">Keterangan (opsional)</label>
                    <textarea id="keterangan" name="keterangan" rows="3" class="w-full rounded border px-3 py-2">{{ old('keterangan', $ubah?->keterangan) }}</textarea>
                    @error('keterangan') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="siswa-btn">
                        {{ $ubah ? 'Simpan perubahan' : 'Simpan ruang' }}
                    </button>
                    @if ($ubah)
                        <a href="{{ route('ruang-tes.index') }}" class="siswa-btn siswa-btn-kedua">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="app-card lg:col-span-8" data-area="RTS-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="m-0">Daftar ruang tes</h2>

                <form method="GET" action="{{ route('ruang-tes.index') }}" class="flex gap-2">
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama ruang" aria-label="Cari ruang tes"
                           class="w-56 rounded border px-3 py-2 text-sm">
                    <button type="submit" class="siswa-btn">Cari</button>
                </form>
            </div>

            @if ($ruang->isEmpty())
                <p class="app-muted text-sm">{{ $cari !== '' ? 'Tidak ada ruang tes yang cocok dengan pencarian.' : 'Belum ada ruang tes.' }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Nama ruang</th>
                                <th class="py-2 pr-3">Kapasitas</th>
                                <th class="py-2 pr-3">Keterangan</th>
                                <th class="py-2 pr-3">Dipakai siswa</th>
                                <th class="py-2 pr-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ruang as $item)
                                <tr class="border-b" @if ($ubah?->is($item)) style="background: var(--soft);" @endif>
                                    <td class="py-2 pr-3">{{ $item->nama }}</td>
                                    <td class="py-2 pr-3">{{ $item->kapasitas ?? '-' }}</td>
                                    <td class="py-2 pr-3">{{ $item->keterangan ?: '-' }}</td>
                                    <td class="py-2 pr-3">{{ $item->students_count }}</td>
                                    <td class="py-2 pr-3 text-right">
                                        <span class="app-aksi">
                                            <a href="{{ route('ruang-tes.edit', ['ruangTes' => $item] + request()->only(['cari'])) }}" class="app-aksi-btn" title="Ubah" aria-label="Ubah {{ $item->nama }}">
                                                <i data-lucide="pencil"></i>
                                            </a>
                                            <button type="button" class="app-aksi-btn is-hapus" title="Hapus" aria-label="Hapus {{ $item->nama }}"
                                                    data-hapus-url="{{ route('ruang-tes.destroy', $item) }}"
                                                    data-hapus-nama="Ruang tes {{ $item->nama }}">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <x-info-hasil :daftar="$ruang" />
                    {{ $ruang->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-konfirmasi-hapus />
</x-layouts.app>
