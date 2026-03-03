<?php
declare(strict_types=1);

final class Validation
{
    public static function requireString(array $input, string $key, int $maxLen = 255): array
    {
        $val = $input[$key] ?? null;
        if (!is_string($val)) {
            return [null, 'must be a string'];
        }
        $val = trim($val);
        if ($val === '') {
            return [null, 'is required'];
        }
        if (mb_strlen($val) > $maxLen) {
            return [null, "must be at most {$maxLen} characters"];
        }
        return [$val, null];
    }

    public static function requireInt(array $input, string $key, ?int $min = null, ?int $max = null): array
    {
        $val = $input[$key] ?? null;
        if ($val === null || $val === '') {
            return [null, 'is required'];
        }
        if (is_int($val)) {
            $intVal = $val;
        } elseif (is_string($val) && preg_match('/^-?\d+$/', $val) === 1) {
            $intVal = (int)$val;
        } else {
            return [null, 'must be an integer'];
        }

        if ($min !== null && $intVal < $min) {
            return [null, "must be >= {$min}"];
        }
        if ($max !== null && $intVal > $max) {
            return [null, "must be <= {$max}"];
        }
        return [$intVal, null];
    }
}

