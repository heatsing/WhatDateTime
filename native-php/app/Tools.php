<?php
declare(strict_types=1);
namespace WhatDateTime;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

require_once __DIR__ . '/ZoneRules.php';

final class Tools
{
    public const AGE_MILESTONES = [1, 5, 10, 13, 16, 18, 21, 25, 30, 40, 50, 60, 65, 70, 75, 80, 90, 100, 110, 120];

    // Only the converter accepts these codes. Named standard and daylight times
    // keep their stated offsets. ET, CT, PT and city identifiers follow the date.
    public const CONVERTER_ZONES = [
        'ACST' => ['Australian Central Standard Time', '+09:30'],
        'AEDT' => ['Australian Eastern Daylight Time', '+11:00'],
        'AEST' => ['Australian Eastern Standard Time', '+10:00'],
        'AKST' => ['Alaska Standard Time', '-09:00'],
        'ART' => ['Argentina Time', '-03:00'],
        'AST' => ['Atlantic Standard Time', '-04:00'],
        'AWST' => ['Australian Western Standard Time', '+08:00'],
        'BDT' => ['Bangladesh Standard Time', '+06:00'],
        'BRT' => ['Brasília Time', '-03:00'],
        'BST' => ['British Summer Time', '+01:00'],
        'CAT' => ['Central Africa Time', '+02:00'],
        'CDT' => ['Central Daylight Time', '-05:00'],
        'CEST' => ['Central European Summer Time', '+02:00'],
        'CET' => ['Central European Time', '+01:00'],
        'CST' => ['Central Standard Time', '-06:00'],
        'CT' => ['Central Time', 'America/Chicago'],
        'EAT' => ['East Africa Time', '+03:00'],
        'EDT' => ['Eastern Daylight Time', '-04:00'],
        'EET' => ['Eastern European Time', '+02:00'],
        'EST' => ['Eastern Standard Time', '-05:00'],
        'ET' => ['Eastern Time', 'America/New_York'],
        'GMT' => ['Greenwich Mean Time', '+00:00'],
        'GST' => ['Gulf Standard Time', '+04:00'],
        'GYT' => ['Guyana Time', '-04:00'],
        'HKT' => ['Hong Kong Time', '+08:00'],
        'HST' => ['Hawaii Standard Time', '-10:00'],
        'ICT' => ['Indochina Time', '+07:00'],
        'IST' => ['India Standard Time', '+05:30'],
        'JST' => ['Japan Standard Time', '+09:00'],
        'KST' => ['Korea Standard Time', '+09:00'],
        'MDT' => ['Mountain Daylight Time', '-06:00'],
        'MMT' => ['Myanmar Time', '+06:30'],
        'MSK' => ['Moscow Standard Time', '+03:00'],
        'MST' => ['Mountain Standard Time', '-07:00'],
        'MUT' => ['Mauritius Time', '+04:00'],
        'MYT' => ['Malaysia Time', '+08:00'],
        'NPT' => ['Nepal Time', '+05:45'],
        'NST' => ['Newfoundland Standard Time', '-03:30'],
        'NZDT' => ['New Zealand Daylight Time', '+13:00'],
        'NZST' => ['New Zealand Standard Time', '+12:00'],
        'PDT' => ['Pacific Daylight Time', '-07:00'],
        'PHT' => ['Philippine Time', '+08:00'],
        'PKT' => ['Pakistan Standard Time', '+05:00'],
        'PST' => ['Pacific Standard Time', '-08:00'],
        'PT' => ['Pacific Time', 'America/Los_Angeles'],
        'SAST' => ['South Africa Standard Time', '+02:00'],
        'SGT' => ['Singapore Time', '+08:00'],
        'UTC' => ['Coordinated Universal Time', '+00:00'],
        'UYT' => ['Uruguay Time', '-03:00'],
        'WAT' => ['West Africa Time', '+01:00'],
        'WEST' => ['Western European Summer Time', '+01:00'],
        'WIB' => ['Western Indonesia Time', '+07:00'],
        'WIT' => ['Eastern Indonesia Time', '+09:00'],
        'WITA' => ['Central Indonesia Time', '+08:00'],
        'Z' => ['Zulu Time', '+00:00'],
    ];

