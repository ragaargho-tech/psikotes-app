{{-- Toast sekejap di kanan atas: hilang sendiri, berhenti saat disentuh kursor (lihat public/js/cfit.js). --}}
@if ($notifikasi)
    <div id="toast-cfit" role="status" aria-live="polite"
         class="fixed right-4 top-20 z-50 flex w-96 max-w-[calc(100vw-2rem)] items-start gap-3 rounded-md bg-white px-4 py-3 text-sm shadow-lg"
         style="border-left: 4px solid {{ $notifikasi['jenis'] === 'success' ? '#16a34a' : '#d97706' }};">
        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full font-bold"
              style="background: {{ $notifikasi['jenis'] === 'success' ? '#f0fdf4' : '#fffbeb' }}; color: {{ $notifikasi['jenis'] === 'success' ? '#16a34a' : '#d97706' }};">{{ $notifikasi['jenis'] === 'success' ? '✓' : '!' }}</span>
        <div class="min-w-0 flex-1">
            <strong class="block">{{ $notifikasi['judul'] }}</strong>
            <p class="m-0 text-gray-600">{{ $notifikasi['teks'] }}</p>
            @if ($notifikasi['hasil'] !== '')
                <p class="m-0 mt-1 text-xs text-gray-500">{{ $notifikasi['hasil'] }}</p>
            @endif
        </div>
        <button type="button" aria-label="Tutup" data-tutup-toast class="flex-none border-0 bg-transparent text-xl leading-none text-gray-400 hover:text-gray-800">×</button>
    </div>
@endif
