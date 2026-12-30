<?php
declare(strict_types=1);
use WhatDateTime\{Tools, View};

if (PHP_SAPI !== 'cli') exit(2);
require_once dirname(__DIR__) . '/app/bootstrap.php';

function checkMode(array $input, string $answer, string ...$details): void
{
    $result = Tools::run($input);
    [$main, $table] = View::parts($result, $input['tool']);
    if ($result['answer'] !== $answer || !str_contains($main, $answer) || !str_contains($result['copyText'], $answer)) {
        throw new RuntimeException("Unexpected result for $answer");
    }
    foreach ($details as $text) {
        if (!str_contains($main . $table, $text)) throw new RuntimeException("Missing $text in $answer");
    }
}

checkMode(['tool'=>'week-number', 'date'=>'2019-12-30'], 'Week 01 of 2020', 'Mon, Dec 30, 2019 – Sun, Jan 5, 2020', '2020-W01-1');
checkMode(['tool'=>'week-number', 'date'=>'2021-01-03'], 'Week 53 of 2020', 'Mon, Dec 28, 2020 – Sun, Jan 3, 2021', '2020-W53-7');
checkMode(['tool'=>'week-number', 'date'=>'0001-01-01'], 'Week 01 of 0001', '0001-W01-1');
checkMode(['tool'=>'week-number', 'date'=>'9999-12-31'], 'Week 52 of 9999', 'Sun, Jan 2, 10000');

foreach ([
    ['2020-02-29', '2020-02-29', '0 years', 'February 28, 2021, 365 days away'],
    ['2020-02-29', '2021-02-28', '1 year', 'today, February 28, 2021'],
    ['2020-02-29', '2024-02-28', '3 years', 'February 29, 2024, 1 day away'],
    ['2020-02-29', '2024-02-29', '4 years', 'today, February 29, 2024'],
    ['2020-02-29', '2024-03-01', '4 years', 'February 28, 2025, 364 days away'],
    ['0001-01-01', '9999-01-01', '9998 years', 'today, January 1, 9999'],
    ['2001-01-01', '9999-12-31', '7998 years', 'after year 9999'],
] as [$birth, $asof, $answer, $note]) {
    checkMode(['tool'=>'anniversary', 'birth'=>$birth, 'asof'=>$asof], $answer, $note);
}

foreach ([1=>4, 1900=>1904, 2000=>2004, 2024=>2028, 2096=>2104, 2100=>2104, 9999=>10000] as $year=>$next) {
    $leap = in_array($year, [2000, 2024, 2096], true);
    checkMode(['tool'=>'leap-year', 'year'=>$year], $year . ($leap ? ' is a leap year' : ' is not a leap year'),
        $leap ? '29 days' : '28 days', $leap ? '>366<' : '>365<', ">$next<");
}

foreach ([
    ['tool'=>'anniversary', 'birth'=>'2025-03-01', 'asof'=>'2025-02-28'],
    ['tool'=>'week-number', 'date'=>'2025-02-29'],
    ['tool'=>'leap-year', 'year'=>0], ['tool'=>'leap-year', 'year'=>10000],
    ['tool'=>'leap-year', 'year'=>'2024.5'], ['tool'=>'leap-year', 'year'=>true],
] as $invalid) {
    try { Tools::run($invalid); } catch (InvalidArgumentException) { continue; }
    throw new RuntimeException('Invalid input accepted ' . json_encode($invalid));
}
foreach (['week-number', 'anniversary', 'leap-year'] as $tool) {
    $defaults = Tools::defaults(['calculator'=>$tool], 'Asia/Shanghai');
    if (!Tools::run($defaults)['answer']) throw new RuntimeException("Missing default for $tool");
}
echo "Calendar modes passed.\n";
