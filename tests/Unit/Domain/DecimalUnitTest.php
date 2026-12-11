<?php

declare(strict_types=1);

use App\Domain\Exceptions\InvalidDecimalException;
use App\Domain\ValueObjects\Decimal;
use Fooino\Core\Facades\Math;

it('it normalizes numeric input without losing precision', function (): void {
    expect(Decimal::from(value: '000123.4500')->value())->toBe('123.45')
        ->and(Decimal::from(value: '+7')->value())->toBe('7')
        ->and(Decimal::from(value: '1.5e3')->value())->toBe('1500')
        ->and(Decimal::from(value: '.5')->value())->toBe('0.5')
        ->and(Decimal::from(value: '1.')->value())->toBe('1');
});

it('it performs exact arithmetic beyond native float precision', function (): void {
    $large = Decimal::from(value: '1234567891234567889999999.000000000011');

    expect($large->add(Decimal::from(value: '0.000000000009'))->value())
        ->toBe('1234567891234567889999999.00000000002')
        ->and($large->multiply(Decimal::from(value: '2'))->value())
        ->toBe('2469135782469135779999998.000000000022');
});

it('it rounds only when explicitly asked', function (): void {
    $value = Decimal::from(value: '1.005');

    expect($value->roundTo(precision: 2)->value())->toBe('1.01')
        ->and($value->format(precision: 2))->toBe('1.01')
        ->and($value->toStorage(scale: 2))->toBe('1.01');
});

it('it stores exactly the requested database scale', function (): void {
    expect(Decimal::from(value: '1234567890.1234567890123')->toStorage(scale: 10))
        ->toBe('1234567890.1234567890')
        ->and(Decimal::from(value: '0.5')->toStorage(scale: 5))
        ->toBe('0.50000')
        ->and(Decimal::from(value: '-0')->toStorage(scale: 10))
        ->toBe('0.0000000000');
});

it('it divides with the bcmath scale and truncates only for storage', function (): void {
    $third = Decimal::from(value: '1')->divide(Decimal::from(value: '3'));

    expect($third->value())->toBe(Math::divide(['1', '3']))
        ->and($third->toStorage(scale: 10))->toBe('0.3333333333');
});

it('it compares and classifies values', function (): void {
    $small = Decimal::from(value: '1.11');
    $large = Decimal::from(value: '1.112');

    expect($small->lessThan($large))->toBeTrue()
        ->and($large->greaterThan($small))->toBeTrue()
        ->and($small->equals(Decimal::from(value: '1.1100')))->toBeTrue()
        ->and(Decimal::from(value: '0')->isZero())->toBeTrue()
        ->and(Decimal::from(value: '-2')->isNegative())->toBeTrue()
        ->and(Decimal::from(value: '2')->absolute()->value())->toBe('2');
});

it('it formats with thousands separators without floats', function (): void {
    expect(Decimal::from(value: '1234567.891')->format(precision: 2))
        ->toBe('1,234,567.89')
        ->and(Decimal::from(value: '-0.005')->format(precision: 2))
        ->toBe('-0.01')
        ->and(Decimal::from(value: '50.00')->formatTrimmed())
        ->toBe('50');
});

it('it rejects invalid decimal input', function (): void {
    foreach (['', 'abc', '1,2,3', '1.2.3', 'INF', 'NAN', '0x10'] as $value) {
        expect(static fn() => Decimal::from(value: $value))
            ->toThrow(InvalidDecimalException::class);
    }
});

it('it rejects division by zero', function (): void {
    Decimal::from(value: '1')->divide(Decimal::from(value: '0'));
})->throws(InvalidDecimalException::class);
