<x-layouts.app>
    <x-slot:header>Data institusi</x-slot:header>
    <x-slot:breadcrumb>Beranda / Institusi</x-slot:breadcrumb>

    @php($pesanStatus = [
        'institusi-tersimpan' => 'Data institusi berhasil disimpan.',
        'institusi-diubah' => 'Data institusi berhasil diubah.',
        'institusi-dihapus' => 'Data institusi berhasil dihapus.',
        'kelas-tersimpan' => 'Kelas berhasil ditambahkan.',
    ])
    @if (isset($pesanStatus[session('status')]))
        <p class="mb-4 text-sm" style="color: var(--success);">{{ $pesanStatus[session('status')] }}</p>
    @endif
    @error('hapus') <p class="app-danger mb-4 text-sm">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="app-card lg:col-span-1" data-area="INS-1">
            <h2 class="mb-4">{{ $ubah ? 'Ubah institusi' : 'Tambah institusi' }}</h2>

            <form method="POST" action="{{ $ubah ? route('institusi.update', $ubah) : route('institusi.store') }}" class="space-y-4">
                @csrf
                @if ($ubah) @method('PUT') @endif

                <div>
                    <label for="nama" class="mb-1 block text-sm font-semibold">Nama institusi</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $ubah?->nama) }}" class="w-full rounded border px-3 py-2" placeholder="mis. SMA Negeri 1">
                    @error('nama') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jenis" class="mb-1 block text-sm font-semibold">Jenis institusi</label>
                    <select id="jenis" name="jenis" class="w-full rounded border px-3 py-2">
                        @foreach (\App\Models\School::JENIS as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $ubah?->jenis ?? \App\Models\School::JENIS_SEKOLAH) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="alamat" class="mb-1 block text-sm font-semibold">Alamat (opsional)</label>
                    <textarea id="alamat" name="alamat" rows="3" class="w-full rounded border px-3 py-2">{{ old('alamat', $ubah?->alamat) }}</textarea>
                    @error('alamat') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">
                        {{ $ubah ? 'Simpan perubahan' : 'Simpan institusi' }}
                    </button>
                    @if ($ubah)
                        <a href="{{ route('institusi.index') }}" class="rounded border px-4 py-2 font-semibold">Batal</a>
                    @endif
                </div>
            </form>

            @if ($ubah)
                <div class="mt-6 border-t pt-4" data-area="INS-1K">
                    <h3 class="mb-3 text-sm font-semibold">Kelas dan angkatan</h3>

                    @if ($kelasInstitusi->isEmpty())
                        <p class="app-muted mb-3 text-sm">Belum ada kelas.</p>
                    @else
                        <ul class="mb-3 space-y-1 text-sm">
                            @foreach ($kelasInstitusi as $kelas)
                                <li>{{ $kelas->nama }}@if ($kelas->tingkat) · tingkat {{ $kelas->tingkat }}@endif @if ($kelas->angkatan) · angkatan {{ $kelas->angkatan }}@endif</li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="POST" action="{{ route('institusi.kelas.store', $ubah) }}" class="grid grid-cols-2 gap-3">
                        @csrf
                        <div>
                            <label for="kelas_nama" class="mb-1 block text-sm font-semibold">Nama kelas</label>
                            <input id="kelas_nama" name="kelas_nama" type="text" value="{{ old('kelas_nama') }}" class="w-full rounded border px-3 py-2" placeholder="mis. X-A">
                            @error('kelas_nama') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="kelas_angkatan" class="mb-1 block text-sm font-semibold">Angkatan</label>
                            <input id="kelas_angkatan" name="kelas_angkatan" type="text" value="{{ old('kelas_angkatan') }}" class="w-full rounded border px-3 py-2" placeholder="mis. 2026">
                            @error('kelas_angkatan') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-2">
                            <button type="submit" class="rounded border px-4 py-2 text-sm font-semibold">Tambah kelas</button>
                        </div>
                    </form>
                </div>
            @else
                <p class="app-muted mt-6 border-t pt-4 text-sm">Simpan institusi dulu, lalu pilih ikon ubah untuk menambah kelas dan angkatan.</p>
            @endif
        </div>

        <div class="app-card lg:col-span-2" data-area="INS-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="m-0">Daftar institusi</h2>

                <form method="GET" action="{{ route('institusi.index') }}" class="flex gap-2">
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau alamat" aria-label="Cari institusi"
                           class="w-56 rounded border px-3 py-2 text-sm">
                    <button type="submit" class="rounded border px-3 py-2 text-sm font-semibold">Cari</button>
                </form>
            </div>

            @if ($institusi->isEmpty())
                <p class="app-muted text-sm">{{ $cari !== '' ? 'Tidak ada institusi yang cocok dengan pencarian.' : 'Belum ada data institusi.' }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Nama</th>
                                <th class="py-2 pr-3">Jenis</th>
                                <th class="py-2 pr-3">Alamat</th>
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">Siswa</th>
                                <th class="py-2 pr-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($institusi as $item)
                                <tr class="border-b" @if ($ubah?->is($item)) style="background: var(--soft);" @endif>
                                    <td class="py-2 pr-3">{{ $item->nama }}</td>
                                    <td class="py-2 pr-3">{{ \App\Models\School::JENIS[$item->jenis] ?? $item->jenis }}</td>
                                    <td class="py-2 pr-3">{{ $item->alamat ?: '-' }}</td>
                                    <td class="py-2 pr-3">{{ $item->classes_count }}</td>
                                    <td class="py-2 pr-3">{{ $item->students_count }}</td>
                                    <td class="py-2 pr-3 text-right">
                                        <span class="app-aksi">
                                            <a href="{{ route('institusi.edit', ['school' => $item] + request()->only(['cari'])) }}" class="app-aksi-btn" title="Ubah" aria-label="Ubah {{ $item->nama }}">
                                                <i data-lucide="pencil"></i>
                                            </a>
                                            <button type="button" class="app-aksi-btn is-hapus" title="Hapus" aria-label="Hapus {{ $item->nama }}"
                                                    data-hapus-url="{{ route('institusi.destroy', $item) }}"
                                                    data-hapus-nama="Institusi {{ $item->nama }}">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $institusi->links() }}</div>
            @endif
        </div>
    </div>

    <x-konfirmasi-hapus />
</x-layouts.app>
