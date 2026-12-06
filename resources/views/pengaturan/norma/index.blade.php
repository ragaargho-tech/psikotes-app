<x-layouts.app>
    <x-slot:header>Pengaturan Norma</x-slot:header>
    <x-slot:breadcrumb>Beranda / Pengaturan / Norma</x-slot:breadcrumb>

    <div class="norma-grid" data-area="NRM-1">
        @foreach ($kartu as $item)
            @php($norma = $item['norma'])
            @php($ringkasan = $item['ringkasan'])
            @php($status = match ($ringkasan['sumber']) {
                'sementara' => ['kelas' => 'sementara', 'label' => 'Norma sementara'],
                'resmi' => ['kelas' => 'resmi', 'label' => 'Norma resmi'],
                default => ['kelas' => 'belum', 'label' => 'Belum dimuat'],
            })
            <article class="norma-kartu">
                <div class="norma-kartu-atas">
                    <div class="norma-logo" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($norma['singkatan'], 0, 2)) }}</div>

                    <div class="norma-info">
                        <h2 class="norma-nama">
                            <a href="{{ route('pengaturan.norma.show', $item['kode']) }}">{{ $norma['nama'] }}</a>
                        </h2>
                        <p class="norma-sub">{{ $norma['deskripsi'] }}</p>

                        <div class="norma-skala-deret">
                            @foreach ($ringkasan['skala'] as $label)
                                <span class="norma-skala-bulat" title="{{ $label }}">{{ \Illuminate\Support\Str::after($label, 'Skala ') }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="norma-kartu-bawah">
                    <span class="norma-status norma-status-{{ $status['kelas'] }}">{{ $status['label'] }}</span>
                    <span>{{ $ringkasan['kelompok'] }} kelompok usia</span>
                    <span>{{ number_format($ringkasan['baris']) }} baris IQ</span>
                </div>
            </article>
        @endforeach
    </div>
</x-layouts.app>
