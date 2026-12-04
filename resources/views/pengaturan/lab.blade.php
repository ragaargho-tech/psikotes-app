<x-layouts.app>
    <x-slot:header>Pengaturan lab</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan lab</x-slot:breadcrumb>

    <div class="app-card max-w-2xl space-y-4" data-area="PGL-1">
        @if (session('status') === 'lab-tersimpan')
            <p class="text-sm" style="color: var(--success);">Pengaturan lab berhasil disimpan.</p>
        @endif

        <p class="app-muted text-sm">
            Dipakai di bagian penutup laporan psikogram. Data ini disalin ke laporan saat asesor menyetujui (final),
            jadi laporan yang sudah final tidak ikut berubah bila pengaturan diganti.
        </p>

        <form method="POST" action="{{ route('pengaturan.lab.update') }}" class="space-y-4">
            @csrf
            @method('PATCH')

            @foreach ([
                'kepala_lab_nama' => ['Nama kepala lab (beserta gelar)', 'Contoh: Nama Kepala Lab, S.Psi., M.Si'],
                'kepala_lab_nip' => ['NIP kepala lab', 'Boleh dikosongkan'],
                'kota' => ['Kota penandatanganan', 'Contoh: Malang'],
                'tujuan_tes_bawaan' => ['Tujuan tes bawaan', 'Dipakai bila sesi tes tidak mengisi tujuan. Contoh: Psikotes SMK'],
            ] as $kolom => [$label, $petunjuk])
                <div>
                    <label for="{{ $kolom }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
                    <input id="{{ $kolom }}" name="{{ $kolom }}" type="text" value="{{ old($kolom, $lab->{$kolom}) }}" class="w-full rounded border px-3 py-2">
                    <p class="app-muted mt-1 text-xs">{{ $petunjuk }}</p>
                    @error($kolom) <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Simpan</button>
        </form>
    </div>
</x-layouts.app>
