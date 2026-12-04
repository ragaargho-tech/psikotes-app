<x-layouts.app>
    <x-slot:header>Telaah: {{ $participant->student?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Telaah / {{ $participant->student?->nama }}</x-slot:breadcrumb>

    @php
        $statusPesan = [
            'revisi-tersimpan' => 'Revisi berhasil disimpan.',
            'kesimpulan-tersimpan' => 'Kesimpulan berhasil disimpan.',
            'ditandai-ditelaah' => 'Peserta ditandai sudah ditelaah.',
            'disetujui' => 'Hasil disetujui. Data peserta sekarang terkunci (final).',
            'dibuka-kembali' => 'Data final dibuka kembali dan kembali berstatus ditelaah.',
        ];
        $eppsSkor = $participant->eppsResult?->scores->sortBy(fn ($skor) => $skor->variable->urutan) ?? collect();
    @endphp

    <div class="space-y-6">
        @if (isset($statusPesan[session('status')]))
            <p class="text-sm" style="color: var(--success);">{{ $statusPesan[session('status')] }}</p>
        @endif

        @foreach (['versi', 'status', 'hasil', 'cetak'] as $kunci)
            @error($kunci)
                <div class="app-card"><p class="app-danger text-sm">{{ $message }}</p></div>
            @enderror
        @endforeach

        {{-- TLD-1: identitas dan status --}}
        <section class="app-card space-y-3" data-area="TLD-1">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2>{{ $participant->student?->nama }}</h2>
                    <p class="app-muted text-sm">
                        {{ $participant->student?->school?->nama }} · Kelas {{ $participant->student?->classRoom?->nama ?? '-' }}
                        · No. urut {{ $participant->no_urut ?? '-' }}
                    </p>
                    <p class="app-muted text-sm">Psikolog sesi: {{ $participant->testSession?->psychologist?->nama ?? 'belum ditentukan' }}</p>
                </div>
                <p class="rounded border px-3 py-1 text-sm font-semibold">{{ $participant->labelStatus() }}</p>
            </div>

            @can('tandaiDitelaah', $participant)
                <form method="POST" action="{{ route('telaah.ditelaah', $participant) }}">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $versi }}">
                    <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Tandai sudah ditelaah</button>
                </form>
            @endcan
        </section>

        {{-- TLD-3: penanda isian janggal --}}
        <section class="app-card space-y-2" data-area="TLD-3">
            <h2>Penanda isian janggal</h2>
            @forelse ($penanda as $pesan)
                <p class="app-danger text-sm">• {{ $pesan }}</p>
            @empty
                <p class="app-muted text-sm">Tidak ada penanda dari isian skorer.</p>
            @endforelse
        </section>

        {{-- TLD-2: hasil asli skorer (hanya baca) --}}
        <section class="app-card space-y-4" data-area="TLD-2">
            <h2>Hasil dari skorer (nilai asli, tidak diubah revisi)</h2>

            <div>
                <p class="mb-1 text-sm font-semibold">CFIT</p>
                @if ($participant->cfitResult)
                    <p class="text-sm">
                        CFIT {{ ucwords($participant->cfitResult->skala) }} ·
                        Subtes: {{ $participant->cfitResult->subtes_1 }} / {{ $participant->cfitResult->subtes_2 }} /
                        {{ $participant->cfitResult->subtes_3 }} / {{ $participant->cfitResult->subtes_4 }}
                        · Total {{ $participant->cfitResult->subtes_1 + $participant->cfitResult->subtes_2 + $participant->cfitResult->subtes_3 + $participant->cfitResult->subtes_4 }}
                        · IQ {{ $participant->cfitResult->iq_manual ?? 'belum diisi' }}
                        @php($asalIq = ['manual' => 'diketik manual', 'norma_placeholder' => 'norma sementara (placeholder)', 'norma_resmi' => 'norma resmi'])
                        <span class="app-muted">({{ $asalIq[$participant->cfitResult->asalIq()] ?? '-' }}@if ($participant->cfitResult->usia_tes !== null), usia {{ $participant->cfitResult->usia_tes }} tahun @endif)</span>
                    </p>
                @else
                    <p class="app-muted text-sm">Belum diisi.</p>
                @endif
            </div>

            <div>
                <p class="mb-1 text-sm font-semibold">EPPS</p>
                @if ($participant->eppsResult)
                    <p class="text-sm">
                        Konsistensi: <strong>{{ $participant->eppsResult->konsistensi_kategori ?? '-' }}</strong>
                        (skor match {{ $participant->eppsResult->skor_match ?? '-' }}, kelompok norma {{ $participant->eppsResult->kode_norma ?? '-' }})
                    </p>
                    <div class="mt-2 grid gap-x-6 gap-y-1 text-sm md:grid-cols-3">
                        @foreach ($eppsSkor as $skor)
                            <p>{{ $skor->variable->nama }}: {{ $skor->kategori_kode }} (skala {{ $skor->skala }})</p>
                        @endforeach
                    </div>
                @else
                    <p class="app-muted text-sm">Belum diisi.</p>
                @endif
            </div>

            <div>
                <p class="mb-1 text-sm font-semibold">Gaya belajar</p>
                @if ($participant->learningStyleResult)
                    <p class="text-sm">
                        Visual {{ $participant->learningStyleResult->visual }} · Auditori {{ $participant->learningStyleResult->auditori }}
                        · Kinestetik {{ $participant->learningStyleResult->kinestetik }}
                    </p>
                @else
                    <p class="app-muted text-sm">Belum diisi.</p>
                @endif
            </div>

            <div>
                <p class="mb-1 text-sm font-semibold">Minat (RIASEC)</p>
                @if ($participant->interestResult)
                    <p class="text-sm">
                        {{ $participant->interestResult->minat_1 }}, {{ $participant->interestResult->minat_2 }}, {{ $participant->interestResult->minat_3 }}
                        · Konsistensi {{ $participant->interestResult->konsistensi ?? '-' }}
                    </p>
                    @if ($participant->interestResult->gambaran_profil)
                        <p class="app-muted mt-1 text-sm">{{ $participant->interestResult->gambaran_profil }}</p>
                    @endif
                    @if ($participant->interestResult->contoh_profesi)
                        <p class="app-muted text-sm">Contoh profesi: {{ $participant->interestResult->contoh_profesi }}</p>
                    @endif
                @else
                    <p class="app-muted text-sm">Belum diisi.</p>
                @endif
            </div>

            @if ($participant->kraepelin_catatan)
                <div>
                    <p class="mb-1 text-sm font-semibold">Catatan Kraepelin (hanya untuk asesor)</p>
                    <p class="text-sm">{{ $participant->kraepelin_catatan }}</p>
                </div>
            @endif
        </section>

        {{-- TLD-4: psikogram rumus, revisi, akhir --}}
        <section class="app-card space-y-3" data-area="TLD-4">
            <h2>Psikogram</h2>
            <p class="app-muted text-sm">Nilai rumus tidak pernah berubah. Laporan memakai nilai akhir.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-3">Aspek</th>
                            <th class="py-2 pr-3">Rumus</th>
                            <th class="py-2 pr-3">Revisi asesor</th>
                            <th class="py-2 pr-3">Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aspek as $skor)
                            <tr class="border-b">
                                <td class="py-2 pr-3">{{ $skor->kode }}</td>
                                <td class="py-2 pr-3">{{ number_format((float) $skor->nilai_rumus, 2, ',', '.') }} ({{ $skor->label_rumus }})</td>
                                <td class="py-2 pr-3">{{ $skor->nilai_revisi === null ? '-' : (int) $skor->nilai_revisi.' ('.$skor->label_revisi.')' }}</td>
                                <td class="py-2 pr-3 font-semibold">{{ number_format((float) $skor->nilai_akhir, 2, ',', '.') }} ({{ $skor->label_akhir }})</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="app-muted text-xs">
                @foreach ($labelTingkat as $kode => $nama) {{ $kode }} = {{ $nama }}@if (! $loop->last), @endif @endforeach
            </p>
        </section>

        {{-- TLD-5: form revisi --}}
        @can('revisi', $participant)
            <section class="app-card space-y-3" data-area="TLD-5">
                <h2>Revisi nilai</h2>
                <form method="POST" action="{{ route('telaah.revisi', $participant) }}" class="grid gap-3 md:grid-cols-4">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $versi }}">
                    <div>
                        <label for="kode" class="mb-1 block text-sm font-semibold">Aspek</label>
                        <select id="kode" name="kode" class="w-full rounded border px-3 py-2">
                            <option value="">Pilih aspek</option>
                            @foreach ($aspek as $skor)
                                <option value="{{ $skor->kode }}" @selected(old('kode') === $skor->kode)>{{ $skor->kode }}</option>
                            @endforeach
                        </select>
                        @error('kode') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nilai_baru" class="mb-1 block text-sm font-semibold">Nilai baru (1–5)</label>
                        <select id="nilai_baru" name="nilai_baru" class="w-full rounded border px-3 py-2">
                            <option value="">Pilih nilai</option>
                            @foreach (range(1, 5) as $nilai)
                                <option value="{{ $nilai }}" @selected((string) old('nilai_baru') === (string) $nilai)>{{ $nilai }}</option>
                            @endforeach
                        </select>
                        @error('nilai_baru') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="alasan" class="mb-1 block text-sm font-semibold">Alasan revisi (wajib)</label>
                        <textarea id="alasan" name="alasan" rows="2" class="w-full rounded border px-3 py-2">{{ old('alasan') }}</textarea>
                        @error('alasan') <p class="app-danger mt-1 text-sm">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-4">
                        <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Simpan revisi</button>
                    </div>
                </form>
            </section>
        @endcan

        {{-- TLD-6: riwayat revisi --}}
        <section class="app-card space-y-3" data-area="TLD-6">
            <h2>Riwayat revisi</h2>
            @if ($revisi->isEmpty())
                <p class="app-muted text-sm">Belum ada revisi.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-3">Waktu</th>
                                <th class="py-2 pr-3">Asesor</th>
                                <th class="py-2 pr-3">Aspek</th>
                                <th class="py-2 pr-3">Lama → baru</th>
                                <th class="py-2 pr-3">Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($revisi as $baris)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-3">{{ $baris->created_at?->format('d-m-Y H:i') }}</td>
                                    <td class="py-2 pr-3">{{ $baris->user?->name }}</td>
                                    <td class="py-2 pr-3">{{ $baris->kode }}</td>
                                    <td class="py-2 pr-3">{{ $baris->nilai_lama }} → {{ $baris->nilai_baru }}</td>
                                    <td class="py-2 pr-3">{{ $baris->alasan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- TLD-8: kesimpulan asesor untuk laporan --}}
        <section class="app-card space-y-3" data-area="TLD-8">
            <h2>Kesimpulan laporan</h2>
            @can('isiKesimpulan', $participant)
                <p class="app-muted text-sm">
                    Wajib diisi sebelum menyetujui. Bila masih kosong, formulir berisi kalimat pembuka dari template sebagai bahan awal;
                    lanjutkan dengan performa belajar dan kepribadian. Maksimal {{ $kesimpulanMaks }} karakter.
                </p>
                <form method="POST" action="{{ route('telaah.kesimpulan', $participant) }}" class="space-y-2">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $versi }}">
                    <textarea id="kesimpulan" name="kesimpulan" rows="7" maxlength="{{ $kesimpulanMaks }}" class="w-full rounded border px-3 py-2">{{ old('kesimpulan', $participant->report?->kesimpulan ?: $kesimpulanDraf) }}</textarea>
                    @error('kesimpulan') <p class="app-danger text-sm">{{ $message }}</p> @enderror
                    <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Simpan kesimpulan</button>
                </form>
            @elseif (filled($participant->report?->kesimpulan))
                <p class="whitespace-pre-line text-sm">{{ $participant->report->kesimpulan }}</p>
            @else
                <p class="app-muted text-sm">Belum diisi.</p>
            @endcan
        </section>

        {{-- TLD-7: persetujuan --}}
        <section class="app-card space-y-3" data-area="TLD-7">
            <h2>Persetujuan</h2>

            @if ($participant->status === \App\Models\TestParticipant::STATUS_FINAL && $participant->report?->approved_at)
                <p class="text-sm">
                    Disetujui oleh {{ $participant->report->approver?->name ?? '-' }}
                    pada {{ $participant->report->approved_at->format('d-m-Y H:i') }}. Data terkunci.
                </p>
                @can('cetakLaporan', $participant)
                    <a href="{{ route('laporan.cetak', $participant) }}" class="inline-block rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Cetak laporan PDF</a>
                @endcan
            @endif

            @can('setujui', $participant)
                <form method="POST" action="{{ route('telaah.setujui', $participant) }}">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $versi }}">
                    <button type="submit" class="rounded px-4 py-2 font-semibold text-white" style="background: var(--primary);">Setujui dan kunci (final)</button>
                </form>
            @endcan

            @can('bukaKembali', $participant)
                <form method="POST" action="{{ route('telaah.buka-kembali', $participant) }}" class="space-y-2">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $versi }}">
                    <label for="catatan" class="block text-sm font-semibold">Catatan membuka kembali (wajib)</label>
                    <textarea id="catatan" name="catatan" rows="2" class="w-full rounded border px-3 py-2 md:w-2/3">{{ old('catatan') }}</textarea>
                    @error('catatan') <p class="app-danger text-sm">{{ $message }}</p> @enderror
                    <button type="submit" class="rounded border px-4 py-2 font-semibold">Buka kembali data final</button>
                </form>
            @endcan
        </section>

        <p><a href="{{ route('telaah.index') }}" class="app-muted text-sm">Kembali ke daftar telaah</a></p>
    </div>
</x-layouts.app>
