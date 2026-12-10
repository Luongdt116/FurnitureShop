<?php

namespace Tests\Unit\Support;

use App\Support\CsvSanitizer;
use PHPUnit\Framework\TestCase;

class CsvSanitizerTest extends TestCase
{
    public function test_escape_cell_prefixes_formula_triggers_with_single_quote(): void
    {
        $this->assertSame("'=CMD|' /C calc'!A0", CsvSanitizer::escapeCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+SUM(1,2)", CsvSanitizer::escapeCell('+SUM(1,2)'));
        $this->assertSame("'-100+200", CsvSanitizer::escapeCell('-100+200'));
        $this->assertSame("'@SUM(A1:A5)", CsvSanitizer::escapeCell('@SUM(A1:A5)'));
        $this->assertSame("'  =HYPERLINK(\"http://evil.test\")", CsvSanitizer::escapeCell('  =HYPERLINK("http://evil.test")'));
        $this->assertSame("'\t=1+1", CsvSanitizer::escapeCell("\t=1+1"));
    }

    public function test_escape_cell_preserves_safe_strings_and_numeric_values(): void
    {
        $this->assertSame('Nguyễn Thanh Tùng', CsvSanitizer::escapeCell('Nguyễn Thanh Tùng'));
        $this->assertSame('', CsvSanitizer::escapeCell(''));
        $this->assertSame(12500000, CsvSanitizer::escapeCell(12500000));
        $this->assertSame(98.5, CsvSanitizer::escapeCell(98.5));
    }
}
