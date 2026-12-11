<x-layouts::auth :title="__('Sign in')">
    <div class="mb-8">
        <p class="mb-3 text-[10px] font-semibold uppercase tracking-[0.22em] text-brand">Sign in</p>
        <h2 class="text-[30px] font-semibold leading-none tracking-[-0.045em] text-ink">Welcome back.</h2>
        <p class="mt-3 text-sm leading-6 text-muted">Your plan is waiting on this machine. If you fail to plan, you plan to fail.</p>
    </div>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-5">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-5">
            <span class="block font-medium">Sign in failed.</span>
            <span class="mt-0.5 block text-[12px] opacity-80">Check your email and password, then try again.</span>
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <x-ui.input
            name="email"
            type="email"
            label="Email"
            placeholder="you@example.com"
            :value="old('email')"
            autocomplete="email"
            autofocus
            required
        />

        <x-ui.input
            name="password"
            type="password"
            label="Password"
            placeholder="Your password"
            autocomplete="current-password"
            required
        />

        <label class="flex cursor-pointer items-center gap-3 pt-1 text-[12px] text-muted">
            <input
                type="checkbox"
                name="remember"
                value="1"
                @checked(old('remember'))
                class="size-4 rounded-none border border-line bg-canvas text-brand accent-brand focus:ring-brand"
            />
            Keep this session open
        </label>

        <x-ui.button type="submit" size="lg" class="w-full justify-between" icon="arrow-up-right" data-test="login-button">
            <span>Enter Taursa</span>
        </x-ui.button>
    </form>

    <div class="mt-7 flex items-start gap-3 border border-line bg-surface/60 p-4">
        <x-ui.icon name="shield" class="mt-0.5 size-4 shrink-0 text-brand" />
        <p class="text-[11px] leading-5 text-muted">
            Single-user local access. There is no registration, password reset or external account connected to Taursa.
        </p>
    </div>
</x-layouts::auth>
