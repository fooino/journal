<?php

use App\Domain\Data\RiskInput;
use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\Services\DefaultRiskCalculator;

it('it calculates the xau example as fifty dollars and half a percent', function (): void {
    $calculator = new DefaultRiskCalculator;

    $result = $calculator->calculate(input: new RiskInput(
        entryPrice: '4020',
        stopLoss: '4030',
        lotSize: '0.05',
        contractSize: '100',
        conversionRate: '1',
        accountBalance: '10000',
    ));

    expect($result->riskPerUnit)->toBe('10')
        ->and($result->riskAmount)->toBe('50')
        ->and($result->riskPercent)->toBe('0.5');
});

it('it applies a quote currency conversion rate', function (): void {
    $calculator = new DefaultRiskCalculator;

    $result = $calculator->calculate(input: new RiskInput(
        entryPrice: '1.10000',
        stopLoss: '1.09500',
        lotSize: '0.10',
        contractSize: '100000',
        conversionRate: '1.25',
        accountBalance: '5000',
    ));

    expect($result->riskAmount)->toBe('62.5')
        ->and($result->riskPercent)->toBe('1.25');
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
            entryPrice: $entry,
            stopLoss: $stop,
            lotSize: $lot,
            contractSize: '1',
            conversionRate: '1',
            accountBalance: $balance,
        )))->toThrow(InvalidRiskException::class);
    }
});
