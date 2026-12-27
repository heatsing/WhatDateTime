<?php
declare(strict_types=1);
namespace WhatDateTime;

use DateTimeImmutable;

/** Compute one page on demand. No scheduled rebuilds or writes to WordPress options. */
final class AnnualPair
{
    /** A 09:00 meeting is only one example. The full-year FAQ includes short-lived gaps too. */
    public static function facts(string $source, string $target, int $year): array
    {
        $from = Calculator::zone($source);
        $to = Calculator::zone($target);
        $first = new DateTimeImmutable("$year-01-01 00:00", $from);
        $last = $first->modify('+1 year');
        $start = $first->getTimestamp();
        $end = $last->getTimestamp();
        $cuts = [$start, $end];
        foreach ([$from, $to] as $tz) {
            foreach (ZoneRules::clockRows($tz, $start, $end) as $row) $cuts[] = $row['ts'];
        }
        $cuts = array_values(array_unique($cuts));
        sort($cuts, SORT_NUMERIC);
        $all = $nine = $shifts = [];
        $samples = 0;
        for ($i = 1; $i < count($cuts); ++$i) {
            $instant = $first->setTimestamp($cuts[$i - 1]);
            $offset = $from->getOffset($instant);
            $gap = $to->getOffset($instant) - $offset;
            $all[(int)($gap / 60)] = true;
            // Within one interval both offsets are constant. Work on the source
            // wall-clock axis. A skipped local hour leaves no interval to sample.
            $lo = $cuts[$i - 1] + $offset;
            $hi = $cuts[$i] + $offset;
            for ($midnight = (int)floor($lo / 86400) * 86400; $midnight < $hi; $midnight += 86400) {
                $at = $midnight + 9 * 3600;
                if ($lo <= $at && $at < $hi) {
                    $nine[(int)($gap / 60)] = true;
                    ++$samples;
                }
                // Evaluate both ends of each occupied part of this source date.
                // This also covers differences of a full day or more.
                $early = max($lo, $midnight) - $midnight;
                $late = min($hi, $midnight + 86400) - 1 - $midnight;
                $shifts[(int)floor(($early + $gap) / 86400)] = true;
                $shifts[(int)floor(($late + $gap) / 86400)] = true;
            }
        }
        ksort($nine); ksort($all); ksort($shifts);
        return ['nine' => array_keys($nine), 'all' => array_keys($all),
            'shifts' => array_keys($shifts), 'samples' => $samples];
    }

    private static function meeting(int $minutes): string
    {
        $wall = 540 + $minutes;
        $shift = (int)floor($wall / 1440);
        $time = gmdate($wall % 60 ? 'g:i A' : 'g A', $wall * 60);
        return $time . match ($shift) {
            -1 => ' the previous day', 0 => '', 1 => ' the next day',
            default => ' ' . abs($shift) . ' days ' . ($shift > 0 ? 'later' : 'earlier'),
        };
    }

    private static function offset(int $minutes): string
    {
        $n = abs($minutes);
        if (!$n) return 'the same local time';
        $duration = intdiv($n, 60) . (intdiv($n, 60) === 1 ? ' hour' : ' hours');
        if ($n % 60) $duration = ($n >= 60 ? $duration . ' ' : '') . ($n % 60) . ' minutes';
        return $duration . ($minutes > 0 ? ' ahead' : ' behind');
    }

