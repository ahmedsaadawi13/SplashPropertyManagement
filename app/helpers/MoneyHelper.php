<?php
// FILE: /app/helpers/MoneyHelper.php

class MoneyHelper {
    protected static $currencySymbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'AUD' => 'A$',
        'CAD' => 'C$',
        'CHF' => 'CHF',
        'CNY' => '¥',
        'INR' => '₹',
        'AED' => 'د.إ'
    ];

    public static function format($amount, $currency = 'USD', $decimals = 2) {
        $symbol = self::$currencySymbols[$currency] ?? $currency . ' ';
        $formattedAmount = number_format((float) $amount, $decimals, '.', ',');
        return $symbol . $formattedAmount;
    }

    public static function formatWithoutSymbol($amount, $decimals = 2) {
        return number_format((float) $amount, $decimals, '.', ',');
    }

    public static function parse($formattedAmount) {
        $amount = preg_replace('/[^0-9.-]/', '', $formattedAmount);
        return (float) $amount;
    }

    public static function add($amount1, $amount2) {
        return bcadd($amount1, $amount2, 2);
    }

    public static function subtract($amount1, $amount2) {
        return bcsub($amount1, $amount2, 2);
    }

    public static function multiply($amount, $multiplier) {
        return bcmul($amount, $multiplier, 2);
    }

    public static function divide($amount, $divisor) {
        if ($divisor == 0) {
            return 0;
        }
        return bcdiv($amount, $divisor, 2);
    }

    public static function calculatePercentage($amount, $percentage) {
        return bcmul($amount, bcdiv($percentage, 100, 4), 2);
    }

    public static function isPositive($amount) {
        return bccomp($amount, 0, 2) > 0;
    }

    public static function isNegative($amount) {
        return bccomp($amount, 0, 2) < 0;
    }

    public static function isZero($amount) {
        return bccomp($amount, 0, 2) === 0;
    }

    public static function compare($amount1, $amount2) {
        return bccomp($amount1, $amount2, 2);
    }

    public static function abs($amount) {
        return bccomp($amount, 0, 2) < 0 ? bcmul($amount, -1, 2) : $amount;
    }

    public static function sum($amounts) {
        $total = '0.00';
        foreach ($amounts as $amount) {
            $total = bcadd($total, $amount, 2);
        }
        return $total;
    }
}
