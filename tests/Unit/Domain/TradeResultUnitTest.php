<?php

use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Services\DefaultPnlCalculator;
use App\Domain\Services\ExcursionCalculator;
use App\Domain\Services\PlannedRewardRiskCalculator;
use App\Domain\Services\RMultipleCalculator;
use App\Domain\Services\TradeResultCalculator;
use App\Enums\Direction;

function tradeResultCalculator(): TradeResultCalculator
{
    return new TradeResultCalculator(
        pnlCalculator: new DefaultPnlCalculator,
        rMultipleCalculator: new RMultipleCalculator,
        excursionCalculator: new ExcursionCalculator,
    );
}

it('it calculates r multiple and signed excursions for a long', function (): void {
    $result = tradeResultCalculator()->calculate(
        pnl: new PnlInput(
            direction: Direction::Buy,
            entryPrice: '100',
            contractSize: '10',
            conversionRate: '1',
            exits: [new ExitInput(price: '120', lotSize: '1')],
            commission: '0',
            swap: '0',
        ),
        initialRiskAmount: '100',
        initialStopLoss: '90',
        maePrice: '95',
        mfePrice: '130',
    );

    expect($result->pnl->netPnl)->toBe('200')
        ->and($result->rMultiple)->toBe('2')
        ->and($result->maeR)->toBe('-0.5')
        ->and($result->mfeR)->toBe('3');
});

it('it calculates signed excursions for a short', function (): void {
    $result = tradeResultCalculator()->calculate(
        pnl: new PnlInput(
            direction: Direction::Sell,
            entryPrice: '100',
            contractSize: '1',
            conversionRate: '1',
            exits: [new ExitInput(price: '95', lotSize: '1')],
            commission: '0',
            swap: '0',
        ),
        initialRiskAmount: '10',
        initialStopLoss: '110',
        maePrice: '105',
        mfePrice: '90',
    );

    expect($result->maeR)->toBe('-0.5')
        ->and($result->mfeR)->toBe('1')
        ->and($result->rMultiple)->toBe('0.5');
});

it('it calculates planned reward to risk', function (): void {
    $calculator = new PlannedRewardRiskCalculator;

    expect($calculator->calculate(
        entryPrice: '4020',
        initialStopLoss: '4030',
        takeProfit: '4000',
    ))->toBe('2')
        ->and($calculator->calculate(
            entryPrice: '4020',
            initialStopLoss: '4030',
            takeProfit: null,
        ))->toBeNull();
});
