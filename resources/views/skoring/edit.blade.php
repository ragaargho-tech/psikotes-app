<x-layouts.app>
    <x-slot:header>Isi hasil: {{ $participant->student?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $participant->student?->nama }}</x-slot:breadcrumb>

    @if (session('status') === 'hasil-tersimpan')
        <p class="mb-4 text-sm" style="color: var(--success);">Hasil berhasil disimpan.</p>
    @endif

    @error('versi')
        <div class="app-card mb-4"><p class="app-danger text-sm">{{ $message }}</p></div>
    @enderror

    <form method="POST" action="{{ route('skoring.update', $participant) }}" class="skr-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="versi" value="{{ old('versi', $versi) }}">

        {{-- HDR-1: informasi peserta yang dihitung dari tanggal lahir. --}}
        <section class="app-card skr-hdr" data-area="HDR-1">
            <p class="text-sm m-0" id="cfit-usia-info"></p>
        </section>

        <div class="skr-baris">
            <section class="app-card skr-kartu" data-area="SKR-1">
                <div class="skr-judul">
                    <h2>1. CFIT (tes IQ)</h2>
                    <p class="app-muted text-sm">Pilih skala, lalu isi skor mentah tiap subtes (0 sampai jumlah soal subtes). Total, kelompok usia, dan IQ dihitung otomatis dari tabel norma.</p>
                </div>

                @php($skalaAwal = old('cfit.skala', $skalaTerpilih))
                @php($batasAwal = $skalaCfit[$skalaAwal]['batas'] ?? [])

                <div>
                    <label for="cfit_skala" class="mb-1 block text-sm font-semibold">Skala CFIT</label>
                    <select id="cfit_skala" name="cfit[skala]" class="w-full rounded border px-3 py-2">
                        @foreach ($skalaCfit as $kode => $skala)
                            <option value="{{ $kode }}" @selected($skalaAwal === $kode) @disabled(! $skala['aktif'])>
                                {{ $skala['label'] }}@if (! $skala['aktif']) (data belum tersedia)@endif
                            </option>
                        @endforeach
                    </select>
                    @error('cfit.skala') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ([1, 2, 3, 4] as $nomor)
                        <div>
                            <label for="subtes_{{ $nomor }}" class="mb-1 block text-sm font-semibold">Subtes {{ $nomor }}<span class="cfit-nama">{{ isset($skalaCfit[$skalaAwal]['namaSubtes'][$nomor]) ? ' '.$skalaCfit[$skalaAwal]['namaSubtes'][$nomor] : '' }}</span> <span class="cfit-rentang">(0–{{ $batasAwal[$nomor] ?? '?' }})</span></label>
                            <input id="subtes_{{ $nomor }}" name="cfit[subtes_{{ $nomor }}]" type="number" min="0" max="{{ $batasAwal[$nomor] ?? '' }}"
                                   data-nomor="{{ $nomor }}"
                                   value="{{ old("cfit.subtes_$nomor", $cfit->{"subtes_$nomor"} ?? '') }}"
                                   class="cfit-input w-full rounded border px-3 py-2">
                            @error("cfit.subtes_$nomor") <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label for="iq_manual" class="mb-1 block text-sm font-semibold">IQ manual (opsional)</label>
                    <input id="iq_manual" name="cfit[iq_manual]" type="number" min="0" max="200"
                           value="{{ old('cfit.iq_manual', ($cfit && $cfit->asalIq() === \App\Models\CfitResult::IQ_MANUAL) ? $cfit->iq_manual : '') }}"
                           class="w-full rounded border px-3 py-2">
                    <p class="app-muted mt-1 text-xs">Kosongkan agar IQ diambil dari tabel norma. Bila diisi, angka ini yang dipakai.</p>
                    @error('cfit.iq_manual') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- Hasil skoring CFIT: nilai awal dari data tersimpan, diperbarui langsung saat isian berubah. --}}
            <aside class="skr-kanan">
                <section class="app-card skr-kartu" id="cfit-kartu" data-area="SKR-HASIL">
                    <div class="skr-judul">
                        <h2>Hasil skoring CFIT</h2>
                    </div>

                    <div class="skr-stat-utama">
                        <p class="app-muted m-0 text-xs">Skor IQ</p>
                        <p class="skr-iq-besar" id="cfit-iq">{{ $cfit?->iq_manual ?? ($hasilCfit['skorIQ'] ?? '-') }}</p>
                        <p class="m-0 text-sm font-semibold" id="cfit-kategori">{{ $hasilCfit['kategoriIQ'] ?? '-' }}</p>
                    </div>

                    <dl class="skr-stat-daftar">
                        <div>
                            <dt>Total skor mentah</dt>
                            <dd><span id="cfit-total">{{ $hasilCfit['totalRS'] ?? '-' }}</span> <span class="app-muted text-sm font-normal">/ <span id="cfit-total-maks">{{ array_sum($batasAwal) }}</span></span></dd>
                        </div>
                        <div>
                            <dt>Kelompok usia</dt>
                            <dd id="cfit-kelompok">{{ $hasilCfit['kelompokUsia'] ?? '-' }}</dd>
                        </div>
                    </dl>

                    <p class="mt-3 mb-0 text-sm font-semibold" id="cfit-sumber" style="color: var(--danger);"></p>
                    <p class="app-muted mt-1 mb-0 text-xs" id="cfit-catatan"></p>
                </section>
            </aside>
        </div>

        <section class="app-card skr-kartu" data-area="SKR-2">
            <div class="skr-judul">
                <h2>2. EPPS</h2>
                <p class="app-muted text-sm">Pilih kategori tiap variabel dari daftar. Konsistensi dihitung dari skor match dan kelompok norma.</p>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label for="skor_match" class="mb-1 block text-sm font-semibold">Skor match (0–16)</label>
                    <input id="skor_match" name="epps[skor_match]" type="number" min="0" max="16"
                           value="{{ old('epps.skor_match', $epps->skor_match ?? '') }}" class="w-full rounded border px-3 py-2">
                    @error('epps.skor_match') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kode_norma" class="mb-1 block text-sm font-semibold">Kelompok norma (1–4)</label>
                    <input id="kode_norma" name="epps[kode_norma]" type="number" min="1" max="4"
                           value="{{ old('epps.kode_norma', $epps->kode_norma ?? '') }}" class="w-full rounded border px-3 py-2">
                    @error('epps.kode_norma') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-sm">Konsistensi tersimpan: <strong>{{ $epps->konsistensi_kategori ?? 'Belum dihitung' }}</strong></p>

            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($variabel as $v)
                    <div>
                        <label for="epps_{{ $v->kode }}" class="mb-1 block text-sm font-semibold">{{ $v->nama }}</label>
                        <select id="epps_{{ $v->kode }}" name="epps[kategori][{{ $v->kode }}]" class="w-full rounded border px-3 py-2">
                            <option value="">Pilih kategori</option>
                            @foreach (\App\Services\Psikotes\EppsCalculator::KATEGORI as $label)
                                <option value="{{ $label }}" @selected(old("epps.kategori.$v->kode", $kategori[$v->kode] ?? null) === $label)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error("epps.kategori.$v->kode") <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="app-card skr-kartu" data-area="SKR-3">
            <div class="skr-judul">
                <h2>3. Gaya belajar</h2>
                <p class="app-muted text-sm">Tiga angka harus berjumlah 30.</p>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach (['visual' => 'Visual', 'auditori' => 'Auditori', 'kinestetik' => 'Kinestetik'] as $kunci => $judul)
                    <div>
                        <label for="gaya_{{ $kunci }}" class="mb-1 block text-sm font-semibold">{{ $judul }}</label>
                        <input id="gaya_{{ $kunci }}" name="gaya[{{ $kunci }}]" type="number" min="0" max="30"
                               value="{{ old("gaya.$kunci", $gaya->$kunci ?? '') }}" class="gaya-input w-full rounded border px-3 py-2">
                        @error("gaya.$kunci") <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <p class="text-sm">Jumlah: <strong id="gaya-total">-</strong> / 30</p>
            @error('gaya') <p class="app-danger text-sm">{{ $message }}</p> @enderror
        </section>

        <section class="app-card skr-kartu" data-area="SKR-4">
            <div class="skr-judul">
                <h2>4. Minat (RIASEC)</h2>
            </div>

            <div class="grid gap-3 md:grid-cols-3">
                @foreach (['minat_1' => 'Minat 1', 'minat_2' => 'Minat 2', 'minat_3' => 'Minat 3'] as $kunci => $judul)
                    <div>
                        <label for="{{ $kunci }}" class="mb-1 block text-sm font-semibold">{{ $judul }}</label>
                        <select id="{{ $kunci }}" name="minat[{{ $kunci }}]" class="w-full rounded border px-3 py-2">
                            <option value="">Pilih</option>
                            @foreach (\App\Services\Psikotes\HasilInputService::RIASEC as $kode => $nama)
                                <option value="{{ $kode }}" @selected(old("minat.$kunci", $minat->$kunci ?? null) === $kode)>{{ $kode }} – {{ $nama }}</option>
                            @endforeach
                        </select>
                        @error("minat.$kunci") <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            @error('minat') <p class="app-danger text-sm">{{ $message }}</p> @enderror

            <div>
                <label for="konsistensi" class="mb-1 block text-sm font-semibold">Konsistensi minat</label>
                <select id="konsistensi" name="minat[konsistensi]" class="w-full rounded border px-3 py-2 md:w-1/3">
                    <option value="">Pilih</option>
                    @foreach (\App\Services\Psikotes\HasilInputService::KONSISTENSI_MINAT as $pilihan)
                        <option value="{{ $pilihan }}" @selected(old('minat.konsistensi', $minat->konsistensi ?? null) === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </select>
                @error('minat.konsistensi') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="gambaran_profil" class="mb-1 block text-sm font-semibold">Gambaran profil (opsional)</label>
                <textarea id="gambaran_profil" name="minat[gambaran_profil]" rows="3" class="w-full rounded border px-3 py-2">{{ old('minat.gambaran_profil', $minat->gambaran_profil ?? '') }}</textarea>
                @error('minat.gambaran_profil') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contoh_profesi" class="mb-1 block text-sm font-semibold">Contoh profesi (opsional)</label>
                <textarea id="contoh_profesi" name="minat[contoh_profesi]" rows="2" class="w-full rounded border px-3 py-2">{{ old('minat.contoh_profesi', $minat->contoh_profesi ?? '') }}</textarea>
                @error('minat.contoh_profesi') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="siswa-btn">Simpan hasil</button>
            <a href="{{ route('skoring.index') }}" class="app-muted text-sm">Kembali ke daftar</a>
        </div>
    </form>

    {{-- SKR-AKSI: menyerahkan peserta ke asesor --}}
    <section class="app-card mt-6 space-y-3" data-area="SKR-AKSI">
        <h2>Serahkan ke asesor</h2>
        @foreach (['hasil', 'status'] as $kunci)
            @error($kunci) <p class="app-danger text-sm">{{ $message }}</p> @enderror
        @endforeach
        @if ($cfit && $epps && $gaya && $minat)
            <p class="app-muted text-sm">Setelah diserahkan, hasil tidak bisa diubah operator atau skorer lagi dan psikogram dihitung. Pastikan semua isian sudah benar dan tersimpan.</p>
            <form method="POST" action="{{ route('skoring.serahkan', $participant) }}">
                @csrf
                <input type="hidden" name="versi" value="{{ $versi }}">
                <button type="submit" class="siswa-btn siswa-btn-warning">Serahkan untuk ditelaah</button>
            </form>
        @else
            <p class="app-muted text-sm">Simpan hasil CFIT, EPPS, gaya belajar, dan minat lebih dulu sebelum diserahkan.</p>
        @endif
    </section>

    <script>
        (function () {
            const jumlah = (selector) => Array.from(document.querySelectorAll(selector))
                .reduce((total, input) => total + (parseInt(input.value, 10) || 0), 0);

            const cfit = {
                usiaBulan: @json($usiaBulan),
                usiaTeks: @json($usiaTeks),
                skala: @json($skalaCfit),
                klasifikasi: @json($klasifikasiCfit),
            };

            const labelSumber = {
                placeholder: 'Norma sementara (placeholder), bukan norma resmi. Jangan dipakai untuk laporan sungguhan.',
                resmi: '',
                campuran: 'Tabel norma bercampur antara sementara dan resmi. Periksa berkas norma.',
            };

            const esc = (nilai) => String(nilai).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const skalaDipilih = () => cfit.skala[document.getElementById('cfit_skala').value];

            const klasifikasi = (iq) => {
                const cocok = cfit.klasifikasi.find((k) => (k.batas_bawah === null || iq >= k.batas_bawah) && (k.batas_atas === null || iq <= k.batas_atas));
                return cocok ? cocok.label : '-';
            };

            // Kelompok norma yang mencakup usia (dalam bulan); sama dengan CfitScoringService di server.
            const kelompokUntuk = (skala) => {
                if (!skala || !skala.aktif || cfit.usiaBulan === null || cfit.usiaBulan < skala.usiaMinimal) {
                    return null;
                }
                const cocok = Object.entries(skala.norma.kelompok).find(([, k]) => cfit.usiaBulan >= k.usia_bulan_min && cfit.usiaBulan <= k.usia_bulan_max);
                return cocok ? { kode: cocok[0], rentang: cocok[1].rentang, iq: cocok[1].iq } : null;
            };

            const perbaruiBatasSubtes = (skala) => {
                document.querySelectorAll('.cfit-input').forEach((input) => {
                    const maks = skala && skala.aktif ? skala.batas[input.dataset.nomor] : undefined;
                    input.max = maks ?? '';
                    input.parentElement.querySelector('.cfit-rentang').textContent = `(0–${maks ?? '?'})`;
                    const nama = skala && skala.namaSubtes ? skala.namaSubtes[input.dataset.nomor] : undefined;
                    input.parentElement.querySelector('.cfit-nama').textContent = nama ? ` ${nama}` : '';
                });
                const total = skala && skala.aktif ? Object.values(skala.batas).reduce((a, b) => a + b, 0) : '?';
                document.getElementById('cfit-total-maks').textContent = total;
            };

            const perbaruiInfoUsia = (skala) => {
                const el = document.getElementById('cfit-usia-info');
                const kelompok = kelompokUntuk(skala);

                if (!skala || !skala.aktif) {
                    el.innerHTML = '<span class="app-danger">Skala ini belum punya data. Pilih skala lain atau isi IQ manual.</span>';
                } else if (cfit.usiaBulan === null) {
                    el.innerHTML = '<span class="app-danger">Tanggal lahir siswa belum diisi, jadi usia saat tes tidak diketahui. IQ harus diisi manual.</span>';
                } else if (kelompok === null) {
                    el.innerHTML = `<span class="app-danger">Usia saat tes ${esc(cfit.usiaTeks)}, di bawah batas norma ${esc(skala.label)} (mulai ${esc(skala.usiaMinimalTeks)}). IQ harus diisi manual.</span>`;
                } else {
                    el.innerHTML = `Usia saat tes: <strong>${esc(cfit.usiaTeks)}</strong> (kelompok norma <strong>${esc(kelompok.kode)}</strong>, usia ${esc(kelompok.rentang)}).`;
                }
            };

            // Angka akhir selalu dihitung ulang server saat disimpan; ini hanya pratinjau.
            // IQ dari norma baru dihitung setelah keempat subtes terisi, supaya total 0 tidak tampil sebagai hasil.
            const perbaruiKartuCfit = (total, lengkap) => {
                const skala = skalaDipilih();
                const kelompok = kelompokUntuk(skala);
                const manual = parseInt(document.getElementById('iq_manual').value, 10);
                let iq = null;
                let sumber = '';
                let catatan = '';

                if (!Number.isNaN(manual)) {
                    iq = manual;
                    catatan = 'IQ manual dipakai.';
                } else if (!lengkap) {
                    catatan = 'Isi keempat skor subtes untuk menghitung IQ dari norma.';
                } else if (kelompok === null) {
                    catatan = 'IQ belum bisa dihitung dari norma (skala atau usia belum memenuhi). Isi IQ manual.';
                } else if (kelompok.iq[total] !== undefined) {
                    iq = kelompok.iq[total];
                    sumber = labelSumber[skala.norma.sumber] ?? '';
                    catatan = `IQ dari tabel norma ${skala.label}.`;
                } else {
                    catatan = 'Total skor di luar rentang tabel norma.';
                }

                document.getElementById('cfit-kelompok').textContent = kelompok ? kelompok.kode : '-';
                document.getElementById('cfit-iq').textContent = iq === null ? '-' : iq;
                document.getElementById('cfit-kategori').textContent = iq === null ? '-' : klasifikasi(iq);
                document.getElementById('cfit-sumber').textContent = sumber;
                document.getElementById('cfit-catatan').textContent = catatan;
            };

            const hitung = () => {
                const totalCfit = jumlah('.cfit-input');
                const inputCfit = Array.from(document.querySelectorAll('.cfit-input'));
                const lengkap = inputCfit.every((input) => input.value !== '');
                const adaIsi = inputCfit.some((input) => input.value !== '');

                document.getElementById('cfit-total').textContent = adaIsi ? totalCfit : '-';
                document.getElementById('gaya-total').textContent = jumlah('.gaya-input');
                perbaruiBatasSubtes(skalaDipilih());
                perbaruiInfoUsia(skalaDipilih());
                perbaruiKartuCfit(totalCfit, lengkap);
            };

            document.querySelectorAll('.cfit-input, .gaya-input, #iq_manual, #cfit_skala').forEach((input) => input.addEventListener('input', hitung));
            hitung();
        })();
    </script>
</x-layouts.app>
