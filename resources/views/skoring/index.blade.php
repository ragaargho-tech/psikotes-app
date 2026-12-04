<x-layouts.app>
    <x-slot:header>Entri hasil</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil</x-slot:breadcrumb>

    @php($pesan = [
        'diserahkan' => 'Peserta diserahkan ke asesor untuk ditelaah.',
        'peserta-dilepas' => 'Peserta berhasil dilepas dari sesi tes.',
    ])

    <div class="siswa-page">
        @if (isset($pesan[session('status')]))
            <div class="siswa-alert siswa-alert-sukses">{{ $pesan[session('status')] }}</div>
        @endif
        @error('hapus') <div class="siswa-alert siswa-alert-galat">{{ $message }}</div> @enderror

        {{-- Filter: jenis institusi, nama institusi, dan kelas. Mengganti filter yang lebih tinggi mengosongkan yang di bawahnya. --}}
        <form method="GET" action="{{ route('skoring.index') }}" class="siswa-kartu mb-6" data-area="HDR-F" id="filter-skor">
            <div class="siswa-kartu-isi grid items-end gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label for="filter_jenis" class="siswa-label">Institusi (jenis)</label>
                    <select id="filter_jenis" name="jenis" class="siswa-input">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\School::JENIS as $kode => $label)
                            <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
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
            @if ($jenis !== null || $sekolah !== null || $kelas !== null)
                <div class="px-5 pb-4">
                    <a href="{{ route('skoring.index') }}" class="text-sm font-semibold" style="color: var(--primary);">Reset filter</a>
                </div>
            @endif
        </form>

        <div class="siswa-kartu" data-area="SKL-1">
            <div class="siswa-toolbar">
                <h2 class="m-0 text-base font-semibold" style="color: var(--heading);">Daftar peserta</h2>
                <p class="siswa-sub m-0">Peserta yang hasilnya belum final. Hanya peserta draf yang bisa diisi atau dilepas.</p>
            </div>

            @if ($peserta === null)
                <p class="siswa-kosong">Pilih minimal satu filter untuk menampilkan daftar peserta.</p>
            @elseif ($peserta->isEmpty())
                <p class="siswa-kosong">Belum ada peserta yang bisa ditampilkan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="siswa-tabel" data-tabel-urut>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>NISN</th>
                                <th>Institusi</th>
                                <th>Kelas</th>
                                <th>JK</th>
                                <th>Status</th>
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
                                    <td><span class="siswa-pill @if ($item->student?->jenis_kelamin === 'P') is-p @endif">{{ $item->student?->jenis_kelamin }}</span></td>
                                    <td><span class="status-badge status-{{ $item->status }}">{{ $item->labelStatus() }}</span></td>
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
                <div class="p-4">{{ $peserta->links() }}</div>
            @endif
        </div>
    </div>

    <x-konfirmasi-hapus />

    <script>
        (function () {
            const jenis = document.getElementById('filter_jenis');
            const sekolah = document.getElementById('filter_sekolah');
            const kelas = document.getElementById('filter_kelas');
            const kirim = () => document.getElementById('filter-skor').submit();

            jenis.addEventListener('change', () => {
                sekolah.value = '';
                kelas.value = '';
                kirim();
            });

            sekolah.addEventListener('change', () => {
                kelas.value = '';
                kirim();
            });

            kelas.addEventListener('change', kirim);
        })();
    </script>
</x-layouts.app>
