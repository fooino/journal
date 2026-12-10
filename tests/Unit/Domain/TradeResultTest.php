<?php

declare(strict_types=1);

use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Services\DefaultPnlCalculator;
use App\Domain\Services\ExcursionCalculator;
use App\Domain\Services\PlannedRewardRiskCalculator;
use App\Domain\Services\RMultipleCalculator;
use App\Domain\Services\TradeResultCalculator;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

function tradeResultCalculator(): TradeResultCalculator
{
    return new TradeResultCalculator(
        pnlCalculator: new DefaultPnlCalculator,
        rMultipleCalculator: new RMultipleCalculator,
        excursionCalculator: new ExcursionCalculator,
    );
}

test('it calculates r multiple and signed excursions for a long', function (): void {
    $result = tradeResultCalculator()->calculate(
        pnl: new PnlInput(
            direction: Direction::Buy,
            entryPrice: Decimal::from(value: '100'),
            contractSize: Decimal::from(value: '10'),
            conversionRate: Decimal::from(value: '1'),
            exits: [new ExitInput(price: Decimal::from(value: '120'), lotSize: Decimal::from(value: '1'))],
            commission: Decimal::from(value: '0'),
            swap: Decimal::from(value: '0'),
        ),
        initialRiskAmount: Decimal::from(value: '100'),
        initialStopLoss: Decimal::from(value: '90'),
        maePrice: Decimal::from(value: '95'),
        mfePrice: Decimal::from(value: '130'),
    );

    expect($result->pnl->netPnl->value())->toBe('200')
        ->and($result->rMultiple?->value())->toBe('2')
        ->and($result->maeR?->value())->toBe('-0.5')
        ->and($result->mfeR?->value())->toBe('3');
});

test('it calculates signed excursions for a short', function (): void {
    $result = tradeResultCalculator()->calculate(
        pnl: new PnlInput(
            direction: Direction::Sell,
            entryPrice: Decimal::from(value: '100'),
            contractSize: Decimal::from(value: '1'),
            conversionRate: Decimal::from(value: '1'),
            exits: [new ExitInput(price: Decimal::from(value: '95'), lotSize: Decimal::from(value: '1'))],
            commission: Decimal::from(value: '0'),
            swap: Decimal::from(value: '0'),
        ),
        initialRiskAmount: Decimal::from(value: '10'),
        initialStopLoss: Decimal::from(value: '110'),
        maePrice: Decimal::from(value: '105'),
        mfePrice: Decimal::from(value: '90'),
    );

    expect($result->maeR?->value())->toBe('-0.5')
        ->and($result->mfeR?->value())->toBe('1')
        ->and($result->rMultiple?->value())->toBe('0.5');
});

test('it calculates planned reward to risk', function (): void {
    $calculator = new PlannedRewardRiskCalculator;

    expect($calculator->calculate(
        entryPrice: Decimal::from(value: '4020'),
        initialStopLoss: Decimal::from(value: '4030'),
        takeProfit: Decimal::from(value: '4000'),
    )?->value())->toBe('2')
        ->and($calculator->calculate(
            entryPrice: Decimal::from(value: '4020'),
            initialStopLoss: Decimal::from(value: '4030'),
            takeProfit: null,
        ))->toBeNull();
});
