{{-- PAPI Kostick: input jawaban klien (angka 0-9) dan PAPI Standar. Dipakai laman penuh (skoring/{id}/papi) dan pop-up dari daftar skor. Diaktifkan lewat papiInit() di public/js/papi.js. --}}
<div data-papi data-total="{{ $jumlahButir }}" data-tabel="{{ json_encode(\App\Support\PapiStandar::tabel()) }}" class="space-y-2">
    @if (session('status') === 'papi-tersimpan')
        <p class="mb-4 text-sm" style="color: {{ $belumDiisi > 0 ? 'var(--danger)' : 'var(--success)' }};">
            Jawaban PAPI Kostick berhasil disimpan.@if ($belumDiisi > 0) Masih ada {{ $belumDiisi }} butir belum diisi.@endif
        </p>
    @endif

    @if ($errors->any())
        <div class="app-card mb-4"><p class="app-danger text-sm">{{ $errors->first() }}</p></div>
    @endif

    @php($siswa = $participant->student)

    <form method="POST" action="{{ route('skoring.papi.simpan', [$participant] + $filter) }}" class="space-y-2" id="form-papi">
        @csrf
        @method('PUT')
        @if ($dariDaftar)
            <input type="hidden" name="dari" value="daftar">
        @endif

        {{-- PAPI-1: identitas peserta, empat kolom. --}}
        <section class="app-card epps-kartu epps-kepala" data-area="PAPI-1">
            <dl class="epps-identitas">
                <div><dt>Nama</dt><dd>{{ $siswa?->nama }}</dd></div>
                <div><dt>Institusi</dt><dd>{{ $siswa?->school?->nama ?? '-' }}</dd></div>
                <div><dt>Jenis kelamin (L/P)</dt><dd>{{ $siswa?->jenis_kelamin ?? '-' }}</dd></div>
                <div><dt>Projek</dt><dd>{{ $siswa?->projek?->nama ?? '-' }}</dd></div>
            </dl>
        </section>

        <section class="app-card epps-kartu" data-area="PAPI-2">
            {{-- Tab: input jawaban dan PAPI Standar. Berpindah tab tidak menghapus isian yang belum disimpan. --}}
            <nav class="epps-tab-daftar" role="tablist">
                <button type="button" role="tab" class="epps-tab is-aktif" data-tab="input" aria-selected="true">1. Input Jawaban Klien</button>
                <button type="button" role="tab" class="epps-tab" data-tab="standar" aria-selected="false">PAPI Standar</button>
            </nav>

            <div data-panel="input" role="tabpanel">
                <div class="papi-baris-atas mb-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="app-muted m-0 text-xs">Ketik angka <strong>0</strong> sampai <strong>9</strong> untuk mengisi.</p>
                    <div class="flex items-center gap-2">
                        <p class="app-muted m-0 text-xs" id="papi-terisi">Terisi {{ $terisi }} dari {{ $jumlahButir }} butir</p>
                        <button type="button" id="papi-reset" class="epps-reset" title="Reset jawaban" aria-label="Reset jawaban">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7"/><polyline points="3 3 3 9 9 9"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Empat kolom, masing-masing lima butir. Urutan kode: kolom 1 atas ke bawah, lalu kolom 2, dan seterusnya. --}}
                <div class="papi-blok">
                    @for ($kolom = 0; $kolom < 4; $kolom++)
                        <div class="papi-kolom">
                            @for ($baris = 0; $baris < 5; $baris++)
                                @php($i = $kolom * 5 + $baris)
                                @php($nomor = $i + 1)
                                @php($kode = $standar[$i]['kode'])
                                @php($isi = $jawaban[$i] === '.' ? '' : $jawaban[$i])
                                <div class="papi-butir">
                                    <span class="papi-nomor">PAPI_{{ $kode }}</span>
                                    <input type="text" name="jawaban[{{ $nomor }}]" value="{{ old("jawaban.$nomor", $isi) }}"
                                           maxlength="1" autocomplete="off" inputmode="numeric" pattern="[0-9]"
                                           class="papi-jawab" data-baris="{{ $baris }}" data-kolom="{{ $kolom }}"
                                           data-indeks="{{ $i }}" data-kode="{{ $kode }}"
                                           aria-label="Jawaban PAPI_{{ $kode }}">
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>

            {{-- PAPI Standar: skor 1-5 per kode, dihitung dari jawaban di tab input (ikut berubah saat diketik). --}}
            <div data-panel="standar" role="tabpanel" hidden>
                {{-- Baris keterangan dengan tinggi sama seperti baris tab input (tombol reset), agar kisi sejajar. --}}
                <div class="papi-baris-atas mb-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="app-muted m-0 text-xs">Skor standar 1 sampai 5, dihitung dari jawaban klien.</p>
                    <div class="flex items-center gap-2"></div>
                </div>
                <div class="papi-blok">
                    @for ($kolom = 0; $kolom < 4; $kolom++)
                        <div class="papi-kolom">
                            @for ($baris = 0; $baris < 5; $baris++)
                                @php($i = $kolom * 5 + $baris)
                                @php($hasil = $standar[$i])
                                <div class="papi-butir">
                                    <span class="papi-nomor">PAPI_{{ $hasil['kode'] }}</span>
                                    <span class="papi-nilai" data-standar="{{ $i }}">{{ $hasil['mentah'] === null ? '' : ($hasil['standar'] ?? '–') }}</span>
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>

            <div class="mt-4 flex items-center justify-end gap-3">
                <button type="submit" class="siswa-btn">Simpan jawaban</button>
                @include('skoring.partials.cfit-kembali')
            </div>
        </section>
    </form>

</div>
