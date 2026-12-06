<?php

namespace App\Support;

/**
 * Brazilian phone numbers in and out of E.164 (`+55...`). One place for the
 * parsing/formatting rules shared by requests, imports and views.
 */
final class BrazilianPhone
{
    /**
     * Normalize a raw phone to E.164. Returns null when the input cannot be a
     * 10/11-digit local number or an already-prefixed one.
     */
    public static function normalize(mixed $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        // Some imported rows carry a leading zero before the area code.
        if (strlen($digits) === 12 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (str_starts_with($digits, '55') && strlen($digits) > 11) {
            return strlen($digits) <= 13 ? '+'.$digits : null;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '+55'.$digits;
        }

        return null;
    }

    /**
     * Render a phone for humans: `(11) 99999-9999`.
     */
    public static function display(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return (string) $phone;
    }

    /**
     * The click-to-chat link, or null when there is no number.
     */
    public static function whatsappUrl(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }
}
