<x-layouts.app>
    <x-slot:header>Entri hasil</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil</x-slot:breadcrumb>

    <div class="app-card">
        <p class="app-muted mb-4 text-sm">Daftar peserta yang hasilnya belum final. Hanya peserta berstatus draf yang bisa diisi.</p>

        @if ($peserta->isEmpty())
            <p class="app-muted text-sm">Belum ada peserta draf.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-3">No.</th>
                            <th class="py-2 pr-3">Nama</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peserta as $item)
                            <tr class="border-b">
                                <td class="py-2 pr-3">{{ $item->no_urut ?? '-' }}</td>
                                <td class="py-2 pr-3">{{ $item->student?->nama }}</td>
                                <td class="py-2 pr-3">{{ ucfirst($item->status) }}</td>
                                <td class="py-2 pr-3">
                                    <a href="{{ route('skoring.edit', $item) }}" class="font-semibold" style="color: var(--primary);">Isi hasil</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $peserta->links() }}</div>
        @endif
    </div>
</x-layouts.app>
