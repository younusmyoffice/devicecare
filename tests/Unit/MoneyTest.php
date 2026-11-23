<?php

use App\Support\Money;

it('formats paise using Indian digit grouping', function () {
    expect(Money::format(0))->toBe('₹0')
        ->and(Money::format(125000))->toBe('₹1,250')
        ->and(Money::format(12500050))->toBe('₹1,25,000.50')
        ->and(Money::format(12500000))->toBe('₹1,25,000')
        ->and(Money::format(1234567890))->toBe('₹1,23,45,678.90')
        ->and(Money::format(12500000, true))->toBe('₹1,25,000.00');
});

it('parses rupee input into paise', function () {
    expect(Money::toPaise('1,25,000.50'))->toBe(12500050)
        ->and(Money::toPaise('₹499'))->toBe(49900)
        ->and(Money::toPaise(''))->toBe(0);
});

it('groups digits in the Indian lakh/crore pattern', function () {
    expect(Money::group(999))->toBe('999')
        ->and(Money::group(1000))->toBe('1,000')
        ->and(Money::group(100000))->toBe('1,00,000')
        ->and(Money::group(12345678))->toBe('1,23,45,678');
});

it('writes amounts in words for invoices', function () {
    expect(Money::rupeesInWords(12500050))->toBe('One Lakh Twenty Five Thousand Rupees Only');
});
