<?php
/** Offline checks for city comparisons in the live clock, AMP and the refresh API. */
declare(strict_types=1);
use WhatDateTime\{Amp,Site,Tools,View};
use function WhatDateTime\renderPage;
if (PHP_SAPI !== 'cli') exit(2);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/Amp.php';

function verify(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
$site = new Site();
foreach ($site->cities as $source) {
    $slug = $source['slug'];
    $page = $site->page('time/'.$slug);
    $state = $page['state'];
    $html = renderPage($site, $page);
    $amp = Amp::render($page, $site->cities, Site::DOMAIN, false);
    verify(str_contains($html, View::cityDetails($state)), "$slug refresh markup");
    $offsets = [$state['result']['offset']];
    foreach ($state['comparisons'] as $row) {
        $target = $row['slug'];
        $offsets[] = $row['result']['offset'];
        foreach ([$html, $amp] as $doc) {
            verify(str_contains($doc, 'href="/time/'.$target.'"'), "$slug city link to $target");
            verify(str_contains($doc, 'href="/timezone-converter#'.$slug.'-to-'.$target.'"'), "$slug conversion to $target");
            verify(str_contains($doc, $row['difference']), "$slug relative time in $target");
            verify(str_contains($doc, View::table($state['office'], ['City','9 AM source time','5 PM source time'])), "$slug office times");
        }
    }
    verify(count(array_unique($offsets)) === 4, "$slug distinct clocks");
}
$compare = static fn(string $id, string $at) => Tools::cityComparisons($site->bySlug[$id], $site->cities, new DateTimeImmutable($at));
// At midnight in New York, the clock change is still ahead of the visitor.
// The office opening that same day is already on daylight time.
$shift = $compare('new-york', '2027-03-14T05:00:00Z');
verify($shift['comparisons'][2]['difference'] === '5 h ahead of New York', 'London before the change');
verify(str_starts_with($shift['office'][2][1], '1:00 PM'), 'London at 9 AM New York after the change');
foreach (['2027-03-15'=>4, '2027-03-29'=>5] as $date=>$hours) {
    $state = $compare('new-york', $date.'T13:00:00Z');
    verify($state['comparisons'][2]['difference'] === "$hours h ahead of New York", "London on $date");
}
$delhi = $compare('delhi', '2027-03-15T13:00:00Z');
verify($delhi['comparisons'][0]['slug'] === 'kathmandu' && $delhi['comparisons'][0]['difference'] === '15 min ahead of Delhi', 'Nearby fractional offset');
$west = $compare('los-angeles', '2027-03-15T13:00:00Z');
verify(str_contains($west['office'][2][2], 'Mar 16, 2027'), 'Next day in London');
echo count($site->cities)." city clocks, AMP, DST, fractional offsets and date boundaries passed.\n";
