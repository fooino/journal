@php
    $sections = [
        'Overview' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'dashboard', 'path' => 'dashboard'],
            ['label' => 'Calendar', 'icon' => 'calendar', 'route' => 'calendar.index', 'path' => 'calendar'],
            ['label' => 'Trades', 'icon' => 'trades', 'route' => 'trades.index', 'path' => 'trades'],
            ['label' => 'Analytics', 'icon' => 'chart', 'route' => 'analytics.index', 'path' => 'analytics'],
            ['label' => 'News timeline', 'icon' => 'clock', 'route' => 'analytics.timeline', 'path' => 'analytics/timeline'],
        ],
        'Library' => [
            ['label' => 'Accounts', 'icon' => 'wallet', 'route' => 'accounts.index', 'path' => 'accounts'],
            ['label' => 'Symbols', 'icon' => 'coins', 'route' => 'symbols.index', 'path' => 'symbols'],
            ['label' => 'Tags', 'icon' => 'tag', 'route' => 'tags.index', 'path' => 'tags'],
        ],
        'Data' => [
            ['label' => 'Import statement', 'icon' => 'upload', 'route' => 'imports.create', 'path' => 'imports'],
            ['label' => 'Trash', 'icon' => 'trash', 'route' => 'trash.index', 'path' => 'trash'],
        ],
    ];
@endphp

<nav class="flex flex-1 flex-col gap-6 overflow-y-auto px-3 py-4">
    @foreach ($sections as $heading => $items)
        <div>
            <p class="mb-2 px-3 text-[9px] font-semibold uppercase tracking-[0.2em] text-muted">{{ $heading }}</p>
            <div class="space-y-0.5">
                @foreach ($items as $item)
                    @php
                        $exists = Route::has($item['route']);
                        $href = $exists ? route($item['route']) : '#';
                        $active = request()->is($item['path'].'*');
                    @endphp
                    <x-ui.nav-link
                        :href="$href"
                        :icon="$item['icon']"
                        :active="$active"
                        :badge="$exists ? null : 'Soon'"
                    >
                        {{ $item['label'] }}
                    </x-ui.nav-link>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="border-t border-line px-3 py-3">
    @php($user = auth()->user())

    <div class="mb-2 flex items-center gap-3 px-2 py-2">
        <span class="flex size-8 shrink-0 items-center justify-center border border-brand/30 bg-brand/10 text-[11px] font-semibold text-brand">
            {{ $user?->initials() ?? 'T' }}
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-[12px] font-medium text-ink">{{ $user?->name ?? 'Taursa' }}</p>
            <p class="truncate text-[10px] text-muted">{{ $user?->email }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="group flex h-9 w-full items-center gap-3 border-l-2 border-transparent px-3 text-[13px] font-medium text-muted transition-colors hover:bg-raised hover:text-negative">
            <x-ui.icon name="log-out" class="size-4 shrink-0 text-muted group-hover:text-negative" />
            <span>Log out</span>
        </button>
    </form>

    <p class="mt-4 px-3 text-[9px] uppercase tracking-[0.16em] text-muted">v{{ config('app.version') }} · Local only</p>
</div>
