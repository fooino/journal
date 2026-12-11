<?php

use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Services\DefaultPnlCalculator;
use App\Enums\Direction;

it('it calculates a long gold profit after costs', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: '4020',
        contractSize: '100',
        conversionRate: '1',
        exits: [new ExitInput(price: '4030', lotSize: '0.05')],
        commission: '2',
        swap: '-0.5',
    ));

    expect($result->grossPnl)->toBe('50')
        ->and($result->netPnl)->toBe('47.5')
        ->and($result->exitedLots)->toBe('0.05')
        ->and($result->averageExitPrice)->toBe('4030');
});

it('it calculates a short profit and weighted partial exits', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Sell,
        entryPrice: '4020',
        contractSize: '100',
        conversionRate: '1',
        exits: [
            new ExitInput(price: '4030', lotSize: '0.02'),
            new ExitInput(price: '4040', lotSize: '0.03'),
        ],
        commission: '0',
        swap: '0',
    ));

    expect($result->grossPnl)->toBe('-80')
        ->and($result->averageExitPrice)->toBe('4036')
        ->and($result->exitedLots)->toBe('0.05');
});

it('it returns a zero result when there are no exits', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: '100',
        contractSize: '1',
        conversionRate: '1',
        exits: [],
        commission: '1',
        swap: '0',
    ));

    expect(isZero($result->grossPnl))->toBeTrue()
        ->and(isZero($result->netPnl))->toBeTrue()
        ->and($result->averageExitPrice)->toBeNull();
});

it('it converts quote currency profit into account currency', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: '150.000',
        contractSize: '100000',
        conversionRate: '0.0066666667',
        exits: [new ExitInput(price: '151.000', lotSize: '1')],
        commission: '0',
        swap: '0',
    ));

    expect(roundClose($result->grossPnl, 4))->toBe('666.6667');
});
