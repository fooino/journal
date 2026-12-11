<div class="space-y-6">
    <x-ui.page-header
        title="Analytics"
        eyebrow="Performance"
        description="Read the result, then move through the process: baseline, breakdowns, behavior, timing and advanced risk."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('calendar.index')" icon="calendar">Calendar</x-ui.button>
            <x-ui.button :href="route('accounts.create')" icon="plus">Add account</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.empty-state
        icon="wallet"
        title="Add a trading account first"
        description="Analytics are calculated per account. Create an account, select it under the logo, then close a trade to unlock the report."
    >
        <x-slot:action>
            <x-ui.button :href="route('accounts.create')" icon="plus">Add account</x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
</div>
