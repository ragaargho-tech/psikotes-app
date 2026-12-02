@php($user = auth()->user())

<aside class="app-sidebar" id="sidebar">
    <div class="app-brand">
        <span class="app-brand-mark">P</span>
        <span class="app-brand-text">PANEL</span>
    </div>

    <ul class="app-nav">
        @foreach (config('sidebar.groups') as $group)
            @php($items = collect($group['items'])->filter(fn ($item) => empty($item['roles']) || $user->hasAnyRole($item['roles'])))

            @if ($items->isNotEmpty())
                <li class="app-nav-title app-label">{{ $group['title'] }}</li>

                @foreach ($items as $item)
                    <li>
                        @if ($item['route'])
                            <a href="{{ route($item['route']) }}"
                               class="app-nav-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}">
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
