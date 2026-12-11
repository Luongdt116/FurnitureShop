<?php

namespace App\Support;

final class CsvSanitizer
{
    /** @var list<string> */
    private const DANGEROUS_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Prevent spreadsheet formula injection (CSV Injection) when opening
     * exported files in Microsoft Excel, LibreOffice Calc, or Google Sheets.
     */
    public static function escapeCell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $firstChar = $text[0];
        $trimmed = ltrim($text, " \t\r\n");
        $firstTrimmedChar = $trimmed !== '' ? $trimmed[0] : '';

        if (
            in_array($firstChar, self::DANGEROUS_PREFIXES, true)
            || in_array($firstTrimmedChar, self::DANGEROUS_PREFIXES, true)
        ) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @param  list<mixed>  $row
     * @return list<string|int|float>
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map(
            static fn (mixed $cell): string|int|float => self::escapeCell($cell),
            $row
        );
    }
}
