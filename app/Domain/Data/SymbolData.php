<?php

namespace App\Domain\Data;

use App\Enums\SymbolType;

final readonly class SymbolData
{
    public function __construct(
        public string $name,
        public string|null $displayName,
        public string|null $icon,
        public SymbolType $type,
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $contractSize,
        public string $pointSize,
        public bool $isActive,
    ) {}
}
