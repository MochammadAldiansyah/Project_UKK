<?php

declare(strict_types=1);

namespace App\Support;

final class NullIfBlank
{
    public static function value(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string !== '' ? $string : null;
    }
}
