<x-layouts.app>
    <x-slot:header>Data siswa</x-slot:header>
    <x-slot:breadcrumb>Beranda / Siswa</x-slot:breadcrumb>

    @php($pesanStatus = [
        'siswa-tersimpan' => 'Data siswa berhasil disimpan.',
        'siswa-diubah' => 'Data siswa berhasil diubah.',
        'siswa-dihapus' => 'Data siswa berhasil dihapus.',
    ])
    {{-- Formulir PSR-1 tampil saat mengubah siswa, setelah simpan, atau bila ada galat isian. Selain itu disembunyikan. --}}
    @php($formTerbuka = $ubah !== null || session('form_terbuka') || $errors->hasAny(['school_id', 'class_id', 'nama', 'nisn', 'jenis_kelamin', 'tanggal_lahir']))

    <div class="siswa-page">
        @if (isset($pesanStatus[session('status')]))
            <div class="siswa-alert siswa-alert-sukses">{{ $pesanStatus[session('status')] }}</div>
        @endif
        @if (session('status') && ! isset($pesanStatus[session('status')]))
            <div class="siswa-alert siswa-alert-sukses">{{ session('status') }}</div>
        @endif
        @error('projek') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror
        @error('hapus') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror
        @if (session('impor'))
            @php($impor = session('impor'))
            <div class="siswa-alert siswa-alert-sukses">
                <p class="m-0">
                    Dibaca {{ $impor['dibaca'] }} baris: <strong>{{ $impor['ditambah'] }}</strong> siswa ditambahkan,
                    {{ $impor['dilewati'] }} dilewati, {{ $impor['institusi_baru'] }} institusi baru dan {{ $impor['kelas_baru'] }} kelas baru dibuat.
                </p>
                @if (! empty($impor['galat']))
                    <ul class="siswa-alert-galat">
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

        {{-- PSR-F: filter sekolah dan kelas, lebar penuh. Memilih sekolah atau kelas langsung memuat ulang daftar. --}}
        <form method="GET" action="{{ route('peserta.index') }}" class="siswa-kartu mb-6" data-area="PSR-F" id="filter-siswa">
            <div class="siswa-kartu-isi grid items-end gap-4 md:grid-cols-3">
                <div>
                    <label for="filter_sekolah" class="siswa-label">Pilih sekolah</label>
                    <select id="filter_sekolah" name="sekolah" class="siswa-input">
                        <option value="">Semua sekolah</option>
                        @foreach ($sekolah as $item)
                            <option value="{{ $item->id }}" @selected($filterSekolah === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_projek" class="siswa-label">Nama projek</label>
                    <select id="filter_projek" name="projek" class="siswa-input" @disabled($filterSekolah === null)>
                        <option value="">Semua projek</option>
                        @foreach ($projek as $item)
                            <option value="{{ $item->id }}" data-sekolah="{{ $item->school_id }}" @selected($filterProjek === $item->id) @disabled($item->school_id !== $filterSekolah)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_kelas" class="siswa-label">Pilih kelas</label>
                    <select id="filter_kelas" name="kelas" class="siswa-input" @disabled($filterSekolah === null)>
                        <option value="">Semua kelas</option>
                        @foreach ($kelas as $item)
                            <option value="{{ $item->id }}" data-sekolah="{{ $item->school_id }}" @selected($filterKelas === $item->id) @disabled($item->school_id !== $filterSekolah)>
                                {{ $item->nama }}@if ($item->angkatan) (angkatan {{ $item->angkatan }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        {{-- Dialog Set Proyek (PSR-2): memasukkan siswa yang dicentang ke satu projek dari institusi yang difilter. --}}
        <dialog id="dialog-set-proyek" class="app-dialog siswa-dialog" data-area="DLG-PRJ-S" aria-labelledby="dialog-set-proyek-judul">
            <form method="POST" action="{{ route('peserta.massal.projek') }}" class="space-y-4" data-massal-siswa>
                @csrf
                @foreach (['sekolah' => $filterSekolah, 'kelas' => $filterKelas, 'projek' => $filterProjek, 'cari' => $cari !== '' ? $cari : null] as $nama => $nilai)
                    @if ($nilai !== null) <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endif
                @endforeach
                <div data-id-siswa></div>

                <div class="flex items-start justify-between gap-3">
                    <h2 id="dialog-set-proyek-judul" class="m-0 text-base font-semibold">Set Proyek</h2>
                    <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                </div>
                <p class="siswa-sub m-0">Proyek diterapkan ke <strong data-jumlah-proyek>0</strong> siswa yang dicentang. Proyek sebelumnya diganti.</p>
                <div>
                    <label for="set_proyek_siswa" class="siswa-label">Nama proyek</label>
                    <select id="set_proyek_siswa" name="project_id" class="siswa-input">
                        <option value="">Kosongkan (tanpa proyek)</option>
                        @foreach ($projek as $item)
                            @if ($filterSekolah !== null && $item->school_id === $filterSekolah)
                                <option value="{{ $item->id }}">{{ $item->nama }}</option>
                            @endif
                        @endforeach
                    </select>
                    @if ($filterSekolah === null)
                        <p class="app-muted mt-1 text-xs">Pilih nama institusi di filter dulu untuk memilih proyek.</p>
                    @endif
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                    <button type="submit" class="siswa-btn">Terapkan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog impor: unduh template atau impor berkas. --}}
        <dialog id="dialog-impor" class="app-dialog siswa-dialog" data-area="DLG-IMP" aria-labelledby="dialog-impor-judul">
            <form method="POST" action="{{ route('peserta.impor') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @foreach (['sekolah' => $filterSekolah, 'kelas' => $filterKelas, 'projek' => $filterProjek, 'cari' => $cari !== '' ? $cari : null] as $nama => $nilai)
                    @if ($nilai !== null)
                        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                    @endif
                @endforeach

                <div class="flex items-start justify-between gap-3">
                    <h2 id="dialog-impor-judul" class="m-0 text-base font-semibold">Impor siswa dari Excel</h2>
                    <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                </div>

                <p class="siswa-sub m-0">
                    Kolom di baris pertama: <strong>Nama</strong>, <strong>NISN</strong>, <strong>Institusi</strong>, <strong>Kelas</strong>, <strong>JK</strong> (L/P), <strong>Tanggal Lahir</strong>, <strong>Proyek</strong>.
                    Nama, Institusi, dan JK wajib. Institusi dan kelas yang belum ada akan dibuat otomatis. Proyek opsional, tetapi harus sudah ada di institusi tersebut (dibuat di menu Institusi).
                    Siswa dengan NISN yang sudah ada di institusi yang sama dilewati. Unduh template untuk format yang benar.
                </p>

                <div>
                    <label for="berkas" class="siswa-label">Berkas (.xlsx, .xls, .csv)</label>
                    <input id="berkas" name="berkas" type="file" accept=".xlsx,.xls,.csv" class="siswa-input siswa-input-file">
                    @error('berkas') <p class="siswa-galat">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    <a href="{{ route('peserta.template-impor') }}" class="siswa-btn siswa-btn-info">Unduh template</a>
                    <button type="submit" class="siswa-btn">Impor</button>
                </div>
            </form>
        </dialog>

        {{-- PSR-2 di kiri, PSR-1 di kanan. Tanpa formulir, daftar melebar penuh. --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <div class="siswa-kartu min-w-0 lg:col-span-12" data-area="PSR-2" id="daftar-siswa">
                <div class="siswa-toolbar">
                    <h2 class="sr-only">Daftar siswa</h2>
                    <p id="status-set-proyek" class="siswa-galat m-0" role="status"></p>

                    <form method="GET" action="{{ route('peserta.index') }}" class="siswa-cari">
                        @if ($filterSekolah !== null) <input type="hidden" name="sekolah" value="{{ $filterSekolah }}"> @endif
                        @if ($filterKelas !== null) <input type="hidden" name="kelas" value="{{ $filterKelas }}"> @endif
                        @if ($filterProjek !== null) <input type="hidden" name="projek" value="{{ $filterProjek }}"> @endif
                        <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau NISN" aria-label="Cari siswa" class="siswa-input">
                        <button type="submit" class="siswa-btn">Cari</button>
                    </form>

                    <div class="siswa-aksi-toolbar">
                        <button type="button" class="siswa-btn siswa-btn-info" data-buka-dialog="dialog-impor">Impor Excel</button>
                        <button type="button" class="siswa-btn" data-aksi-set-proyek>Set Proyek</button>
                        <button type="button" class="siswa-btn siswa-btn-hijau" data-toggle-form aria-expanded="{{ $formTerbuka ? 'true' : 'false' }}" aria-controls="form-siswa">
                            <span data-label-toggle>{{ $formTerbuka ? 'Tutup form' : '+ Tambah siswa' }}</span>
                        </button>
                    </div>
                </div>

                @if ($siswa->isEmpty())
                    <p class="siswa-kosong">{{ $cari !== '' || $filterSekolah !== null ? 'Tidak ada siswa yang cocok dengan filter atau pencarian.' : 'Belum ada data siswa.' }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="siswa-tabel" data-tabel-urut>
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>NISN</th>
                                    <th>Institusi</th>
                                    <th>Kelas</th>
                                    <th>Proyek</th>
                                    <th>Alat tes</th>
                                    <th>JK</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($siswa as $item)
                                    @php($inisial = collect(preg_split('/\s+/', trim($item->nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode(''))
                                    <tr data-id="{{ $item->id }}" @if ($ubah?->is($item)) class="is-aktif" @endif>
                                        <td>
                                            <div class="siswa-orang">
                                                <span class="siswa-avatar" aria-hidden="true">{{ $inisial }}</span>
                                                <div class="min-w-0">
                                                    <div class="siswa-nama">{{ $item->nama }}</div>
                                                    <div class="siswa-sub">{{ $item->tanggal_lahir?->format('d M Y') ?? 'Tanggal lahir belum diisi' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $item->nisn ?: '-' }}</td>
                                        <td>{{ $item->school?->nama }}</td>
                                        <td>{{ $item->classRoom?->nama ?? '-' }}</td>
                                        <td>{{ $item->projek?->nama ?? '-' }}</td>
                                        <td>
                                            @if ($item->projek && $item->projek->alat_tes)
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($item->projek->alat_tes as $kode)
                                                        <span class="siswa-pill alat-tes alat-{{ $kode }}">{{ \App\Models\Project::ALAT_TES[$kode] ?? $kode }}</span>
                                                    @endforeach
                                                </div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td><span class="siswa-pill @if ($item->jenis_kelamin === 'P') is-p @endif">{{ $item->jenis_kelamin }}</span></td>
                                        <td class="text-right">
                                            <span class="app-aksi">
                                                <a href="{{ route('peserta.edit', ['student' => $item] + request()->only(['sekolah', 'kelas', 'cari'])) }}" class="app-aksi-btn" title="Ubah" aria-label="Ubah {{ $item->nama }}">
                                                    <i data-lucide="pencil"></i>
                                                </a>
                                                <button type="button" class="app-aksi-btn is-hapus" title="Hapus" aria-label="Hapus {{ $item->nama }}"
                                                        data-hapus-url="{{ route('peserta.destroy', $item) }}"
                                                        data-hapus-nama="Siswa {{ $item->nama }}">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <x-info-hasil :daftar="$siswa" />
                        {{ $siswa->links() }}
                    </div>
                @endif
            </div>

            {{-- PSR-1: formulir tambah atau ubah siswa, tampil sebagai pop-up (dialog). Dibuka lewat tombol "+ Tambah siswa". --}}
            <dialog id="form-siswa" class="app-dialog siswa-dialog siswa-form-pop" data-area="PSR-1" aria-labelledby="form-siswa-judul" @if ($formTerbuka) data-buka-awal @endif>
            <div class="siswa-kartu">
                <div class="siswa-kartu-judul">
                    <h2 id="form-siswa-judul">{{ $ubah ? 'Ubah siswa' : 'Tambah siswa' }}</h2>
                    <div class="flex items-center gap-2">
                        @if ($ubah)
                            <a href="{{ route('peserta.index') }}" class="siswa-btn siswa-btn-kedua">Batal</a>
                        @endif
                        <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                    </div>
                </div>

                <form method="POST" action="{{ $ubah ? route('peserta.update', $ubah) : route('peserta.store') }}" class="siswa-kartu-isi space-y-4">
                    @csrf
                    @if ($ubah) @method('PUT') @endif

                    <div>
                        <label for="school_id" class="siswa-label">Institusi</label>
                        <select id="school_id" name="school_id" class="siswa-input">
                            <option value="">Pilih institusi</option>
                            @foreach ($sekolah as $item)
                                <option value="{{ $item->id }}" @selected(old('school_id', $ubah?->school_id ?? $filterSekolah) == $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                        @error('school_id') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="class_id" class="siswa-label">Kelas (opsional)</label>
                        <select id="class_id" name="class_id" class="siswa-input">
                            <option value="">Tidak diisi</option>
                            @foreach ($kelas as $item)
                                <option value="{{ $item->id }}" data-sekolah="{{ $item->school_id }}" @selected(old('class_id', $ubah?->class_id ?? $filterKelas) == $item->id)>
                                    {{ $item->nama }}@if ($item->angkatan) (angkatan {{ $item->angkatan }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('class_id') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nama" class="siswa-label">Nama lengkap</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama', $ubah?->nama) }}" class="siswa-input">
                        @error('nama') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nisn" class="siswa-label">NISN</label>
                        <input id="nisn" name="nisn" type="text" value="{{ old('nisn', $ubah?->nisn) }}" class="siswa-input">
                        @error('nisn') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="jenis_kelamin" class="siswa-label">Jenis kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="siswa-input">
                            <option value="">Pilih</option>
                            <option value="L" @selected(old('jenis_kelamin', $ubah?->jenis_kelamin) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('jenis_kelamin', $ubah?->jenis_kelamin) === 'P')>Perempuan</option>
                        </select>
                        @error('jenis_kelamin') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tanggal_lahir" class="siswa-label">Tanggal lahir (opsional)</label>
                        <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $ubah?->tanggal_lahir?->format('Y-m-d')) }}" class="siswa-input">
                        @error('tanggal_lahir') <p class="siswa-galat">{{ $message }}</p> @enderror
                    </div>

                    {{-- Filter yang sedang dipakai dikirim balik, supaya daftar tetap sama setelah menyimpan. --}}
                    @foreach (['sekolah' => $filterSekolah, 'kelas' => $filterKelas, 'projek' => $filterProjek, 'cari' => $cari !== '' ? $cari : null] as $nama => $nilai)
                        @if ($nilai !== null)
                            <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                        @endif
                    @endforeach

                    <div>
                        <button type="submit" class="siswa-btn w-full justify-center">
                            {{ $ubah ? 'Simpan perubahan' : 'Simpan siswa' }}
                        </button>
                    </div>
                </form>
            </div>
            </dialog>
        </div>
    </div>

    <script>
        (function () {
            // Filter sekolah mengosongkan kelas; filter sekolah dan kelas langsung memuat ulang daftar.
            const filterSekolah = document.getElementById('filter_sekolah');
            const filterKelas = document.getElementById('filter_kelas');
            const filterProjek = document.getElementById('filter_projek');

            filterSekolah?.addEventListener('change', () => {
                filterKelas.value = '';
                filterProjek.value = '';
                document.getElementById('filter-siswa').submit();
            });
            filterKelas?.addEventListener('change', () => document.getElementById('filter-siswa').submit());
            filterProjek?.addEventListener('change', () => document.getElementById('filter-siswa').submit());

            // Formulir PSR-1: kelas yang ditampilkan hanya milik institusi yang dipilih.
            const schoolId = document.getElementById('school_id');
            const classId = document.getElementById('class_id');

            const perbaruiKelas = () => {
                const sekolah = schoolId.value;
                Array.from(classId.options).forEach((opsi) => {
                    if (!opsi.dataset.sekolah) {
                        return;
                    }
                    const cocok = opsi.dataset.sekolah === sekolah;
                    opsi.hidden = !cocok;
                    opsi.disabled = !cocok;
                    if (!cocok && opsi.selected) {
                        classId.value = '';
                    }
                });
            };

            schoolId.addEventListener('change', () => {
                classId.value = '';
                perbaruiKelas();
            });
            perbaruiKelas();

            // Set Proyek: siswa yang dicentang di PSR-2 dikirim sebagai ids[] ke dialog.
            const dialogProyek = document.getElementById('dialog-set-proyek');
            const statusProyek = document.getElementById('status-set-proyek');
            document.querySelector('[data-aksi-set-proyek]')?.addEventListener('click', () => {
                const terpilih = Array.from(document.querySelectorAll('#daftar-siswa tbody tr'))
                    .filter((tr) => tr.querySelector('.pilih-baris')?.checked)
                    .map((tr) => tr.dataset.id);
                if (terpilih.length === 0) {
                    statusProyek.textContent = 'Centang minimal satu siswa dulu.';
                    return;
                }
                statusProyek.textContent = '';
                dialogProyek.querySelector('[data-jumlah-proyek]').textContent = terpilih.length;
                const wadah = dialogProyek.querySelector('[data-id-siswa]');
                wadah.innerHTML = '';
                terpilih.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    wadah.appendChild(input);
                });
                dialogProyek.showModal();
            });
            dialogProyek.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogProyek.close());
            });

            // Tombol "+ Tambah siswa" membuka PSR-1 sebagai pop-up; tombol yang sama juga menutupnya.
            const formSiswa = document.getElementById('form-siswa');
            const tombolToggle = document.querySelector('[data-toggle-form]');
            const labelToggle = document.querySelector('[data-label-toggle]');

            const perbaruiTombol = (buka) => {
                tombolToggle.setAttribute('aria-expanded', String(buka));
                labelToggle.textContent = buka ? 'Tutup form' : '+ Tambah siswa';
            };

            const bukaForm = () => {
                formSiswa.showModal();
                perbaruiTombol(true);
                document.getElementById('nama')?.focus();
            };

            const tutupForm = () => formSiswa.close();

            tombolToggle?.addEventListener('click', () => {
                if (formSiswa.open) {
                    tutupForm();
                } else {
                    bukaForm();
                }
            });

            // Tutup dari tombol ×, Batal, Esc, atau klik latar: label tombol ikut berubah.
            formSiswa.addEventListener('close', () => perbaruiTombol(false));
            formSiswa.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', tutupForm);
            });
            formSiswa.addEventListener('click', (event) => {
                if (event.target === formSiswa) {
                    tutupForm();
                }
            });

            // Dibuka otomatis saat mengubah siswa atau saat ada galat validasi.
            if (formSiswa.hasAttribute('data-buka-awal')) {
                bukaForm();
            }

            // Dialog impor (elemen dialog): dibuka dari tombol, ditutup dari tombol atau klik latar.
            const dialogImpor = document.getElementById('dialog-impor');
            document.querySelector('[data-buka-dialog="dialog-impor"]')?.addEventListener('click', () => dialogImpor.showModal());
            dialogImpor.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogImpor.close());
            });
            dialogImpor.addEventListener('click', (event) => {
                if (event.target === dialogImpor) {
                    dialogImpor.close();
                }
            });
            @error('berkas')
                dialogImpor.showModal();
            @enderror
        })();
    </script>

    <x-konfirmasi-hapus />
</x-layouts.app>
