<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
            <section class="relative hidden overflow-hidden border-r border-line bg-surface lg:flex lg:flex-col lg:justify-between">
                <div class="grid-lines absolute inset-0 opacity-70" aria-hidden="true"></div>
                <div class="absolute -left-32 top-1/3 size-[420px] rounded-full bg-brand/10 blur-[120px]" aria-hidden="true"></div>

                <div class="relative z-10 p-10">
                    <img src="{{ asset('logo/taursa-lockup.png') }}" alt="Taursa — If you fail to plan, you plan to fail" class="w-[300px] mix-blend-screen" />
                </div>

                <div class="relative z-10 max-w-xl px-10 pb-12">
                    <p class="mb-5 text-[10px] font-semibold uppercase tracking-[0.24em] text-brand">Private, local-first trading workspace</p>
                    <h1 class="text-[46px] font-semibold leading-[0.98] tracking-[-0.055em] text-ink">
                        Trade the plan,<br />not the impulse.
                    </h1>
                    <p class="mt-6 max-w-md text-sm leading-7 text-muted">
                        If you fail to plan, you plan to fail. Taursa keeps the plan, the intervention and the outcome in one private place, so the next decision starts from evidence instead of memory.
                    </p>

                    <div class="mt-10 grid grid-cols-3 border border-line bg-canvas/50">
                        <div class="border-r border-line p-4">
                            <p class="text-[9px] uppercase tracking-[0.16em] text-faint">Plan</p>
                            <p class="mt-2 text-sm font-medium text-ink">The thesis</p>
                        </div>
                        <div class="border-r border-line p-4">
                            <p class="text-[9px] uppercase tracking-[0.16em] text-faint">Execute</p>
                            <p class="mt-2 text-sm font-medium text-ink">The decision</p>
                        </div>
                        <div class="p-4">
                            <p class="text-[9px] uppercase tracking-[0.16em] text-faint">Review</p>
                            <p class="mt-2 text-sm font-medium text-brand">The evidence</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between border-t border-line px-10 py-5 text-[10px] uppercase tracking-[0.14em] text-faint">
                    <span>Private · Local · Yours</span>
                    <span>v{{ config('app.version') }}</span>
                </div>
            </section>

            <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
                <div class="w-full max-w-[390px]">
                    <div class="mb-10 lg:hidden">
                        <x-ui.brand />
                    </div>

                    {{ $slot }}

                    <div class="mt-8 flex items-center justify-between border-t border-line pt-4 text-[10px] uppercase tracking-[0.14em] text-faint">
                        <span>Private access</span>
                        <span>v{{ config('app.version') }}</span>
                    </div>
                </div>
            </section>
        </div>

        @livewireScripts
    </body>
</html>
