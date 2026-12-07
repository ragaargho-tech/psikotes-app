<x-layouts.app>
    <x-slot:header>Data sesi tes</x-slot:header>
    <x-slot:breadcrumb>Beranda / Sesi tes</x-slot:breadcrumb>

    @php($pesanStatus = [
        'sesi-tersimpan' => 'Sesi tes berhasil diperbarui.',
        'ruang-siswa-tersimpan' => 'Ruang tes siswa berhasil diperbarui.',
    ])
    @php($filterAktif = $filterSekolah !== null || $filterKelas !== null || $filterProjek !== null || $cari !== '' || $filterSesi)
    {{-- Parameter filter yang ikut dikirim di setiap formulir, supaya daftar kembali ke kondisi yang sama. --}}
    @php($parameter = ['sekolah' => $filterSekolah, 'kelas' => $filterKelas, 'projek' => $filterProjek, 'cari' => $cari !== '' ? $cari : null, 'sesi' => $filterSesi ?: null, 'sort' => $urut, 'dir' => $urut ? $arah : null, 'per_page' => $perHalaman, 'page' => request('page')])

    @if (isset($pesanStatus[session('status')]))
        <div class="siswa-alert siswa-alert-sukses">{{ $pesanStatus[session('status')] }}</div>
    @endif
    @error('sesi') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror
    @error('projek') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror

    <div class="siswa-page">
        {{-- SES-F: filter sekolah, kelas, dan Sesi (Sesi 1, Sesi 2, Belum diisi). Setiap pilihan langsung memuat ulang daftar. --}}
        <form method="GET" action="{{ route('sesi-tes.index') }}" class="siswa-kartu mb-6" data-area="SES-F" id="filter-sesi">
            @foreach (['cari', 'sort', 'dir', 'per_page'] as $nama)
                @if ($parameter[$nama] ?? null) <input type="hidden" name="{{ $nama }}" value="{{ $parameter[$nama] }}"> @endif
            @endforeach

            <div class="siswa-kartu-isi grid items-end gap-4 md:grid-cols-2 xl:grid-cols-3">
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
                <div>
                    <label for="filter_projek" class="siswa-label">Nama projek</label>
                    <select id="filter_projek" name="projek" class="siswa-input" @disabled($filterSekolah === null)>
                        <option value="">Semua projek</option>
                        @foreach ($daftarProjek as $item)
                            <option value="{{ $item->id }}" @selected($filterProjek === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_sesi" class="siswa-label">Sesi</label>
                    <select id="filter_sesi" name="sesi" class="siswa-input">
                        <option value="">Semua</option>
                        <option value="1" @selected($filterSesi === '1')>Sesi 1</option>
                        <option value="2" @selected($filterSesi === '2')>Sesi 2</option>
                        <option value="belum" @selected($filterSesi === 'belum')>Belum diisi</option>
                    </select>
                </div>
            </div>
        </form>

        <div class="siswa-kartu" data-area="SES-2">
            <div class="siswa-toolbar">
                <h2 class="sr-only">Daftar siswa dan sesi tes</h2>

                <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('sesi-tes.index') }}" class="flex items-center gap-2" id="form-per-halaman">
                    @foreach (['sekolah', 'kelas', 'projek', 'cari', 'sesi', 'sort', 'dir'] as $nama)
                        @if ($parameter[$nama] ?? null) <input type="hidden" name="{{ $nama }}" value="{{ $parameter[$nama] }}"> @endif
                    @endforeach
                    <label for="per_page" class="siswa-sub m-0">Show</label>
                    <select id="per_page" name="per_page" class="siswa-input w-24 py-1">
                        @foreach ($pilihan as $jumlah)
                            <option value="{{ $jumlah }}" @selected($perHalaman === $jumlah)>{{ $jumlah }}</option>
                        @endforeach
                    </select>
                    <span class="siswa-sub">data</span>
                </form>

                <form method="GET" action="{{ route('sesi-tes.index') }}" class="siswa-cari">
                    @foreach (['sekolah', 'kelas', 'projek', 'sesi', 'sort', 'dir', 'per_page'] as $nama)
                        @if ($parameter[$nama] ?? null) <input type="hidden" name="{{ $nama }}" value="{{ $parameter[$nama] }}"> @endif
                    @endforeach
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau NISN" aria-label="Cari siswa" class="siswa-input">
                    <button type="submit" class="siswa-btn">Cari</button>
                </form>
                </div>

                <div class="siswa-aksi-toolbar">
                    <button type="button" class="siswa-btn" data-aksi-massal="tanggal">Set Tanggal Tes</button>
                    <button type="button" class="siswa-btn" data-aksi-massal="sesi">Set Sesi</button>
                    <button type="button" class="siswa-btn" data-aksi-massal="ruang">Set Ruang Tes</button>
                    @if ($filterSekolah !== null)
                        <button type="button" class="siswa-btn siswa-btn-info" data-buka-dialog="dialog-daftar-hadir">Daftar hadir</button>
                    @endif
                    <button type="button" class="siswa-ikon-btn" id="btn-salin-tabel" title="Salin tabel" aria-label="Salin tabel">
                        <i data-lucide="copy"></i>
                    </button>
                    <a href="{{ route('sesi-tes.excel', collect($parameter)->except(['page', 'per_page'])->filter(fn ($v) => $v !== null && $v !== '')->all()) }}" class="siswa-ikon-btn" title="Unduh Excel sesuai filter" aria-label="Unduh Excel sesuai filter">
                        <i data-lucide="download"></i>
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-4">
                <div class="flex items-center gap-3 ml-auto">
                    <span id="jumlah-dipilih" class="siswa-sub" aria-live="polite">0 siswa dipilih</span>
                    <span id="status-salin" class="siswa-sub" aria-live="polite"></span>
                </div>
            </div>

            
            @if ($siswa->isEmpty())
                <p class="siswa-kosong">{{ $filterAktif ? 'Tidak ada siswa yang cocok dengan filter atau pencarian.' : 'Belum ada data siswa.' }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="siswa-tabel" id="tabel-sesi-tes">
                        <thead>
                            <tr>
                                <th class="kolom-pilih w-10">
                                    <input type="checkbox" id="pilih-semua" aria-label="Pilih semua siswa di halaman ini" class="h-4 w-4 cursor-pointer accent-[var(--primary)]">
                                </th>
                                @php($kolom = [
                                    'nama' => 'Nama', 'nisn' => 'NISN', 'institusi' => 'Institusi', 'kelas' => 'Kelas',
                                    'tanggal_tes' => 'Tanggal Tes', 'sesi' => 'Sesi', 'ruang' => 'Ruang Tes',
                                ])
                                @foreach ($kolom as $kunci => $label)
                                    @php($aktifKolom = $urut === $kunci)
                                    @php($arahBerikut = $aktifKolom && $arah === 'asc' ? 'desc' : 'asc')
                                    <th>
                                        <a href="{{ route('sesi-tes.index', array_merge(collect($parameter)->except('page')->filter(fn ($v) => $v !== null && $v !== '')->all(), ['sort' => $kunci, 'dir' => $arahBerikut])) }}" class="siswa-urut" aria-label="Urutkan {{ $label }}">
                                            <span>{{ $label }}</span>
                                            @if ($aktifKolom && $arah === 'desc')
                                                <i data-lucide="arrow-down"></i>
                                            @elseif ($aktifKolom)
                                                <i data-lucide="arrow-up"></i>
                                            @else
                                                <i data-lucide="arrow-up-down" class="siswa-urut-netral"></i>
                                            @endif
                                        </a>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siswa as $item)
                                @php($inisial = collect(preg_split('/\s+/', trim($item->nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode(''))
                                <tr class="align-middle">
                                    <td class="kolom-pilih">
                                        <input type="checkbox" class="pilih-siswa h-4 w-4 cursor-pointer accent-[var(--primary)]" value="{{ $item->id }}" aria-label="Pilih {{ $item->nama }}">
                                    </td>
                                    <td>
                                        <div class="siswa-orang">
                                            <span class="siswa-avatar" aria-hidden="true">{{ $inisial }}</span>
                                            <span class="siswa-nama">{{ $item->nama }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $item->nisn ?: '-' }}</td>
                                    <td>{{ $item->school?->nama }}</td>
                                    <td>{{ $item->classRoom?->nama ?? '-' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('sesi-tes.tanggal', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            @foreach ($parameter as $namaFilter => $nilaiFilter)
                                                @if ($nilaiFilter !== null) <input type="hidden" name="{{ $namaFilter }}" value="{{ $nilaiFilter }}"> @endif
                                            @endforeach
                                            <input type="date" name="tanggal" value="{{ $item->tanggal_tes?->format('Y-m-d') }}"
                                                   aria-label="Tanggal tes {{ $item->nama }}"
                                                   class="siswa-input w-40 py-1" data-kirim-saat-ubah>
                                        </form>
                                    </td>
                                    <td>
                                        <span class="siswa-pill {{ $labelSesi[$item->id] === 'Belum diisi' ? 'is-belum' : '' }}">{{ $labelSesi[$item->id] }}</span>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('sesi-tes.ruang', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            @foreach ($parameter as $namaFilter => $nilaiFilter)
                                                @if ($nilaiFilter !== null) <input type="hidden" name="{{ $namaFilter }}" value="{{ $nilaiFilter }}"> @endif
                                            @endforeach
                                            <select name="ruang_tes_id" aria-label="Ruang tes {{ $item->nama }}" class="siswa-input w-40 py-1" data-kirim-saat-ubah>
                                                <option value="">Belum dipilih</option>
                                                @foreach ($ruangTes as $ruang)
                                                    <option value="{{ $ruang->id }}" @selected((string) $item->ruang_tes_id === (string) $ruang->id)>{{ $ruang->nama }}</option>
                                                @endforeach
                                            </select>
                                        </form>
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

        {{-- Dialog Set Tanggal Tes untuk siswa yang dicentang. --}}
        <dialog id="dialog-set-tanggal" class="app-dialog siswa-dialog" data-area="DLG-TGL" aria-labelledby="dialog-set-tanggal-judul">
            <form method="POST" action="{{ route('sesi-tes.massal.tanggal') }}" class="space-y-4" data-massal>
                @csrf
                @foreach ($parameter as $namaFilter => $nilaiFilter)
                    @if ($nilaiFilter !== null) <input type="hidden" name="{{ $namaFilter }}" value="{{ $nilaiFilter }}"> @endif
                @endforeach
                <div class="flex items-start justify-between gap-3">
                    <h2 id="dialog-set-tanggal-judul" class="m-0 text-base font-semibold">Set Tanggal Tes</h2>
                    <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                </div>
                <p class="siswa-sub m-0">Tanggal ini diterapkan ke <strong data-jumlah-dialog>0</strong> siswa yang dicentang. Sesi yang sudah ada ikut pindah ke tanggal baru.</p>
                <div>
                    <label for="set_tanggal" class="siswa-label">Tanggal Tes</label>
                    <input id="set_tanggal" name="tanggal" type="date" required class="siswa-input">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                    <button type="submit" class="siswa-btn">Terapkan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog Set Sesi untuk siswa yang dicentang. --}}
        <dialog id="dialog-set-sesi" class="app-dialog siswa-dialog" data-area="DLG-SES" aria-labelledby="dialog-set-sesi-judul">
            <form method="POST" action="{{ route('sesi-tes.massal.sesi') }}" class="space-y-4" data-massal>
                @csrf
                @foreach ($parameter as $namaFilter => $nilaiFilter)
                    @if ($nilaiFilter !== null) <input type="hidden" name="{{ $namaFilter }}" value="{{ $nilaiFilter }}"> @endif
                @endforeach
                <div class="flex items-start justify-between gap-3">
                    <h2 id="dialog-set-sesi-judul" class="m-0 text-base font-semibold">Set Sesi</h2>
                    <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                </div>
                <p class="siswa-sub m-0">Tandai <strong data-jumlah-dialog>0</strong> siswa yang dicentang. Siswa harus sudah punya Tanggal Tes. Pilihan sesi menggantikan sesi sebelumnya.</p>
                <div>
                    <label for="set_sesi" class="siswa-label">Sesi</label>
                    <select id="set_sesi" name="sesi" required class="siswa-input">
                        <option value="1">Sesi 1</option>
                        <option value="2">Sesi 2</option>
                        <option value="kosongkan">Belum diisi (lepas dari Sesi 1 dan 2)</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                    <button type="submit" class="siswa-btn">Terapkan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog Set Ruang Tes: hanya satu ruang, menggantikan ruang sebelumnya. --}}
        <dialog id="dialog-set-ruang" class="app-dialog siswa-dialog" data-area="DLG-RNG" aria-labelledby="dialog-set-ruang-judul">
            <form method="POST" action="{{ route('sesi-tes.massal.ruang') }}" class="space-y-4" data-massal>
                @csrf
                @foreach ($parameter as $namaFilter => $nilaiFilter)
                    @if ($nilaiFilter !== null) <input type="hidden" name="{{ $namaFilter }}" value="{{ $nilaiFilter }}"> @endif
                @endforeach
                <div class="flex items-start justify-between gap-3">
                    <h2 id="dialog-set-ruang-judul" class="m-0 text-base font-semibold">Set Ruang Tes</h2>
                    <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                </div>
                <p class="siswa-sub m-0">Ruang diterapkan ke <strong data-jumlah-dialog>0</strong> siswa yang dicentang. Ruang sebelumnya diganti.</p>
                <div>
                    <label for="set_ruang" class="siswa-label">Ruang Tes</label>
                    <select id="set_ruang" name="ruang_tes_id" required class="siswa-input">
                        <option value="">Pilih ruang tes</option>
                        @foreach ($ruangTes as $ruang)
                            <option value="{{ $ruang->id }}">{{ $ruang->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                    <button type="submit" class="siswa-btn">Terapkan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog daftar hadir: kop, tanggal, sesi, tempat (dari Ruang Tes), dan acara. --}}
        @if ($filterSekolah !== null)
            <dialog id="dialog-daftar-hadir" class="app-dialog siswa-dialog" data-area="DLG-DH" aria-labelledby="dialog-daftar-hadir-judul">
                <form method="GET" action="{{ route('sesi-tes.daftar-hadir') }}" target="_blank" class="space-y-4">
                    <input type="hidden" name="sekolah" value="{{ $filterSekolah }}">
                    @if ($filterKelas !== null) <input type="hidden" name="kelas" value="{{ $filterKelas }}"> @endif

                    <div class="flex items-start justify-between gap-3">
                        <h2 id="dialog-daftar-hadir-judul" class="m-0 text-base font-semibold">Daftar hadir</h2>
                        <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
                    </div>

                    <div>
                        <label for="dh_kop" class="siswa-label">Kop surat</label>
                        <textarea id="dh_kop" name="kop" rows="5" class="siswa-input">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI
UNIVERSITAS NEGERI MALANG (UM)
FAKULTAS PSIKOLOGI
Jalan Semarang 5, Malang 65145
Telpon: 0341-551312
Laman: www.um.ac.id</textarea>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        {{-- Tanggal, sesi, dan tempat terisi otomatis dari pengaturan di daftar siswa (SES-2) dan tidak bisa diubah di sini. --}}
                        @php($dhTanggalTeks = $dhAwal['tanggal'] !== '' ? \Carbon\Carbon::parse($dhAwal['tanggal'])->locale('id')->translatedFormat('l, j F Y') : '-')
                        <div>
                            <span class="siswa-label">Tanggal</span>
                            <div class="siswa-input siswa-teks-tetap" aria-readonly="true">{{ $dhTanggalTeks }}</div>
                            <input type="hidden" name="tanggal" value="{{ $dhAwal['tanggal'] }}">
                        </div>
                        <div>
                            <span class="siswa-label">Sesi</span>
                            <div class="siswa-input siswa-teks-tetap" aria-readonly="true">{{ $dhAwal['sesi'] !== '' ? 'Sesi '.$dhAwal['sesi'] : '-' }}</div>
                            <input type="hidden" name="sesi" value="{{ $dhAwal['sesi'] }}">
                        </div>
                        <div>
                            <span class="siswa-label">Tempat</span>
                            <div class="siswa-input siswa-teks-tetap" aria-readonly="true">{{ $dhAwal['tempat'] !== '' ? $dhAwal['tempat'] : '-' }}</div>
                            <input type="hidden" name="tempat" value="{{ $dhAwal['tempat'] }}">
                        </div>
                        @if ($dhAwal['tanggal'] === '' || $dhAwal['sesi'] === '' || $dhAwal['tempat'] === '')
                            <p class="app-muted md:col-span-2 m-0 text-xs">Tanggal atau tempat bertanda "-" karena siswa pada institusi/kelas ini belum seragam; atur lewat Set Tanggal Tes atau Set Ruang Tes. Sesi mengikuti filter Sesi di atas tabel.</p>
                        @endif
                        <div class="md:col-span-2">
                            <label for="dh_acara" class="siswa-label">Acara</label>
                            <textarea id="dh_acara" name="acara" rows="2" maxlength="150" class="siswa-input" placeholder="mis. Psikotes di SMA 1" required></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label for="dh_jabatan" class="siswa-label">Jabatan penandatangan</label>
                            <input id="dh_jabatan" name="jabatan" type="text" class="siswa-input" value="Kepala Lab">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                        <button type="submit" class="siswa-btn siswa-btn-info">Buka daftar hadir</button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>

    <script>
        (function () {
            // Filter sekolah mengosongkan kelas; setiap filter langsung memuat ulang daftar.
            const filterSekolah = document.getElementById('filter_sekolah');
            const filterKelas = document.getElementById('filter_kelas');
            const filterProjek = document.getElementById('filter_projek');
            const formFilter = document.getElementById('filter-sesi');

            filterSekolah?.addEventListener('change', () => {
                filterKelas.value = '';
                filterProjek.value = '';
                formFilter.submit();
            });
            filterKelas?.addEventListener('change', () => formFilter.submit());
            filterProjek?.addEventListener('change', () => formFilter.submit());
            document.getElementById('filter_sesi')?.addEventListener('change', () => formFilter.submit());
            document.getElementById('per_page')?.addEventListener('change', () => document.getElementById('form-per-halaman').submit());

            // Tanggal dan ruang per baris disimpan begitu nilainya berubah.
            document.querySelectorAll('[data-kirim-saat-ubah]').forEach((el) => {
                el.addEventListener('change', () => el.form.submit());
            });

            // Centang: pilih semua di halaman ini, dan hitung siswa yang dipilih.
            const pilihSemua = document.getElementById('pilih-semua');
            const daftarPilih = () => Array.from(document.querySelectorAll('.pilih-siswa'));
            const jumlahDipilih = document.getElementById('jumlah-dipilih');

            const perbaruiJumlah = () => {
                const terpilih = daftarPilih().filter((c) => c.checked).length;
                jumlahDipilih.textContent = `${terpilih} siswa dipilih`;
                if (pilihSemua) {
                    const semua = daftarPilih();
                    pilihSemua.checked = semua.length > 0 && terpilih === semua.length;
                    pilihSemua.indeterminate = terpilih > 0 && terpilih < semua.length;
                }
            };

            pilihSemua?.addEventListener('change', () => {
                daftarPilih().forEach((c) => { c.checked = pilihSemua.checked; });
                perbaruiJumlah();
            });
            daftarPilih().forEach((c) => c.addEventListener('change', perbaruiJumlah));
            perbaruiJumlah();

            // Tombol Set Tanggal Tes / Set Sesi: buka dialog hanya bila ada siswa yang dicentang.
            const statusSalin = document.getElementById('status-salin');
            const idTerpilih = () => daftarPilih().filter((c) => c.checked).map((c) => c.value);

            document.querySelectorAll('[data-aksi-massal]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    const ids = idTerpilih();
                    if (ids.length === 0) {
                        statusSalin.textContent = 'Centang minimal satu siswa dulu.';
                        return;
                    }
                    statusSalin.textContent = '';
                    const dialogId = { tanggal: 'dialog-set-tanggal', sesi: 'dialog-set-sesi', ruang: 'dialog-set-ruang' }[tombol.dataset.aksiMassal];
                    const dialog = document.getElementById(dialogId);
                    dialog.querySelectorAll('[data-jumlah-dialog]').forEach((el) => { el.textContent = ids.length; });
                    dialog.showModal();
                });
            });

            // Formulir massal membawa id siswa yang dicentang.
            document.querySelectorAll('form[data-massal]').forEach((form) => {
                form.addEventListener('submit', () => {
                    form.querySelectorAll('input[name="ids[]"]').forEach((el) => el.remove());
                    idTerpilih().forEach((id) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = id;
                        form.appendChild(input);
                    });
                });
            });

            // Salin tabel: baris halaman ini ke papan klip (tab-separated), tanpa kolom centang.
            const tombolSalin = document.getElementById('btn-salin-tabel');
            const tabel = document.getElementById('tabel-sesi-tes');

            const nilaiSel = (sel) => {
                if (sel.matches('input[type="date"]')) return sel.value;
                if (sel.matches('select')) return sel.options[sel.selectedIndex]?.text.trim() ?? '';
                return sel.textContent.trim();
            };

            tombolSalin?.addEventListener('click', async () => {
                const baris = [];
                baris.push(Array.from(tabel.querySelectorAll('thead th:not(.kolom-pilih)'), (th) => th.querySelector('span')?.textContent.trim() ?? th.textContent.trim()).join('\t'));
                tabel.querySelectorAll('tbody tr').forEach((tr) => {
                    const isi = Array.from(tr.children).filter((td) => !td.classList.contains('kolom-pilih')).map((td) => {
                        const kontrol = td.querySelector('input, select');
                        if (kontrol) return nilaiSel(kontrol);
                        return td.querySelector('.siswa-nama')?.textContent.trim() ?? td.textContent.trim();
                    });
                    baris.push(isi.join('\t'));
                });
                try {
                    await navigator.clipboard.writeText(baris.join('\n'));
                    statusSalin.textContent = 'Tabel disalin.';
                } catch (e) {
                    statusSalin.textContent = 'Gagal menyalin. Coba lagi.';
                }
            });

            // Semua dialog: tutup dari tombol atau klik latar.
            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => tombol.addEventListener('click', () => dialog.close()));
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });
            document.querySelector('[data-buka-dialog="dialog-daftar-hadir"]')?.addEventListener('click', () => document.getElementById('dialog-daftar-hadir').showModal());
        })();
    </script>
</x-layouts.app>
