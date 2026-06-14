<?php

namespace GedcomTest;

use Gedcom\Parser;
use Gedcom\Parser\Date as DateParser;
use Gedcom\Record\Date as DateRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the decision-free DATE misparse fixes: a leading calendar escape no longer drops the
 * day, and an INT date's year is read instead of returning 0. The fixes live in
 * {@see \Gedcom\Record\Date}'s extraction (which {@see \Gedcom\Parser\Date::parse()} formats), and
 * leave the maintainer-decision cases (B.C. encoding, range/period collapse, non-Gregorian
 * conversion) unchanged.
 */
class DateMisparseTest extends TestCase
{
    /**
     * Build a Parser positioned at a single DATE line (no public seam for a line buffer, so the
     * internal state is set by reflection).
     */
    private function parserAtLine(string $line): Parser
    {
        $parser = new Parser();
        $ref = new \ReflectionObject($parser);

        $buffer = $ref->getProperty('lineBuffer');
        $buffer->setAccessible(true);
        $buffer->setValue($parser, [$line]);

        $current = $ref->getProperty('currentLine');
        $current->setAccessible(true);
        $current->setValue($parser, 0);

        return $parser;
    }

    private function parseNormalized(string $verbatim): string|int|null
    {
        return DateParser::parse($this->parserAtLine('2 DATE ' . $verbatim));
    }

    /**
     * The decision-free fixes: the escaped-calendar day is recovered, and the INT date's year is
     * read instead of 0. (A bare phrase no longer fabricates a year from the phrase text.)
     *
     * @return array<string, array{string, string|int}>
     */
    public static function fixedProvider(): array
    {
        return [
            'Julian escape recovers the day'    => ['@#DJULIAN@ 1 FEB 1749', '1749-02-01'],
            'Gregorian escape recovers the day' => ['@#DGREGORIAN@ 12 FEB 1750', '1750-02-12'],
            'interpreted date keeps its year'   => ['INT 1690 (2 days after Easter)', 1690],
            'bare phrase is not a date'         => ['(blessed in 1690)', 0],
        ];
    }

    /**
     * The maintainer-decision cases are deliberately left as-is by this change.
     *
     * @return array<string, array{string, string|int}>
     */
    public static function deferredProvider(): array
    {
        return [
            'B.C. (era encoding)'         => ['1000 B.C.', 0],
            'range (collapse decision)'   => ['BET 1904 AND 1905', 1905],
            'period (collapse decision)'  => ['FROM 1904 TO 1905', 1905],
            'Hebrew (non-Gregorian)'      => ['@#DHEBREW@ 26 TMZ 5742', 5742],
            'French (non-Gregorian)'      => ['@#DFRENCH R@ 14 VEND 8', 8],
        ];
    }

    /**
     * Plain forms must be unaffected by the cleaning.
     *
     * @return array<string, array{string, string|int}>
     */
    public static function regressionProvider(): array
    {
        return [
            'full date'      => ['12 FEB 1750', '1750-02-12'],
            'month and year' => ['FEB 1750', '1750-02'],
            'year only'      => ['1750', 1750],
            'dual year'      => ['15 APR 1699/00', '1699-04-15'],
            'approximate'    => ['ABT 1850', 1850],
            'day and month'  => ['5 JUN', 0],
        ];
    }

    #[DataProvider('fixedProvider')]
    public function testDecisionFreeFixes(string $verbatim, string|int $expected): void
    {
        $this->assertSame($expected, $this->parseNormalized($verbatim));
    }

    #[DataProvider('deferredProvider')]
    public function testMaintainerDecisionCasesUnchanged(string $verbatim, string|int $expected): void
    {
        $this->assertSame($expected, $this->parseNormalized($verbatim));
    }

    #[DataProvider('regressionProvider')]
    public function testPlainFormsUnaffected(string $verbatim, string|int $expected): void
    {
        $this->assertSame($expected, $this->parseNormalized($verbatim));
    }

    /**
     * The cleaning is for component extraction only — the verbatim payload (getDate()) is untouched.
     */
    public function testVerbatimPayloadIsUntouched(): void
    {
        $date = new DateRecord();
        $date->setDate('@#DJULIAN@ 1 FEB 1749');

        $this->assertSame('@#DJULIAN@ 1 FEB 1749', $date->getDate());
        $this->assertSame(1, $date->getDay());
        $this->assertSame(2, $date->getMonth());
        $this->assertSame(1749, $date->getYear());
    }
}
