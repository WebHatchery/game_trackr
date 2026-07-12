<?php

declare(strict_types=1);

namespace App\Models;

final class Money
{
    /**
     * All prices are stored as integer AUD cents; this is the single place
     * they become display strings.
     */
    public static function format(int $cents): string
    {
        return 'A$' . number_format($cents / 100, 2);
    }
}
