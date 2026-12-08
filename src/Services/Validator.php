<?php
// src/Services/Validator.php

class Validator
{
    /** Date stricte YYYY-MM-DD, calendrier valide (refuse 2026-02-31 et le "\n" final). */
    public static function isDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    /** Heure HH:MM (00:00 à 23:59). */
    public static function isTime(mixed $value): bool
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d\z/', $value) === 1;
    }
}
