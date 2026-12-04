{{--
    Popup konfirmasi hapus, satu per halaman. Tombol pemicu cukup memberi data-hapus-url (rute DELETE) dan
    data-hapus-nama (teks yang ditampilkan); pengisian dan pembukaan popup diatur resources/js/layout.js.
--}}
<dialog id="dialog-hapus" class="app-dialog" data-area="DLG-1" aria-labelledby="dialog-hapus-judul">
    <form method="POST" id="dialog-hapus-form">
        @csrf
        @method('DELETE')

        <div class="flex items-start gap-3">
            <span class="app-dialog-ikon"><i data-lucide="triangle-alert"></i></span>
            <div>
                <h2 id="dialog-hapus-judul" class="m-0 text-base font-semibold">Hapus data?</h2>
                <p class="mt-2 mb-0 text-sm">
                    <strong id="dialog-hapus-nama"></strong> akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.
                </p>
            </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="rounded border px-4 py-2 text-sm font-semibold" data-tutup-dialog>Batal</button>
            <button type="submit" class="rounded px-4 py-2 text-sm font-semibold text-white" style="background: var(--danger);">Ya, hapus</button>
        </div>
    </form>
</dialog>
