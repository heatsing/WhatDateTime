<?php
/** Run with php tests/calculations.php. All test cases are offline. */
declare(strict_types=1);
use WhatDateTime\{Calculator, Converter, Site, Tools, View};
use function WhatDateTime\{calculatorPanel, renderPage};
if (PHP_SAPI !== 'cli') exit(2);
require_once dirname(__DIR__) . '/app/bootstrap.php';
set_error_handler(static function ($level, $message, $file, $line): never {
    throw new ErrorException($message, 0, $level, $file, $line);
});
$passed = $tested = [];
function check(string $group, string $label, callable $test): void
{
    global $passed, $tested;
    $n = $tested[$group] = ($tested[$group] ?? 0) + 1;
    $passed[$group] ??= 0;
    try {
        $test();
        $passed[$group]++;
        printf("PASS %s-%02d %s\n", $group, $n, $label);
    } catch (Throwable $e) {
        printf("FAIL %s-%02d %s | %s\n", $group, $n, $label, $e->getMessage());
    }
}
function same(mixed $actual, mixed $expected, string $field): void
{
    if ($actual !== $expected) {
        throw new RuntimeException("$field expected " . json_encode($expected) . ', got ' . json_encode($actual));
    }
}
function rejects(callable $fn, string $pattern = '/./s'): void
{
    try { $fn(); } catch (InvalidArgumentException $e) {
        if (preg_match($pattern, $e->getMessage())) return;
        throw $e;
    }
    throw new RuntimeException('Invalid input was accepted');
}
function runTool(string $tool, array $input): array
{
    $result = Tools::run(['tool'=>$tool, 'mode'=>'custom'] + $input + ['zone'=>'UTC']);
    [$answer] = View::parts($result, $tool);
    $html = html_entity_decode($answer, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    same($result['answer'] !== '' && str_contains($html, $result['answer']), true, 'rendered answer');
    return $result;
}
function timed(string $zone, string $start, string $end, string $occurrence = 'earlier', string $endOccurrence = 'earlier'): array
{
    $input = compact('zone', 'start', 'end', 'occurrence', 'endOccurrence');
    $input['includeTime'] = '1';
    foreach (['start','end'] as $name) [$input[$name], $input[$name.'Time']] = explode('T', $input[$name]);
    return runTool('difference', $input);
}
function span(string $zone, string $start, string $end, int $days, ?int $seconds): void
{
    $r = runTool('days-until', compact('zone', 'start', 'end'));
    same($r['calendarDays'], $days, 'calendarDays');
    same($r['elapsedSeconds'], $seconds, 'elapsedSeconds');
    $table = array_column($r['table'], 1, 0);
    if ($seconds === null) {
        foreach ($table as $key => $value) {
            if (preg_match('/elapsed|hours?|24.hour/i', (string)$key)) {
                same(is_numeric($value) || (bool)preg_match('/^\s*0(?:\D|$)/', (string)$value), false, "misleading $key");
            }
        }
        return;
    }
    if (isset($table['Total elapsed hours'])) {
        same(abs((float)$table['Total elapsed hours'] - $seconds / 3600) < 0.001, true, 'elapsed hours');
    }
    if (isset($table['24-hour units'])) {
        same(abs((float)$table['24-hour units'] - $seconds / 86400) < 0.0051, true, '24-hour units');
    }
}
function offsetCase(string $name, string $start, int $amount, string $unit, string $local, string $utc, string $zone='UTC', string $direction='future'): void
{
    check('core', $name, static function () use ($start,$amount,$unit,$local,$utc,$zone,$direction) {
        $r = runTool('date', compact('zone','start','amount','unit','direction') + ['occurrence'=>'earlier']);
        same($r['result']['local'], $local, 'local');
        same($r['result']['instant'], $utc . ':00.000Z', 'instant');
        same($r['timeline'][2]['local'], $local, 'timeline');
        same(str_contains($r['copyText'], $r['answer']), true, 'copied answer');
    });
}
const NY = 'America/New_York', LA = 'America/Los_Angeles', LD = 'Europe/London';
offsetCase('New Year +1 day', '2026-12-31T23:59', 1, 'day', '2027-01-01T23:59', '2027-01-01T23:59');
offsetCase('New Year -1 day', '2027-01-01T00:00', 1, 'day', '2026-12-31T00:00', '2026-12-31T00:00', 'UTC', 'past');
offsetCase('New Year +1 h', '2026-12-31T23:30', 1, 'hour', '2027-01-01T00:30', '2027-01-01T00:30');
offsetCase('New Year +1 month', '2026-12-31T09:00', 1, 'month', '2027-01-31T09:00', '2027-01-31T09:00');
offsetCase('February clamp', '2027-01-31T09:00', 1, 'month', '2027-02-28T09:00', '2027-02-28T09:00');
offsetCase('New Year +1 weekday (no holiday filter)', '2026-12-31T09:00', 1, 'business-day', '2027-01-01T09:00', '2027-01-01T09:00');
foreach ([
    ['2026-12-31', 'Thursday, December 31, 2026', 365, '2026-W53'],
    ['2027-01-01', 'Friday, January 1, 2027', 1, '2026-W53'],
    ['2027-01-02', 'Saturday, January 2, 2027', 2, '2026-W53'],
    ['2027-01-03', 'Sunday, January 3, 2027', 3, '2026-W53'],
    ['2027-01-04', 'Monday, January 4, 2027', 4, '2027-W01'],
    ['2027-12-31', 'Friday, December 31, 2027', 365, '2027-W52'],
] as [$date,$answer,$ordinal,$week]) {
    check('core', $date, static function () use ($date,$answer,$ordinal,$week) {
        $r = runTool('day-of-week', compact('date'));
        $table = array_column($r['table'], 1, 0);
        same($r['answer'], $answer, 'weekday');
        same($table['ISO week'], $week, 'week-year');
        same((int)$table['Day of year'], $ordinal, 'ordinal');
    });
}
foreach ([2026=>53, 2027=>52, 2028=>52] as $year=>$weeks) {
    check('core', (string)$year, static fn()=>same(runTool('weeks-in-year', ['year'=>$year])['answer'], "$weeks ISO weeks", 'ISO weeks'));
}
foreach ([
    [2026,12,31,'2026-11-29'], [2027,1,31,'2026-12-27'],
    [2027,2,28,'2027-01-31'], [2028,2,29,'2028-01-30'],
] as [$year,$month,$total,$first]) {
    $date = sprintf('%04d-%02d-01',$year,$month);
    check('core', $date.' calendar', static function () use ($year,$month,$date,$first) {
        $grid = runTool('calendar', compact('year','month'))['calendar'];
        same(count($grid),42,'grid length');
        $cell = new DateTimeImmutable($first, new DateTimeZone('UTC'));
        foreach ($grid as $i=>$v) {
            same($v['date'], $cell->format('Y-m-d'), "date at $i");
            same($v['inMonth'], $cell->format('Y-m') === substr($date,0,7), "month at $i");
            same((int)$v['isoWeek'], (int)$cell->format('W'), "week at $i");
            $cell = $cell->modify('+1 day');
        }
    });
    check('core', $date.' month length', static fn()=>same(runTool('days-in-month', ['year'=>$year,'month'=>$month])['answer'], "$total days", 'month length'));
}
check('core','New Year days-until', static fn()=>span('UTC','2026-12-31','2027-01-01',1,86400));
check('core','Last minute', static fn()=>same(timed('UTC','2026-12-31T23:59','2027-01-01T00:00')['elapsedSeconds'],60,'elapsedSeconds'));
foreach (['UTC'=>'2027-01-01T00:00',NY=>'2027-01-01T05:00','Asia/Shanghai'=>'2026-12-31T16:00'] as $zone=>$instant) {
    check('core', "Countdown $zone", static function () use ($zone,$instant) {
        $before = time();
        $r = runTool('countdown',['name'=>'2027','zone'=>$zone,'target'=>'2027-01-01T00:00']);
        $after = time();
        same($r['target']['instant'], $instant.':00.000Z', 'target');
        $end = strtotime($instant.':00Z');
        same($r['remainingSeconds'] >= max(0,$end-$after) && $r['remainingSeconds'] <= max(0,$end-$before), true, 'remainingSeconds');
    });
}
$controls=[];
foreach ([
    [NY,'2027-03-14','2027-03-15','2027-11-07','2027-11-08','02:30','05:30','06:30'],
    [LA,'2027-03-14','2027-03-15','2027-11-07','2027-11-08','02:30','08:30','09:30'],
    [LD,'2027-03-28','2027-03-29','2027-10-31','2027-11-01','01:30','00:30','01:30'],
] as [$zone,$spring,$afterSpring,$fall,$afterFall,$gap,$early,$late]) {
    foreach ([[$spring,$afterSpring,23],[$fall,$afterFall,25]] as [$start,$end,$hours]) {
        check('core', "$zone $start day length", static fn()=>span($zone,$start,$end,1,$hours*3600));
        $controls[]=[$zone,$start,$end,$hours];
    }
    $input=['fromZone'=>$zone,'toZone'=>'UTC'];
    check('core', "$zone gap {$spring}T$gap", static fn()=>rejects(
        static fn()=>Tools::run(['tool'=>'timezone','mode'=>'custom','start'=>$spring.'T'.$gap,'occurrence'=>'earlier']+$input),
        '/not exist|skip|gap|invalid local/i'
    ));
    foreach ([$early,$late] as $fold=>$expected) {
        check('core', "$zone fold $fold", static function () use ($input,$fall,$fold,$expected) {
            $r=runTool('timezone', ['start'=>$fall.'T01:30','occurrence'=>$fold ? 'later':'earlier']+$input);
            same($r['result']['local'], $fall.'T'.$expected, 'UTC wall time');
            same($r['start']['instant'], $r['result']['instant'], 'same instant');
        });
    }
}
foreach ([
    ['2026-12-31T23:30','2027-01-01T04:30',5,1],
    ['2027-03-13T09:00','2027-03-13T14:00',5,0],['2027-03-14T09:00','2027-03-14T13:00',4,0],
    ['2027-03-27T09:00','2027-03-27T13:00',4,0],['2027-03-28T09:00','2027-03-28T14:00',5,0],
    ['2027-10-30T09:00','2027-10-30T14:00',5,0],['2027-10-31T09:00','2027-10-31T13:00',4,0],
    ['2027-11-06T09:00','2027-11-06T13:00',4,0],['2027-11-07T09:00','2027-11-07T14:00',5,0],
] as [$start,$expected,$hours,$shift]) {
    check('core',"NY to London $start", static function () use ($start,$expected,$hours,$shift) {
        $r=runTool('timezone',['fromZone'=>NY,'toZone'=>LD,'start'=>$start,'occurrence'=>'earlier']);
        same($r['result']['local'],$expected,'London wall time');
        same((float)$r['differenceHours'],(float)$hours,'hour gap');
        same($r['dateShift'],$shift,'date shift');
    });
}
offsetCase('NY calendar day 2027-03-13T12:00','2027-03-13T12:00',1,'day','2027-03-14T12:00','2027-03-14T16:00',NY);
offsetCase('NY 24 hours 2027-03-13T12:00','2027-03-13T12:00',24,'hour','2027-03-14T13:00','2027-03-14T17:00',NY);
offsetCase('NY calendar day 2027-11-06T12:00','2027-11-06T12:00',1,'day','2027-11-07T12:00','2027-11-07T17:00',NY);
offsetCase('NY 24 hours 2027-11-06T12:00','2027-11-06T12:00',24,'hour','2027-11-07T11:00','2027-11-07T16:00',NY);
same($tested['core'], 56, 'core case count');
foreach ($controls as [$zone,$start,$end,$hours]) {
    check('control', "$zone $start midnight to midnight", static fn()=>same(
        timed($zone,$start.'T00:00',$end.'T00:00')['elapsedSeconds'], $hours*3600, 'elapsedSeconds'
    ));
}
same($tested['control'], 6, 'timed control count');
// Missing local midnight does not invalidate the civil date. An ambiguous
// midnight uses its earlier occurrence. Explicit timed input must still honor
// user-selected occurrences or reject a nonexistent wall clock.
check('edge','missing start midnight', static fn()=>span('Africa/Cairo','2027-04-30','2027-05-01',1,null));
check('edge','missing end midnight', static fn()=>span('Africa/Cairo','2027-04-29','2027-04-30',1,null));
check('edge','repeated start midnight', static fn()=>span('America/Havana','2027-11-07','2027-11-08',1,90000));
check('edge','repeated end midnight', static fn()=>span('America/Havana','2027-11-06','2027-11-07',1,86400));
check('edge','explicit repeated hour', static fn()=>same(
    timed('America/Havana','2027-11-07T00:00','2027-11-07T00:00','earlier','later')['elapsedSeconds'],3600,'fold duration'
));
check('edge','explicit nonexistent midnight', static fn()=>rejects(
    static fn()=>timed('Africa/Cairo','2027-04-30T00:00','2027-05-01T00:00'), '/not exist|skip|gap|invalid local/i'
));
foreach ([
    '2026-12-31T23:59:58.999Z'=>2, '2026-12-31T23:59:59.000Z'=>1,
    '2026-12-31T23:59:59.999Z'=>1, '2027-01-01T00:00:00.000Z'=>0,
    '2027-01-01T00:00:00.001Z'=>0,
] as $now=>$seconds) {
    check('edge',"countdown $now", static fn()=>same(
        Calculator::countdown('2027-01-01T00:00:00.000Z',$now),$seconds,'countdown'
    ));
}
check('edge','reversed DST dates', static fn()=>span(NY,'2027-03-15','2027-03-14',-1,82800));
check('edge','equal dates', static fn()=>span(NY,'2027-03-14','2027-03-14',0,0));
check('edge','half-hour DST spring', static fn()=>span('Australia/Lord_Howe','2027-10-03','2027-10-04',1,84600));
check('edge','half-hour DST fall', static fn()=>span('Australia/Lord_Howe','2027-04-04','2027-04-05',1,88200));
check('edge','Shanghai regular day', static fn()=>span('Asia/Shanghai','2027-03-14','2027-03-15',1,86400));
check('edge','leap day', static fn()=>span('UTC','2028-02-28','2028-03-01',2,172800));
check('edge','invalid calendar date', static fn()=>rejects(static fn()=>runTool('days-until',['start'=>'2027-02-29','end'=>'2027-03-01'])));
check('edge','invalid zone', static fn()=>rejects(static fn()=>runTool('days-until',['zone'=>'Not/AZone','start'=>'2027-01-01','end'=>'2027-01-02'])));
// Calendar-day shifts include skipped weekends. Even a clock change on a
// skipped Sunday must not change the selected time on the following Monday.
foreach ([
    ['2026-01-09T12:00', 1, 'future', '2026-01-12T12:00', 3, 'UTC'],
    ['2026-01-12T12:00', 1, 'past', '2026-01-09T12:00', -3, 'UTC'],
    ['2026-01-10T09:00', 1, 'future', '2026-01-12T09:00', 2, 'UTC'],
    ['2026-01-11T09:00', 1, 'past', '2026-01-09T09:00', -2, 'UTC'],
    ['2026-01-10T09:00', 0, 'future', '2026-01-10T09:00', 0, 'UTC'],
    ['2026-01-09T12:00', 10, 'future', '2026-01-23T12:00', 14, 'UTC'],
    ['2026-12-31T09:00', 1, 'future', '2027-01-01T09:00', 1, NY],
    ['2027-03-12T02:30', 1, 'future', '2027-03-15T02:30', 3, NY],
    ['2027-03-15T02:30', 1, 'past', '2027-03-12T02:30', -3, NY],
    ['2028-02-28T11:00', 1, 'future', '2028-02-29T11:00', 1, 'UTC'],
] as [$start, $amount, $direction, $target, $shift, $zone]) {
    check('business', "$start $direction $amount", static function () use ($start,$amount,$direction,$target,$shift,$zone) {
        $r = runTool('business-days', compact('start','amount','direction','zone'));
        same($r['result']['local'], $target, 'weekday and local time');
        same($r['dateShift'], $shift, 'calendar day shift');
        same($r['copyText'], $r['formula'], 'copied calculation');
    });
}
check('business', 'zero preserves the later repeated hour', static function () {
    $r = runTool('business-days', ['start'=>'2027-11-07T01:30','zone'=>NY,'occurrence'=>'later','amount'=>0]);
    same($r['result']['instant'], '2027-11-07T06:30:00.000Z', 'repeated time');
});
foreach ([-1, 1.5, 1.999999999, 10001] as $amount) {
    check('business', "invalid amount $amount", static fn()=>rejects(
        static fn()=>runTool('business-days',['start'=>'2026-01-09T12:00','amount'=>$amount])
    ));
}
check('edge','date-only difference still counts calendar dates', static fn()=>same(
    runTool('difference',['start'=>'2027-03-14','end'=>'2027-03-15','zone'=>NY,'includeTime'=>'0'])['calendarDays'],
    1,'calendarDays'
));

function panelState(string $html): array
{
    same(preg_match('~<script[^>]* data-tool-state>(.*?)</script>~s', $html, $match), 1, 'calculator state');
    return json_decode($match[1], true, 64, JSON_THROW_ON_ERROR);
}
$site = new Site();
$cities = $site->cities;
$calculators = array_column(array_filter($site->pages, static fn($p) => $p['kind'] === 'calculator'), null, 'calculator');
foreach ($calculators as $tool => $page) {
    check('guide', $tool, static function () use ($site, $page, $tool) {
        $html = renderPage($site, $page);
        $guide = $tool === 'timezone' ? Converter::guide() : $page['content'];
        same(str_contains($guide, '<h2>') && str_contains($guide, '<p>'), true, 'guide text');
        same(substr_count($html, $guide), 1, 'single guide');
        $links = strpos($html, 'Other Date Tools');
        $faq = strpos($html, 'class="wdt-faq"');
        same($links !== false && $links < strpos($html, $guide) && strpos($html, $guide) < $faq, true, 'links, guide, FAQ order');
        same(count(array_unique(array_column($page['faq'], 'question'))) >= 6, true, 'distinct FAQ questions');
        foreach ($page['faq'] as $qa) {
            $pair = '<summary>'.View::e($qa['question']).'</summary><p>'.View::e($qa['answer']).'</p>';
            same($qa['answer'] !== '' && substr_count($html, $pair) === 1, true, $qa['question']);
        }
    });
    if ($tool === 'age' || $tool === 'timezone') continue;
    check('form', $tool, static function () use ($tool, $cities, $page) {
        $form = calculatorPanel($page, $cities, null);
        same(str_contains($form, 'name="tool" value="'.$tool.'"'), true, 'tool name');
        same(str_contains($form, 'name="includeTime"'), $tool === 'difference', 'include time field');
        $result = panelState($form)['result'];
        [$answer, $details] = View::parts($result, $tool);
        same(str_contains(html_entity_decode($answer), $result['answer']), true, 'answer');
        same(str_contains($form, $answer) && str_contains($form, $details), true, 'server-rendered result');
        same(str_contains($form, 'data-copy') && str_contains($form, 'data-reset'), true, 'actions');
    });
}
check('form', 'age', static function () use ($site, $calculators) {
    $form = renderPage($site, $calculators['age']);
    $birth = ['birthYear'=>'1990', 'birthMonth'=>'3', 'birthDay'=>'15', 'asof'=>'2026-12-30'];
    foreach ($birth as $key => $value) same(str_contains($form, 'name="'.$key.'"'), true, $key);
    $result = renderPage($site, $calculators['age'], $birth);
    same(str_contains($result, 'Born March 15, 1990') && str_contains($result, '13,439'), true, 'birthday and total days');
});
foreach ([
    'date' => ['start', ['unit'=>'hour', 'amount'=>'2', 'direction'=>'future'], '2028-03-01T01:15'],
    'weeks-and-days-ago' => ['start', ['weeks'=>'1', 'days'=>'2'], '2028-02-20T23:15'],
    'business-days' => ['start', ['amount'=>'4', 'direction'=>'future'], '2028-03-06T23:15'],
    'countdown' => ['target', ['name'=>'Leap day'], '2028-02-29T23:15'],
] as $tool => [$field, $values, $expected]) {
    check('form', "$tool split date and time", static function () use ($calculators, $cities, $tool, $field, $values, $expected) {
        $fields = [$field.'Date'=>'2028-02-29', $field.'Time'=>'23:15'];
        $form = calculatorPanel($calculators[$tool], $cities, $fields + $values + ['zone'=>'Asia/Kathmandu']);
        foreach ($fields as $name => $value) {
            same(preg_match('~<input [^>]*name="'.$name.'"[^>]*value="'.$value.'"~', $form), 1, "retained $name");
        }
        $state = panelState($form);
        same($state['input'][$field], '2028-02-29T23:15', 'combined local time');
        same($state['result']['result']['local'], $expected, 'calculated time');
        same($state['result']['result']['zone'], 'Asia/Kathmandu', 'selected zone');
    });
}
check('form', 'difference with and without times', static function () use ($calculators, $cities) {
    $dates = ['start'=>'2027-03-13', 'end'=>'2027-03-14', 'startTime'=>'12:00', 'endTime'=>'12:00', 'zone'=>NY];
    $dateOnly = calculatorPanel($calculators['difference'], $cities, $dates);
    same(panelState($dateOnly)['result']['answer'], '1 day', 'unchecked time option');
    $timed = calculatorPanel($calculators['difference'], $cities, $dates + ['includeTime'=>'1']);
    same(panelState($timed)['result']['elapsedSeconds'], 23*3600, 'elapsed time across DST');
});
check('form', 'invalid split time retains the entry and hides results', static function () use ($calculators, $cities) {
    $form = calculatorPanel($calculators['date'], $cities, ['startDate'=>'2027-03-14', 'startTime'=>'02:15', 'zone'=>NY]);
    same(str_contains($form, 'local time does not exist'), true, 'DST gap error');
    same(panelState($form)['input']['start'], '2027-03-14T02:15', 'submitted date and time');
    same(preg_match('~<div data-result [^>]*hidden>~', $form), 1, 'default answer hidden');
    same(str_contains($form, 'data-details hidden'), true, 'default details hidden');
});
check('clock', 'homepage', static function () use ($cities) {
    $state = Tools::run(['tool'=>'clock', 'zone'=>'Asia/Shanghai']);
    $html = View::clock($state, '/api/calculate', $cities, false, true);
    foreach (['data-home-clock', 'name="clock-zone"', 'data-home-fact="day"', 'data-home-fact="week"', 'data-home-fact="left"'] as $token) {
        same(str_contains($html, $token), true, $token);
    }
});
foreach ($cities as $city) {
    check('clock', $city['slug'], static function () use ($city, $cities) {
        $state = Tools::cityClock($city, $cities);
        same($state['result']['zone'], $city['zone'], 'city zone');
        same(count($state['comparisons']), 3, 'comparison count');
        foreach ($state['comparisons'] as $other) {
            same($state['result']['instant'], $other['result']['instant'], 'same instant');
            same($city['slug'] !== $other['slug'], true, 'exclude self');
        }
        $html = View::clock($state, '/api/calculate', $cities, true);
        same(str_contains($html, 'data-fixed="true"'), true, 'fixed');
        same(str_contains($html, 'data-city-details'), true, 'city details');
    });
}
check('edge', 'standard abbreviations stay fixed in summer', static function () {
    $r = runTool('timezone', ['start'=>'2027-07-01T15:00','fromZone'=>'EST','toZone'=>'IST']);
    same($r['result']['local'], '2027-07-02T01:30', 'EST to IST');
    same($r['dateShift'], 1, 'next day');
});
check('edge', 'regional abbreviation follows DST', static function () {
    $r = runTool('timezone', ['start'=>'2027-07-01T15:00','fromZone'=>'ET','toZone'=>'IST']);
    same($r['result']['local'], '2027-07-02T00:30', 'ET to IST');
});
check('edge', 'quarter-hour offset', static function () {
    $r = runTool('timezone', ['start'=>'2027-07-01T12:00','fromZone'=>'UTC','toZone'=>'Asia/Kathmandu']);
    same($r['result']['local'], '2027-07-01T17:45', 'Nepal');
});
check('edge','six-month leap clamp', static fn()=>same(
    runTool('date', ['start'=>'2027-08-31T00:00','unit'=>'month','amount'=>6,'direction'=>'future','zone'=>'UTC'])['result']['local'],'2028-02-29T00:00','August 31 plus six months'
));
check('edge','negative age rejected', static fn()=>rejects(static fn()=>runTool('age',['birth'=>'2000-01-02','asof'=>'2000-01-01'])));
foreach ([
    ['2023-01-31','2023-02-28','0 years, 1 month, 0 days'],
    ['2023-01-31','2023-03-01','0 years, 1 month, 1 day'],
    ['2024-01-31','2024-03-30','0 years, 1 month, 30 days'],
    ['2024-01-31','2024-03-31','0 years, 2 months, 0 days'],
    ['2020-02-29','2023-02-28','3 years, 0 months, 0 days'],
    ['2020-02-29','2024-02-28','3 years, 11 months, 30 days'],
    ['2020-02-29','2024-02-29','4 years, 0 months, 0 days'],
    ['0001-01-01','9999-12-31','9,998 years, 11 months, 30 days'],
] as [$birth,$asof,$expected]) {
    check('age', "calendar $birth to $asof", static function () use ($birth,$asof,$expected) {
        $result = runTool('age', compact('birth','asof'));
        same($result['answer'], $expected, 'age breakdown');
        same($result['formula'], $result['copyText'], 'copied formula');
    });
}
check('age', 'calendar age parts and next milestone birthdays', static function () {
    $r = runTool('age',['birth'=>'1990-03-15','asof'=>'2026-12-30']);
    same($r['ageParts'], ['years'=>36,'months'=>9,'days'=>15], 'age parts');
    same(array_column($r['milestones'],'age'), [40,50,60], 'milestone ages');
});
check('age', 'leap birthday and strictly future milestones', static function () {
    $r = runTool('age',['birth'=>'2020-02-29','asof'=>'2025-02-28']);
    same($r['ageParts'], ['years'=>5,'months'=>0,'days'=>0], 'age parts on observed birthday');
    same($r['birthday'], ['date'=>'2025-02-28','days'=>0,'age'=>5], 'observed birthday');
    same(array_column($r['milestones'],'age'), [10,13,16], 'milestone ages');
    same(array_column($r['milestones'],'date'), ['2030-02-28','2033-02-28','2036-02-29'], 'milestone dates');
    same($r['milestones'][0]['days'], 1826, 'days until age 10');
});
check('age', 'birth date and first birthday', static function () {
    $r = runTool('age',['birth'=>'2023-03-01','asof'=>'2023-03-01']);
    same($r['birthday'], ['date'=>'2024-03-01','days'=>366,'age'=>1], 'first birthday');
    same($r['milestones'][0], $r['birthday'], 'first milestone');
});
check('age', 'birthday on leap day', static function () {
    $r = runTool('age',['birth'=>'2020-02-29','asof'=>'2024-02-28']);
    same($r['birthday'], ['date'=>'2024-02-29','days'=>1,'age'=>4], 'next birthday');
});
check('age', 'end of supported range', static function () {
    $r = runTool('age',['birth'=>'9998-01-01','asof'=>'9999-01-02']);
    same($r['birthday'], null, 'next birthday beyond 9999');
    same($r['milestones'], [], 'no remaining dates');
    $r = runTool('age',['birth'=>'9998-12-31','asof'=>'9999-12-30']);
    same($r['milestones'], [['date'=>'9999-12-31','days'=>1,'age'=>1]], 'last valid milestone');
});
foreach ([
    ['2024-02-28','2024-02-28',0,'0 weeks','0','0','0'],
    ['2024-02-28','2024-03-07',8,'1 week and 1 day','192','11,520','691,200'],
    ['2026-03-08','2026-03-09',1,'0 weeks and 1 day','24','1,440','86,400'],
    ['2026-03-08','2026-03-15',7,'1 week','168','10,080','604,800'],
    ['2000-01-01','2025-01-01',9132,'1,304 weeks and 4 days','219,168','13,150,080','789,004,800'],
] as [$birth,$asof,$days,$weeks,$hours,$minutes,$seconds]) {
    check('age', "$birth to $asof", static function () use ($birth,$asof,$days,$weeks,$hours,$minutes,$seconds) {
        $age = runTool('age', ['birth'=>$birth, 'asof'=>$asof, 'zone'=>NY]);
        same(array_column($age['table'],1), [$days,$weeks,$hours,$minutes,$seconds], 'age conversions');
    });
}
check('edge','form escapes user text', static function () use ($calculators, $cities) {
    $input = ['name'=>'"><script>unexpected()</script>', 'target'=>'2028-02-29T09:30'];
    $form = calculatorPanel($calculators['countdown'], $cities, $input);
    same(str_contains($form, '<script>unexpected'), false, 'escaped title');
    same(str_contains($form, View::e($input['name'])), true, 'title retained');
    same(panelState($form)['result']['result']['local'], $input['target'], 'combined sidebar target');
});
foreach ($tested as $group=>$n) printf("%s %d/%d\n", $group, $passed[$group], $n);
printf("TOTAL %d/%d\n",array_sum($passed),array_sum($tested));
exit((int)(array_sum($passed) !== array_sum($tested)));
