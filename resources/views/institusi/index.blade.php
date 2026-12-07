<x-layouts.app>
    <x-slot:header>Data institusi</x-slot:header>
    <x-slot:breadcrumb>Beranda / Institusi</x-slot:breadcrumb>

    @php($pesanStatus = [
        'institusi-tersimpan' => 'Data institusi berhasil disimpan.',
        'institusi-diubah' => 'Data institusi berhasil diubah.',
        'institusi-dihapus' => 'Data institusi berhasil dihapus.',
        'kelas-tersimpan' => 'Kelas berhasil ditambahkan.',
        'projek-tersimpan' => 'Projek berhasil ditambahkan.',
        'projek-diubah' => 'Projek berhasil diubah.',
        'projek-dihapus' => 'Projek berhasil dihapus.',
    ])
    @if (isset($pesanStatus[session('status')]))
        <p class="mb-4 text-sm" style="color: var(--success);">{{ $pesanStatus[session('status')] }}</p>
    @endif
    @error('hapus') <p class="app-danger mb-4 text-sm">{{ $message }}</p> @enderror

    @if (session('impor'))
        @php($impor = session('impor'))
        <div class="app-card mb-4 text-sm" style="border-color: var(--success);">
            <p class="m-0">
                Dibaca {{ $impor['dibaca'] }} baris: <strong>{{ $impor['ditambah'] }}</strong> institusi ditambahkan,
                {{ $impor['dilewati'] }} dilewati.
            </p>
            @if (! empty($impor['galat']))
                <ul class="mt-2 mb-0 list-disc pl-5 app-danger">
                    @foreach (array_slice($impor['galat'], 0, 20) as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
                @if (count($impor['galat']) > 20)
                    <p class="mt-1 mb-0">dan {{ count($impor['galat']) - 20 }} galat lainnya.</p>
                @endif
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="app-card lg:col-span-8" data-area="INS-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="m-0">Daftar institusi</h2>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('institusi.index', ['tambah' => 1]) }}" class="siswa-btn siswa-btn-hijau">+ Instansi</a>
                    <button type="button" data-buka-dialog="dialog-impor-institusi" class="siswa-btn siswa-btn-info">Impor Excel</button>
                    <form method="GET" action="{{ route('institusi.index') }}" class="flex gap-2">
                        <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau alamat" aria-label="Cari institusi"
                               class="w-56 rounded border px-3 py-2 text-sm">
                        <button type="submit" class="siswa-btn">Cari</button>
                    </form>
                </div>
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
                                    <td class="py-2 pr-3">
                                        <a href="{{ route('institusi.index', ['sekolah' => $item->id] + request()->only('cari')) }}"
                                           class="font-semibold {{ $sekolahPilih?->is($item) ? '' : 'hover:underline' }}"
                                           style="color: var(--primary);">{{ $item->nama }}</a>
                                    </td>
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
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <x-info-hasil :daftar="$institusi" />
                    {{ $institusi->links() }}
                </div>
            @endif
        </div>

        {{-- PRJ: projek institusi yang dipilih, dengan alat tes yang dipakai tiap projek. --}}
        <div class="app-card lg:col-span-4" data-area="PRJ">
            <h2 class="mb-1">Projek</h2>
            @if ($sekolahPilih === null)
                <p class="app-muted text-sm">Pilih nama institusi di daftar untuk melihat dan menambah projek.</p>
            @else
                <p class="app-muted mb-4 text-sm">Institusi: <strong>{{ $sekolahPilih->nama }}</strong></p>

                <form method="POST"
                      action="{{ $ubahProjek ? route('projek.update', $ubahProjek) : route('institusi.projek.store', $sekolahPilih) }}"
                      class="mb-6 space-y-3" data-area="PRJ-F">
                    @csrf
                    @if ($ubahProjek) @method('PUT') @endif

                    <div>
                        <label for="projek_nama" class="mb-1 block text-sm font-semibold">{{ $ubahProjek ? 'Ubah nama projek' : 'Nama projek' }}</label>
                        <input id="projek_nama" name="nama" type="text" value="{{ old('nama', $ubahProjek?->nama) }}" class="w-full rounded border px-3 py-2" placeholder="mis. Seleksi Siswa 2027">
                        @error('nama') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>

                    <fieldset>
                        <legend class="mb-1 text-sm font-semibold">Alat tes</legend>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach ($alatTes as $kode => $label)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="alat_tes[]" value="{{ $kode }}"
                                           @checked(in_array($kode, old('alat_tes', $ubahProjek?->alat_tes ?? []), true))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('alat_tes') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                        @error('alat_tes.*') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </fieldset>

                    <div class="flex gap-2">
                        <button type="submit" class="siswa-btn">{{ $ubahProjek ? 'Simpan projek' : 'Tambah projek' }}</button>
                        @if ($ubahProjek)
                            <a href="{{ route('institusi.index', ['sekolah' => $sekolahPilih->id]) }}" class="siswa-btn siswa-btn-kedua">Batal</a>
                        @endif
                    </div>
                </form>

                @if ($projek->isEmpty())
                    <p class="app-muted text-sm">Belum ada projek di institusi ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm" data-tabel-urut>
                            <thead>
                                <tr class="border-b">
                                    <th class="py-2 pr-3">Nama projek</th>
                                    <th class="py-2 pr-3">Alat tes</th>
                                    <th class="py-2 pr-3">Siswa</th>
                                    <th class="py-2 pr-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($projek as $item)
                                    <tr class="border-b">
                                        <td class="py-2 pr-3">{{ $item->nama }}</td>
                                        <td class="py-2 pr-3">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($item->labelAlatTes() as $label)
                                                    <span class="siswa-pill">{{ $label }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="py-2 pr-3">{{ $item->students_count }}</td>
                                        <td class="py-2 pr-3 text-right">
                                            <span class="app-aksi">
                                                <a href="{{ route('institusi.index', ['sekolah' => $sekolahPilih->id, 'ubah_projek' => $item->id]) }}" class="app-aksi-btn" title="Ubah" aria-label="Ubah projek {{ $item->nama }}">
                                                    <i data-lucide="pencil"></i>
                                                </a>
                                                <button type="button" class="app-aksi-btn is-hapus" title="Hapus" aria-label="Hapus projek {{ $item->nama }}"
                                                        data-hapus-url="{{ route('projek.destroy', $item) }}"
                                                        data-hapus-nama="Projek {{ $item->nama }}">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Form institusi: mode tambah (+ Instansi) dan mode ubah (ikon ubah). Terbuka otomatis bila ada galat. --}}
    <dialog id="dialog-institusi" class="app-dialog" data-area="INS-1" aria-labelledby="dialog-institusi-judul">
    <div class="mb-4 flex items-start justify-between gap-3">
        <h2 id="dialog-institusi-judul" class="m-0 text-base font-semibold">{{ $ubah ? 'Ubah institusi' : 'Tambah institusi' }}</h2>
        <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
    </div>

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
            <button type="submit" class="siswa-btn">
                {{ $ubah ? 'Simpan perubahan' : 'Simpan institusi' }}
            </button>
            @if ($ubah)
                <a href="{{ route('institusi.index') }}" class="siswa-btn siswa-btn-kedua">Batal</a>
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
                    <button type="submit" class="siswa-btn siswa-btn-hijau">Tambah kelas</button>
                </div>
            </form>
        </div>
    @else
        <p class="app-muted mt-6 border-t pt-4 text-sm">Simpan institusi dulu, lalu pilih ikon ubah untuk menambah kelas dan angkatan.</p>
    @endif
    </dialog>

    {{-- Dialog impor institusi: unduh template atau impor berkas Excel. --}}
    <dialog id="dialog-impor-institusi" class="app-dialog" data-area="DLG-IMP-INS" aria-labelledby="dialog-impor-institusi-judul">
        <form method="POST" action="{{ route('institusi.impor') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="flex items-start justify-between gap-3">
                <h2 id="dialog-impor-institusi-judul" class="m-0 text-base font-semibold">Impor institusi dari Excel</h2>
                <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
            </div>

            <p class="app-muted text-sm">
                Isi kolom <strong>Nama Institusi</strong> (wajib). Kolom <strong>Jenis</strong> (Sekolah atau Perorangan) dan
                <strong>Alamat</strong> boleh dikosongkan. Institusi yang namanya sudah ada akan dilewati.
            </p>

            <div>
                <label for="berkas-impor-institusi" class="mb-1 block text-sm font-semibold">Berkas Excel (.xlsx, .xls, .csv)</label>
                <input id="berkas-impor-institusi" name="berkas" type="file" accept=".xlsx,.xls,.csv" required class="w-full text-sm">
                @error('berkas') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <a href="{{ route('institusi.template-impor') }}" class="siswa-btn siswa-btn-info">Unduh template</a>
                <button type="submit" class="siswa-btn">Impor</button>
            </div>
        </form>
    </dialog>

    <x-konfirmasi-hapus />

    <script>
        // Dialog institusi: otomatis terbuka saat ubah, tambah (?tambah=1), atau ada galat validasi.
        const dialogInstitusi = document.getElementById('dialog-institusi');
        dialogInstitusi.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
            tombol.addEventListener('click', () => dialogInstitusi.close());
        });
        dialogInstitusi.addEventListener('close', () => {
            const url = new URL(window.location.href);
            if (url.searchParams.has('tambah')) {
                url.searchParams.delete('tambah');
                window.history.replaceState(null, '', url.pathname + (url.searchParams.toString() ? '?' + url.searchParams : ''));
            }
        });
        @if ($ubah || $errors->hasAny(['nama', 'jenis', 'alamat', 'kelas_nama', 'kelas_angkatan']) || request()->boolean('tambah'))
            dialogInstitusi.showModal();
        @endif

        // Dialog impor: dibuka dari tombol, ditutup dari tombol atau klik latar.
        const dialogImporInstitusi = document.getElementById('dialog-impor-institusi');
        document.querySelector('[data-buka-dialog="dialog-impor-institusi"]')?.addEventListener('click', () => dialogImporInstitusi.showModal());
        dialogImporInstitusi.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
            tombol.addEventListener('click', () => dialogImporInstitusi.close());
        });
    </script>
</x-layouts.app>