    private static function converterZone(string $code): DateTimeZone
    {
        return isset(self::CONVERTER_ZONES[$code])
            ? new DateTimeZone(self::CONVERTER_ZONES[$code][1])
            : Calculator::zone($code);
    }

    private static function fixedOffset(DateTimeZone $zone): bool
    {
        return in_array($zone->getName()[0], ['+', '-'], true);
    }

    private static function converterWall(string $local, DateTimeZone $zone, string $occurrence = 'earlier'): DateTimeImmutable
    {
        if (!self::fixedOffset($zone)) return Calculator::wall($local, $zone->getName(), $occurrence);
        // Validate the exact wall clock with the shared parser before applying the fixed offset.
        $naive = Calculator::wall($local, 'UTC', $occurrence);
        return $naive->setTimestamp($naive->getTimestamp() - $zone->getOffset($naive))->setTimezone($zone);
    }

    private static function converterWallTimes(string $local, DateTimeZone $zone): array
    {
        return self::fixedOffset($zone)
            ? [self::converterWall($local, $zone)]
            : Calculator::wallTimes($local, $zone->getName());
    }

    private static function converterAbbreviation(DateTimeImmutable $date, string $name): string
    {
        return self::fixedOffset($date->getTimezone()) ? $name : $date->format('T');
    }

    private static function converterDisplay(DateTimeImmutable $date, string $name): array
    {
        $display = Calculator::display($date);
        $display['zone'] = $name;
        $display['abbreviation'] = self::converterAbbreviation($date, $name);
        return $display;
    }

    public static function cityClock(array $city, array $cities): array
    {
        $state = self::run(['tool' => 'clock', 'zone' => $city['zone']]);
        $instant = Calculator::instant($state['result']['instant']);
        $state += self::cityComparisons($city, $cities, $instant);
        $throughYear = (int)substr($state['result']['local'], 0, 4) + 1;
        $until = Calculator::calendar($throughYear . '-12-31')->getTimestamp() + 86400;
        $changes = ZoneRules::clockRows(Calculator::zone($city['zone']), $instant->getTimestamp(), $until);
        $next = $changes[1] ?? null;
        $state['facts'][] = ['Next clock change', $next ? gmdate('Y-m-d H:i', $next['ts']) . ' UTC; new offset ' . $next['offset'] / 3600 . ' hours' : 'No transition listed through ' . $throughYear];
        return $state;
    }

    /** Two nearby clocks and one international reference, each at a different current offset. */
    public static function cityComparisons(array $city, array $cities, DateTimeImmutable $instant): array
    {
        static $points;
        $points ??= json_decode(file_get_contents(__DIR__.'/../data/map-points.json'), true, 8, JSON_THROW_ON_ERROR);
        $local = $instant->setTimezone(Calculator::zone($city['zone']));
        $date = $local->format('Y-m-d');
        $all = array_column($cities, null, 'slug');
        $reference = match ($city['region']) {
            'europe', 'africa' => 'new-york',
            'oceania' => 'tokyo',
            default => 'london',
        };
        [$lat, $lon] = array_map('deg2rad', $points[$city['slug']]);
        $distance = [];
        foreach ($all as $id => $place) {
            if ($place['zone'] === $city['zone'] || $id === $reference) continue;
            [$y, $x] = array_map('deg2rad', $points[$id]);
            // Haversine distance ordering also works across the date line.
            $distance[$id] = sin(($y - $lat) / 2) ** 2 + cos($lat) * cos($y) * sin(($x - $lon) / 2) ** 2;
        }
        asort($distance);
        $used = [$local->getOffset() => true];
        $referenceOffset = Calculator::zone($all[$reference]['zone'])->getOffset($instant);
        $used[$referenceOffset] = true;
        $targets = [];
        foreach ($distance as $id => $_) {
            $offset = Calculator::zone($all[$id]['zone'])->getOffset($instant);
            if (isset($used[$offset])) continue;
            $used[$offset] = true;
            $targets[] = $all[$id];
            if (count($targets) === 2) break;
        }
        $targets[] = $all[$reference];
        $state = ['city'=>$city, 'comparisons'=>[], 'office'=>[]];
        $start = Calculator::wallTimes($date . 'T09:00', $city['zone'])[0] ?? null;
        $end = Calculator::wallTimes($date . 'T17:00', $city['zone'])[0] ?? null;
        foreach ($targets as $target) {
            $zone = Calculator::zone($target['zone']);
            $other = $instant->setTimezone($zone);
            $delta = ($other->getOffset() - $local->getOffset()) / 60;
            $minutes = abs((int)$delta);
            $gap = trim(($minutes >= 60 ? intdiv($minutes, 60).' h ' : '').($minutes % 60 ? ($minutes % 60).' min' : ''));
            $state['comparisons'][] = ['name'=>$target['name'], 'slug'=>$target['slug'], 'result'=>Calculator::display($other),
                'difference'=>$gap.($delta > 0 ? ' ahead of ' : ' behind ').$city['name']];
            $state['office'][] = [$target['name'], $start ? $start->setTimezone($zone)->format('g:i A — M j, Y T') : 'Skipped local starting time', $end ? $end->setTimezone($zone)->format('g:i A — M j, Y T') : 'Skipped local ending time'];
        }
        return $state;
    }

