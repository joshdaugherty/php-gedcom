<?php

namespace GedcomTest;

use Gedcom\Parser;
use Gedcom\Parser\Date as DateParser;
use Gedcom\Record\Date as DateRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for {@see \Gedcom\Parser\Date::parseRecord()}, the additive accessor that returns the
 * Date value object (preserving the verbatim payload) instead of the normalized string.
 */
class DateParserTest extends TestCase
{
    /**
     * Build a Parser positioned at a single DATE line.
     *
     * The Parser exposes no public seam for seeding a line buffer (it loads from a file), so
     * the internal state is set by reflection — the only way to unit-test a Component parser
     * against a chosen line without writing a fixture file and parsing it whole.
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

    /**
     * Each GEDCOM 5.5.1 DATE form whose verbatim carries information a normalized `Y-m-d`
     * cannot reconstruct.
     *
     * @return array<string, array{string}>
     */
    public static function verbatimDateProvider(): array
    {
        return [
            'plain date'     => ['12 FEB 1750'],
            'month and year' => ['FEB 1750'],
            'year only'      => ['1750'],
            'dual year'      => ['15 APR 1699/00'],
            'B.C.'           => ['1000 B.C.'],
            'Julian escape'  => ['@#DJULIAN@ 1 FEB 1749'],
            'Hebrew escape'  => ['@#DHEBREW@ 26 TMZ 5742'],
            'French escape'  => ['@#DFRENCH R@ 14 VEND 8'],
            'approximate'    => ['ABT 1850'],
            'range'          => ['BET 1904 AND 1905'],
            'period'         => ['FROM 1904 TO 1905'],
            'interpreted'    => ['INT 1690 (2 days after Easter)'],
        ];
    }

    /**
     * parseRecord() must return the verbatim DATE payload untouched for every form.
     */
    #[DataProvider('verbatimDateProvider')]
    public function testParseRecordPreservesVerbatim(string $verbatim): void
    {
        $date = DateParser::parseRecord($this->parserAtLine('2 DATE ' . $verbatim));

        $this->assertInstanceOf(DateRecord::class, $date);
        $this->assertSame($verbatim, $date->getDate());
    }

    /**
     * parseRecord() returns an object, never parse()'s normalized string/int.
     */
    public function testParseRecordReturnsObject(): void
    {
        $date = DateParser::parseRecord($this->parserAtLine('2 DATE @#DJULIAN@ 1 FEB 1749'));

        $this->assertInstanceOf(DateRecord::class, $date);
    }

    /**
     * No record (an empty/unparseable line) means no date to build, so the result is null.
     */
    public function testParseRecordReturnsNullWithoutATag(): void
    {
        $this->assertNull(DateParser::parseRecord($this->parserAtLine('')));
    }

    /**
     * parse() keeps its existing normalized return — parseRecord() is purely additive, so the
     * legacy path (including the documented string/int inconsistency) is unchanged.
     */
    public function testParseStillReturnsTheNormalizedValue(): void
    {
        $this->assertSame('1750-02-12', DateParser::parse($this->parserAtLine('2 DATE 12 FEB 1750')));
        $this->assertSame('1750-02', DateParser::parse($this->parserAtLine('2 DATE FEB 1750')));
        $this->assertSame(1750, DateParser::parse($this->parserAtLine('2 DATE 1750')));
    }
}
