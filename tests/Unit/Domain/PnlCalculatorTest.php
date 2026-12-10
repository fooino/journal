<?php

declare(strict_types=1);

use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Services\DefaultPnlCalculator;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

test('it calculates a long gold profit after costs', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: Decimal::from(value: '4020'),
        contractSize: Decimal::from(value: '100'),
        conversionRate: Decimal::from(value: '1'),
        exits: [new ExitInput(price: Decimal::from(value: '4030'), lotSize: Decimal::from(value: '0.05'))],
        commission: Decimal::from(value: '2'),
        swap: Decimal::from(value: '-0.5'),
    ));

    expect($result->grossPnl->value())->toBe('50')
        ->and($result->netPnl->value())->toBe('47.5')
        ->and($result->exitedLots->value())->toBe('0.05')
        ->and($result->averageExitPrice?->value())->toBe('4030');
});

test('it calculates a short profit and weighted partial exits', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Sell,
        entryPrice: Decimal::from(value: '4020'),
        contractSize: Decimal::from(value: '100'),
        conversionRate: Decimal::from(value: '1'),
        exits: [
            new ExitInput(price: Decimal::from(value: '4030'), lotSize: Decimal::from(value: '0.02')),
            new ExitInput(price: Decimal::from(value: '4040'), lotSize: Decimal::from(value: '0.03')),
        ],
        commission: Decimal::from(value: '0'),
        swap: Decimal::from(value: '0'),
    ));

    expect($result->grossPnl->value())->toBe('-80')
        ->and($result->averageExitPrice?->value())->toBe('4036')
        ->and($result->exitedLots->value())->toBe('0.05');
});

test('it returns a zero result when there are no exits', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: Decimal::from(value: '100'),
        contractSize: Decimal::from(value: '1'),
        conversionRate: Decimal::from(value: '1'),
        exits: [],
        commission: Decimal::from(value: '1'),
        swap: Decimal::from(value: '0'),
    ));

    expect($result->grossPnl->isZero())->toBeTrue()
        ->and($result->netPnl->isZero())->toBeTrue()
        ->and($result->averageExitPrice)->toBeNull();
});

test('it converts quote currency profit into account currency', function (): void {
    $calculator = new DefaultPnlCalculator;

    $result = $calculator->calculate(input: new PnlInput(
        direction: Direction::Buy,
        entryPrice: Decimal::from(value: '150.000'),
        contractSize: Decimal::from(value: '100000'),
        conversionRate: Decimal::from(value: '0.0066666667'),
        exits: [new ExitInput(price: Decimal::from(value: '151.000'), lotSize: Decimal::from(value: '1'))],
        commission: Decimal::from(value: '0'),
        swap: Decimal::from(value: '0'),
    ));

    expect($result->grossPnl->toStorage(scale: 4))->toBe('666.6667');
});
