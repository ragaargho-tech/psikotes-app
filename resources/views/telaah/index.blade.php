<x-layouts.app>
    <x-slot:header>Telaah asesor</x-slot:header>
    <x-slot:breadcrumb>Beranda / Telaah</x-slot:breadcrumb>

    <div class="space-y-6">
        {{-- TLH-1: filter --}}
        <section class="app-card" data-area="TLH-1">
            <form method="GET" action="{{ route('telaah.index') }}" class="grid gap-3 md:grid-cols-5 md:items-end">
                <div>
                    <label for="school_id" class="mb-1 block text-sm font-semibold">Sekolah</label>
                    <select id="school_id" name="school_id" class="w-full rounded border px-3 py-2">
                        <option value="">Semua sekolah</option>
                        @foreach ($sekolah as $item)
                            <option value="{{ $item->id }}" @selected($filter['school_id'] === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="class_id" class="mb-1 block text-sm font-semibold">Kelas</label>
                    <select id="class_id" name="class_id" class="w-full rounded border px-3 py-2">
                        <option value="">Semua kelas</option>
                        @foreach ($kelas as $item)
                            <option value="{{ $item->id }}" @selected($filter['class_id'] === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-semibold">Status</label>
                    <select id="status" name="status" class="w-full rounded border px-3 py-2">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\TestParticipant::STATUS_UNTUK_ASESOR as $status)
                            <option value="{{ $status }}" @selected($filter['status'] === $status)>{{ \App\Models\TestParticipant::LABEL_STATUS[$status] }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="perlu_perhatian" value="1" @checked($filter['perlu_perhatian'])>
                    Hanya yang berpenanda
                </label>
                <div class="flex items-center gap-3">
                    <button type="submit" class="siswa-btn">Terapkan</button>
                    <a href="{{ route('telaah.index') }}" class="app-muted text-sm">Atur ulang</a>
                </div>
            </form>
            @if ($errors->any())
                <p class="app-danger mt-2 text-sm">{{ $errors->first() }}</p>
            @endif
        </section>

        {{-- TLH-2: ringkasan status --}}
        <section class="grid grid-cols-2 gap-3 md:grid-cols-12" data-area="TLH-2">
            @foreach (\App\Models\TestParticipant::LABEL_STATUS as $status => $label)
                <div class="app-card md:col-span-3">
                    <p class="app-muted text-sm">{{ $label }}</p>
                    <p class="text-2xl font-semibold">{{ $sebaran['total_status'][$status] }}</p>
                </div>
            @endforeach
        </section>

        {{-- TLH-3: sebaran per kelas --}}
        <section class="app-card space-y-4" data-area="TLH-3">
            <h2>Sebaran per kelas</h2>
            @if ($sebaran['baris'] === [])
                <p class="app-muted text-sm">Belum ada data peserta.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">Peserta</th>
                                @foreach (\App\Models\TestParticipant::LABEL_STATUS as $label)
                                    <th class="py-2 pr-3">{{ $label }}</th>
                                @endforeach
                                @foreach ($sebaran['kategori_iq'] as $kategori)
                                    <th class="py-2 pr-3">IQ: {{ $kategori }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sebaran['baris'] as $baris)
                                <tr class="border-b">
                                    <td class="py-2 pr-3 font-semibold">{{ $baris['kelas'] }}</td>
                                    <td class="py-2 pr-3">{{ $baris['total'] }}</td>
                                    @foreach ($baris['status'] as $jumlah)
                                        <td class="py-2 pr-3">{{ $jumlah }}</td>
                                    @endforeach
                                    @foreach ($baris['iq'] as $jumlah)
                                        <td class="py-2 pr-3">{{ $jumlah }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="app-muted text-sm">Rata-rata nilai akhir tiap aspek (skala 1–5), hanya peserta yang sudah diserahkan ke asesor.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Kelas</th>
                                @foreach ($sebaran['aspek'] as $nama)
                                    <th class="py-2 pr-3">{{ $nama }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sebaran['baris'] as $baris)
                                <tr class="border-b">
                                    <td class="py-2 pr-3 font-semibold">{{ $baris['kelas'] }}</td>
                                    @foreach ($baris['aspek'] as $rataRata)
                                        <td class="py-2 pr-3">{{ $rataRata === null ? '-' : number_format($rataRata, 2, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- TLH-4: daftar peserta --}}
        <section class="app-card" data-area="TLH-4">
            <h2 class="mb-3">Daftar peserta</h2>
            @if ($peserta->isEmpty())
                <p class="app-muted text-sm">Tidak ada peserta yang cocok dengan filter.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" data-tabel-urut>
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">No.</th>
                                <th class="py-2 pr-3">Nama</th>
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">Penanda</th>
                                <th class="py-2 pr-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peserta as $item)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-3">{{ $item->no_urut ?? '-' }}</td>
                                    <td class="py-2 pr-3">{{ $item->student?->nama }}</td>
                                    <td class="py-2 pr-3">{{ $item->student?->classRoom?->nama ?? \App\Services\Psikotes\SebaranKelasService::TANPA_KELAS }}</td>
                                    <td class="py-2 pr-3">{{ $item->labelStatus() }}</td>
                                    <td class="py-2 pr-3">
                                        @forelse ($penanda[$item->id] as $pesan)
                                            <p class="app-danger text-xs">{{ $pesan }}</p>
                                        @empty
                                            <span class="app-muted text-xs">-</span>
                                        @endforelse
                                    </td>
                                    <td class="py-2 pr-3">
                                        @can('telaah', $item)
                                            <a href="{{ route('telaah.show', $item) }}" class="font-semibold" style="color: var(--primary);">Telaah</a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <x-info-hasil :daftar="$peserta" />
                    {{ $peserta->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
