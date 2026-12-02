@php($user = auth()->user())

<header class="app-topbar">
    <button type="button" class="app-icon-btn" id="sidebar-toggle" aria-label="Buka atau ciutkan menu">
        <i data-lucide="menu"></i>
    </button>

    <label class="app-search">
        <i data-lucide="search"></i>
        <input type="search" placeholder="Cari…" aria-label="Cari">
    </label>

    <div class="flex-1"></div>

    <button type="button" class="app-icon-btn" id="fullscreen-toggle" aria-label="Layar penuh">
        <i data-lucide="maximize"></i>
    </button>

    <div class="app-dropdown">
        <button type="button" class="app-icon-btn" data-dropdown-toggle aria-label="Notifikasi">
            <i data-lucide="bell"></i>
        </button>
        <div class="app-dropdown-menu w-72">
            <h4>Notifikasi</h4>
            <p class="app-muted m-0 p-4">Belum ada notifikasi.</p>
        </div>
    </div>

    <button type="button" class="app-icon-btn" id="theme-toggle" aria-label="Ganti tema terang atau gelap">
        <span class="theme-icon-light"><i data-lucide="moon"></i></span>
        <span class="theme-icon-dark"><i data-lucide="sun"></i></span>
    </button>

    <div class="app-dropdown">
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
            <a href="{{ route('profile.edit') }}">Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="app-danger">Keluar</button>
            </form>
        </div>
    </div>
</header>
