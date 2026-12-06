<?php
declare(strict_types=1);

namespace App\Helpers;

use DomainException;

/** All money is stored as integer minor units (paise). */
final class Money
{
    public static function toMinor(string $amount): int
    {
        $amount = trim($amount);
        if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $amount)) {
            throw new DomainException('Enter a valid amount, for example 150 or 150.50.');
        }
        [$rupees, $paise] = array_pad(explode('.', $amount, 2), 2, '0');
        return (int) $rupees * 100 + (int) str_pad($paise, 2, '0');
    }

    public static function format(int $minor): string
    {
        return '₹' . number_format($minor / 100, 2);
    }
}
