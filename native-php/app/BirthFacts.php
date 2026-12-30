<?php
declare(strict_types=1);

namespace WhatDateTime;

final class BirthFacts
{
    /** @return array{sign:string, symbol:string, element:string, generation:?string, years:?string} */
    public static function forDate(\DateTimeImmutable $birth): array
    {
        // Traditional Western date ranges approximate the sign at a boundary.
        $day = $birth->format('m-d');
        [$sign, $symbol, $element] = match (true) {
            $day < '01-20', $day >= '12-22' => ['Capricorn', '♑', 'Earth'],
            $day < '02-19' => ['Aquarius', '♒', 'Air'],
            $day < '03-21' => ['Pisces', '♓', 'Water'],
            $day < '04-20' => ['Aries', '♈', 'Fire'],
            $day < '05-21' => ['Taurus', '♉', 'Earth'],
            $day < '06-21' => ['Gemini', '♊', 'Air'],
            $day < '07-23' => ['Cancer', '♋', 'Water'],
            $day < '08-23' => ['Leo', '♌', 'Fire'],
            $day < '09-23' => ['Virgo', '♍', 'Earth'],
            $day < '10-23' => ['Libra', '♎', 'Air'],
            $day < '11-22' => ['Scorpio', '♏', 'Water'],
            default => ['Sagittarius', '♐', 'Fire'],
        };

        // Common U.S. cohort labels vary by source. Keep the covered years explicit.
        $year = (int)$birth->format('Y');
        [$generation, $years] = match (true) {
            $year < 1901, $year > 2024 => [null, null],
            $year <= 1927 => ['Greatest Generation', '1901–1927'],
            $year <= 1945 => ['Silent Generation', '1928–1945'],
            $year <= 1964 => ['Baby Boomer', '1946–1964'],
            $year <= 1980 => ['Generation X', '1965–1980'],
            $year <= 1996 => ['Millennial', '1981–1996'],
            $year <= 2012 => ['Generation Z', '1997–2012'],
            default => ['Generation Alpha', '2013–2024'],
        };

        return compact('sign', 'symbol', 'element', 'generation', 'years');
    }
}
