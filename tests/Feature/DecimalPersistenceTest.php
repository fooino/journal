<?php

declare(strict_types=1);

use App\Domain\ValueObjects\Decimal;
use App\Models\Trade;

test('decimal columns keep ten decimals through a mysql round trip', function (): void {
    $trade = Trade::factory()->create([
        'entry_price'       => '4020.1234567890',
        'initial_stop_loss' => '4010.9876543210',
        'lot_size'          => '0.1234567890',
        'risk_percent'      => '1.23457',
    ]);

    $fresh = Trade::query()->findOrFail($trade->id);

    expect($fresh->entry_price)->toBeInstanceOf(Decimal::class)
        ->and($fresh->entry_price->toStorage())->toBe('4020.1234567890')
        ->and($fresh->initial_stop_loss?->toStorage())->toBe('4010.9876543210')
        ->and($fresh->lot_size->toStorage())->toBe('0.1234567890')
        ->and($fresh->risk_percent?->toStorage(scale: 5))->toBe('1.23457');
});
