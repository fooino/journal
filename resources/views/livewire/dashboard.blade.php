<div class="space-y-8">
    <x-ui.page-header
        title="Dashboard"
        eyebrow="Overview"
        description="A quiet control room for your trading decisions. The numbers will fill in as you journal."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="Route::has('imports.create') ? route('imports.create') : '#'" icon="upload">
                Import statement
            </x-ui.button>
            <x-ui.button :href="Route::has('trades.create') ? route('trades.create') : '#'" icon="plus">
                New trade
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Accounts" :value="$accountCount" hint="Active accounts" icon="wallet" />
        <x-ui.stat label="Journaled trades" :value="$tradeCount" hint="All statuses" icon="trades" />
        <x-ui.stat label="Open positions" :value="$openTradeCount" hint="Currently live" icon="target" />
        <x-ui.stat label="Journal mode" value="Local" hint="Single user · this machine" icon="database" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="border border-line bg-surface">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Next step</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Set up your journal</h2>
                </div>
                <span class="border border-line px-2 py-1 text-[9px] uppercase tracking-[0.12em] text-faint">Onboarding</span>
            </div>

            <div class="p-5">
                @if ($accountCount === 0)
                    <x-ui.empty-state
                        icon="wallet"
                        title="Add your first trading account"
                        description="Balance, firm and account type are the foundation for risk percentages and your equity curve."
                    >
                        <x-slot:action>
                            <x-ui.button :href="Route::has('accounts.index') ? route('accounts.create') : '#'" icon="plus">
                                Add account
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @elseif ($tradeCount === 0)
                    <x-ui.empty-state
                        icon="book"
                        title="Your account is ready. Journal a trade."
                        description="Capture the plan first, then the management timeline and the result. The analysis starts working immediately."
                    >
                        <x-slot:action>
                            <x-ui.button :href="Route::has('trades.create') ? route('trades.create') : '#'" icon="plus">
                                New trade
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <p class="text-sm leading-6 text-muted">
                        Your journal has data. The full analytics surface — equity curve, R distribution, tag performance and
                        management analysis — is the next build step.
                    </p>
                @endif
            </div>
        </section>

        <section class="border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-faint">Principle</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Process first</h2>
            </div>
            <div class="space-y-4 p-5 text-sm leading-6 text-muted">
                <p>Results are noisy. Decisions are not.</p>
                <p>This journal records what you planned, what you changed while the position was open, and what happened. The reports will look for the link between those decisions and your edge.</p>
                <div class="border-l border-brand/50 pl-4 text-[12px] leading-5 text-faint">
                    “Am I losing because of my strategy, or because of how I manage it?”
                </div>
            </div>
        </section>
    </div>
</div>
