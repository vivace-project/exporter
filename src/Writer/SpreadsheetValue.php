<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Vivace\Exporter\Writer;

use Vivace\Exporter\Exception\InvalidDataFormatException;

/**
 * Decides the type of a spreadsheet cell, the same for every XLSX and ODS writer and every library.
 *
 * @internal
 */
final class SpreadsheetValue
{
    /**
     * The most characters a cell of a spreadsheet application holds.
     */
    public const MAX_TEXT_LENGTH = 32767;

    /**
     * Returns the value of the cell:
     *
     * - null for an empty cell, from null or an empty string;
     * - a boolean, an integer or a float for a cell of that type; NAN, INF and -INF, which spreadsheets
     *   cannot store as numbers, become the texts "NAN", "INF" and "-INF";
     * - a \DateTimeInterface for a date cell, from a \DateTimeInterface or a string in the RFC 1123 format
     *   (the default date format of DoctrineORMQuerySourceIterator);
     * - a string for a text cell, from any other string or a \Stringable, cut to MAX_TEXT_LENGTH characters.
     *
     * @throws InvalidDataFormatException for an array or an object that is neither a date nor a \Stringable
     */
    public static function normalize(mixed $value): bool|int|float|string|\DateTimeInterface|null
    {
        if ('' === $value) {
            return null;
        }

        if (null === $value || \is_bool($value) || \is_int($value)) {
            return $value;
        }

        if (\is_float($value)) {
            return match (true) {
                is_nan($value) => 'NAN',
                is_infinite($value) => $value > 0 ? 'INF' : '-INF',
                default => $value,
            };
        }

        if ($value instanceof \DateTimeInterface) {
            return $value;
        }

        if (\is_string($value)) {
            return self::dateTime($value) ?? self::text($value);
        }

        if ($value instanceof \Stringable) {
            return self::text((string) $value);
        }

        throw new InvalidDataFormatException(\sprintf(
            'A value of a spreadsheet must be a scalar, a date, a Stringable or null, %s given.',
            get_debug_type($value)
        ));
    }

    /**
     * Cuts a text to MAX_TEXT_LENGTH characters, as PhpSpreadsheet does: a spreadsheet application
     * does not hold more in a cell.
     */
    public static function text(string $text): string
    {
        // a text of at most MAX_TEXT_LENGTH bytes has at most MAX_TEXT_LENGTH characters
        if (\strlen($text) <= self::MAX_TEXT_LENGTH) {
            return $text;
        }

        if (1 === preg_match('/\A.{0,'.self::MAX_TEXT_LENGTH.'}/su', $text, $match)) {
            return $match[0];
        }

        // not valid UTF-8, so there are no characters to count
        return substr($text, 0, self::MAX_TEXT_LENGTH);
    }

    private static function dateTime(string $value): ?\DateTimeImmutable
    {
        // "Sun, 06 Dec 2026 14:30:00 +0100": a cheap check before the parser, most texts are no dates
        if (31 !== \strlen($value) || ',' !== $value[3]) {
            return null;
        }

        $dateTime = \DateTimeImmutable::createFromFormat(\DateTimeInterface::RFC1123, $value);

        return false === $dateTime ? null : $dateTime;
    }
}
