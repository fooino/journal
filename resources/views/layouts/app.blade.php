<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div x-data="{ navOpen: false }" class="min-h-screen lg:grid lg:grid-cols-[244px_minmax(0,1fr)]">
            <aside class="hidden min-h-screen flex-col border-r border-line bg-surface lg:flex">
                <div class="border-b border-line px-5 py-5">
                    <x-ui.brand />
                </div>

                @include('partials.account-switcher')
                @include('partials.navigation')
            </aside>

            <div
                x-cloak
                x-show="navOpen"
                x-transition.opacity
                @click="navOpen = false"
                class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            <aside
                x-cloak
                x-show="navOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="fixed inset-y-0 left-0 z-50 flex w-[280px] flex-col border-r border-line bg-surface lg:hidden"
            >
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <x-ui.brand />
                    <button type="button" class="p-2 text-muted hover:text-ink" @click="navOpen = false" aria-label="Close navigation">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                @include('partials.account-switcher')
                @include('partials.navigation')
            </aside>

            <div class="flex min-h-screen min-w-0 flex-col">
                <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-line bg-canvas/85 px-4 backdrop-blur-md lg:hidden">
                    <button type="button" class="-ml-2 p-2 text-muted hover:text-ink" @click="navOpen = true" aria-label="Open navigation">
                        <x-ui.icon name="menu" class="size-5" />
                    </button>

                    <x-ui.brand compact />

                    <a
                        href="{{ Route::has('trades.create') ? route('trades.create') : '#' }}"
                        class="flex size-9 items-center justify-center border border-brand bg-brand text-white"
                        aria-label="New trade"
                    >
                        <x-ui.icon name="plus" class="size-4" />
                    </a>
                </header>

                <header class="hidden h-14 items-center justify-between border-b border-line px-8 lg:flex xl:px-10">
                    <div class="flex items-center gap-3">
                        <span class="size-1.5 bg-brand"></span>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-muted">Private trading workspace</p>
                        <span class="text-[10px] text-muted">/</span>
                        <p class="text-[10px] uppercase tracking-[0.16em] text-muted">{{ $title ?? 'Overview' }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="tabular text-[10px] uppercase tracking-[0.14em] text-muted">{{ now()->utc()->format('D, M j · H:i') }} UTC</span>
                        <a
                            href="{{ Route::has('trades.create') ? route('trades.create') : '#' }}"
                            class="inline-flex h-8 items-center gap-2 border border-brand bg-brand px-3 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition-colors hover:bg-brand-bright"
                        >
                            <x-ui.icon name="plus" class="size-3.5" />
                            New trade
                        </a>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 pb-24 pt-6 sm:px-6 lg:px-8 lg:pb-10 lg:pt-8 xl:px-10">
                    {{ $slot }}
                </main>

                <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md lg:hidden">
                    <div class="grid h-14 grid-cols-4">
                        @foreach ([
                            ['label' => 'Home', 'icon' => 'home', 'path' => 'dashboard', 'route' => 'dashboard'],
                            ['label' => 'Trades', 'icon' => 'trades', 'path' => 'trades', 'route' => 'trades.index'],
                            ['label' => 'Analytics', 'icon' => 'chart', 'path' => 'analytics', 'route' => 'analytics.index'],
                        ] as $item)
                            <a
                                href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                                wire:navigate
                                @class([
                                    'flex flex-col items-center justify-center gap-1 text-[9px] font-semibold uppercase tracking-[0.08em]',
                                    'text-brand' => request()->is($item['path'].'*'),
                                    'text-muted' => ! request()->is($item['path'].'*'),
                                ])
                            >
                                <x-ui.icon :name="$item['icon']" class="size-4" />
                                {{ $item['label'] }}
                            </a>
                        @endforeach

                        <button type="button" class="flex flex-col items-center justify-center gap-1 text-[9px] font-semibold uppercase tracking-[0.08em] text-muted" @click="navOpen = true">
                            <x-ui.icon name="more" class="size-4" />
                            More
                        </button>
                    </div>
                </nav>
            </div>
        </div>

        <div id="toast-region" class="pointer-events-none fixed bottom-20 right-4 z-[60] flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2 lg:bottom-6"></div>
    </body>
</html>
