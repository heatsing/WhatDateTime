<?php
declare(strict_types=1);
namespace WhatDateTime;

use DateTimeImmutable;
use DateTimeZone;

final class ZoneRules
{
    /** The first record is the state at the start. Only an offset change moves a clock. */
    public static function clockRows(DateTimeZone $zone, int $from, int $until): array
    {
        $rows = [];
        foreach ($zone->getTransitions($from, $until) ?: [] as $row) {
            if (!$rows || $row['offset'] !== $previous) $rows[] = $row;
            $previous = $row['offset'];
        }
        return $rows;
    }

    /** Calendar dates are labels. Elapsed time needs two real local midnights. */
    public static function daysUntil(string $start, string $end, string $zone): array
    {
        $days = Calculator::calendarDays($start, $end);
        $a = Calculator::wallTimes($start . 'T00:00', $zone);
        $b = Calculator::wallTimes($end . 'T00:00', $zone);
        $seconds = $a && $b ? abs($b[0]->getTimestamp() - $a[0]->getTimestamp()) : null;
        $n = abs($days);
        $answer = $n . ($n === 1 ? ' calendar day' : ' calendar days') . ($days < 0 ? ' ago' : '');
        $formula = "$start → $end ($zone) = $answer.";
        $rules = 'The start date is day zero. Elapsed hours run from local midnight to local midnight.';
        if ($seconds === null) {
            $rules = 'A local midnight was skipped by a clock change. Only calendar days are available.';
        } elseif (count($a) > 1 || count($b) > 1) {
            $rules .= ' For a repeated midnight, the first occurrence is used.';
        }
        $weeks = intdiv($n, 7);
        $rest = $n % 7;
        return [
            'answer' => $answer, 'formula' => $formula, 'copyText' => $formula,
            'range' => "$start → $end", 'zone' => $zone,
            'calendarDays' => $days, 'elapsedSeconds' => $seconds, 'rules' => $rules,
            'table' => [
                ['Calendar days (absolute)', $n],
                ['Total elapsed hours', $seconds === null ? 'Unavailable' : $seconds / 3600],
                ['24-hour units', $seconds === null ? 'Unavailable' : round($seconds / 86400, 4)],
                ['Complete weeks and days', $weeks . ($weeks === 1 ? ' week, ' : ' weeks, ') . $rest . ($rest === 1 ? ' day' : ' days')],
            ],
        ];
    }
}
