<x-layouts.app>
    <x-slot:header>Isi hasil: {{ $participant->student?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $participant->student?->nama }}</x-slot:breadcrumb>

    @if (session('status') === 'hasil-tersimpan')
        <p class="mb-4 text-sm" style="color: var(--success);">Hasil berhasil disimpan.</p>
    @endif

    @error('versi')
        <div class="app-card mb-4"><p class="app-danger text-sm">{{ $message }}</p></div>
    @enderror

    <form method="POST" action="{{ route('skoring.update', $participant) }}" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="versi" value="{{ old('versi', $versi) }}">

        <section class="app-card space-y-4">
            <h2>1. CFIT (tes IQ)</h2>
            <p class="app-muted text-sm">Isi skor mentah tiap subtes. Total dihitung otomatis.</p>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach (range(1, 4) as $nomor)
                    <div>
                        <label for="subtes_{{ $nomor }}" class="mb-1 block text-sm font-semibold">Subtes {{ $nomor }}</label>
                        <input id="subtes_{{ $nomor }}" name="cfit[subtes_{{ $nomor }}]" type="number" min="0" max="{{ \App\Http\Requests\SimpanHasilRequest::CFIT_MAKS }}"
                               value="{{ old("cfit.subtes_$nomor", $cfit->{"subtes_$nomor"} ?? '') }}"
                               class="cfit-input w-full rounded border px-3 py-2">
                        @error("cfit.subtes_$nomor") <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <p class="text-sm">Total skor mentah: <strong id="cfit-total">-</strong></p>

            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label for="iq_manual" class="mb-1 block text-sm font-semibold">IQ (diisi manual dari tabel norma)</label>
                    <input id="iq_manual" name="cfit[iq_manual]" type="number" min="0" max="200"
                           value="{{ old('cfit.iq_manual', $cfit->iq_manual ?? '') }}" class="w-full rounded border px-3 py-2">
                    @error('cfit.iq_manual') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>
                <div>
                    <p class="mb-1 text-sm font-semibold">Kategori IQ</p>
                    <p id="iq-kategori" class="rounded border px-3 py-2 text-sm">{{ $iqKategori ?? 'Belum diisi' }}</p>
                </div>
            </div>
        </section>

        <section class="app-card space-y-4">
            <h2>2. EPPS</h2>
            <p class="app-muted text-sm">Pilih kategori tiap variabel dari daftar. Konsistensi dihitung dari skor match dan kelompok norma.</p>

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

        <section class="app-card space-y-4">
            <h2>3. Gaya belajar</h2>
            <p class="app-muted text-sm">Tiga angka harus berjumlah 30.</p>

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

        <section class="app-card space-y-4">
            <h2>4. Minat (RIASEC)</h2>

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
            <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Simpan hasil</button>
            <a href="{{ route('skoring.index') }}" class="app-muted text-sm">Kembali ke daftar</a>
        </div>
    </form>

    <script>
        (function () {
            const jumlah = (selector) => Array.from(document.querySelectorAll(selector))
                .reduce((total, input) => total + (parseInt(input.value, 10) || 0), 0);

            const hitung = () => {
                document.getElementById('cfit-total').textContent = jumlah('.cfit-input');
                document.getElementById('gaya-total').textContent = jumlah('.gaya-input');
            };

            document.querySelectorAll('.cfit-input, .gaya-input').forEach((input) => input.addEventListener('input', hitung));
            hitung();
        })();
    </script>
</x-layouts.app>
