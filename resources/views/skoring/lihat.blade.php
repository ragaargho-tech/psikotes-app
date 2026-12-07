<x-layouts.app>
    <x-slot:header>Lihat hasil</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / Lihat</x-slot:breadcrumb>

    @php($siswa = $participant->student)
    @php($jenisTes = [
        'CFIT' => $participant->cfitResult !== null,
        'EPPS' => $participant->eppsResult !== null,
        'Gaya belajar' => $participant->learningStyleResult !== null,
        'Minat' => $participant->interestResult !== null,
    ])

    <div class="siswa-page">
        <div class="siswa-kartu mb-6">
            <div class="siswa-toolbar">
                <div class="siswa-orang">
                    <span class="siswa-avatar" aria-hidden="true">{{ collect(preg_split('/\s+/', trim($siswa?->nama ?? '-')))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') }}</span>
                    <div class="min-w-0">
                        <div class="siswa-nama">{{ $siswa?->nama }}</div>
                        <div class="siswa-sub">{{ $siswa?->school?->nama }} · {{ $siswa?->classRoom?->nama ?? 'Tanpa kelas' }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="status-badge status-{{ $participant->status }}">{{ $participant->labelStatus() }}</span>
                    @if ($participant->status === \App\Models\TestParticipant::STATUS_DRAF)
                        <a href="{{ route('skoring.edit', $participant) }}" class="siswa-btn">Isi hasil</a>
                    @endif
                    <a href="{{ route('skoring.index') }}" class="siswa-btn siswa-btn-kedua">Kembali</a>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="siswa-kartu lg:col-span-6">
                <div class="siswa-kartu-judul"><h2>Data peserta</h2></div>
                <div class="siswa-kartu-isi">
                    <table class="siswa-tabel">
                        <tbody>
                            <tr><th class="w-40">NISN</th><td>{{ $siswa?->nisn ?: '-' }}</td></tr>
                            <tr><th>Jenis kelamin</th><td>{{ $siswa?->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa?->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td></tr>
                            <tr><th>Tanggal lahir</th><td>{{ $siswa?->tanggal_lahir?->format('d M Y') ?? '-' }}</td></tr>
                            <tr><th>Tanggal tes</th><td>{{ $participant->testSession?->tanggal?->format('d M Y') ?? '-' }}</td></tr>
                            <tr><th>Sesi</th><td>{{ $participant->testSession?->sesi ? 'Sesi '.$participant->testSession->sesi : '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="siswa-kartu lg:col-span-6">
                <div class="siswa-kartu-judul"><h2>Kelengkapan hasil</h2></div>
                <div class="siswa-kartu-isi">
                    <table class="siswa-tabel">
                        <thead>
                            <tr><th>Jenis tes</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($jenisTes as $nama => $sudah)
                                <tr>
                                    <td>{{ $nama }}</td>
                                    <td><span class="status-badge {{ $sudah ? 'status-final' : 'status-draf' }}">{{ $sudah ? 'Sudah diisi' : 'Belum diisi' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
