@php($user = auth()->user())

<aside class="app-sidebar" id="sidebar" data-area="SDB-1">
    <div class="app-brand" data-area="SDB-2" title="Sistem Rekap Integrasi Kuesioner, Asesmen, Norma, Data, dan Interpretasi">
        <img src="{{ asset('images/srikandi-logo.png') }}" alt="Logo SRIKANDI" class="app-brand-logo" title="Sistem Rekap Integrasi Kuesioner, Asesmen, Norma, Data, dan Interpretasi">
        <span class="app-brand-text" title="Sistem Rekap Integrasi Kuesioner, Asesmen, Norma, Data, dan Interpretasi">SRIKANDI</span>
    </div>

    <ul class="app-nav" data-area="SDB-3">
        @foreach (config('sidebar.groups') as $group)
            @php($items = collect($group['items'])->filter(fn ($item) => empty($item['roles']) || $user->hasAnyRole($item['roles'])))

            @if ($items->isNotEmpty())
                <li class="app-nav-title app-label">{{ $group['title'] }}</li>

                @foreach ($items as $item)
                    <li>
                        @if ($item['route'])
                            <a href="{{ route($item['route']) }}"
                               class="app-nav-link {{ request()->routeIs($item['aktif'] ?? $item['route']) ? 'is-active' : '' }}">
                                <i data-lucide="{{ $item['icon'] }}"></i>
                                <span class="app-label">{{ $item['label'] }}</span>
                            </a>
                        @else
                            <span class="app-nav-link is-disabled" title="Belum dibuat">
                                <i data-lucide="{{ $item['icon'] }}"></i>
                                <span class="app-label">{{ $item['label'] }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            @endif
        @endforeach
    </ul>
</aside>
