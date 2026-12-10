<?php

declare(strict_types=1);

namespace App\Support\Accounts;

use App\Models\Account;

final class SelectedAccount
{
    public const string SESSION_KEY = 'taursa.selected_account_id';

    private ?Account $resolved = null;

    private bool $loaded = false;

    public function id(): ?int
    {
        return $this->account()?->id;
    }

    public function account(): ?Account
    {
        if ($this->loaded) {
            return $this->resolved;
        }

        $this->loaded = true;
        $id = session(self::SESSION_KEY);

        if (is_numeric($id)) {
            $this->resolved = Account::query()->where('is_archived', false)->find((int) $id);
        }

        if ($this->resolved === null) {
            $this->resolved = Account::query()
                ->where('is_archived', false)
                ->orderedByPriority()
                ->first();

            if ($this->resolved !== null) {
                session([self::SESSION_KEY => $this->resolved->id]);
            }
        }

        return $this->resolved;
    }

    public function set(Account|int $account): void
    {
        $this->resolved = $account instanceof Account ? $account : Account::query()->findOrFail($account);
        $this->loaded = true;
        session([self::SESSION_KEY => $this->resolved->id]);
    }

    public function forget(): void
    {
        $this->resolved = null;
        $this->loaded = true;
        session()->forget(self::SESSION_KEY);
    }
}
