<?php

/**
 * php-gedcom.
 *
 * php-gedcom is a library for parsing, manipulating, importing and exporting
 * GEDCOM 5.5 files in PHP 5.3+.
 *
 * @author          Kristopher Wilson <kristopherwilson@gmail.com>
 * @copyright       Copyright (c) 2010-2013, Kristopher Wilson
 * @license         MIT
 *
 * @link            http://github.com/mrkrstphr/php-gedcom
 */

namespace Gedcom\Parser;

class Date extends \Gedcom\Parser\Component
{
    public static function parse(\Gedcom\Parser $parser)
    {
        $record = $parser->getCurrentLineRecord();

        if (isset($record[1])) {
            $dat = new \Gedcom\Record\Date();
            if (!empty($record[2])) {
                $dat->setDate($record[2]);
            }
        } else {
            return null;
        }

        if ($dat->getYear() && $dat->getMonth() && $dat->getDay()) {
            return $dat->getYear().'-'.substr("0{$dat->getMonth()}", -2).'-'.substr("0{$dat->getDay()}", -2);
        }

        if ($dat->getYear() && $dat->getMonth()) {
            return $dat->getYear().'-'.substr("0{$dat->getMonth()}", -2);
        }

        return $dat->getYear();
    }

    /**
     * Parse the current DATE line into the {@see \Gedcom\Record\Date} value object the
     * parser already builds, preserving the verbatim payload via
     * {@see \Gedcom\Record\Date::getDate()}.
     *
     * Where {@see self::parse()} reduces the date to a normalized `Y-m-d` / `Y-m` / year
     * and discards the original string, this returns the object itself, so callers can read
     * the verbatim payload (the calendar escape, Old-Style dual date, range, period, and
     * phrase forms a normalized value cannot reconstruct) and/or the structured accessors,
     * and always get a single object instead of `parse()`'s `string|int|null`.
     *
     * Additive and non-breaking: {@see self::parse()} is unchanged, so existing callers see
     * the same return as before.
     *
     * @return \Gedcom\Record\Date|null the date object, or null when the current line has no tag
     */
    public static function parseRecord(\Gedcom\Parser $parser): ?\Gedcom\Record\Date
    {
        $record = $parser->getCurrentLineRecord();

        if (!isset($record[1])) {
            return null;
        }

        $dat = new \Gedcom\Record\Date();
        if (!empty($record[2])) {
            $dat->setDate($record[2]);
        }

        return $dat;
    }
}