    private static function integer(mixed $raw, int $min, int $max): int
    {
        if (!is_scalar($raw) || is_bool($raw) || !preg_match('/^[0-9]+$/D', (string)$raw) || (int)$raw < $min || (int)$raw > $max) {
            throw new InvalidArgumentException("Enter a whole number from $min to $max.");
        }
        return (int)$raw;
    }

    public static function defaults(array $page, string $displayZone = 'UTC'): array
    {
        $now = new DateTimeImmutable('now', Calculator::zone('UTC'));
        $tool = match ($page['kind'] ?? 'calculator') {
            'relative', 'directory' => 'relative', 'difference' => 'difference', 'timezone' => 'timezone',
            default => $page['calculator'] ?? 'relative',
        };
        $zone = $page['fromZone'] ?? ($tool === 'timezone' ? 'America/New_York' : $displayZone);
        $local = $now->setTimezone($tool === 'timezone' ? self::converterZone($zone) : Calculator::zone($zone));
        if ($tool === 'timezone' && isset(self::CONVERTER_ZONES[$zone])) $zone = 'UTC';
        $defaults = [
            'tool' => $tool, 'mode' => 'live', 'zone' => $zone,
            'start' => $page['start'] ?? $local->format($tool === 'days-until' ? 'Y-m-d' : 'Y-m-d\TH:i'),
            'end' => $page['end'] ?? $local->modify($tool === 'days-until' ? '+30 days' : '+1 day')->format($tool === 'days-until' ? 'Y-m-d' : 'Y-m-d\TH:i'),
            'birth' => Calculator::relative($local, 25, 'year', 'past')->format('Y-m-d'), 'asof' => $local->format('Y-m-d'),
            'date' => $local->format('Y-m-d'), 'year' => $local->format('Y'), 'month' => $local->format('n'),
            'amount' => $page['amount'] ?? ($tool === 'business-days' ? 8 : ($tool === 'date' ? 10 : 30)),
            'unit' => $page['unit'] ?? ($tool === 'business-days' ? 'business-day' : 'day'),
            'direction' => $page['direction'] ?? 'future', 'occurrence' => 'earlier', 'endOccurrence' => 'earlier',
            'weeks' => 8, 'days' => 2,
            'fromZone' => $page['fromZone'] ?? 'America/New_York', 'toZone' => $page['toZone'] ?? 'Europe/London',
            'name' => 'My event', 'target' => $local->modify('+7 days')->format('Y-m-d\TH:i'),
        ];
        // Use the same defaults for the initial form and the REST reset action.
        if (($page['kind'] ?? '') === 'directory') {
            $defaults['unit'] = 'hour';
            $defaults['amount'] = 1;
            if (($page['type'] ?? '') === 'hours-ago') $defaults['direction'] = 'past';
        }
        if ($tool === 'difference' && ($page['kind'] ?? 'calculator') === 'calculator') {
            $defaults = array_replace($defaults, [
                'mode' => 'custom', 'start' => $local->format('Y-m-d'),
                'end' => $local->modify('+1 day')->format('Y-m-d'), 'includeTime' => '0',
                'startTime' => '00:00', 'endTime' => '00:00',
            ]);
        }
        return $defaults;
    }