    public static function refresh(array $page, ?DateTimeImmutable $now = null): array
    {
        if (($page['kind'] ?? '') !== 'timezone') return $page;
        $a = $page['fromCity'];
        $b = $page['toCity'];
        $zone = Calculator::zone($page['fromZone']);
        $year = (int)($now ?? new DateTimeImmutable('now'))->setTimezone($zone)->format('Y');
        $facts = self::facts($page['fromZone'], $page['toZone'], $year);
        $times = implode(' or ', array_map(self::meeting(...), $facts['nine']));
        $answer = "9 AM in $a is $times in $b in $year.";
        $more = count($facts['nine']) > 1
            ? 'Select a meeting date to check both local times and UTC offsets.' : 'Compare local dates and UTC offsets for a different meeting time.';
        // Recognize the generated 9 AM sentence only. Database overrides are merged later.
        $pattern = '~^9 AM in ' . preg_quote($a, '~') . ' is [^.]+ in ' . preg_quote($b, '~') . ' in [0-9]{4}\. (.+)$~uD';
        $generated = preg_match($pattern, $page['description'] ?? '', $match)
            && (in_array($match[1], [
                'The result depends on the date; check clock-change weeks when scheduling.',
                'Both cities share that clock time; convert another date and time.',
                'Select a date to check clock changes.', 'Convert your meeting date and time.',
            ], true) || preg_match('~^At that hour, ' . preg_quote($b, '~')
                . ' is [0-9.]+ hours? (ahead|behind); check your meeting date\.$~uD', $match[1]));
        if (strlen($answer . " " . $more) > 190) $more = "Select a date to compare local times.";
        if ($generated) {
            $page['description'] = $times !== '' && strlen($answer . ' ' . $more) <= 190
                ? $answer . ' ' . $more
                : "Convert $a time to $b time in $year. Select a local date to compare clock times, UTC offsets and calendar dates.";
        }
        $gap = $facts['all'];
        if ($gap === [0]) {
            $season = "Yes. $a and $b have the same local time throughout $year.";
        } elseif (count($gap) === 1) {
            $season = "Yes. In $year, $b stays " . self::offset($gap[0]) . " relative to $a.";
        } else {
            $season = "No. In $year, $b can be " . implode(' or ', array_map(self::offset(...), $gap))
                . " relative to $a. Check the date and time of your meeting.";
        }
        $otherDays = array_values(array_filter($facts['shifts']));
        $labels = array_map(static fn(int $d): string => match ($d) {
            -1 => 'the previous day', 1 => 'the next day',
            default => abs($d) . ' days ' . ($d < 0 ? 'earlier' : 'later'),
        }, $otherDays);
        $day = !$labels ? "No. In $year, both cities show the same calendar date at the same instant."
            : "Yes. In $year, the date in $b can be " . implode(' or ', $labels) . " compared with $a.";
        $tip = preg_replace('/^(Yes|No)\. /', '', $season);
        $dayTip = preg_replace('/^(Yes|No)\. /', '', $day);
        $generatedSeason = static fn(string $v): bool =>
            str_starts_with($v, 'At least one side changes offset during the year (')
            || str_starts_with($v, 'The sampled January and July offsets remain ')
            || str_starts_with($v, 'The time difference changes only when the two UTC offsets');
        foreach ($page['faq'] ?? [] as $i => $faq) {
            $old = $faq['answer'] ?? '';
            if ($faq['question'] === "Is the $a to $b time difference fixed all year?" && $generatedSeason($old)) {
                $page['faq'][$i]['answer'] = $season;
            }
            if ($faq['question'] === "Can $a and $b show different calendar dates?"
                && (str_starts_with($old, 'Yes. A conversion can cross midnight or the International Date Line, so ')
                || str_starts_with($old, 'Compare the two local dates shown for the same instant.'))) {
                $page['faq'][$i]['answer'] = $day;
            }
        }
        $replace = [
            "The calculator maps the same instant into {$page['toZone']}, so the displayed $b date can move backward or forward across midnight." => $dayTip,
            "It preserves the same instant while changing the local date, time, and zone abbreviation shown for $b." => "It shows the same instant in both cities.",
        ];
        foreach ($page['tips'] ?? [] as $i => $text) {
            if ($generatedSeason($text)) {
                $replace[$text] = $tip;
                $page['tips'][$i] = $tip;
            }
        }
        if (isset($page['intro'])) $page['intro'] = strtr($page['intro'], $replace);
        foreach ($page['content']['sections'] ?? [] as $i => $section) {
            if (isset($section['text'])) $page['content']['sections'][$i]['text'] = strtr($section['text'], $replace);
        }
        return $page;
    }
}
