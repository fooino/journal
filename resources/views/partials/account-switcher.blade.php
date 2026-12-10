@php
    $switcherAccounts = App\Models\Account::query()
        ->where('is_archived', false)
        ->orderedByPriority()
        ->get(['id', 'name', 'client_id']);
    $switcherSelectedId = app(App\Support\Accounts\SelectedAccount::class)->id();
@endphp

<div class="border-b border-line px-4 py-3">
    <div class="mb-2 flex items-center justify-between gap-2">
        <p class="text-[9px] font-semibold uppercase tracking-[0.18em] text-faint">Working account</p>
        <a href="{{ route('accounts.index') }}" wire:navigate class="text-[9px] uppercase tracking-[0.12em] text-faint hover:text-brand">Manage</a>
    </div>

    @if ($switcherAccounts->isEmpty())
        <a href="{{ route('accounts.create') }}" wire:navigate class="flex h-9 items-center justify-center border border-dashed border-brand/40 text-[11px] font-semibold text-brand hover:bg-brand/10">
            Add an account
        </a>
    @else
        <form method="POST" action="{{ route('accounts.select') }}">
            @csrf
            <select
                name="account_id"
                onchange="this.form.submit()"
                class="h-9 w-full rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-ink focus:border-brand/60 focus:outline-none"
                aria-label="Select working account"
            >
                @foreach ($switcherAccounts as $switcherAccount)
                    <option value="{{ $switcherAccount->id }}" @selected($switcherSelectedId === $switcherAccount->id)>
                        {{ $switcherAccount->name }} · {{ $switcherAccount->client_id }}
                    </option>
                @endforeach
            </select>
        </form>
    @endif
</div>
