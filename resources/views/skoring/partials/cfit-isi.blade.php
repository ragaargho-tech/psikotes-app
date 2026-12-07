{{-- CFIT 1 (identitas, dua panel) dan CFIT 2 (pilihan ABC atau hasil manual, tampil setelah tombol mode diklik). --}}
<div data-cfit class="space-y-6">
    {{-- Data norma dan kunci dari server (dibaca JS di public/js/cfit.js). Tidak dieksekusi, jadi aman dipasang lewat innerHTML. --}}
    <script type="application/json" data-cfit-data>@json($hitung)</script>

    {{-- CFIT 1: dibagi dua panel. --}}
    <section class="grid grid-cols-1 gap-6 md:grid-cols-2" data-area="CFIT-1">
        <div class="app-card">
            <table class="epps-info">
                <tbody>
                    <tr><th>NISN</th><td>:</td><td>{{ $siswa?->nisn ?: '-' }}</td></tr>
                    <tr><th>Nama</th><td>:</td><td>{{ $siswa?->nama }}</td></tr>
                    <tr><th>Tanggal lahir</th><td>:</td><td>{{ $siswa?->tanggal_lahir?->locale('id')->translatedFormat('j F Y') ?? '-' }}</td></tr>
                    <tr><th>Tanggal tes</th><td>:</td><td>{{ $tanggalTes }}</td></tr>
                    <tr><th>Usia saat tes</th><td>:</td><td>{{ $usia ?? '-' }}</td></tr>
                </tbody>
            </table>
        </div>

        <div class="app-card">
            <table class="epps-info">
                <tbody>
                    <tr><th>Institusi</th><td>:</td><td>{{ $siswa?->school?->nama ?? '-' }}</td></tr>
                    <tr><th>Kelas</th><td>:</td><td>{{ $siswa?->classRoom?->nama ?? '-' }}</td></tr>
                    <tr>
                        <th>Jenis soal</th>
                        <td>:</td>
                        <td>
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
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Pilihan mode CFIT 2: panel terbuka setelah tombol diklik, dan tertutup lagi bila diklik ulang. --}}
    <div class="flex flex-wrap gap-2" role="group" aria-label="Cara pengisian CFIT">
        <button type="button" class="siswa-btn siswa-btn-kedua" data-mode="pilihan" aria-pressed="false">+Pilihan</button>
        <button type="button" class="siswa-btn siswa-btn-kedua" data-mode="hasil" aria-pressed="false">+Hasil</button>
    </div>

    {{-- Mode +Pilihan: panel Input Hasil (ABC) dan panel Hasil (terhitung dari kunci). --}}
    <form method="POST" action="{{ route('skoring.cfit.simpan', [$participant] + $filter) }}" id="form-cfit"
          data-mode-panel="pilihan" class="hidden space-y-6">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        <section class="grid grid-cols-1 gap-6 md:grid-cols-12" data-area="CFIT-2">
            <div class="app-card md:col-span-4">
                <h3 class="m-0 mb-2 text-sm font-semibold">Input Hasil</h3>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="app-muted m-0 text-xs">Ketik <strong>A</strong> sampai <strong>E</strong> untuk mengisi.</p>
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
            @include('skoring.partials.cfit-kembali')
        </div>
    </form>

    {{-- Mode +Hasil: hasil diisi manual (RS per subtes dan IQ). Total dan kategori mengikuti isian. --}}
    <form method="POST" action="{{ route('skoring.cfit.hasil', [$participant] + $filter) }}" id="form-hasil"
          data-mode-panel="hasil" class="hidden space-y-6">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        <section class="grid grid-cols-1 gap-6 md:grid-cols-12" data-area="CFIT-2-hasil">
            <div class="app-card md:col-span-4">
                <h3 class="m-0 mb-2 text-sm font-semibold">Hasil (isi manual)</h3>
                <p class="app-muted m-0 mb-3 text-xs">Isi RS tiap subtes dan IQ dari hasil yang sudah dihitung. Kategori mengikuti IQ.</p>
                <dl class="m-0 divide-y divide-gray-200 text-sm">
                    @foreach ($batas as $subtes => $maks)
                        <div class="flex items-center justify-between gap-3 py-2">
                            <dt class="font-semibold">RS Subtes {{ $subtes }} <span class="app-muted font-normal">(maks {{ $maks }})</span></dt>
                            <dd class="m-0">
                                <input type="number" name="subtes_{{ $subtes }}" min="0" max="{{ $maks }}" step="1"
                                       value="{{ $hasilManual['subtes'][$subtes] ?? '' }}" required
                                       class="siswa-input w-24 text-right" data-subtes="{{ $subtes }}" aria-label="RS subtes {{ $subtes }}">
                            </dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between gap-3 py-2"><dt class="font-semibold">TOTAL RS</dt><dd class="m-0" data-hasil-manual="total">-</dd></div>
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt class="font-semibold">IQ</dt>
                        <dd class="m-0">
                            <input type="number" name="iq_manual" min="1" max="200" step="1" value="{{ $hasilManual['iq'] ?? '' }}"
                                   class="siswa-input w-24 text-right" aria-label="IQ" data-iq-manual>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-2"><dt class="font-semibold">Kategori</dt><dd class="m-0" data-hasil-manual="kategori">-</dd></div>
                </dl>
                <p class="app-muted mt-3 text-xs">Kosongkan IQ bila belum ada; skor subtes tetap tersimpan.</p>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="siswa-btn">Simpan hasil</button>
            @include('skoring.partials.cfit-kembali')
        </div>
    </form>
</div>
