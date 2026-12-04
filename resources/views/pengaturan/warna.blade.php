<x-layouts.app>
    <x-slot:header>Pengaturan warna</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan</x-slot:breadcrumb>

    <div class="app-card max-w-2xl" data-area="PGN-1">
        @if (session('status') === 'warna-tersimpan')
            <p class="mb-4 text-sm" style="color: var(--success);">Warna berhasil disimpan.</p>
        @endif

        <form method="POST" action="{{ route('pengaturan.warna.update') }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <fieldset>
                <legend class="mb-2 font-semibold">Warna aksen</legend>
                <p class="app-muted mb-3 text-sm">Dipakai untuk tombol, tautan aktif, dan grafik.</p>
                <div class="flex flex-wrap gap-3">
                    @foreach ($aksen as $kunci => $pilihan)
                        <label class="cursor-pointer text-center text-sm">
                            <input type="radio" name="warna_aksen" value="{{ $kunci }}" class="peer sr-only"
                                @checked(($user->warna_aksen ?? 'indigo') === $kunci)>
                            <span class="block h-10 w-10 rounded-full border-4 border-transparent peer-checked:border-current"
                                  style="background: {{ $pilihan['hex'] }}; color: {{ $pilihan['hex'] }};"></span>
                            <span class="mt-1 block">{{ $pilihan['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('warna_aksen') <p class="app-danger mt-2 text-sm">{{ $message }}</p> @enderror
            </fieldset>

            <fieldset>
                <legend class="mb-2 font-semibold">Warna sidebar</legend>
                <p class="app-muted mb-3 text-sm">Warna latar menu samping.</p>
                <div class="flex flex-wrap gap-3">
                    @foreach ($sidebar as $kunci => $pilihan)
                        <label class="cursor-pointer text-center text-sm">
                            <input type="radio" name="warna_sidebar" value="{{ $kunci }}" class="peer sr-only"
                                @checked(($user->warna_sidebar ?? 'navy') === $kunci)>
                            <span class="block h-10 w-10 rounded-full border-4 border-transparent peer-checked:border-current"
                                  style="background: {{ $pilihan['hex'] }}; color: {{ $pilihan['hex'] }};"></span>
                            <span class="mt-1 block">{{ $pilihan['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('warna_sidebar') <p class="app-danger mt-2 text-sm">{{ $message }}</p> @enderror
            </fieldset>

            <button type="submit" class="rounded px-4 py-2 font-semibold text-white"
                    style="background: var(--primary);">Simpan</button>
        </form>
    </div>
</x-layouts.app>
