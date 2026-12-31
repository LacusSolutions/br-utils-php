<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Legacy\Utils;

trait CpfValidator
{
    protected function isValid(string $cpfString): bool
    {
        $digits = preg_replace('/\D/', '', $cpfString);

        if (!is_string($digits) || strlen($digits) !== 11) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $digits[$index] * (($position + 1) - $index);
            }

            $digit = ($sum * 10) % 11;
            $digit = $digit === 10 ? 0 : $digit;

            if ((int) $digits[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
