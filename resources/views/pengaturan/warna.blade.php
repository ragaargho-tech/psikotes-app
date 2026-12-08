<x-layouts.app>
    <x-slot:header>Palet warna</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan</x-slot:breadcrumb>

    <div class="app-card max-w-2xl" data-area="PGN-1">
        @if (session('status') === 'warna-tersimpan')
            <p class="mb-4 text-sm" style="color: var(--success);">Palet warna berhasil disimpan.</p>
        @endif

        <form method="POST" action="{{ route('pengaturan.warna.update') }}" class="space-y-4">
            @csrf
            @method('PATCH')

            <fieldset>
                <legend class="mb-2 font-semibold">Palet warna</legend>
                <p class="app-muted mb-4 text-sm">Dipakai untuk tombol, tautan aktif, grafik, dan sidebar. Pilihan ini hanya berlaku untuk akun Anda.</p>
                <div class="palet-pilihan">
                    @foreach ($palet as $kunci => $p)
                        <label class="palet-lingkaran" style="--warna: {{ $p['aksen'] }};">
                            <input type="radio" name="palet" value="{{ $kunci }}" @checked($paletAktif['aksen'] === $p['aksen'])>
                            <span class="warna" aria-hidden="true"></span>
                            <span>{{ $p['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('palet') <p class="app-danger mt-2 text-sm">{{ $message }}</p> @enderror
            </fieldset>

            <button type="submit" class="siswa-btn">Simpan</button>
        </form>
    </div>
</x-layouts.app>
