@php($user = auth()->user())

<header class="app-topbar" data-area="TOP-1">
    <button type="button" class="app-icon-btn" id="sidebar-toggle" aria-label="Buka atau ciutkan menu" data-area="TOP-2">
        <i data-lucide="menu"></i>
    </button>

    <label class="app-search" data-area="TOP-3">
        <i data-lucide="search"></i>
        <input type="search" placeholder="Cari…" aria-label="Cari">
    </label>

    @php($namaRoute = request()->route()?->getName() ?? '')
    <div class="flex flex-1 justify-center">
        <div class="app-kode-laman" data-area="KODE-LAMAN" title="Kode laman">{{ config('kode_laman')[$namaRoute] ?? ($namaRoute ?: '-') }}</div>
    </div>

    <button type="button" class="app-icon-btn" id="fullscreen-toggle" aria-label="Layar penuh" data-area="TOP-4">
        <i data-lucide="maximize"></i>
    </button>

    <div class="app-dropdown" data-area="TOP-5">
        <button type="button" class="app-icon-btn" data-dropdown-toggle aria-label="Notifikasi">
            <i data-lucide="bell"></i>
        </button>
        <div class="app-dropdown-menu w-72">
            <h4>Notifikasi</h4>
            <p class="app-muted m-0 p-4">Belum ada notifikasi.</p>
        </div>
    </div>

    <button type="button" class="app-icon-btn" id="area-toggle" aria-label="Tampilkan atau sembunyikan kode area layout" aria-pressed="false" title="Kode area layout" data-area="TOP-6">
        <i data-lucide="hash"></i>
    </button>

    <button type="button" class="app-icon-btn" id="theme-toggle" aria-label="Ganti tema terang atau gelap" data-area="TOP-7">
        <span class="theme-icon-light"><i data-lucide="moon"></i></span>
        <span class="theme-icon-dark"><i data-lucide="sun"></i></span>
    </button>

    <div class="app-dropdown" data-area="TOP-8">
        <button type="button" class="app-user" data-dropdown-toggle>
            <span class="app-avatar">{{ $user->initials() }}</span>
            <span class="app-user-name">{{ $user->name }}</span>
            <i data-lucide="chevron-down"></i>
        </button>
        <div class="app-dropdown-menu">
            <h4>
                {{ $user->name }}
                <small>{{ $user->roleLabel() }}</small>
            </h4>
            <div class="app-palet">
                <span class="app-palet-judul">Palet warna</span>
                <form method="POST" action="{{ route('pengaturan.warna.update') }}" class="app-palet-pilihan">
                    @csrf
                    @method('PATCH')
                    @foreach (config('theme_colors.palet') as $kunci => $palet)
                        <button type="submit" name="palet" value="{{ $kunci }}"
                                class="app-palet-lingkaran{{ $user->paletAktif()['aksen'] === $palet['aksen'] ? ' is-aktif' : '' }}"
                                style="--warna: {{ $palet['aksen'] }};"
                                title="{{ $palet['label'] }}" aria-label="Palet {{ $palet['label'] }}"
                                aria-pressed="{{ $user->paletAktif()['aksen'] === $palet['aksen'] ? 'true' : 'false' }}"></button>
                    @endforeach
                </form>
            </div>
            <a href="{{ route('profile.edit') }}">Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="app-danger">Keluar</button>
            </form>
        </div>
    </div>
</header>