    private static function weekNumber(DateTimeImmutable $date): array
    {
        $monday = $date->modify('monday this week');
        $sunday = $monday->modify('+6 days');
        // The first and last ISO weeks can cross calendar years.
        $week = $date->format('W');
        $year = sprintf('%04d', (int)$date->format('o'));
        $answer = "Week $week of $year";
        $formula = $monday->format('D, M j, Y') . ' – ' . $sunday->format('D, M j, Y');
        return ['answer' => $answer, 'formula' => $formula,
            'weekStart' => $monday->format('Y-m-d'), 'isoDay' => (int)$date->format('N'),
            'weeksInYear' => (int)$date->setDate((int)$year,12,28)->format('W'),
            'copyText' => $date->format('F j, Y') . " falls in $answer ($formula).",
            'table' => [['Selected date', $date->format('l, F j, Y')], ['ISO week date', "$year-W$week-" . $date->format('N')]],
            'rules' => 'ISO weeks run from Monday to Sunday. Week 1 contains the first Thursday of the year.'];
    }

    private static function anniversary(DateTimeImmutable $event, DateTimeImmutable $asof): array
    {
        if ($event > $asof) throw new InvalidArgumentException('Choose an as-of date on or after the event date.');
        $elapsed = (int)$asof->format('Y') - (int)$event->format('Y');
        // Always shift the original event, so February 29 returns in later leap years.
        $thisYear = Calculator::relative($event, $elapsed, 'year', 'future');
        $years = $elapsed - (int)($asof < $thisYear);
        $today = $elapsed > 0 && $thisYear == $asof;
        $nextNumber = $today ? $years : $years + 1;
        $next = (int)$event->format('Y') + $nextNumber <= 9999
            ? Calculator::relative($event, $nextNumber, 'year', 'future') : null;
        $answer = $years . ($years === 1 ? ' year' : ' years');
        if ($next) {
            $days = $asof->diff($next)->days;
            $formula = $today ? 'The anniversary is today, ' . $next->format('F j, Y') . '.'
                : 'The next anniversary is ' . $next->format('F j, Y') . ', ' . $days . ($days === 1 ? ' day away.' : ' days away.');
        } else {
            $formula = 'The next anniversary falls after year 9999.';
        }
        $range = $event->format('M j, Y') . ' – ' . $asof->format('M j, Y');
        $result = ['answer' => $answer, 'formula' => $formula, 'copyText' => "$range ($answer). $formula",
            'table' => [['Date range', $range], ['Total days elapsed', $event->diff($asof)->days],
                ['Days until anniversary', $days ?? 'Outside supported range']]];
        $result['anniversaryDate'] = $next?->format('M j, Y');
        $result['milestones'] = [];
        foreach ([1,2,3,5,10,15,20,25,30,40,50,60,70,75,80,90,100] as $n) {
            if ($n <= $years || (int)$event->format('Y') + $n > 9999) continue;
            $when = Calculator::relative($event,$n,'year','future');
            $result['milestones'][] = ['years'=>$n, 'date'=>$when->format('Y-m-d'), 'days'=>$asof->diff($when)->days];
            if (count($result['milestones']) === 3) break;
        }
        if ($event->format('m-d') === '02-29') $result['rules'] = 'February 29 anniversaries fall on February 28 in non-leap years.';
        return $result;
    }

