<?php

namespace App\Support;

final class MobileNumber
{
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value) && ! is_int($value)) {
            return $value;
        }

        $digits = mb_convert_kana((string) $value, 'n');
        $digits = strtr($digits, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'), str_split('01234567890123456789')));
        $number = preg_replace('/[\s()\-]+/u', '', $digits);

        if (str_starts_with($number, '00')) {
            return '+'.substr($number, 2);
        }

        if (preg_match('/^05\d{8}$/D', $number)) {
            return '+966'.substr($number, 1);
        }

        return str_starts_with($number, '+') ? $number : '+'.$number;
    }

    public const string PATTERN = 'regex:/^\+[1-9][0-9]{7,14}$/D';
}
