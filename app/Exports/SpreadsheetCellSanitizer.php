<?php

namespace App\Exports;

class SpreadsheetCellSanitizer
{
    public static function safe(mixed $value): mixed
    {
        if (!is_string($value) || is_numeric($value)) {
            return $value;
        }

        return preg_match('/^[\x00-\x20\xEF\xBB\xBF]*[=+\-@]/', $value)
            ? "'" . $value
            : $value;
    }
}
