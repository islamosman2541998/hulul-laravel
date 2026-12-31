<?php

namespace App\Support;

/**
 * The phone number fields of the site forms (contact, start a project, jobs, the chat): numbers typed on an
 * Arabic keyboard (٠١٠...) count as the same digits, and a number needs at least 8 digits.
 */
class Phone
{
    /** Validation rule for a phone field, after latinDigits(). */
    public const RULE = 'regex:/^(?=(?:\D*\d){8})[+0-9 ()-]{8,40}$/';

    /** Arabic-Indic and Persian digits, as Latin ones. */
    private const EASTERN_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    public static function latinDigits(mixed $value): mixed
    {
        return is_string($value) ? trim(strtr($value, self::EASTERN_DIGITS)) : $value;
    }
}
