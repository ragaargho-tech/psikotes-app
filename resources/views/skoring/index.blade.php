<x-layouts.app>
    <x-slot:header>Entri hasil</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil</x-slot:breadcrumb>

    @php($pesan = [
        'diserahkan' => 'Peserta diserahkan ke asesor untuk ditelaah.',
        'peserta-dilepas' => 'Peserta berhasil dilepas dari sesi tes.',
        'epps-lengkap' => 'Jawaban EPPS lengkap dan tersimpan.',
    ])

    <div class="siswa-page">
        @if (isset($pesan[session('status')]))
            <div class="siswa-alert siswa-alert-sukses">{{ $pesan[session('status')] }}</div>
        @endif
        @error('hapus') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror

        @include('skoring.partials.toast-cfit', ['notifikasi' => $notifikasi])

        {{-- Filter: nama institusi, projek, dan kelas. Mengganti filter yang lebih tinggi mengosongkan yang di bawahnya. --}}
        <form method="GET" action="{{ route('skoring.index') }}" class="siswa-kartu mb-6" data-area="HDR-F" id="filter-skor">
            <div class="siswa-kartu-isi flex flex-wrap items-end gap-4">
                <div class="grid min-w-0 flex-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="filter_sekolah" class="siswa-label">Nama institusi</label>
                    <select id="filter_sekolah" name="sekolah" class="siswa-input">
                        <option value="">Pilih institusi</option>
                        @foreach ($daftarSekolah as $item)
                            <option value="{{ $item->id }}" @selected($sekolah === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_projek" class="siswa-label">Nama projek</label>
                    <select id="filter_projek" name="projek" class="siswa-input" @disabled($sekolah === null)>
                        <option value="">Semua projek</option>
                        @foreach ($daftarProjek as $item)
                            <option value="{{ $item->id }}" data-sekolah="{{ $item->school_id }}" @selected($projek === $item->id) @disabled($item->school_id !== $sekolah)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_kelas" class="siswa-label">Kelas</label>
                    <select id="filter_kelas" name="kelas" class="siswa-input" @disabled($sekolah === null)>
                        <option value="">Semua kelas</option>
                        @foreach ($daftarKelas as $item)
                            <option value="{{ $item->id }}" data-sekolah="{{ $item->school_id }}" @selected($kelas === $item->id) @disabled($item->school_id !== $sekolah)>
                                {{ $item->nama }}@if ($item->angkatan) (angkatan {{ $item->angkatan }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                </div>
                <div class="flex items-center gap-3 pb-1">
                    @if ($sekolah !== null || $projek !== null || $kelas !== null)
                        <a href="{{ route('skoring.index') }}" class="text-sm font-semibold" style="color: var(--primary);">Reset filter</a>
                    @endif
                    <button type="submit" class="siswa-btn">Filter</button>
                </div>
            </div>
        </form>

        <div class="siswa-kartu" data-area="SKL-1">
            <div class="siswa-toolbar">
                <h2 class="m-0 text-base font-semibold" style="color: var(--heading);">Daftar peserta</h2>
                <p class="siswa-sub m-0">Peserta yang hasilnya belum final. Hanya peserta draf yang bisa diisi atau dilepas.</p>
                <button type="button" class="siswa-ikon-btn" data-buka-impor="cfit" style="color: var(--success);" title="Impor Excel" aria-label="Impor Excel">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><line x1="12" y1="11" x2="12" y2="19"/>
                    </svg>
                </button>
            </div>

            @if ($peserta === null)
                <p class="siswa-kosong">Pilih institusi dan nama projek, lalu klik Filter untuk menampilkan daftar peserta.</p>
            @elseif ($peserta->isEmpty())
                <p class="siswa-kosong">Belum ada peserta yang bisa ditampilkan.</p>
            @else
                <div class="overflow-x-auto">
                    <div class="mb-2 flex flex-wrap items-center gap-4 text-xs" aria-label="Keterangan warna alat tes">
                        <span class="inline-flex items-center gap-1"><span class="titik-status titik-sebagian"></span> Sudah diisi, belum lengkap</span>
                        <span class="inline-flex items-center gap-1"><span class="titik-status titik-lengkap"></span> Sudah diisi</span>
                    </div>
                    <table class="siswa-tabel" data-tabel-urut>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>NISN</th>
                                <th>Institusi</th>
                                <th>Kelas</th>
                                <th>Alat tes</th>
                                <th>Status</th>
                                @if ($tampilCfit)
<th>
                                    <span class="inline-flex items-center gap-1">
                                        CFIT
                                        <button type="button" class="app-aksi-btn" title="Unggah hasil scan CFIT" aria-label="Unggah hasil scan CFIT">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                            </svg>
                                        </button>
                                        <button type="button" class="app-aksi-btn" data-buka-impor="cfit" title="Impor hasil XLS CFIT" aria-label="Impor hasil XLS CFIT">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><line x1="12" y1="11" x2="12" y2="19"/>
                                            </svg>
                                        </button>
                                    </span>
                                </th>
@endif
                                @if ($tampilEpps)
<th>
                                    <span class="inline-flex items-center gap-1">
                                        EPPS
                                        <button type="button" class="app-aksi-btn" data-buka-impor="epps" title="Impor hasil XLS EPPS" aria-label="Impor hasil XLS EPPS">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><line x1="12" y1="11" x2="12" y2="19"/>
                                            </svg>
                                        </button>
                                    </span>
                                </th>
@endif
                                @if ($tampilPapi)
                                    <th>PAPI Kostick</th>
                                @endif
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peserta as $item)
                                @php($inisial = collect(preg_split('/\s+/', trim($item->student?->nama ?? '-')))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode(''))
                                @php($bisaIsi = $item->status === \App\Models\TestParticipant::STATUS_DRAF)
                                @php($bisaLepas = $bisaIsi && ! $item->punyaHasil())
                                <tr>
                                    <td>
                                        <div class="siswa-orang">
                                            <span class="siswa-avatar" aria-hidden="true">{{ $inisial }}</span>
                                            <div class="min-w-0">
                                                <div class="siswa-nama">{{ $item->student?->nama }}</div>
                                                <div class="siswa-sub">No. urut {{ $item->no_urut ?? '-' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $item->student?->nisn ?: '-' }}</td>
                                    <td>{{ $item->student?->school?->nama }}</td>
                                    <td>{{ $item->student?->classRoom?->nama ?? '-' }}</td>
                                    <td>{{ $item->student?->projek ? (implode(', ', $item->student->projek->labelAlatTes()) ?: '-') : '-' }}</td>
                                    <td><span class="status-badge status-{{ $item->status }}">{{ $item->labelStatus() }}</span></td>
                                    @if ($tampilCfit)
<td>
                                        <span class="app-aksi">
                                            @if ($bisaIsi)
                                                <button type="button" data-buka-cfit="{{ route('skoring.cfit.panel', [$item] + request()->only(['sekolah', 'kelas', 'projek'])) }}" class="app-aksi-btn punya-superskrip" title="Ubah CFIT" aria-label="Ubah CFIT {{ $item->student?->nama }}">
                                                    <i data-lucide="pencil"></i>
                                                    @if ($item->student?->projek && in_array('cfit', $item->student->projek->alat_tes ?? [], true))
                                                    <span class="titik-status titik-superskrip titik-{{ $item->statusAlatTes('cfit', $jumlahVariabelEpps) }}" title="{{ match ($item->statusAlatTes('cfit', $jumlahVariabelEpps)) { 'lengkap' => 'Sudah diisi', 'sebagian' => 'Sudah diisi, belum lengkap', default => 'Belum diisi' } }}" aria-hidden="true"></span>
                                                @endif
                                                </button>
                                            @else
                                                <span class="app-aksi-btn is-nonaktif" title="Hanya peserta draf yang bisa diubah" aria-hidden="true">
                                                    <i data-lucide="pencil"></i>
                                                </span>
                                            @endif
                                        </span>
                                    </td>
@endif
                                    @if ($tampilEpps)
<td>
                                        <span class="app-aksi">
                                            @if ($bisaIsi)
                                                <button type="button" data-buka-epps="{{ route('skoring.epps.panel', [$item] + request()->only(['sekolah', 'kelas', 'projek'])) }}" class="app-aksi-btn punya-superskrip" title="Ubah EPPS" aria-label="Ubah EPPS {{ $item->student?->nama }}">
                                                    <i data-lucide="pencil"></i>
                                                    @if ($item->student?->projek && in_array('epps', $item->student->projek->alat_tes ?? [], true))
                                                    <span class="titik-status titik-superskrip titik-{{ $item->statusAlatTes('epps', $jumlahVariabelEpps) }}" title="{{ match ($item->statusAlatTes('epps', $jumlahVariabelEpps)) { 'lengkap' => 'Sudah diisi', 'sebagian' => 'Sudah diisi, belum lengkap', default => 'Belum diisi' } }}" aria-hidden="true"></span>
                                                @endif
                                                </button>
                                            @else
                                                <span class="app-aksi-btn is-nonaktif" title="Hanya peserta draf yang bisa diubah" aria-hidden="true">
                                                    <i data-lucide="pencil"></i>
                                                </span>
                                            @endif
                                        </span>
                                    </td>
@endif
                                    @if ($tampilPapi)
                                        <td>
                                            <span class="app-aksi">
                                                @if ($item->student?->projek && in_array('papi_kostick', $item->student->projek->alat_tes ?? [], true))
                                                    <button type="button" data-buka-papi="{{ route('skoring.papi.panel', [$item] + request()->only(['sekolah', 'kelas', 'projek'])) }}" class="app-aksi-btn punya-superskrip" title="Ubah PAPI Kostick" aria-label="Ubah PAPI Kostick {{ $item->student?->nama }}">
                                                        <i data-lucide="pencil"></i>
                                                        <span class="titik-status titik-superskrip titik-{{ $item->statusAlatTes('papi_kostick', $jumlahVariabelEpps) }}" title="{{ match ($item->statusAlatTes('papi_kostick', $jumlahVariabelEpps)) { 'lengkap' => 'Sudah diisi', 'sebagian' => 'Sudah diisi, belum lengkap', default => 'Belum diisi' } }}" aria-hidden="true"></span>
                                                    </button>
                                                @endif
                                            </span>
                                        </td>
                                    @endif
                                    <td class="text-right">
                                        <span class="app-aksi">
                                            <a href="{{ route('skoring.lihat', $item) }}" class="app-aksi-btn" title="Lihat" aria-label="Lihat {{ $item->student?->nama }}">
                                                <i data-lucide="eye"></i>
                                            </a>
                                            @if ($bisaIsi)
                                                <a href="{{ route('skoring.edit', $item) }}" class="app-aksi-btn" title="Ubah" aria-label="Ubah {{ $item->student?->nama }}">
                                                    <i data-lucide="pencil"></i>
                                                </a>
                                            @else
                                                <span class="app-aksi-btn is-nonaktif" title="Hanya peserta draf yang bisa diubah" aria-hidden="true">
                                                    <i data-lucide="pencil"></i>
                                                </span>
                                            @endif
                                            @if ($bisaIsi)
                                                <button type="button" class="app-aksi-btn" title="Reset jawaban" aria-label="Reset jawaban {{ $item->student?->nama }}"
                                                        data-reset-url="{{ route('skoring.reset', $item) }}"
                                                        data-reset-nama="{{ $item->student?->nama }}">
                                                    <i data-lucide="rotate-ccw"></i>
                                                </button>
                                            @else
                                                <span class="app-aksi-btn is-nonaktif" title="Hanya peserta draf yang bisa direset" aria-hidden="true">
                                                    <i data-lucide="rotate-ccw"></i>
                                                </span>
                                            @endif
                                            @if ($bisaLepas)
                                                <button type="button" class="app-aksi-btn is-hapus" title="Lepas dari sesi" aria-label="Lepas {{ $item->student?->nama }} dari sesi"
                                                        data-hapus-url="{{ route('skoring.hapus', $item) }}"
                                                        data-hapus-nama="Peserta {{ $item->student?->nama }}">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            @else
                                                <span class="app-aksi-btn is-nonaktif" title="Peserta yang sudah punya hasil tidak bisa dilepas" aria-hidden="true">
                                                    <i data-lucide="trash-2"></i>
                                                </span>
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <x-info-hasil :daftar="$peserta" />
                    {{ $peserta->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-konfirmasi-hapus />

    {{-- Reset jawaban peserta: tombol konfirmasi aktif hanya setelah pengguna mengetik HAPUS. --}}
    <dialog id="dialog-reset" class="app-dialog siswa-dialog" aria-labelledby="dialog-reset-judul" data-area="DLG-2">
        <form method="POST" id="dialog-reset-form" class="space-y-4">
            @csrf
            @method('DELETE')
            @foreach (['sekolah', 'kelas', 'projek'] as $nama)
                @if (request($nama))
                    <input type="hidden" name="{{ $nama }}" value="{{ request($nama) }}">
                @endif
            @endforeach

            <div class="flex items-start gap-3">
                <span class="app-dialog-ikon"><i data-lucide="triangle-alert"></i></span>
                <div>
                    <h2 id="dialog-reset-judul" class="m-0 text-base font-semibold">Reset semua jawaban?</h2>
                    <p class="mt-2 mb-0 text-sm">
                        Semua jawaban CFIT, EPPS, dan PAPI <strong id="dialog-reset-nama"></strong>, beserta hasilnya, akan dihapus. Tindakan ini tidak bisa dibatalkan.
                    </p>
                </div>
            </div>

            <div>
                <label for="dialog-reset-konfirmasi" class="siswa-label">Ketik <strong>HAPUS</strong> untuk melanjutkan</label>
                <input id="dialog-reset-konfirmasi" type="text" autocomplete="off" class="siswa-input w-full" placeholder="HAPUS">
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                <button type="submit" id="dialog-reset-ya" class="siswa-btn siswa-btn-danger" disabled>Reset jawaban</button>
            </div>
        </form>
    </dialog>

    <script>
        (function () {
            // Filter hanya dijalankan lewat tombol Filter. Di sini hanya menjaga pilihan yang saling bergantung.
            const sekolah = document.getElementById('filter_sekolah');
            const kelas = document.getElementById('filter_kelas');
            const projek = document.getElementById('filter_projek');

            // Kelas dan projek mengikuti institusi yang dipilih; pilihan lama dikosongkan.
            const segarkanKelas = () => {
                kelas.value = '';
                kelas.disabled = sekolah.value === '';
                kelas.querySelectorAll('option[data-sekolah]').forEach((opsi) => {
                    opsi.disabled = opsi.dataset.sekolah !== sekolah.value;
                });
                projek.value = '';
                projek.disabled = sekolah.value === '';
                projek.querySelectorAll('option[data-sekolah]').forEach((opsi) => {
                    opsi.disabled = opsi.dataset.sekolah !== sekolah.value;
                });
            };

            sekolah.addEventListener('change', segarkanKelas);
        })();

        // Reset jawaban peserta: tombol konfirmasi aktif hanya setelah mengetik HAPUS.
        (function () {
            const dialog = document.getElementById('dialog-reset');
            const form = document.getElementById('dialog-reset-form');
            const isian = document.getElementById('dialog-reset-konfirmasi');
            const tombol = document.getElementById('dialog-reset-ya');

            document.querySelectorAll('[data-reset-url]').forEach((pemicu) => pemicu.addEventListener('click', () => {
                form.action = pemicu.dataset.resetUrl;
                document.getElementById('dialog-reset-nama').textContent = pemicu.dataset.resetNama;
                isian.value = '';
                tombol.disabled = true;
                dialog.showModal();
                isian.focus();
            }));
            isian.addEventListener('input', () => { tombol.disabled = isian.value !== 'HAPUS'; });
            dialog.querySelector('[data-tutup-dialog]').addEventListener('click', () => dialog.close());
        })();
    </script>

    {{-- Pop-up impor hasil: pilih jenis alat tes, lalu impor berkas template. --}}
    <dialog id="dialog-impor-alat" class="app-dialog siswa-dialog" aria-labelledby="dialog-impor-alat-judul">
        <form method="POST" action="{{ route('skoring.impor') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @foreach (['sekolah', 'kelas', 'projek'] as $nama)
                @if (request($nama))
                    <input type="hidden" name="{{ $nama }}" value="{{ request($nama) }}">
                @endif
            @endforeach

            <div class="flex items-start justify-between gap-3">
                <h2 id="dialog-impor-alat-judul" class="m-0 text-base font-semibold">Impor hasil</h2>
                <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
            </div>

            @if ($errors->any())
                <p class="siswa-galat">{{ $errors->first() }}</p>
            @endif

            <div>
                <label for="impor_alat" class="siswa-label">Jenis alat tes</label>
                <div class="relative">
                    <select id="impor_alat" name="alat" class="siswa-input appearance-none pr-9">
                        <option value="cfit">CFIT</option>
                        <option value="epps">EPPS</option>
                    </select>
                    <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>
            </div>

            <div>
                <label for="impor_berkas" class="siswa-label">Berkas template (.xlsx)</label>
                <input id="impor_berkas" name="berkas" type="file" accept=".xlsx,.xls" class="siswa-input siswa-input-file" required>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('skoring.impor.template') }}" class="siswa-btn siswa-btn-kedua">Unduh template CFIT</a>
                <div class="flex gap-2">
                    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-dialog>Batal</button>
                    <button type="submit" class="siswa-btn">Impor template</button>
                </div>
            </div>
        </form>
    </dialog>

    {{-- Pop-up CFIT 1 dan 2: isinya dimuat dari server saat tombol ubah CFIT diklik. --}}
    <dialog id="dialog-cfit" class="app-dialog siswa-dialog" style="width: min(1100px, 95vw);" aria-labelledby="dialog-cfit-judul">
        <div class="mb-4 flex items-center justify-between gap-3 border-b pb-3">
            <h2 id="dialog-cfit-judul" class="m-0 text-base font-semibold">Skoring CFIT</h2>
            <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
        </div>
        <div id="dialog-cfit-isi">
            <p class="app-muted text-sm">Memuat…</p>
        </div>
    </dialog>

    {{-- Pop-up EPPS: fragmen EPPS dimuat dari server (sama seperti pop-up CFIT). --}}
    <dialog id="dialog-epps" class="app-dialog siswa-dialog" style="width: min(1100px, 95vw);" aria-labelledby="dialog-epps-judul">
        <div class="mb-4 flex items-center justify-between gap-3 border-b pb-3">
            <h2 id="dialog-epps-judul" class="m-0 text-base font-semibold">Skoring Tes EPPS (Edwards Personal Preference Schedule)</h2>
            <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
        </div>
        <div id="dialog-epps-isi">
            <p class="app-muted text-sm">Memuat…</p>
        </div>
    </dialog>

    @if ($tampilPapi)
    {{-- Pop-up PAPI Kostick: fragmen PAPI dimuat dari server (sama seperti pop-up EPPS). --}}
    <dialog id="dialog-papi" class="app-dialog siswa-dialog" style="width: min(1100px, 95vw);" aria-labelledby="dialog-papi-judul">
        <div class="mb-4 flex items-center justify-between gap-3 border-b pb-3">
            <h2 id="dialog-papi-judul" class="m-0 text-base font-semibold">Skoring Tes PAPI Kostick</h2>
            <button type="button" class="app-aksi-btn" aria-label="Tutup" data-tutup-dialog>&times;</button>
        </div>
        <div id="dialog-papi-isi">
            <p class="app-muted text-sm">Memuat…</p>
        </div>
    </dialog>
    @endif

    <script src="{{ asset('js/cfit.js') }}"></script>
    <script src="{{ asset('js/epps.js') }}"></script>
    <script src="{{ asset('js/papi.js') }}"></script>
    <script>
        (function () {
            const dialogImpor = document.getElementById('dialog-impor-alat');
            const pilihAlat = document.getElementById('impor_alat');

            // Tombol impor (ikon di bilah atau di header CFIT/EPPS) membuka pop-up dengan jenis alat yang sesuai.
            document.querySelectorAll('[data-buka-impor]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    pilihAlat.value = tombol.dataset.bukaImpor;
                    dialogImpor.showModal();
                });
            });
            dialogImpor.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogImpor.close());
            });
            dialogImpor.addEventListener('click', (event) => {
                if (event.target === dialogImpor) {
                    dialogImpor.close();
                }
            });

            // CFIT: fragmen CFIT 1 dan 2 dimuat dari server, lalu dipasang ke dalam dialog dan diaktifkan.
            const dialogCfit = document.getElementById('dialog-cfit');
            const isiCfit = document.getElementById('dialog-cfit-isi');
            document.querySelectorAll('[data-buka-cfit]').forEach((tombol) => {
                tombol.addEventListener('click', async () => {
                    isiCfit.innerHTML = '<p class="app-muted text-sm">Memuat…</p>';
                    dialogCfit.showModal();
                    try {
                        const respons = await fetch(tombol.dataset.bukaCfit, {
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                        });
                        if (!respons.ok) {
                            throw new Error(`Status ${respons.status}`);
                        }
                        isiCfit.innerHTML = await respons.text();
                        window.cfitInit(isiCfit.querySelector('[data-cfit]'));
                    } catch (galat) {
                        isiCfit.innerHTML = '<div class="siswa-alert siswa-alert-galat">Pop-up CFIT tidak bisa dimuat. Muat ulang halaman lalu coba lagi.</div>';
                    }
                });
            });
            dialogCfit.addEventListener('click', (event) => {
                if (event.target === dialogCfit) {
                    dialogCfit.close();
                }
            });
            dialogCfit.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogCfit.close());
            });

            // EPPS: fragmen EPPS dimuat dari server, lalu dipasang ke dalam dialog dan diaktifkan.
            const dialogEpps = document.getElementById('dialog-epps');
            const isiEpps = document.getElementById('dialog-epps-isi');
            document.querySelectorAll('[data-buka-epps]').forEach((tombol) => {
                tombol.addEventListener('click', async () => {
                    isiEpps.innerHTML = '<p class="app-muted text-sm">Memuat…</p>';
                    dialogEpps.showModal();
                    try {
                        const respons = await fetch(tombol.dataset.bukaEpps, {
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                        });
                        if (!respons.ok) {
                            throw new Error(`Status ${respons.status}`);
                        }
                        isiEpps.innerHTML = await respons.text();
                        window.eppsInit(isiEpps.querySelector('[data-epps]'));
                    } catch (galat) {
                        isiEpps.innerHTML = '<div class="siswa-alert siswa-alert-galat">Pop-up EPPS tidak bisa dimuat. Muat ulang halaman lalu coba lagi.</div>';
                    }
                });
            });
            dialogEpps.addEventListener('click', (event) => {
                if (event.target === dialogEpps) {
                    dialogEpps.close();
                }
            });
            dialogEpps.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogEpps.close());
            });

            // PAPI: fragmen PAPI dimuat dari server, lalu dipasang ke dalam dialog dan diaktifkan.
            @if ($tampilPapi)
            const dialogPapi = document.getElementById('dialog-papi');
            const isiPapi = document.getElementById('dialog-papi-isi');
            document.querySelectorAll('[data-buka-papi]').forEach((tombol) => {
                tombol.addEventListener('click', async () => {
                    isiPapi.innerHTML = '<p class="app-muted text-sm">Memuat…</p>';
                    dialogPapi.showModal();
                    try {
                        const respons = await fetch(tombol.dataset.bukaPapi, {
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                        });
                        if (!respons.ok) {
                            throw new Error(`Status ${respons.status}`);
                        }
                        isiPapi.innerHTML = await respons.text();
                        window.papiInit(isiPapi.querySelector('[data-papi]'));
                    } catch (galat) {
                        isiPapi.innerHTML = '<div class="siswa-alert siswa-alert-galat">Pop-up PAPI Kostick tidak bisa dimuat. Muat ulang halaman lalu coba lagi.</div>';
                    }
                });
            });
            dialogPapi.addEventListener('click', (event) => {
                if (event.target === dialogPapi) {
                    dialogPapi.close();
                }
            });
            dialogPapi.querySelectorAll('[data-tutup-dialog]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialogPapi.close());
            });
            @endif

            // Galat impor dibuka lagi di pop-up supaya pesannya terlihat.
            @if ($errors->any())
                dialogImpor.showModal();
            @endif
        })();
    </script>
</x-layouts.app>
