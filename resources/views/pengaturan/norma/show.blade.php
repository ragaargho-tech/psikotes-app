<x-layouts.app>
    <x-slot:header>{{ $norma['singkatan'] }}: {{ $norma['nama'] }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan / Norma / {{ $norma['singkatan'] }}</x-slot:breadcrumb>

    <div class="app-card" data-area="NRM-2">
        <nav class="norma-tab-daftar" aria-label="Pilih skala">
            @foreach ($rincian as $item)
                <a href="{{ route('pengaturan.norma.show', ['kode' => $kode, 'skala' => $item['kode']]) }}"
                   class="norma-tab {{ $tab === $item['kode'] ? 'is-aktif' : '' }}"
                   @if ($tab === $item['kode']) aria-current="page" @endif>
                    {{ $item['skala']->label }}
                </a>
            @endforeach
            <a href="{{ route('pengaturan.norma.show', ['kode' => $kode, 'skala' => 'iq']) }}"
               class="norma-tab {{ $tab === 'iq' ? 'is-aktif' : '' }}"
               @if ($tab === 'iq') aria-current="page" @endif>
                IQ
            </a>
            <a href="{{ route('pengaturan.norma.show', ['kode' => $kode, 'skala' => 'kunci']) }}"
               class="norma-tab {{ $tab === 'kunci' ? 'is-aktif' : '' }}"
               @if ($tab === 'kunci') aria-current="page" @endif>
                Kunci soal
            </a>
        </nav>

        @php($aktif = $rincian->firstWhere('kode', $tab))

        @if ($tab === 'iq')
            <div class="overflow-x-auto mt-6" data-tab="iq">
                <table class="w-full text-left text-sm" data-tabel-kategori-iq>
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-3">Skor IQ</th>
                            <th class="py-2 pr-3">Kategori IQ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tabelIq['baris'] as $baris)
                            <tr class="border-b">
                                <td class="py-2 pr-3">{{ $baris['skor'] }}</td>
                                <td class="py-2 pr-3">{{ $baris['kategori'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($tab === 'kunci')
            <div class="mt-6" data-tab="kunci">
                @if (session('status') === 'kunci-tersimpan')
                    <p class="mb-4 text-sm" style="color: {{ session('belum_diisi', 0) > 0 ? 'var(--danger)' : 'var(--success)' }};">
                        Kunci {{ $kunci['pilihan'][$kunci['jenis']] }} berhasil disimpan.@if (session('belum_diisi', 0) > 0) Masih ada {{ session('belum_diisi') }} butir belum diisi.@endif
                    </p>
                @endif

                {{-- Pilihan Jenis Tes: membuka kunci jenis yang dipilih. Jenis baru ditambahkan di config/cfit_kunci.php. --}}
                <form method="GET" action="{{ route('pengaturan.norma.show', ['kode' => $kode]) }}" class="mb-4 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="skala" value="kunci">
                    <label for="jenis_tes" class="siswa-label m-0">Jenis Tes</label>
                    <div class="relative">
                        <select id="jenis_tes" name="jenis" class="siswa-input appearance-none pr-9" onchange="this.form.submit()">
                            @foreach ($kunci['pilihan'] as $kodeJenis => $label)
                                <option value="{{ $kodeJenis }}" @selected($kodeJenis === $kunci['jenis'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </div>
                </form>

                <form method="POST" action="{{ route('pengaturan.norma.kunci.simpan', ['kode' => $kode]) }}" id="form-kunci">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="jenis" value="{{ $kunci['jenis'] }}">

                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="app-muted m-0 text-xs">Ketik <strong>A</strong> sampai <strong>E</strong>. Kunci kedua boleh dikosongkan; jawaban peserta dihitung benar bila cocok dengan salah satu kunci.</p>
                        <p class="app-muted m-0 text-xs" id="kunci-terisi">Terisi {{ $kunci['terisi'] }} dari {{ $kunci['jumlah'] }} butir</p>
                    </div>

                    <div class="cfit-bagian-daftar">
                        @foreach ($kunci['batas'] as $bagian => $jumlah)
                            <div class="cfit-bagian">
                                <p class="cfit-bagian-judul">Bagian {{ $bagian }}</p>
                                @for ($nomor = 1; $nomor <= $jumlah; $nomor++)
                                    <div class="cfit-butir">
                                        <span class="cfit-nomor">{{ $nomor }}</span>
                                        @foreach ([0 => 'pertama', 1 => 'kedua'] as $slot => $label)
                                            <input type="text" name="kunci[{{ $bagian }}][{{ $nomor }}][{{ $slot }}]" value="{{ $kunci['isian'][$bagian][$nomor][$slot] ?? '' }}" maxlength="1" autocomplete="off"
                                                   class="cfit-jawab" data-bagian="{{ $bagian }}" data-nomor="{{ $nomor }}" data-slot="{{ $slot }}"
                                                   aria-label="Kunci {{ $label }} bagian {{ $bagian }} nomor {{ $nomor }}">
                                        @endforeach
                                    </div>
                                @endfor
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="siswa-btn">Simpan kunci</button>
                    </div>
                </form>

                <script>
                    (function () {
                        const form = document.getElementById('form-kunci');
                        const semua = Array.from(form.querySelectorAll('.cfit-jawab'));
                        const peta = new Map(semua.map((el) => [`${el.dataset.bagian}:${el.dataset.nomor}:${el.dataset.slot}`, el]));
                        const terisi = document.getElementById('kunci-terisi');
                        const total = {{ $kunci['jumlah'] }};

                        // Satu butir dihitung terisi bila salah satu dari dua kuncinya terisi.
                        const perbaruiTerisi = () => {
                            const butirTerisi = new Set(semua.filter((el) => /^[A-E]$/.test(el.value)).map((el) => `${el.dataset.bagian}:${el.dataset.nomor}`));
                            terisi.textContent = `Terisi ${butirTerisi.size} dari ${total} butir`;
                        };

                        const pindah = (el, dBagian, dNomor) => {
                            const tujuan = peta.get(`${Number(el.dataset.bagian) + dBagian}:${Number(el.dataset.nomor) + dNomor}:${el.dataset.slot}`);
                            if (tujuan) tujuan.focus();
                        };

                        const berikutnya = (el) => {
                            const i = semua.indexOf(el);
                            if (i >= 0 && i < semua.length - 1) semua[i + 1].focus();
                        };

                        const tempelBlok = (awal, teks) => {
                            const baris = teks.replace(/\r/g, '').replace(/\n+$/, '').split('\n');
                            baris.forEach((isiBaris, r) => {
                                isiBaris.split('\t').filter((t) => !/^\s*\d+\s*$/.test(t)).forEach((t, c) => {
                                    const tujuan = peta.get(`${Number(awal.dataset.bagian) + c}:${Number(awal.dataset.nomor) + r}:${awal.dataset.slot}`);
                                    if (!tujuan) return;
                                    const nilai = t.trim().toUpperCase();
                                    if (nilai === '') {
                                        tujuan.value = '';
                                    } else if (/^[A-E]$/.test(nilai)) {
                                        tujuan.value = nilai;
                                    }
                                });
                            });
                            perbaruiTerisi();
                        };

                        semua.forEach((el) => {
                            el.addEventListener('keydown', (e) => {
                                const huruf = e.key.toUpperCase();
                                if (['A', 'B', 'C', 'D', 'E'].includes(huruf)) {
                                    e.preventDefault();
                                    el.value = huruf;
                                    perbaruiTerisi();
                                    berikutnya(el);
                                } else if (e.key === 'Backspace' || e.key === 'Delete') {
                                    e.preventDefault();
                                    el.value = '';
                                    perbaruiTerisi();
                                } else if (e.key === 'ArrowDown') {
                                    e.preventDefault(); pindah(el, 0, 1);
                                } else if (e.key === 'ArrowUp') {
                                    e.preventDefault(); pindah(el, 0, -1);
                                } else if (e.key === 'ArrowRight') {
                                    e.preventDefault(); pindah(el, 1, 0);
                                } else if (e.key === 'ArrowLeft') {
                                    e.preventDefault(); pindah(el, -1, 0);
                                } else if (e.key === 'Enter') {
                                    e.preventDefault(); berikutnya(el);
                                } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
                                    e.preventDefault();
                                }
                            });

                            el.addEventListener('focus', () => el.select());

                            el.addEventListener('paste', (e) => {
                                const teks = e.clipboardData?.getData('text/plain') ?? '';
                                if (teks === '') return;
                                e.preventDefault();
                                tempelBlok(el, teks);
                            });
                        });

                        perbaruiTerisi();
                    })();
                </script>
            </div>
        @elseif (! $aktif)
            <p class="app-muted mt-6 mb-0 text-sm">Belum ada skala CFIT yang aktif.</p>
        @elseif ($tabelSkala3 && $aktif['kode'] === '3')
            <div class="overflow-x-auto mt-6" data-tab="skala-3">
                <table class="norma-tabel-b w-full text-left text-sm" data-tabel-norma-b>
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-3">Skor total</th>
                            @foreach ($tabelSkala3['kelompok_usia'] as $usia)
                                <th class="py-2 pr-3">{{ $usia }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tabelSkala3['baris'] as $baris)
                            <tr class="border-b">
                                <th scope="row" class="py-2 pr-3 font-semibold">{{ $baris['skor_total'] }}</th>
                                @foreach ($baris['iq'] as $iq)
                                    <td class="py-2 pr-3">{{ $iq }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="overflow-x-auto mt-6" data-tab="skala-{{ $aktif['kode'] }}">
                @if ($aktif['kelompok']->isEmpty())
                    <p class="app-muted m-0 text-sm">Belum ada data untuk skala ini.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Kelompok</th>
                                <th class="py-2 pr-3">Usia (tahun;bulan)</th>
                                <th class="py-2 pr-3">Baris IQ</th>
                                <th class="py-2 pr-3">Sumber</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($aktif['kelompok'] as $kelompok)
                                <tr class="border-b">
                                    <td class="py-2 pr-3">{{ $kelompok['kelompok'] }}</td>
                                    <td class="py-2 pr-3">{{ $kelompok['usia'] }}</td>
                                    <td class="py-2 pr-3">{{ $kelompok['baris'] }}</td>
                                    <td class="py-2 pr-3">{{ $kelompok['sumber'] === 'resmi' ? 'Resmi' : 'Sementara' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
