<?php

namespace App\Support;

final class Validation
{
    public static function id(mixed $value): bool
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value)))
            && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public static function text(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && !str_contains($value, "\0")
            && self::storedText($value);
    }

    // Les routes historiques stockent htmlentities(), pas le texte brut.
    public static function storedText(mixed $value, bool $encoded = true): bool
    {
        return is_string($value) && !str_contains($value, "\0") && preg_match('//u', $value) === 1
            && preg_match_all('/./us', $encoded ? htmlentities($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $value) <= 255;
    }

    public static function message(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && !str_contains($value, "\0")
            && preg_match('//u', $value) === 1 && strlen($value) <= 65535;
    }

    public static function newPassword(mixed $value): bool
    {
        return is_string($value) && strlen($value) <= 72 && !str_contains($value, "\0")
            && preg_match('//u', $value) === 1 && preg_match_all('/./us', $value) >= 15;
    }

    public static function email(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function existingPassword(mixed $value): bool
    {
        return is_string($value) && $value !== '' && !str_contains($value, "\0");
    }

    public static function visibility(mixed $value): bool
    {
        return in_array($value, ['prive', 'limite', 'public'], true);
    }

    public static function resetToken(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) === 1;
    }

    public static function httpUrl(mixed $url): bool
    {
        if (!is_string($url) || trim($url) === '') {
            return false;
        }

        $url = trim($url);
        $parts = parse_url($url);
        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
