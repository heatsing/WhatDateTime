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
        $target = static fn(int $n): string => "/calculators/$tool#amount=$n&unit=$unit&direction={$rule['direction']}";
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
        $add($slug, "/calculators/time-difference#start=$start&end=$end");
    }

    // Fingerprint of the independently sorted source-data + live-directory mapping.
    ksort($retired);
    if (count($retired) !== 10154 ||
        hash('sha256', json_encode($retired, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) !==
        '6f34bd96d4a78744f9b30e55c4ec7766bdb2941d15e5b7c73af1f6de7c376954') {
        throw new RuntimeException('The retired URL inventory differs from the verified migration.');
    }

    $check('date-calculator', '/calculators/date-calculator', 308);
    $check('age-calculator', '/calculators/age-calculator', 308);
    $check('time-difference-calculator', '/calculators/time-difference', 308);
    $check('countdown-timer', '/calculators/countdown', 308);
    $check('time-zone-converter', '/timezone-converter');
    $check('calculators/timezone-converter', '/timezone-converter');
    foreach (['', '0-days-ago', '1-days-ago', '01-hour-ago', '2-day-from-today',
              '2-business-days-ago', '2-hours-from-today', 'days-between-june-31-2026-and-july-1-2026',
              'unknown-to-london-time', 'time/london/conversions/1', 'time/london/conversions/02',
              "2-days-ago\n", "2-days-ago\r\nLocation: https://example.invalid"] as $bad) {
        $check($bad, null);
    }
    echo "PASS: 10,154 retired pages, six existing aliases, no redirect chains, invalid inputs rejected.\n";
})();
