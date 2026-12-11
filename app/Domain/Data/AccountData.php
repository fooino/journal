<?php

namespace App\Domain\Data;

use App\Enums\AccountType;

final readonly class AccountData
{
    public function __construct(
        public string $name,
        public string|null $firmName,
        public string $clientId,
        public AccountType $type,
        public string $balance,
        public string|null $dailyMaxDrawdownPercent = null,
        public string|null $maxDrawdownPercent = null,
        public string|null $targetPercent = null,
    ) {}
}
