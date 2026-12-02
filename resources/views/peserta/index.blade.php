<x-layouts.app>
    <x-slot:header>Data siswa</x-slot:header>
    <x-slot:breadcrumb>Beranda / Siswa</x-slot:breadcrumb>

    @if (session('status') === 'siswa-tersimpan')
        <p class="mb-4 text-sm" style="color: var(--success);">Data siswa berhasil disimpan.</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="app-card lg:col-span-1">
            <h2 class="mb-4">Tambah siswa</h2>

            <form method="POST" action="{{ route('peserta.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="school_id" class="mb-1 block text-sm font-semibold">Sekolah</label>
                    <select id="school_id" name="school_id" class="w-full rounded border px-3 py-2">
                        <option value="">Pilih sekolah</option>
                        @foreach ($sekolah as $item)
                            <option value="{{ $item->id }}" @selected(old('school_id') == $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                    @error('school_id') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="class_id" class="mb-1 block text-sm font-semibold">Kelas (opsional)</label>
                    <select id="class_id" name="class_id" class="w-full rounded border px-3 py-2">
                        <option value="">Tidak diisi</option>
                        @foreach ($kelas as $item)
                            <option value="{{ $item->id }}" @selected(old('class_id') == $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                    @error('class_id') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-semibold">Nama lengkap</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama') }}" class="w-full rounded border px-3 py-2">
                    @error('nama') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="nis" class="mb-1 block text-sm font-semibold">NIS</label>
                        <input id="nis" name="nis" type="text" value="{{ old('nis') }}" class="w-full rounded border px-3 py-2">
                        @error('nis') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nisn" class="mb-1 block text-sm font-semibold">NISN</label>
                        <input id="nisn" name="nisn" type="text" value="{{ old('nisn') }}" class="w-full rounded border px-3 py-2">
                        @error('nisn') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="jenis_kelamin" class="mb-1 block text-sm font-semibold">Jenis kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="w-full rounded border px-3 py-2">
                        <option value="">Pilih</option>
                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-semibold">Tanggal lahir (opsional)</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir') }}" class="w-full rounded border px-3 py-2">
                    @error('tanggal_lahir') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Simpan siswa</button>
            </form>
        </div>

        <div class="app-card lg:col-span-2">
            <h2 class="mb-4">Daftar siswa</h2>

            @if ($siswa->isEmpty())
                <p class="app-muted text-sm">Belum ada data siswa.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Nama</th>
                                <th class="py-2 pr-3">Sekolah</th>
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">JK</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siswa as $item)
                                <tr class="border-b">
                                    <td class="py-2 pr-3">{{ $item->nama }}</td>
                                    <td class="py-2 pr-3">{{ $item->school?->nama }}</td>
                                    <td class="py-2 pr-3">{{ $item->classRoom?->nama ?? '-' }}</td>
                                    <td class="py-2 pr-3">{{ $item->jenis_kelamin }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $siswa->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
