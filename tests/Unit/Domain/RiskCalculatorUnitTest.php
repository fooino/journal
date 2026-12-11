<?php

declare(strict_types=1);

use App\Domain\Data\RiskInput;
use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\Services\DefaultRiskCalculator;
use App\Domain\ValueObjects\Decimal;

it('it calculates the xau example as fifty dollars and half a percent', function (): void {
    $calculator = new DefaultRiskCalculator;

    $result = $calculator->calculate(input: new RiskInput(
        entryPrice: Decimal::from(value: '4020'),
        stopLoss: Decimal::from(value: '4030'),
        lotSize: Decimal::from(value: '0.05'),
        contractSize: Decimal::from(value: '100'),
        conversionRate: Decimal::from(value: '1'),
        accountBalance: Decimal::from(value: '10000'),
    ));

    expect($result->riskPerUnit->value())->toBe('10')
        ->and($result->riskAmount->value())->toBe('50')
        ->and($result->riskPercent->value())->toBe('0.5');
});

it('it applies a quote currency conversion rate', function (): void {
    $calculator = new DefaultRiskCalculator;

    $result = $calculator->calculate(input: new RiskInput(
        entryPrice: Decimal::from(value: '1.10000'),
        stopLoss: Decimal::from(value: '1.09500'),
        lotSize: Decimal::from(value: '0.10'),
        contractSize: Decimal::from(value: '100000'),
        conversionRate: Decimal::from(value: '1.25'),
        accountBalance: Decimal::from(value: '5000'),
    ));

    expect($result->riskAmount->value())->toBe('62.5')
        ->and($result->riskPercent->value())->toBe('1.25');
});

it('it rejects a risk plan that can not be sized', function (): void {
    $plans = [
        ['100', '100', '1', '1000'],
        ['100', '90', '1', '0'],
        ['100', '90', '0', '1000'],
    ];

    foreach ($plans as [$entry, $stop, $lot, $balance]) {
        $calculator = new DefaultRiskCalculator;

        expect(fn() => $calculator->calculate(input: new RiskInput(
            entryPrice: Decimal::from(value: $entry),
            stopLoss: Decimal::from(value: $stop),
            lotSize: Decimal::from(value: $lot),
            contractSize: Decimal::from(value: '1'),
            conversionRate: Decimal::from(value: '1'),
            accountBalance: Decimal::from(value: $balance),
        )))->toThrow(InvalidRiskException::class);
    }
});