    private static function age(DateTimeImmutable $birth, DateTimeImmutable $asof): array
    {
        if ($birth > $asof) throw new InvalidArgumentException('The birth date must not be after the as-of date.');

        // Anchor each month to the original day so a short February never shifts later months.
        $birthYear = (int)$birth->format('Y');
        $birthDay = (int)$birth->format('j');
        $month = $asof;
        if ((int)$asof->format('j') < min($birthDay, (int)$asof->format('t'))) {
            $month = $asof->modify('first day of previous month');
        }
        $anchor = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), min($birthDay, (int)$month->format('t')));
        $months = ((int)$anchor->format('Y') - $birthYear) * 12 + (int)$anchor->format('n') - (int)$birth->format('n');
        $years = intdiv($months, 12);
        $remaining = $anchor->diff($asof)->days;

        $birthdayAt = static function (int $age) use ($birth, $asof): array {
            $date = Calculator::relative($birth, $age, 'year', 'future');
            return ['date'=>$date->format('Y-m-d'), 'days'=>$asof->diff($date)->days, 'age'=>$age];
        };
        $today = $years > 0 && $months % 12 === 0 && $remaining === 0;
        $nextAge = $today ? $years : $years + 1;
        $birthday = $birthYear + $nextAge <= 9999 ? $birthdayAt($nextAge) : null;
        $milestones = [];
        foreach (self::AGE_MILESTONES as $age) {
            if ($age <= $years) continue;
            if ($birthYear + $age > 9999) break;
            $milestones[] = $birthdayAt($age);
            if (count($milestones) === 3) break;
        }

        $count = static fn(int $n, string $unit): string => number_format($n) . ' ' . $unit . ($n === 1 ? '' : 's');
        $answer = implode(', ', [$count($years, 'year'), $count($months % 12, 'month'), $count($remaining, 'day')]);
        $formula = $birth->format('F j, Y') . ' → ' . $asof->format('F j, Y') . ": $answer.";
        $days = $birth->diff($asof)->days;
        $weeks = $count(intdiv($days, 7), 'week');
        if ($days % 7) $weeks .= ' and ' . $count($days % 7, 'day');
        return ['answer' => $answer, 'formula' => $formula, 'copyText' => $formula,
            'ageParts' => ['years' => $years, 'months' => $months % 12, 'days' => $remaining],
            'birthday' => $birthday, 'milestones' => $milestones,
            'table' => [
                ['Total calendar days', $days],
                ['Weeks and days', $weeks],
                ['Total hours', number_format($days * 24)],
                ['Total minutes', number_format($days * 1440)],
                ['Total seconds', number_format($days * 86400)],
            ],
            'rules' => 'Hours, minutes, and seconds use 24 hours per calendar day. The calculation uses dates only.'];
    }

    private static function leapYear(int $year): array
    {
        $leap = checkdate(2, 29, $year);
        $next = $year + 1;
        while (!checkdate(2, 29, $next)) $next++;
        $answer = $year . ($leap ? ' is a leap year' : ' is not a leap year');
        $formula = match (true) {
            $year % 400 === 0 => "$year is divisible by 400, so February has 29 days.",
            $year % 100 === 0 => "$year is divisible by 100 but not by 400, so February has 28 days.",
            $leap => "$year is divisible by 4 and is not a century year, so February has 29 days.",
            default => "$year is not divisible by 4, so February has 28 days.",
        };
        return ['answer' => $answer, 'formula' => $formula,
            'copyText' => "$answer. $formula The next leap year is $next.",
            'table' => [['Days in February', $leap ? 29 : 28], ['Days in year', $leap ? 366 : 365], ['Next leap year', $next]],
            'rules' => 'In the Gregorian calendar, every fourth year is a leap year. Century years must also be divisible by 400.'];
    }

    public static function run(array $in): array
    {
        $tool = (string)($in['tool'] ?? 'relative');
        $zone = (string)($in['zone'] ?? 'UTC');
        Calculator::zone($zone);
        if ($tool === 'week-number') return self::weekNumber(Calculator::calendar((string)($in['date'] ?? '')));
        if ($tool === 'anniversary') return self::anniversary(
            Calculator::calendar((string)($in['birth'] ?? '')), Calculator::calendar((string)($in['asof'] ?? ''))
        );
        if ($tool === 'leap-year') return self::leapYear(self::integer($in['year'] ?? '', 1, 9999));
        if ($tool === 'clock') {
            $now = new DateTimeImmutable('now', Calculator::zone($zone));
            $year = $now->format('Y');
            $transitions = ZoneRules::clockRows(Calculator::zone($zone), strtotime($year . '-01-01 UTC'), strtotime(((int)$year + 1) . '-01-01 UTC'));
            $offsets = array_values(array_unique(array_map(fn($row) => $row['offset'] / 3600 . ' hours', $transitions)));
            $facts = [['Zone identifier', $zone], ['Current abbreviation', $now->format('T')], ['UTC offsets in ' . $year, implode(' / ', $offsets)], ['Clock changes in ' . $year, max(0, count($transitions) - 1)]];
            return ['answer' => $now->format('g:i:s A'), 'formula' => $now->format('l, F j, Y') . " ($zone)",
                'copyText' => $now->format('c') . " ($zone)", 'result' => Calculator::display($now),
                'facts' => $facts, 'dayOfYear' => (int)$now->format('z') + 1, 'daysInYear' => $now->format('L') === '1' ? 366 : 365, 'isoWeek' => $now->format('W')];
        }
        if (in_array($tool, ['relative', 'date', 'business-days', 'weeks-and-days-ago'], true)) {
            if ($tool === 'business-days') $in['unit'] = 'business-day';
            if ($tool === 'weeks-and-days-ago') {
                $in['amount'] = self::integer($in['weeks'] ?? '', 0, 1428) * 7 + self::integer($in['days'] ?? '', 0, 6);
                $in['unit'] = 'day'; $in['direction'] = 'past';
            }
            return Calculator::relativeState($in);
        }
        if ($tool === 'timezone') {
            $from = (string)($in['fromZone'] ?? 'UTC');
            $to = (string)($in['toZone'] ?? 'UTC');
            $fromTz = self::converterZone($from); $toTz = self::converterZone($to);
            $start = (string)($in['start'] ?? '');
            $occurrence = (string)($in['occurrence'] ?? 'earlier');
            $date = match ($in['mode'] ?? 'custom') {
                'live' => new DateTimeImmutable('now', $fromTz),
                'nine' => self::converterWall((new DateTimeImmutable('now', $fromTz))->format('Y-m-d') . 'T09:00', $fromTz),
                // The form has already exchanged zones. Read the old source in its original zone.
                'swap' => self::converterWall($start, $toTz, $occurrence)->setTimezone($fromTz),
                default => self::converterWall($start, $fromTz, $occurrence),
            };
            $converted = $date->setTimezone($toTz);
            $choices = self::converterWallTimes($date->format('Y-m-d\TH:i'), $fromTz);
            $ambiguous = count($choices) > 1;
            $later = $ambiguous && $date->getOffset() !== $choices[0]->getOffset();
            $difference = ($converted->getOffset() - $date->getOffset()) / 3600;
            $answer = $converted->format('g:i A — l, F j, Y') . " ($to)";
            $formula = $date->format('F j, Y g:i A') . " ($from) = $answer. Offset difference: $difference hours.";
            $table = []; $overlap = [];
            for ($hour = 0; $hour < 24; $hour++) {
                $wall = $date->format('Y-m-d') . 'T' . sprintf('%02d:00', $hour);
                $matches = self::converterWallTimes($wall, $fromTz);
                if (!$matches) $table[] = [$wall, 'Skipped by clock change'];
                foreach ($matches as $instant) {
                    $other = $instant->setTimezone($toTz);
                    $table[] = [
                        $instant->format('g:i A ') . self::converterAbbreviation($instant, $from),
                        $other->format('g:i A ') . self::converterAbbreviation($other, $to) . $other->format(' — M j'),
                    ];
                }
            }
            for ($minute = 9 * 60; $minute < 17 * 60; $minute += 30) {
                foreach (self::converterWallTimes($date->format('Y-m-d') . 'T' . sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60), $fromTz) as $instant) {
                    $other = $instant->setTimezone($toTz);
                    if ((int)$instant->format('N') <= 5 && (int)$other->format('N') <= 5 && (int)$other->format('G') >= 9 && (int)$other->format('G') < 17) {
                        $overlap[] = [$instant->format('g:i A'), $other->format('g:i A — M j')];
                    }
                }
            }
            $startYear = Calculator::calendar($date->format('Y') . '-01-01')->getTimestamp();
            $endYear = Calculator::calendar($date->format('Y') . '-12-31')->getTimestamp() + 86400;
            $transitions = [];
            foreach ([$from => $fromTz, $to => $toTz] as $name => $tz) {
                $rows = ZoneRules::clockRows($tz, $startYear, $endYear);
                $transitions[$name] = array_map(fn($r) => ['instant' => $r['time'], 'offset' => $r['offset'] / 60, 'abbreviation' => $r['abbr']], array_slice($rows, 1));
            }
            $cuts = [$startYear, $endYear];
            foreach ($transitions as $rows) foreach ($rows as $row) $cuts[] = (new DateTimeImmutable($row['instant']))->getTimestamp();
            $cuts = array_values(array_unique($cuts)); sort($cuts); $periods = [];
            for ($i = 0; $i < count($cuts) - 1; $i++) {
                $at = new DateTimeImmutable('@' . $cuts[$i]);
                $gap = ($toTz->getOffset($at) - $fromTz->getOffset($at)) / 3600;
                $periods[] = [gmdate('Y-m-d H:i', $cuts[$i]) . ' UTC', gmdate('Y-m-d H:i', $cuts[$i + 1]) . ' UTC', $gap . ' hours'];
            }
            return [
                'answer' => $answer, 'formula' => $formula, 'copyText' => $formula,
                'start' => self::converterDisplay($date, $from), 'result' => self::converterDisplay($converted, $to),
                'ambiguous' => $ambiguous, 'occurrence' => $later ? 'later' : 'earlier',
                'differenceHours' => $difference, 'dateShift' => Calculator::calendarDays($date->format('Y-m-d'), $converted->format('Y-m-d')),
                'table' => $table, 'overlap' => $overlap, 'transitions' => $transitions, 'periods' => $periods,
                'rules' => 'Times and offsets apply to the selected date. Office overlap assumes Monday–Friday, 9 AM–5 PM in each city; public holidays are not excluded.',
            ];
        }
        if ($tool === 'countdown') {
            $target = isset($in['instant']) ? Calculator::instant((string)$in['instant'])->setTimezone(Calculator::zone($zone))
                : Calculator::wall((string)($in['target'] ?? ''), $zone, (string)($in['occurrence'] ?? 'earlier'));
            $now = new DateTimeImmutable('now', Calculator::zone('UTC'));
            $name = trim((string)($in['name'] ?? 'My event'));
            if (strlen($name) > 240) throw new InvalidArgumentException('Use an event name of at most 240 bytes.');
            $seconds = Calculator::countdown(Calculator::iso($target), Calculator::iso($now));
            $answer = $seconds ? number_format($seconds) . ($seconds === 1 ? ' second remaining' : ' seconds remaining') : "Time's up";
            return ['answer' => $answer, 'formula' => $target->format('F j, Y g:i A') . " ($zone)", 'copyText' => "$name: " . $target->format('c'), 'target' => ['name' => $name, 'instant' => Calculator::iso($target), 'zone' => $zone], 'remainingSeconds' => $seconds, 'result' => Calculator::display($target), 'rules' => 'Remaining time is always the target timestamp minus the current timestamp. Saving or sharing preserves the same instant.'];
        }
        if ($tool === 'days-until') {
            return ZoneRules::daysUntil((string)($in['start'] ?? ''), (string)($in['end'] ?? ''), $zone);
        }
        if ($tool === 'difference') {
            $start = (string)($in['start'] ?? ''); $end = (string)($in['end'] ?? '');
            $dateForm = isset($in['startTime']) || isset($in['endTime']) || isset($in['includeTime']);
            $withTime = $dateForm && (string)($in['includeTime'] ?? '0') === '1';
            if ($dateForm) {
                Calculator::calendar($start);
                Calculator::calendar($end);
                if ($withTime) {
                    $start .= 'T' . ($in['startTime'] ?? '');
                    $end .= 'T' . ($in['endTime'] ?? '');
                }
            }
            $isDate = strlen($start) === 10 && strlen($end) === 10;
            $a = $isDate ? Calculator::calendar($start) : Calculator::wall($start, $zone, (string)($in['occurrence'] ?? 'earlier'));
            $b = $isDate ? Calculator::calendar($end) : Calculator::wall($end, $zone, (string)($in['endOccurrence'] ?? 'earlier'));
            $days = Calculator::calendarDays($a->format('Y-m-d'), $b->format('Y-m-d'));
            $seconds = abs($b->getTimestamp() - $a->getTimestamp());
            $duration = $a->diff($b);
            $range = $a->format($isDate ? 'M j, Y' : 'M j, Y H:i') . ' → ' . $b->format($isDate ? 'M j, Y' : 'M j, Y H:i');
            $labels = [];
            foreach (['y'=>'year','m'=>'month','d'=>'day','h'=>'hour','i'=>'minute'] as $field=>$unit) {
                $n = $duration->$field;
                if ($n) $labels[] = "$n $unit" . ($n === 1 ? '' : 's');
            }
            $answer = $isDate ? abs($days) . (abs($days) === 1 ? ' calendar day' : ' calendar days') . ($days < 0 ? ' ago' : '') : ($labels ? implode(', ', $labels) : '0 minutes');
            if ($dateForm && !$withTime) {
                $count = abs($days);
                $answer = $count . ' ' . ($count === 1 ? 'day' : 'days');
                $formula = "$range: $answer.";
                return ['answer' => $answer, 'formula' => $formula, 'copyText' => $formula, 'calendarDays' => $days, 'range' => $range,
                    'table' => [['Complete weeks and days', intdiv($count, 7) . ' weeks, ' . $count % 7 . ' days']],
                    'rules' => 'This counts calendar dates between the two dates. The starting day is not counted. The dates can be entered in either order.'];
            }
            $formula = $a->format('Y-m-d H:i') . ' → ' . $b->format('Y-m-d H:i') . ": $answer ($zone).";
            return ['answer' => $answer, 'formula' => $formula, 'copyText' => $formula, 'calendarDays' => $days, 'range'=>$range, 'zone'=>$zone, 'elapsedSeconds' => $seconds, 'table' => [['Calendar days (absolute)', abs($days)], ['Total elapsed hours', $seconds / 3600], ['24-hour units', $seconds / 86400], ['Complete weeks and days', intdiv(abs($days), 7) . ' weeks, ' . (abs($days) % 7) . ' days']], 'rules' => 'The starting date is day zero. Calendar dates and elapsed 24-hour units can differ at daylight-saving transitions.'];
        }
        if ($tool === 'age') return self::age(
            Calculator::calendar((string)($in['birth'] ?? '')), Calculator::calendar((string)($in['asof'] ?? ''))
        );
        if ($tool === 'day-of-week') {
            $date = Calculator::calendar((string)($in['date'] ?? ''));
            $result = $date;
            $answer = $result->format('l, F j, Y');
            $formula = $date->format('Y-m-d') . " = $answer.";
            return ['answer' => $answer, 'formula' => $formula, 'copyText' => $formula, 'result' => Calculator::display($result), 'inputDate'=>$date->format('M j, Y'), 'table' => [['Day of year', (int)$result->format('z') + 1], ['ISO week', $result->format('o-\WW')]], 'calendar' => Calculator::calendarGrid((int)$result->format('Y'), (int)$result->format('n'))];
        }
        if (in_array($tool, ['calendar', 'weeks-in-year', 'days-in-month'], true)) {
            $year = self::integer($in['year'] ?? '', 1, 9999);
            $month = $tool === 'weeks-in-year' ? 12 : self::integer($in['month'] ?? '', 1, 12);
            $date = Calculator::calendar(sprintf('%04d-%02d-01', $year, $month));
            $weeks = Calculator::calendar(sprintf('%04d-12-28', $year))->format('W');
            $answer = $tool === 'calendar' ? $date->format('F Y') : ($tool === 'weeks-in-year' ? "$weeks ISO weeks" : $date->format('t') . ' days');
            $formula = $tool === 'calendar' ? $date->format('F Y') . ' starts on ' . $date->format('l') . ' and has ' . $date->format('t') . ' days.' : $date->format($tool === 'weeks-in-year' ? 'Y' : 'F Y') . ": $answer.";
            return ['answer' => $answer, 'formula' => $formula, 'copyText' => $formula, 'monthStart'=>$date->format('Y-m-d'), 'calendar' => Calculator::calendarGrid($year, $month), 'calendarOpen' => $tool === 'calendar', 'table' => [['Leap year', $date->format('L') === '1' ? 'Yes' : 'No'], ['Days in year', $date->format('L') === '1' ? 366 : 365]], 'rules' => 'Gregorian calendar. ISO weeks start on Monday; calendar display rows start on Sunday.'];
        }
        throw new InvalidArgumentException('Unknown calculator.');
    }
}
