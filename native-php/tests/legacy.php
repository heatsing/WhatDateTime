<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../app/Legacy.php';

(function (): void {
    $catalog = json_decode(file_get_contents(__DIR__ . '/../data/legacy.json'), true, 32, JSON_THROW_ON_ERROR);
    $retired = [];
    $check = static function (string $slug, ?string $expected, int $code = 301): void {
        $actual = Legacy::target($slug);
        if ($actual !== $expected || ($expected !== null && Legacy::status($slug) !== $code)) {
            throw new RuntimeException("Unexpected route $slug: " . var_export($actual, true));
        }
    };
    $add = static function (string $slug, string $expected) use ($check, &$retired): void {
        $check($slug, $expected);
        if (isset($retired[$slug])) throw new RuntimeException("Duplicate slug: $slug");
        $retired[$slug] = $expected;
        $check(ltrim(explode('#', $expected, 2)[0], '/'), null);
    };

    foreach ($catalog['cities'] as $from => $origin) {
        $check("time/$from", null);
        foreach ($catalog['cities'] as $to => $_) {
            $slug = "$from-to-$to-time";
            if ($from === $to || ($origin['to'] !== '*' && !in_array($to, $origin['to'], true))) {
                $check($slug, null);
                continue;
            }
            $add($slug, "/timezone-converter#$from-to-$to");
        }
        for ($i = 1; $i <= $origin['pages']; $i++) {
            $add("time/$from/conversions" . ($i === 1 ? '' : "/$i"), "/timezone-converter#from=$from");
        }
        $check("time/$from/conversions/" . ($origin['pages'] + 1), null);
    }

    foreach ($catalog['relative'] as $stem => $rule) {
        $unit = $rule['unit'];
        $tool = $unit === 'business-day' ? 'business-days' : 'date-calculator';
        $target = static fn(int $n): string => "/$tool#amount=$n&unit=$unit&direction={$rule['direction']}";
        for ($i = 1; $i <= $rule['max']; $i++) {
            $suffix = $i === 1 ? $unit . substr($stem, strlen($unit) + 1) : $stem;
            $add("$i-$suffix", $target($i));
        }
        $check(($rule['max'] + 1) . "-$stem", null);
        for ($i = 1; $i <= $rule['pages']; $i++) {
            $add("calculations/$stem" . ($i === 1 ? '' : "/$i"), $target(1));
        }
        $check("calculations/$stem/" . ($rule['pages'] + 1), null);
    }

    foreach ($catalog['dates'] as $slug => [$start, $end]) {
        $format = static fn(string $iso): string => strtolower((new DateTimeImmutable($iso))->format('F-j-Y'));
        if ($slug !== 'days-between-' . $format($start) . '-and-' . $format($end)) {
            throw new RuntimeException("Mismatched date interval: $slug");
        }
        $add($slug, "/time-difference#start=$start&end=$end");
    }

    // Sorted migration inventory with direct, root-level calculator destinations.
    ksort($retired);
    if (count($retired) !== 10154 ||
        hash('sha256', json_encode($retired, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) !==
        '36454cdef0b3ff38412ea90cbc27bac27cba2ec4614c100c930dcbb22268643b') {
        throw new RuntimeException('The retired URL inventory differs from the verified migration.');
    }

    $check('half-birthday', '/date-calculator#amount=6&unit=month&direction=future');
    $check('calculators/half-birthday', '/date-calculator#amount=6&unit=month&direction=future');
    $check('time', '/countries');
    $check('countries', null);
    $check('calendar-generator', '/Calendar-Generator');
    $check('calculators/calendar', '/Calendar-Generator');
    $check('Calendar-Generator', null);
    foreach (['africa','asia','europe','north-america','south-america','oceania'] as $region) {
        $check('time/regions/'.$region, '/'.$region);
        $check($region, null);
    }
    foreach (['date-calculator','business-days','time-difference','age-calculator','days-until',
              'day-of-week','days-in-month','weeks-in-year','weeks-and-days-ago'] as $tool) {
        $check('calculators/'.$tool, '/'.$tool);
        $check($tool, null);
    }
    $check('time-difference-calculator', '/time-difference', 308);
    $check('countdown', '/countdown-timer');
    $check('calculators/countdown', '/countdown-timer');
    $check('countdown-timer', null);
    $check('time-zone-converter', '/timezone-converter');
    $check('calculators/timezone-converter', '/timezone-converter');
    foreach (['', '0-days-ago', '1-days-ago', '01-hour-ago', '2-day-from-today',
              '2-business-days-ago', '2-hours-from-today', 'days-between-june-31-2026-and-july-1-2026',
              'unknown-to-london-time', 'time/london/conversions/1', 'time/london/conversions/02',
              "2-days-ago\n", "2-days-ago\r\nLocation: https://example.invalid"] as $bad) {
        $check($bad, null);
    }
    echo "PASS: 10,154 retired pages, calculator and directory aliases, no redirect chains, invalid inputs rejected.\n";
})();
