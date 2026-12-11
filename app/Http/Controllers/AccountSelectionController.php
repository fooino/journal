<?php

namespace App\Http\Controllers;

use App\Support\Accounts\SelectedAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final readonly class AccountSelectionController
{
    public function __invoke(Request $request, SelectedAccount $selectedAccount): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => [
                'required',
                'integer',
                Rule::exists(table: 'accounts', column: 'id')
            ],
        ]);

        $selectedAccount->set((int) $validated['account_id']);

        return back();
    }
}
