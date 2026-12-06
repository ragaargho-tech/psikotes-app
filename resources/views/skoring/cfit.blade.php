<x-layouts.app>
    <x-slot:header>Isi CFIT: {{ $siswa?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $siswa?->nama }} / CFIT</x-slot:breadcrumb>

    @php($jumlahButir = array_sum($batas))

    @if (session('status') === 'cfit-diimpor')
        <p class="mb-4 text-sm" style="color: var(--success);">Jawaban CFIT berhasil diimpor dari template.</p>
    @endif

    @if (session('status') === 'cfit-tersimpan')
        <p class="mb-4 text-sm" style="color: {{ session('belum_diisi', 0) > 0 ? 'var(--danger)' : 'var(--success)' }};">
            Jawaban CFIT berhasil disimpan.@if (session('belum_diisi', 0) > 0) Masih ada {{ session('belum_diisi') }} butir belum diisi.@endif
        </p>
    @endif

    <div class="app-card mb-4">
        <p class="app-muted m-0 text-sm">Kunci jawaban CFIT belum tersedia di sistem, jadi RS, total, IQ, dan kategori belum dihitung.</p>
    </div>

    <form method="POST" action="{{ route('skoring.cfit.simpan', [$participant] + $filter) }}" id="form-cfit" class="space-y-6">
        @csrf
        @method('PUT')
        {{-- CFIT-1: identitas peserta, pilihan skala, dan keterangan jumlah soal tiap bagian. --}}
        <section class="app-card epps-kepala" data-area="CFIT-1">
            <div>
                <h2 class="epps-judul">SKORING TES CFIT (Culture Fair Intelligence Test)</h2>
                <table class="epps-info">
                    <tbody>
                        <tr><th>Nama</th><td>:</td><td>{{ $siswa?->nama }}</td></tr>
                        <tr><th>Jenis kelamin (L/P)</th><td>:</td><td>{{ $siswa?->jenis_kelamin ?? '-' }}</td></tr>
                        <tr><th>Tanggal lahir</th><td>:</td><td>{{ $siswa?->tanggal_lahir?->locale('id')->translatedFormat('j F Y') ?? '-' }}</td></tr>
                        <tr><th>Usia saat tes</th><td>:</td><td>{{ $usia ?? '-' }}</td></tr>
                        <tr><th>Institusi</th><td>:</td><td>{{ $siswa?->school?->nama ?? '-' }}</td></tr>
                        <tr><th>Kelas</th><td>:</td><td>{{ $siswa?->classRoom?->nama ?? '-' }}</td></tr>
                        <tr>
                            <th>Jenis soal</th>
                            <td>:</td>
                            <td>
                                <div class="relative inline-block">
                                    <select id="cfit_jenis_soal" name="jenis_soal" class="epps-kode appearance-none pr-9">
                                        @foreach ($pilihanJenis as $kodeJenis => $label)
                                            <option value="{{ $kodeJenis }}" @selected($kodeJenis === $jenis)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m6 9 6 6 6-6"/>
                                    </svg>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <p class="epps-keterangan-judul">Keterangan Bagian:</p>
                <ul class="epps-keterangan">
                    @foreach ($batas as $bagian => $jumlah)
                        <li>Bagian {{ $bagian }} : {{ $jumlah }} soal</li>
                    @endforeach
                    <li>Total : {{ $jumlahButir }} soal</li>
                </ul>
            </div>
        </section>

        {{-- CFIT-2: kiri = input jawaban (template), kanan = hasil perhitungan (RS, total, IQ, kategori). --}}
        <section class="grid grid-cols-1 gap-6 md:grid-cols-12" data-area="CFIT-2">
                <div class="app-card md:col-span-4">
                    <h3 class="m-0 mb-2 text-sm font-semibold">Input Hasil</h3>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="app-muted m-0 text-xs">Ketik <strong>A</strong> sampai <strong>E</strong> untuk mengisi.</p>
                        <p class="app-muted m-0 text-xs" id="cfit-terisi">Terisi {{ $terisi }} dari {{ $jumlahButir }} butir</p>
                    </div>

                    <div class="cfit-bagian-daftar">
                        @foreach ($batas as $bagian => $jumlah)
                            <div class="cfit-bagian">
                                <p class="cfit-bagian-judul">Bagian {{ $bagian }}</p>
                                @for ($nomor = 1; $nomor <= $jumlah; $nomor++)
                                    <div class="cfit-butir">
                                        <span class="cfit-nomor">{{ $nomor }}</span>
                                        <input type="text" name="jawaban[{{ $bagian }}][{{ $nomor }}]" value="{{ $isian[$bagian][$nomor] ?? '' }}" maxlength="1" autocomplete="off" @disabled($sumber === 'impor')
                                               class="cfit-jawab" data-bagian="{{ $bagian }}" data-nomor="{{ $nomor }}"
                                               aria-label="Jawaban bagian {{ $bagian }} nomor {{ $nomor }}">
                                    </div>
                                @endfor
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="app-card md:col-span-4">
                    <h3 class="m-0 mb-2 text-sm font-semibold">Hasil</h3>
                    <dl class="m-0 divide-y divide-gray-200 text-sm">
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">RS Subtes 1</dt><dd class="m-0" data-hasil="rs-1">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">RS Subtes 2</dt><dd class="m-0" data-hasil="rs-2">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">RS Subtes 3</dt><dd class="m-0" data-hasil="rs-3">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">RS Subtes 4</dt><dd class="m-0" data-hasil="rs-4">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">TOTAL RS</dt><dd class="m-0" data-hasil="total">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">IQ</dt><dd class="m-0" data-hasil="iq">-</dd></div>
                        <div class="flex justify-between gap-3 py-2"><dt class="font-semibold">Kategori</dt><dd class="m-0" data-hasil="kategori">-</dd></div>
                    </dl>
                    <div id="hasil-peringatan" class="mt-3 hidden rounded border border-red-300 bg-red-50 p-3 text-xs text-red-700" role="alert"></div>
                    <p class="app-muted mt-3 text-xs">RS dihitung dari kunci jenis soal (Pengaturan Norma &gt; Kunci soal). IQ dari Tabel B Skala 3 sesuai usia saat tes, dan kategori dari tab IQ.</p>
                </div>
        </section>

        <div class="flex items-center gap-3">
            @if ($sumber === 'impor')
                <p class="app-muted m-0 text-sm">Jawaban diisi dari impor template dan dikunci. Impor ulang dari Daftar peserta untuk menggantinya.</p>
            @else
                <button type="submit" class="siswa-btn">Simpan jawaban</button>
            @endif
            <a href="{{ route('skoring.index', $filter) }}" class="siswa-btn siswa-btn-kedua">Kembali</a>
        </div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('form-cfit');
            const semua = Array.from(form.querySelectorAll('.cfit-jawab'));
            const peta = new Map(semua.map((el) => [`${el.dataset.bagian}:${el.dataset.nomor}`, el]));
            const terisi = document.getElementById('cfit-terisi');
            const total = {{ $jumlahButir }};

            // Data norma dan kunci dari server: kunci per jenis soal, Tabel B Skala 3, kolom usia, dan kategori IQ.
            const DATA = @json($hitung);
            const jenisSoal = document.getElementById('cfit_jenis_soal');
            const hasilSel = (kunci) => document.querySelector(`[data-hasil="${kunci}"]`);
            const peringatanEl = document.getElementById('hasil-peringatan');

            const hitungHasil = () => {
                const jenis = DATA.jenis[jenisSoal.value];
                const peringatan = [];
                const adaKunci = jenis.kunci.replace(/\./g, '').length > 0;
                if (!adaKunci) {
                    peringatan.push(`Kunci ${jenis.label} belum diisi. Isi di Pengaturan Norma > CFIT > Kunci soal.`);
                }

                // Kunci per bagian: potongan string kunci sesuai batas tiap bagian.
                let offset = 0;
                let totalRs = 0;
                const rs = {};
                Object.keys(jenis.batas).forEach((bagian) => {
                    const batasBagian = jenis.batas[bagian];
                    const kunci = jenis.kunci.substr(offset, batasBagian);
                    offset += batasBagian;

                    const jawab = semua.filter((el) => el.dataset.bagian === bagian);
                    const jumlahJawab = jawab.filter((el) => /^[A-E]$/.test(el.value)).length;
                    const jumlahKunci = kunci.replace(/\./g, '').length;

                    if (adaKunci && jumlahKunci !== batasBagian) {
                        peringatan.push(`Bagian ${bagian}: kunci berisi ${jumlahKunci} soal, seharusnya ${batasBagian}.`);
                    }
                    if (jumlahJawab !== batasBagian) {
                        peringatan.push(`Bagian ${bagian}: jawaban terisi ${jumlahJawab} dari ${batasBagian} soal.`);
                    }

                    let cocok = 0;
                    jawab.forEach((el) => {
                        const i = Number(el.dataset.nomor) - 1;
                        if (kunci[i] && kunci[i] !== '.' && el.value === kunci[i]) cocok++;
                    });
                    rs[bagian] = adaKunci ? cocok : null;
                    totalRs += cocok;
                });

                Object.keys(jenis.batas).forEach((bagian) => {
                    hasilSel(`rs-${bagian}`).textContent = rs[bagian] === null ? '-' : String(rs[bagian]);
                });
                hasilSel('total').textContent = adaKunci ? String(totalRs) : '-';

                // IQ: Tabel B Skala 3 pada skor total dan kolom usia peserta.
                let iq = null;
                if (adaKunci) {
                    if (DATA.kolom === null) {
                        peringatan.push('Tanggal lahir belum diisi, IQ belum bisa ditentukan.');
                    } else {
                        const baris = DATA.tabelB.find((b) => b.skor_total === totalRs);
                        const nilai = baris?.iq[DATA.kolom];
                        iq = nilai && /^\d+$/.test(nilai) ? Number(nilai) : null;
                    }
                }
                hasilSel('iq').textContent = iq === null ? '-' : String(iq);

                // Kategori: dari tab IQ (kategori_iq) sesuai nilai IQ.
                const kat = iq === null ? null : DATA.kategori.find((k) => (k.min === null || iq >= k.min) && (k.max === null || iq <= k.max));
                hasilSel('kategori').textContent = kat ? kat.kategori : '-';

                peringatanEl.innerHTML = '';
                peringatanEl.classList.toggle('hidden', peringatan.length === 0);
                peringatan.forEach((teks) => {
                    const p = document.createElement('p');
                    p.className = 'm-0';
                    p.textContent = teks;
                    peringatanEl.appendChild(p);
                });
            };

            const perbaruiTerisi = () => {
                const isi = semua.filter((el) => /^[A-E]$/.test(el.value)).length;
                terisi.textContent = `Terisi ${isi} dari ${total} butir`;
                hitungHasil();
            };

            jenisSoal.addEventListener('change', hitungHasil);

            // Pindah ke sel lain: dBagian = kolom bagian, dNomor = baris nomor.
            const pindah = (el, dBagian, dNomor) => {
                const tujuan = peta.get(`${Number(el.dataset.bagian) + dBagian}:${Number(el.dataset.nomor) + dNomor}`);
                if (tujuan) tujuan.focus();
            };

            // Nomor berikutnya = posisi berikutnya di DOM (bagian 1 dari atas ke bawah, lalu bagian 2, dan seterusnya).
            const berikutnya = (el) => {
                const i = semua.indexOf(el);
                if (i >= 0 && i < semua.length - 1) semua[i + 1].focus();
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
                        // Karakter selain A sampai E tidak diterima.
                        e.preventDefault();
                    }
                });

                el.addEventListener('focus', () => el.select());

                // Tempel blok dari Excel: baris = nomor (ke bawah), kolom = bagian (ke kanan), mulai dari sel ini.
                el.addEventListener('paste', (e) => {
                    const teks = e.clipboardData?.getData('text/plain') ?? '';
                    if (teks === '') return;
                    e.preventDefault();
                    tempelBlok(el, teks);
                });
            });

            const tempelBlok = (awal, teks) => {
                const baris = teks.replace(/\r/g, '').replace(/\n+$/, '').split('\n');
                baris.forEach((isiBaris, r) => {
                    // Kolom nomor (angka) dilewati; hanya kolom jawaban yang dipakai.
                    isiBaris.split('\t').filter((t) => !/^\s*\d+\s*$/.test(t)).forEach((t, c) => {
                        const tujuan = peta.get(`${Number(awal.dataset.bagian) + c}:${Number(awal.dataset.nomor) + r}`);
                        if (!tujuan) return;
                        const nilai = t.trim().toUpperCase();
                        if (nilai === '') {
                            tujuan.value = '';
                        } else if (/^[A-E]$/.test(nilai)) {
                            tujuan.value = nilai;
                        }
                        // Teks lain (bukan A sampai E) dilewati dan isian tidak berubah.
                    });
                });
                perbaruiTerisi();
            };

            perbaruiTerisi();
        })();
    </script>
</x-layouts.app>
