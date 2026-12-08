{{-- CFIT 1 (identitas, dua panel) dan CFIT 2 (pilihan ABC atau hasil manual, tampil setelah tombol mode diklik). --}}
<div data-cfit class="space-y-3">
    {{-- Data norma dan kunci dari server (dibaca JS di public/js/cfit.js). Tidak dieksekusi, jadi aman dipasang lewat innerHTML. --}}
    <script type="application/json" data-cfit-data>@json($hitung)</script>

    {{-- CFIT 1: identitas peserta dalam tiga kolom. --}}
    <section class="app-card cfit-kartu" data-area="CFIT-1">
        <dl class="cfit-identitas">
            <div><dt>NISN</dt><dd>{{ $siswa?->nisn ?: '-' }}</dd></div>
            <div><dt>Nama</dt><dd>{{ $siswa?->nama }}</dd></div>
            <div><dt>Tanggal lahir</dt><dd>{{ $siswa?->tanggal_lahir?->locale('id')->translatedFormat('j F Y') ?? '-' }}</dd></div>
            <div><dt>Tanggal tes</dt><dd>{{ $tanggalTes }}</dd></div>
            <div><dt>Usia saat tes</dt><dd>{{ $usia ?? '-' }}</dd></div>
            <div><dt>Institusi</dt><dd>{{ $siswa?->school?->nama ?? '-' }}</dd></div>
            <div><dt>Kelas</dt><dd>{{ $siswa?->classRoom?->nama ?? '-' }}</dd></div>
            <div>
                <dt>Jenis soal</dt>
                <dd>
                    <div class="relative inline-block">
                        <select id="cfit_jenis_soal" name="jenis_soal" form="form-cfit" class="epps-kode appearance-none pr-9">
                            @foreach ($pilihanJenis as $kodeJenis => $label)
                                <option value="{{ $kodeJenis }}" @selected($kodeJenis === $jenis)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </div>
                </dd>
            </div>
        </dl>
    </section>

    {{-- Pilihan mode CFIT 2: panel terbuka setelah tombol diklik, dan tertutup lagi bila diklik ulang. --}}
    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Cara pengisian CFIT">
        <label for="cfit_mode" class="sr-only">Mode pengisian</label>
        <div class="w-56">
            <select id="cfit_mode" data-mode-pilih class="siswa-input w-full">
                <option value="">Pilih mode pengisian</option>
                <option value="pilihan" @selected($modeAwal === 'pilihan')>Input Jawaban</option>
                <option value="hasil" @selected($modeAwal === 'hasil')>Input Hasil</option>
            </select>
        </div>
        {{-- Reset: menghapus semua jawaban dan hasil peserta ini (setelah konfirmasi). Formnya ada di bawah. --}}
        <button type="submit" form="form-reset" class="cfit-reset" data-reset-cfit title="Reset semua jawaban dan hasil CFIT peserta ini" aria-label="Reset semua jawaban dan hasil CFIT"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></button>
    </div>

    {{-- Mode +Pilihan: panel Input Hasil (ABC) dan panel Hasil (terhitung dari kunci). --}}
    <form method="POST" action="{{ route('skoring.cfit.simpan', [$participant] + $filter) }}" id="form-cfit"
          data-mode-panel="pilihan" class="hidden space-y-3">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        <section class="grid grid-cols-1 gap-3 md:grid-cols-12" data-area="CFIT-2">
            <div class="app-card cfit-kartu md:col-span-8">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="m-0 text-sm font-semibold">Input Jawaban</h3>
                    <p class="app-muted m-0 text-xs" data-cfit-terisi>Terisi {{ $terisi }} dari {{ $jumlahButir }} butir</p>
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

            <div class="app-card cfit-kartu md:col-span-4 md:self-start">
                <h3 class="m-0 mb-2 text-sm font-semibold">Hasil</h3>
                <dl class="m-0 divide-y divide-gray-200 text-sm">
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">RS Subtes 1</dt><dd class="m-0" data-hasil="rs-1">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">RS Subtes 2</dt><dd class="m-0" data-hasil="rs-2">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">RS Subtes 3</dt><dd class="m-0" data-hasil="rs-3">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">RS Subtes 4</dt><dd class="m-0" data-hasil="rs-4">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">TOTAL RS</dt><dd class="m-0" data-hasil="total">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">IQ</dt><dd class="m-0" data-hasil="iq">-</dd></div>
                    <div class="flex justify-between gap-3 py-1"><dt class="font-semibold">Kategori</dt><dd class="m-0" data-hasil="kategori">-</dd></div>
                </dl>
                <div id="hasil-peringatan" class="mt-3 hidden rounded border border-red-300 bg-red-50 p-3 text-xs text-red-700" role="alert"></div>
                <p class="app-muted mt-3 text-xs">RS dihitung dari kunci jenis soal (Pengaturan Norma &gt; Kunci soal). IQ dari Tabel B Skala 3 sesuai usia saat tes, dan kategori dari tab IQ.</p>
                <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                    @if ($sumber === 'impor')
                        <p class="app-muted m-0 mr-auto text-xs">Jawaban diisi dari impor template dan dikunci. Impor ulang dari Daftar peserta untuk menggantinya.</p>
                    @else
                        <button type="submit" class="siswa-btn">Simpan jawaban</button>
                    @endif
                    @include('skoring.partials.cfit-kembali')
                </div>
            </div>
        </section>

    </form>

    {{-- Mode +Hasil: hasil diisi manual (RS per subtes dan IQ). Total dan kategori mengikuti isian. --}}
    <form method="POST" action="{{ route('skoring.cfit.hasil', [$participant] + $filter) }}" id="form-hasil"
          data-mode-panel="hasil" class="hidden space-y-3">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        <section class="grid grid-cols-1 gap-3 md:grid-cols-12" data-area="CFIT-2-hasil">
            <div class="app-card cfit-kartu md:col-span-8">
                <h3 class="m-0 mb-3 text-sm font-semibold">Input Hasil</h3>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($batas as $subtes => $maks)
                        <div>
                            <label for="rs-subtes-{{ $subtes }}" class="cfit-bagian-judul block">RS Subtes {{ $subtes }} <span class="app-muted font-normal">(maks {{ $maks }})</span></label>
                            <input id="rs-subtes-{{ $subtes }}" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" name="subtes_{{ $subtes }}"
                                   value="{{ $hasilManual['subtes'][$subtes] ?? '' }}" required
                                   class="siswa-input w-full text-right" data-subtes="{{ $subtes }}">
                        </div>
                    @endforeach
                </div>
                <dl class="m-0 mt-3 text-sm">
                    <div class="flex items-center justify-between gap-3 border-t border-gray-200 py-1"><dt class="font-semibold">TOTAL RS</dt><dd class="m-0" data-hasil-manual="total">-</dd></div>
                </dl>
            </div>

            <div class="app-card cfit-kartu md:col-span-4 md:self-start">
                <h3 class="m-0 mb-3 text-sm font-semibold">IQ</h3>
                <dl class="m-0 divide-y divide-gray-200 text-sm">
                    <div class="flex items-center justify-between gap-3 py-1">
                        <dt class="font-semibold">IQ</dt>
                        <dd class="m-0 flex items-center gap-2">
                            <input type="number" name="iq_manual" min="1" max="200" step="1" value="{{ $hasilManual['iq'] ?? '' }}"
                                   class="siswa-input w-24 text-right" aria-label="IQ" data-iq-manual>
                            <button type="button" class="cfit-reset" data-hitung-iq title="Hitung IQ dari total RS (Tabel B)" aria-label="Hitung IQ dari total RS"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/></svg></button>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-1"><dt class="font-semibold">Kategori</dt><dd class="m-0" data-hasil-manual="kategori">-</dd></div>
                </dl>
                <p class="app-muted mt-3 text-xs">Isi IQ manual, atau klik ikon sinkron untuk menghitungnya dari total RS (Tabel B sesuai usia saat tes). Kosongkan IQ bila belum ada; skor subtes tetap tersimpan.</p>
                <p class="mt-2 hidden text-xs" style="color: var(--danger);" data-iq-info role="status"></p>
                <div class="mt-4 flex items-center justify-end gap-3">
                    <button type="submit" class="siswa-btn">Simpan hasil</button>
                    @include('skoring.partials.cfit-kembali')
                </div>
            </div>
        </section>

    </form>

    {{-- Form reset (di luar kedua form di atas). Tombol reset di baris mode memakainya setelah konfirmasi. --}}
    <form method="POST" action="{{ route('skoring.cfit.reset', [$participant] + $filter) }}" id="form-reset" class="hidden">
        @csrf
        @method('DELETE')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif
    </form>
</div>
