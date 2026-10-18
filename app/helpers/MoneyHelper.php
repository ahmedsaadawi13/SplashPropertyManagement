<?php
// FILE: /app/helpers/MoneyHelper.php
// Arithmetic is done in integer cents so float rounding never leaks into balances
// (and no bcmath extension is required).

class MoneyHelper
{
    protected static $symbols = array(
        'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'CAD' => 'C$', 'AUD' => 'A$',
        'JPY' => '¥', 'INR' => '₹', 'AED' => 'AED ', 'SAR' => 'SAR ', 'EGP' => 'EGP ',
    );

    public static function toCents($amount)
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromCents($cents)
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function add($a, $b)
    {
        return self::fromCents(self::toCents($a) + self::toCents($b));
    }

    public static function subtract($a, $b)
    {
        return self::fromCents(self::toCents($a) - self::toCents($b));
    }

    public static function sum($amounts)
    {
        $cents = 0;
        foreach ($amounts as $a) {
            $cents += self::toCents($a);
        }
        return self::fromCents($cents);
    }

    public static function percentage($amount, $percent)
    {
        return self::fromCents((int) round(self::toCents($amount) * ((float) $percent) / 100));
    }

    public static function compare($a, $b)
    {
        $diff = self::toCents($a) - self::toCents($b);
        return $diff === 0 ? 0 : ($diff > 0 ? 1 : -1);
    }

    public static function format($amount, $currency = 'USD')
    {
        $currency = strtoupper((string) $currency);
        $symbol = isset(self::$symbols[$currency]) ? self::$symbols[$currency] : $currency . ' ';
        $value = (float) $amount;
        $sign = $value < 0 ? '-' : '';
        return $sign . $symbol . number_format(abs($value), 2, '.', ',');
    }

    public static function currencies()
    {
        return array_combine(array_keys(self::$symbols), array_keys(self::$symbols));
    }
}
