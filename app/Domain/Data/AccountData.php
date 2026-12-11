<?php

namespace App\Domain\Data;

use App\Enums\AccountType;

final readonly class AccountData
{
    public function __construct(
        public string $name,
        public ?string $firmName,
        public string $clientId,
        public AccountType $type,
        public string $balance,
        public ?string $dailyMaxDrawdownPercent = null,
        public ?string $maxDrawdownPercent = null,
        public ?string $targetPercent = null,
    ) {}
}
