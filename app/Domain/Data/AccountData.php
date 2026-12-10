<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;

final readonly class AccountData
{
    public function __construct(
        public string $name,
        public ?string $firmName,
        public string $clientId,
        public AccountType $type,
        public Decimal $balance,
        public int $priority = 0,
        public ?Decimal $dailyMaxDrawdownPercent = null,
        public ?Decimal $maxDrawdownPercent = null,
        public ?Decimal $targetPercent = null,
    ) {}
}
