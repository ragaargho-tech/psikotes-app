<x-layouts.app>
    <x-slot:header>{{ $norma['singkatan'] }}: {{ $norma['nama'] }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan / Norma / {{ $norma['singkatan'] }}</x-slot:breadcrumb>

    <div class="app-card" data-area="NRM-2">
        <p class="app-muted m-0 text-sm">
            Kamus ini dipakai untuk skor standar PAPI di skoring. Perubahan yang disimpan langsung berlaku untuk semua peserta.
        </p>

        @if (session('status') === 'kamus-tersimpan')
            <p class="mt-3 text-sm" style="color: var(--success);">Norma PAPI tersimpan. {{ session('diubah') }} baris diubah.</p>
        @elseif (session('status') === 'kamus-tidak-berubah')
            <p class="mt-3 text-sm app-muted">Tidak ada perubahan yang disimpan.</p>
        @endif

        @if ($errors->any())
            <div class="siswa-alert siswa-alert-galat mt-3">{{ $errors->first() }}</div>
        @endif

        @php($belum = collect($kamus['kode'])->filter(fn ($k) => $k['baris']->isEmpty())->keys())
        @if ($belum->isNotEmpty())
            <p class="mt-3 text-sm app-muted">Kode belum ada di kamus: {{ $belum->map(fn ($h) => 'PAPI_'.$h)->implode(', ') }}. Panelnya disediakan, isinya menyusul.</p>
        @endif

        <form method="POST" action="{{ route('pengaturan.norma.papi.simpan') }}" id="form-kamus" class="mt-6">
            @csrf
            @method('PUT')

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($kamus['kode'] as $huruf => $k)
                    <section class="norma-papi-panel" data-kode-papi="{{ $huruf }}">
                        <h3 class="m-0 text-sm font-semibold">PAPI_{{ $huruf }}</h3>

                        <table class="siswa-tabel mt-2 w-full text-sm">
                            <thead>
                                <tr>
                                    <th>Simbol</th>
                                    <th>Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($k['baris'] as $baris)
                                    <tr>
                                        <td>
                                            <input type="text" name="kamus[{{ $baris->id }}][simbol]" maxlength="20"
                                                   value="{{ old("kamus.{$baris->id}.simbol", $baris->simbol) }}"
                                                   class="siswa-input w-full" data-awal="{{ $baris->simbol }}"
                                                   aria-label="Simbol PAPI_{{ $huruf }} baris {{ $loop->iteration }}">
                                            @error("kamus.{$baris->id}.simbol")
                                                <p class="app-danger mt-1 text-xs">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td>
                                            <select name="kamus[{{ $baris->id }}][nilai]" class="siswa-input norma-papi-nilai"
                                                    data-awal="{{ $baris->nilai }}" aria-label="Nilai PAPI_{{ $huruf }} baris {{ $loop->iteration }}">
                                                @for ($n = \App\Support\PapiKamus::NILAI_MIN; $n <= \App\Support\PapiKamus::NILAI_MAX; $n++)
                                                    <option value="{{ $n }}" @selected((int) old("kamus.{$baris->id}.nilai", $baris->nilai) === $n)>{{ $n }}</option>
                                                @endfor
                                            </select>
                                        </td>
                                    </tr>
                                @empty
                                    {{-- Kode belum punya kamus: lima baris isian kosong, diisi lalu disimpan untuk membuat kamus kode ini. --}}
                                    @for ($r = 0; $r < 5; $r++)
                                        <tr>
                                            <td>
                                                <input type="text" name="kamus_baru[{{ $huruf }}][{{ $r }}][simbol]" maxlength="20"
                                                       value="{{ old("kamus_baru.$huruf.$r.simbol") }}"
                                                       class="siswa-input w-full" data-awal=""
                                                       aria-label="Simbol baru PAPI_{{ $huruf }} baris {{ $r + 1 }}">
                                                @error("kamus_baru.$huruf.$r.simbol")
                                                    <p class="app-danger mt-1 text-xs">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td>
                                                <select name="kamus_baru[{{ $huruf }}][{{ $r }}][nilai]" class="siswa-input norma-papi-nilai"
                                                        data-awal="" aria-label="Nilai baru PAPI_{{ $huruf }} baris {{ $r + 1 }}">
                                                    <option value="">–</option>
                                                    @for ($n = \App\Support\PapiKamus::NILAI_MIN; $n <= \App\Support\PapiKamus::NILAI_MAX; $n++)
                                                        <option value="{{ $n }}" @selected((string) old("kamus_baru.$huruf.$r.nilai") === (string) $n)>{{ $n }}</option>
                                                    @endfor
                                                </select>
                                                @error("kamus_baru.$huruf.$r.nilai")
                                                    <p class="app-danger mt-1 text-xs">{{ $message }}</p>
                                                @enderror
                                            </td>
                                        </tr>
                                    @endfor
                                @endforelse
                            </tbody>
                        </table>

                        @foreach ($k['baris'] as $baris)
                            @if ($baris->catatan)
                                <p class="app-muted mt-1 text-xs">{{ $baris->catatan }}</p>
                            @endif
                        @endforeach
                    </section>
                @endforeach
            </div>

            <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" class="siswa-btn" id="tombol-simpan-kamus" disabled>Simpan perubahan</button>
            </div>
        </form>
    </div>

    {{-- Konfirmasi sebelum norma diubah: perubahan langsung berlaku untuk skoring PAPI. --}}
    <dialog id="dialog-simpan-kamus" class="app-dialog siswa-dialog" style="width: min(480px, 95vw);" aria-labelledby="dialog-simpan-kamus-judul">
        <h2 id="dialog-simpan-kamus-judul" class="m-0 text-base font-semibold">Ubah norma PAPI?</h2>
        <p class="app-muted mt-3 text-sm">
            Perubahan norma ini langsung berlaku untuk skor PAPI semua peserta. Yakin ingin menyimpan perubahan?
        </p>
        <div class="mt-5 flex items-center justify-end gap-3">
            <button type="button" class="siswa-btn-kedua" data-tutup-dialog>Batal</button>
            <button type="submit" form="form-kamus" class="siswa-btn">Ya, simpan perubahan</button>
        </div>
    </dialog>

    <script>
        (function () {
            const form = document.getElementById('form-kamus');
            const tombol = document.getElementById('tombol-simpan-kamus');
            const dialog = document.getElementById('dialog-simpan-kamus');
            const isian = Array.from(form.querySelectorAll('input[data-awal], select[data-awal]'));

            // Tombol simpan aktif hanya bila ada isian yang berbeda dari yang tersimpan.
            const perbarui = () => {
                tombol.disabled = !isian.some((el) => el.value !== el.dataset.awal);
            };
            isian.forEach((el) => el.addEventListener('input', perbarui));
            isian.forEach((el) => el.addEventListener('change', perbarui));
            perbarui();

            tombol.addEventListener('click', () => dialog.showModal());
            dialog.querySelectorAll('[data-tutup-dialog]').forEach((b) => b.addEventListener('click', () => dialog.close()));
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
</x-layouts.app>
