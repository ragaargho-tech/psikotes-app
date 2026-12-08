{{-- EPPS: formulir jawaban dan hasil. Dipakai laman penuh (skoring/{id}/epps) dan pop-up dari daftar skor. Diaktifkan lewat eppsInit() di public/js/epps.js. --}}
<div data-epps data-total="{{ \App\Models\EppsJawaban::JUMLAH_BUTIR }}" class="space-y-2">
    @if (session('status') === 'epps-tersimpan')
        <p class="mb-4 text-sm" style="color: {{ $belumDiisi > 0 ? 'var(--danger)' : 'var(--success)' }};">
            Jawaban EPPS berhasil disimpan.@if ($belumDiisi > 0) Masih ada {{ $belumDiisi }} butir belum diisi.@endif
        </p>
    @endif

    @if ($errors->any())
        <div class="app-card mb-4"><p class="app-danger text-sm">{{ $errors->first() }}</p></div>
    @endif

    @php($siswa = $participant->student)
    @php($jumlahButir = \App\Models\EppsJawaban::JUMLAH_BUTIR)
    {{-- Nomor butir yang belum diisi pada simpan terakhir (dari flash session), untuk penanda merah. --}}
    @php($kosongSet = array_flip(session('butir_kosong', [])))

    <form method="POST" action="{{ route('skoring.epps.simpan', [$participant] + $filter) }}" class="space-y-2" id="form-epps">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        {{-- EPPS-1: identitas peserta dan kode norma (dropdown), dua kolom. --}}
        <section class="app-card epps-kartu epps-kepala" data-area="EPPS-1">
            <dl class="epps-identitas">
                <div><dt>Nama</dt><dd>{{ $siswa?->nama }}</dd></div>
                <div><dt>Institusi</dt><dd>{{ $siswa?->school?->nama ?? '-' }}</dd></div>
                <div><dt>Jenis kelamin (L/P)</dt><dd>{{ $siswa?->jenis_kelamin ?? '-' }}</dd></div>
                <div>
                    <dt>Kode</dt>
                    <dd>
                        <select id="kode_norma" name="kode_norma" class="epps-kode">
                            <option value="">Pilih kode</option>
                            @foreach ($labelKode as $kode => $label)
                                <option value="{{ $kode }}" @selected((string) old('kode_norma', $kodeTersimpan) === (string) $kode)>{{ $kode }} – {{ $label }}</option>
                            @endforeach
                        </select>
                    </dd>
                </div>
            </dl>
            @if ($kodeDefault === null)
                <p class="app-muted mt-2">
                    @if ($usiaTeks === null)
                        Tanggal lahir siswa belum diisi, jadi kode tidak bisa ditentukan otomatis. Pilih kode secara manual.
                    @else
                        Jenis kelamin siswa belum diisi, jadi kode tidak bisa ditentukan otomatis. Pilih kode secara manual.
                    @endif
                </p>
            @endif
        </section>

        <section class="app-card epps-kartu" data-area="EPPS-2">
            {{-- Tab: input jawaban dan hasil. Berpindah tab tidak menghapus isian yang belum disimpan. --}}
            <nav class="epps-tab-daftar" role="tablist">
                <button type="button" role="tab" class="epps-tab is-aktif" data-tab="input" aria-selected="true">1. Input Jawaban Klien</button>
                <button type="button" role="tab" class="epps-tab" data-tab="hasil" aria-selected="false">2. Hasil</button>
            </nav>

            <div data-panel="input" role="tabpanel">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="app-muted m-0 text-xs">Ketik <strong>A</strong> atau <strong>B</strong> untuk mengisi.</p>
                    <div class="flex items-center gap-2">
                        <p class="app-muted m-0 text-xs" id="epps-terisi">Terisi {{ $terisi }} dari {{ $jumlahButir }} butir</p>
                        <button type="button" id="epps-reset" class="epps-reset" title="Reset jawaban" aria-label="Reset jawaban">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7"/><polyline points="3 3 3 9 9 9"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Nomor butir berurutan dari atas ke bawah lalu ke kolom berikutnya. DOM mengikuti nomor, jadi Tab juga berurutan. --}}
                @for ($blok = 0; $blok < 3; $blok++)
                    <div class="epps-blok">
                        @for ($i = 0; $i < 75; $i++)
                            @php($nomor = $blok * 75 + $i + 1)
                            @php($baris = $blok * 5 + $i % 5)
                            @php($kolom = intdiv($i, 5))
                            @php($isi = $jawaban[$nomor - 1] === '.' ? '' : $jawaban[$nomor - 1])
                            <div @class(['epps-butir', 'is-kosong' => isset($kosongSet[$nomor]) && $isi === ''])>
                                <span class="epps-nomor">{{ $nomor }}</span>
                                <input type="text" name="jawaban[{{ $nomor }}]" value="{{ old("jawaban.$nomor", $isi) }}"
                                       maxlength="1" autocomplete="off" inputmode="text"
                                       class="epps-jawab" data-baris="{{ $baris }}" data-kolom="{{ $kolom }}"
                                       aria-label="Jawaban butir {{ $nomor }}">
                                @if (isset($kosongSet[$nomor]) && $isi === '')
                                    <svg class="epps-ikon-kosong" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-label="Belum diisi" role="img">
                                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                                    </svg>
                                @endif
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>

            <div data-panel="hasil" role="tabpanel" hidden>
                @if ($hasil === null)
                    <p class="app-muted mt-4 text-sm">
                        @if ($terisi < $jumlahButir)
                            Hasil tampil setelah 225 butir terisi dan disimpan. Butir yang belum diisi: {{ $jumlahButir - $terisi }}.
                        @else
                            Hasil tampil setelah kode norma dipilih dan jawaban disimpan.
                        @endif
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="siswa-tabel">
                            <thead>
                                <tr>
                                    <th>Variable</th>
                                    <th>r</th>
                                    <th>c</th>
                                    <th>RS</th>
                                    <th>%</th>
                                    <th>Kategori</th>
                                    <th>Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($hasil['variabel'] as $v)
                                    <tr>
                                        <td class="epps-hasil-nama">{{ $v['nama'] }}</td>
                                        <td>{{ $v['r'] }}</td>
                                        <td>{{ $v['c'] }}</td>
                                        <td>{{ $v['rs'] }}</td>
                                        <td>{{ $v['persentil'] }}</td>
                                        <td>{{ $v['kategori'] }}</td>
                                        <td class="epps-hasil-deskripsi">{{ $v['deskripsi'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3"></td>
                                    <td class="font-semibold">{{ $hasil['total_rs'] }}</td>
                                    <td class="font-semibold">{{ $hasil['total_rs'] }}</td>
                                    <td colspan="2" class="{{ $hasil['total_valid'] ? 'app-muted' : 'app-danger font-semibold' }}">
                                        {{ $hasil['total_valid'] ? '(total harus 210)' : 'Cek kembali jawaban!!' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="font-semibold">Konsistensi:</td>
                                    <td class="font-semibold">{{ $hasil['konsistensi']['skor_match'] }}</td>
                                    <td class="font-semibold">{{ $hasil['konsistensi']['persentil'] }}</td>
                                    <td colspan="2" class="font-semibold">{{ $hasil['konsistensi']['kategori'] }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
            <div class="mt-4 flex items-center justify-end gap-3">
                <button type="submit" class="siswa-btn">Simpan jawaban</button>
                @include('skoring.partials.cfit-kembali')
            </div>
        </section>
    </form>

</div>
