<x-layouts.app>
    <x-slot:header>Panduan alat tes</x-slot:header>
    <x-slot:breadcrumb>Beranda / Bantuan / Panduan alat tes</x-slot:breadcrumb>

    @php
        $ringkasSumber = [
            'placeholder' => 'Norma sementara (placeholder), bukan norma resmi',
            'resmi' => 'Norma resmi',
            'campuran' => 'Campuran norma sementara dan resmi',
        ];
        $labelTingkat = \App\Services\Psikotes\AspekPsikogramService::LABEL_TINGKAT;
    @endphp

    <div class="space-y-6">
        {{-- PDN-1: pengantar dan daftar isi --}}
        <section class="app-card space-y-3" data-area="PDN-1">
            <h2>Cara program menjalankan tiap alat tes</h2>
            <p class="text-sm">
                Halaman ini menjelaskan apa yang dimasukkan, apa yang dihitung program, dan apa hasilnya untuk setiap alat tes.
                Angka dan aturan di sini diambil dari data dan kode yang sama dengan yang dipakai program, jadi selalu sesuai dengan
                perilaku aplikasi saat ini. Bagian yang belum diprogram ditandai <strong>belum tersedia</strong>.
            </p>
            <ul class="m-0 flex list-none flex-wrap gap-x-4 gap-y-1 p-0 text-sm">
                <li><a href="#cfit" style="color: var(--primary);">CFIT</a></li>
                <li><a href="#epps" style="color: var(--primary);">EPPS</a></li>
                <li><a href="#gaya-belajar" style="color: var(--primary);">Gaya belajar</a></li>
                <li><a href="#riasec" style="color: var(--primary);">Minat (RIASEC)</a></li>
                <li><a href="#kraepelin" style="color: var(--primary);">Kraepelin</a></li>
                <li><a href="#alur" style="color: var(--primary);">Alur penilaian</a></li>
                <li><a href="#istilah" style="color: var(--primary);">Istilah</a></li>
            </ul>
        </section>

        {{-- PDN-2: CFIT --}}
        <section class="app-card space-y-4" id="cfit" data-area="PDN-2">
            <h2>CFIT (Culture Fair Intelligence Test)</h2>
            <p class="text-sm">Tes kecerdasan umum. Skorer memilih <strong>skala</strong> yang dipakai (Skala 2 atau Skala 3), lalu mengisi skor mentah empat subtes. Program menghitung sisanya.</p>

            <ol class="m-0 space-y-1 pl-5 text-sm">
                <li><strong>Pilih skala.</strong> Hanya skala yang sudah punya data yang bisa dipilih. Jumlah soal tiap subtes berbeda per skala.</li>
                <li><strong>Isi skor mentah (RS) tiap subtes.</strong> Program menolak angka negatif atau yang melebihi jumlah soal subtes.</li>
                <li><strong>Total RS</strong> = jumlah keempat subtes.</li>
                <li><strong>Usia saat tes</strong> dihitung penuh dalam tahun dari tanggal lahir siswa sampai tanggal sesi tes. Tanpa tanggal lahir, usia tidak diketahui.</li>
                <li><strong>Kelompok usia</strong> ditentukan dari usia. Usia dewasa memakai satu kolom yang sama (mis. <em>17+</em> pada Skala 3).</li>
                <li><strong>IQ</strong> dicari di tabel norma menurut skala, kelompok usia, dan total RS. Bila skorer mengetik <em>IQ manual</em>, angka itu yang dipakai dan ditandai "manual". Bila usia belum memenuhi syarat atau norma belum ada, skorer diminta mengisi IQ manual.</li>
                <li><strong>Kategori</strong> ditentukan dari IQ memakai batas klasifikasi di bawah.</li>
                <li><strong>Tanda sumber norma</strong> selalu ditampilkan. IQ dari norma sementara juga memberi penanda untuk asesor di layar telaah.</li>
            </ol>

            <div class="grid gap-4 lg:grid-cols-12">
                @foreach ($skalaCfit as $kode => $skala)
                    <div class="space-y-2 rounded border p-4 lg:col-span-6">
                        <h3 class="m-0 text-base font-semibold">{{ $skala['label'] }}</h3>

                        @if (! $skala['aktif'])
                            <p class="app-danger m-0 text-sm font-semibold">Belum tersedia: belum ada data jumlah soal dan norma.</p>
                            <p class="app-muted m-0 text-xs">Untuk mengaktifkan, isi bagian "{{ $kode }}" di berkas <code>database/seeders/data/cfit_norma.json</code> lalu jalankan <code>php artisan db:seed --class=CfitNormSeeder</code>.</p>
                        @else
                            <p class="m-0 text-sm">
                                Jumlah soal tiap subtes:
                                @foreach ($skala['batas'] as $nomor => $maks)
                                    subtes {{ $nomor }}@isset($skala['namaSubtes'][$nomor]) ({{ $skala['namaSubtes'][$nomor] }})@endisset = <strong>{{ $maks }}</strong>@if (! $loop->last), @endif
                                @endforeach
                                (total RS tertinggi <strong>{{ array_sum($skala['batas']) }}</strong>).
                            </p>
                            <p class="m-0 text-sm">
                                Kelompok usia:
                                @foreach ($skala['norma']['kelompok'] as $kodeKelompok => $kelompok)
                                    <strong>{{ $kodeKelompok }}</strong> ({{ $kelompok['rentang'] }})@if (! $loop->last), @endif
                                @endforeach
                                (usia terendah yang punya norma: {{ $skala['usiaMinimalTeks'] }}). Usia ditulis tahun;bulan, mis. 8;6 = 8 tahun 6 bulan.
                            </p>
                            <p class="m-0 text-sm font-semibold" @if ($skala['norma']['sumber'] !== 'resmi') style="color: var(--danger);" @endif>
                                {{ $ringkasSumber[$skala['norma']['sumber']] ?? 'Sumber norma belum diketahui' }}
                            </p>

                            <details class="text-sm">
                                <summary class="cursor-pointer font-semibold">Lihat tabel norma (total RS ke IQ)</summary>
                                <div class="mt-2 max-h-96 overflow-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead>
                                            <tr class="border-b">
                                                <th class="py-1 pr-3">Total RS</th>
                                                @foreach ($skala['norma']['kelompok'] as $kodeKelompok => $kelompok)
                                                    <th class="py-1 pr-3" title="Usia {{ $kelompok['rentang'] }}">Usia {{ $kodeKelompok }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach (range(0, array_sum($skala['batas'])) as $totalRs)
                                                <tr class="border-b">
                                                    <td class="py-1 pr-3 font-semibold">{{ $totalRs }}</td>
                                                    @foreach ($skala['norma']['kelompok'] as $kelompok)
                                                        <td class="py-1 pr-3">{{ $kelompok['iq'][$totalRs] ?? '-' }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="space-y-2 rounded border p-4">
                <h3 class="m-0 text-base font-semibold">Klasifikasi IQ</h3>
                <table class="w-full text-left text-sm md:w-2/3">
                    <thead><tr class="border-b"><th class="py-1 pr-3">Rentang IQ</th><th class="py-1 pr-3">Kategori</th></tr></thead>
                    <tbody>
                        @foreach (array_reverse($klasifikasiCfit) as $kategori)
                            <tr class="border-b">
                                <td class="py-1 pr-3">
                                    @if ($kategori['batas_bawah'] === null) ≤ {{ $kategori['batas_atas'] }}
                                    @elseif ($kategori['batas_atas'] === null) ≥ {{ $kategori['batas_bawah'] }}
                                    @else {{ $kategori['batas_bawah'] }} – {{ $kategori['batas_atas'] }}
                                    @endif
                                </td>
                                <td class="py-1 pr-3">{{ $kategori['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded border p-4 text-sm" style="border-color: var(--danger);">
                <p class="m-0 font-semibold" style="color: var(--danger);">Tentang norma sementara</p>
                <p class="m-0 mt-1">
                    Selama sumber norma masih "placeholder", angka IQ dihitung dengan rumus Z-score
                    <code>IQ = round(100 + 15 × ((total RS − rata-rata usia) ÷ SD))</code>. Itu perkiraan untuk pengembangan,
                    <strong>bukan</strong> tabel norma resmi CFIT. Ganti dengan tabel manual resmi sebelum hasil dipakai untuk laporan
                    sungguhan: edit angka di <code>database/seeders/data/cfit_norma.json</code>, ubah "sumber" menjadi "resmi", lalu jalankan
                    <code>php artisan db:seed --class=CfitNormSeeder</code>.
                </p>
            </div>
        </section>

        {{-- PDN-3: EPPS --}}
        <section class="app-card space-y-4" id="epps" data-area="PDN-3">
            <h2>EPPS (Edwards Personal Preference Schedule)</h2>
            <p class="text-sm">Tes kepribadian. Pada Versi 1, skorer mengisi <strong>kategori</strong> hasil tiap variabel; program mengubahnya menjadi skala 1–5, menghitung tujuh aspek psikogram, dan memeriksa konsistensi jawaban.</p>

            <ol class="m-0 space-y-1 pl-5 text-sm">
                <li><strong>Isi 15 variabel</strong> dengan kategori: Sangat Rendah, Rendah, Sedang, Tinggi, atau Sangat Tinggi (dipilih dari daftar, bukan diketik).</li>
                <li><strong>Isi skor match</strong> (0–16, jumlah pasangan pernyataan yang cocok) dan <strong>kelompok norma</strong> (1–4).</li>
                <li><strong>Konversi ke skala 1–5</strong> mengikuti jenis variabel (lihat tabel di bawah).</li>
                <li><strong>Tujuh aspek psikogram</strong> dihitung sebagai rata-rata skala variabel penyusunnya, dibulatkan ke atas pada 0,5 (2,5 menjadi 3).</li>
                <li><strong>Tingkat SR, R, C, T, ST</strong> diambil dari hasil pembulatan: 1 = SR, 2 = R, 3 = C, 4 = T, 5 = ST. Inilah tanda X pada laporan.</li>
                <li><strong>Konsistensi</strong> dihitung dari skor match dan kelompok norma (lihat di bawah). Hasil rendah memberi penanda untuk asesor.</li>
            </ol>

            <div class="grid gap-4 lg:grid-cols-12">
                <div class="space-y-2 rounded border p-4 lg:col-span-6">
                    <h3 class="m-0 text-base font-semibold">Kategori ke skala 1–5</h3>
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b"><th class="py-1 pr-3">Kategori</th><th class="py-1 pr-3">Tingkat</th><th class="py-1 pr-3">Normal</th><th class="py-1 pr-3">Nilai tengah terbaik</th></tr></thead>
                        <tbody>
                            @foreach ($kategoriEpps as $kategori)
                                <tr class="border-b">
                                    <td class="py-1 pr-3">{{ $kategori->label }}</td>
                                    <td class="py-1 pr-3">{{ $kategori->kode }}</td>
                                    <td class="py-1 pr-3">{{ $kategori->skala_normal }}</td>
                                    <td class="py-1 pr-3">{{ $kategori->skala_tengah }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="m-0 text-sm"><strong>Konversi normal</strong> untuk: {{ $variabelEpps->where('jenis_skala', 'normal')->pluck('nama')->implode(', ') }}.</p>
                    <p class="m-0 text-sm"><strong>Nilai tengah terbaik</strong> untuk: {{ $variabelEpps->where('jenis_skala', 'tengah')->pluck('nama')->implode(', ') }}.</p>
                </div>

                <div class="space-y-2 rounded border p-4 lg:col-span-6">
                    <h3 class="m-0 text-base font-semibold">Rumus tujuh aspek</h3>
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b"><th class="py-1 pr-3">Aspek</th><th class="py-1 pr-3">Dihitung dari</th></tr></thead>
                        <tbody>
                            @foreach (\App\Services\Psikotes\EppsCalculator::ASPEK as $aspek => $variabel)
                                <tr class="border-b">
                                    <td class="py-1 pr-3">{{ $aspek }}</td>
                                    <td class="py-1 pr-3">
                                        @if (count($variabel) === 1)
                                            {{ $variabel[0] }}
                                        @else
                                            rata-rata {{ implode(', ', $variabel) }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-2 rounded border p-4 text-sm">
                <h3 class="m-0 text-base font-semibold">Konsistensi dan kelompok norma</h3>
                <p class="m-0">Kelompok norma: <strong>1</strong> mahasiswa laki-laki, <strong>2</strong> mahasiswa perempuan, <strong>3</strong> dewasa umum pria, <strong>4</strong> dewasa umum wanita. Skor match dicocokkan ke tabel persentil kelompok itu (dari berkas EPPS.xlsx), lalu persentil menentukan kategori:</p>
                <p class="m-0">≤ 3 Sangat Pembohong · ≤ 16 Pembohong · ≤ 84 Cukup Jujur · ≤ 96 Jujur · di atasnya Sangat Jujur.</p>
                <p class="app-muted m-0">Catatan: normanya untuk mahasiswa dan dewasa, bukan siswa SMP/SMA. Sebaiknya laporan menyebut norma yang dipakai. Pada Versi 1, "Pembohong" dan "Sangat Pembohong" diberi penanda untuk asesor.</p>
                <p class="app-muted m-0"><strong>Belum tersedia:</strong> entri 225 jawaban butir dengan skoring otomatis (direncanakan Versi 2).</p>
            </div>
        </section>

        {{-- PDN-4: gaya belajar --}}
        <section class="app-card space-y-3" id="gaya-belajar" data-area="PDN-4">
            <h2>Gaya belajar</h2>
            <ol class="m-0 space-y-1 pl-5 text-sm">
                <li><strong>Isi tiga angka</strong>: Visual, Auditori, dan Kinestetik.</li>
                <li><strong>Total harus {{ \App\Services\Psikotes\GayaBelajarCalculator::TOTAL }}.</strong> Program menolak simpan bila jumlahnya lain.</li>
                <li><strong>Tipe</strong> = skor tertinggi. Bila seri, urutan pemenangnya: {{ implode(', lalu ', \App\Services\Psikotes\GayaBelajarCalculator::URUTAN) }}. Contoh: 12, 12, 6 menghasilkan Visual; 10, 10, 10 juga Visual.</li>
                <li>Teks <strong>gambaran, karakteristik, dan saran belajar</strong> untuk tipe itu diambil dari kamus (tabel teks yang diisi admin lab) dan dipakai pada laporan.</li>
            </ol>
            <p class="app-muted m-0 text-sm">Catatan: beberapa teks kamus masih kosong (mis. saran belajar tipe Visual) dan perlu diisi lab. Tampil di laporan pada tahap cetak laporan.</p>
        </section>

        {{-- PDN-5: RIASEC --}}
        <section class="app-card space-y-3" id="riasec" data-area="PDN-5">
            <h2>Minat (RIASEC)</h2>
            <p class="text-sm">Enam tipe minat: @foreach (\App\Services\Psikotes\HasilInputService::RIASEC as $kode => $nama) <strong>{{ $kode }}</strong> {{ $nama }}@if (! $loop->last), @endif @endforeach.</p>

            <p class="m-0 text-sm font-semibold">Yang dilakukan program sekarang (Versi 1)</p>
            <ol class="m-0 space-y-1 pl-5 text-sm">
                <li>Skorer memilih <strong>tiga minat tertinggi</strong> dari daftar. Tiga pilihan tidak boleh sama.</li>
                <li>Skorer memilih <strong>konsistensi</strong>: Tinggi, Sedang, atau Rendah. Konsistensi Rendah memberi penanda untuk asesor.</li>
                <li>Skorer boleh mengisi <strong>gambaran profil</strong> dan <strong>contoh profesi</strong> (teks bebas), yang dipakai pada laporan.</li>
            </ol>

            <p class="m-0 text-sm font-semibold">Aturan resmi yang belum diprogram (<strong>belum tersedia</strong>, direncanakan Versi 2)</p>
            <ul class="m-0 space-y-1 pl-5 text-sm">
                <li>108 butir jawaban Ya/Tidak; tiap butir punya kode tipe. Skor tipe = jumlah jawaban "Ya". Skor hanya sah bila 108 butir terjawab.</li>
                <li>Tiga teratas menurut peringkat skor; bila seri, urutannya R, I, A, S, E, C.</li>
                <li>Konsistensi dari pasangan dua huruf pertama (30 pasangan di berkas RIASEC.xlsx). Tafsir kombinasi tiga huruf dipakai bila konsistensi Tinggi atau Sedang.</li>
            </ul>
        </section>

        {{-- PDN-6: Kraepelin --}}
        <section class="app-card space-y-2" id="kraepelin" data-area="PDN-6">
            <h2>Kraepelin</h2>
            <p class="m-0 text-sm">Dihitung manual oleh operator atau skorer di luar aplikasi. Aplikasi belum punya formulir isian Kraepelin. Kolom catatannya sudah tersedia pada data peserta dan akan tampil <strong>hanya untuk asesor</strong> di layar telaah bila terisi. Kraepelin <strong>tidak masuk laporan</strong> pada tahap ini.</p>
        </section>

        {{-- PDN-7: alur penilaian --}}
        <section class="app-card space-y-3" id="alur" data-area="PDN-7">
            <h2>Alur penilaian dan revisi</h2>
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b"><th class="py-1 pr-3">Status</th><th class="py-1 pr-3">Artinya</th><th class="py-1 pr-3">Siapa yang memindahkan</th></tr></thead>
                <tbody>
                    <tr class="border-b"><td class="py-1 pr-3">Draf</td><td class="py-1 pr-3">Hasil tes sedang diisi</td><td class="py-1 pr-3">Operator atau skorer menyerahkan ke asesor</td></tr>
                    <tr class="border-b"><td class="py-1 pr-3">Siap ditelaah</td><td class="py-1 pr-3">Menunggu asesor. Nilai rumus psikogram sudah dihitung</td><td class="py-1 pr-3">Asesor menandai sudah ditelaah</td></tr>
                    <tr class="border-b"><td class="py-1 pr-3">Ditelaah</td><td class="py-1 pr-3">Sudah diperiksa asesor, boleh direvisi</td><td class="py-1 pr-3">Asesor menyetujui</td></tr>
                    <tr class="border-b"><td class="py-1 pr-3">Final</td><td class="py-1 pr-3">Disetujui dan terkunci</td><td class="py-1 pr-3">Hanya asesor yang boleh membuka kembali, dengan catatan</td></tr>
                </tbody>
            </table>
            <p class="m-0 text-sm">Revisi hanya untuk tujuh aspek psikogram (nilai 1–5) dan wajib beralasan. Nilai asli dari skorer dan hasil rumus tidak pernah ditimpa; revisi disimpan terpisah dan laporan memakai <strong>nilai akhir</strong>.</p>
        </section>

        {{-- PDN-8: istilah --}}
        <section class="app-card space-y-2" id="istilah" data-area="PDN-8">
            <h2>Istilah</h2>
            <dl class="m-0 grid gap-x-6 gap-y-2 text-sm md:grid-cols-2">
                <div><dt class="font-semibold">RS (raw score)</dt><dd class="m-0 app-muted">Skor mentah: jumlah jawaban benar sebelum diubah ke norma.</dd></div>
                <div><dt class="font-semibold">Norma</dt><dd class="m-0 app-muted">Tabel pembanding untuk mengubah skor mentah menjadi IQ atau persentil menurut kelompok usia atau kelompok orang.</dd></div>
                <div><dt class="font-semibold">Norma sementara (placeholder)</dt><dd class="m-0 app-muted">Angka perkiraan untuk pengembangan, bukan norma resmi. Selalu diberi tanda di layar.</dd></div>
                <div><dt class="font-semibold">Persentil</dt><dd class="m-0 app-muted">Posisi skor dalam kelompok norma (persentil 84 berarti lebih tinggi dari sekitar 84% kelompok).</dd></div>
                <div>
                    <dt class="font-semibold">SR, R, C, T, ST</dt>
                    <dd class="m-0 app-muted">
                        @foreach ($labelTingkat as $kode => $nama) {{ $kode }} = {{ $nama }}@if (! $loop->last), @endif @endforeach.
                    </dd>
                </div>
                <div><dt class="font-semibold">Nilai rumus, revisi, akhir</dt><dd class="m-0 app-muted">Hasil hitung program, nilai yang diubah asesor, dan nilai yang dipakai laporan (revisi bila ada, selain itu rumus).</dd></div>
                <div><dt class="font-semibold">Penanda janggal</dt><dd class="m-0 app-muted">Peringatan untuk asesor dari isian skorer, mis. konsistensi rendah atau IQ dari norma sementara.</dd></div>
                <div><dt class="font-semibold">Kode area</dt><dd class="m-0 app-muted">Label seperti TLH-1 atau SKR-1 yang muncul bila tombol kode layout di bilah atas dinyalakan. Gunakan untuk menyebut bagian layar saat meminta perubahan.</dd></div>
            </dl>
        </section>
    </div>
</x-layouts.app>
