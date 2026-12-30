<?php
declare(strict_types=1);

namespace WhatDateTime;

use DateTimeImmutable;
use DateTimeZone;

/** A second representation of an existing page, never an additional route. */
final class Amp
{
    private const TOOLS = [
        'calculators/date-calculator' => 'Date Calculator',
        'calculators/time-difference' => 'Days Between Dates',
        'timezone-converter' => 'Time Zone Converter',
        'calculators/business-days' => 'Business Days Calculator',
        'calculators/age-calculator' => 'Age Calculator',
        'calculators/countdown' => 'Countdown Timer',
        'calculators/days-until' => 'Days Until Date',
        'calculators/weeks-and-days-ago' => 'Weeks and Days Ago',
        'calculators/calendar' => 'Calendar',
        'calculators/day-of-week' => 'Day of the Week',
        'calculators/days-in-month' => 'Days in a Month',
        'calculators/weeks-in-year' => 'Weeks in a Year',
        'calculators/half-birthday' => 'Half Birthday',
    ];

    private static function e(string|int $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function render(array $page, array $cities, string $base, bool $preview): string
    {
        $slug = $page['slug'];
        $path = $page['path'] ?? '/' . $slug;
        $canonical = rtrim($base, '/') . $path;
        $isTool = isset(self::TOOLS[$slug]);
        $instant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $content = $page['content'] ?? '';
        $intro = $page['intro'] ?? $page['description'];
        $schema = [
            '@context' => 'https://schema.org', '@type' => $isTool ? 'WebApplication' : 'WebPage',
            'name' => $page['h1'], 'description' => $page['description'], 'url' => $canonical,
        ];
        if ($isTool) $schema += ['applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Any'];
        if (function_exists(__NAMESPACE__ . '\\pageSchema') && $base === Site::DOMAIN) {
            $crumbs = [];
            if ($slug !== '') {
                $crumbs['/'] = 'Home';
                if (str_starts_with($slug, 'time/')) $crumbs['/time'] = 'World Clock';
                if (isset($page['city'])) {
                    $region = array_column($cities, 'region', 'slug')[$page['city']];
                    $crumbs['/time/regions/' . $region] = ucwords(str_replace('-', ' ', $region));
                }
                $crumbs[$path] = $page['h1'];
            }
            $schema = pageSchema($page, $canonical, $crumbs);
        }
        ob_start();
        ?>
<!doctype html>
<html amp lang="en">
<head>
<meta charset="utf-8">
<script async src="https://cdn.ampproject.org/v0.js"></script>
<?php if ($isTool): ?>
<script async custom-element="amp-form" src="https://cdn.ampproject.org/v0/amp-form-0.1.js"></script>
<?php endif; ?>
<title><?= self::e($page['title']) ?></title>
<link rel="canonical" href="<?= self::e($canonical) ?>">
<?php require __DIR__.'/../views/metadata.php'; ?>
<meta name="viewport" content="width=device-width,minimum-scale=1,initial-scale=1">
<meta name="description" content="<?= self::e($page['description']) ?>">
<meta name="robots" content="<?= $preview ? 'noindex,nofollow' : 'index,follow,max-image-preview:large' ?>">
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
<style amp-boilerplate>body{-webkit-animation:-amp-start 8s steps(1,end) 0s 1 normal both;-moz-animation:-amp-start 8s steps(1,end) 0s 1 normal both;-ms-animation:-amp-start 8s steps(1,end) 0s 1 normal both;animation:-amp-start 8s steps(1,end) 0s 1 normal both}@-webkit-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-moz-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-ms-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-o-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}</style><noscript><style amp-boilerplate>body{-webkit-animation:none;-moz-animation:none;-ms-animation:none;animation:none}</style></noscript>
<style amp-custom>
@font-face{font-family:SourceSans;src:url(/assets/source-sans-3-variable.woff2) format("woff2");font-weight:200 900;font-display:swap}
*{box-sizing:border-box}
body{margin:0;background:#f8fbff;color:#11284b;font:17px/1.48 "Source Sans 3",SourceSans,Arial,sans-serif;overflow-wrap:anywhere}
a{color:#005cb9;text-underline-offset:3px}
a:hover{text-decoration:underline}
a:focus-visible,button:focus-visible,select:focus-visible,input:focus-visible{outline:3px solid #1e73c4;outline-offset:3px}
header{background:#fff;border-top:2px solid #075bb4;border-bottom:1px solid #d3e1f1}
nav,main,footer{width:60%;margin-inline:auto}
nav,footer{display:flex;align-items:center;gap:.65rem 1.25rem;flex-wrap:wrap;font-size:16px}
nav{min-height:68px;position:relative}
nav a{text-decoration:none}
nav details{padding:0;border:0}
nav summary,nav .zones{font-weight:700;line-height:44px;color:#10294a}
nav summary{list-style:none}
nav summary::after{content:"";display:inline-block;margin-left:6px;vertical-align:middle;border:4px solid transparent;border-bottom:0;border-top-color:currentColor}
nav details[open] summary::after{transform:rotate(180deg)}
nav .tool-dropdown{left:0;right:0}
.tool-dropdown{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;position:absolute;top:100%;z-index:15;max-height:72vh;overflow:auto;padding:10px;background:#fff;border:1px solid #d3e1f1;border-radius:9px;box-shadow:0 10px 28px #10264b1c;font-size:15px;line-height:1.35;overflow-wrap:anywhere}
.tool-dropdown strong{display:block;padding:9px 8px;font-size:14px;color:#075bb4;background:#eff6fe;border-radius:5px}
.tool-dropdown a{display:flex;align-items:center;min-height:44px;padding:8px;border-radius:5px;color:#10294a}
.tool-dropdown a:hover,.tool-dropdown a:focus-visible{background:#eef6fd;color:#075bb4}


.brand{font-size:18px;font-weight:700;color:#10294a;margin-right:auto;letter-spacing:-.025em}
main{padding-block:30px}
footer{padding-block:18px 32px;border-top:1px solid #d3e1f1}
h1,h2,h3{font-family:"Barlow Semi Condensed","Source Sans 3",SourceSans,Arial,sans-serif;font-weight:600;line-height:1.15;letter-spacing:-.02em}
h1{font-size:clamp(28px,5vw,39px);margin:.22em 0 .42em}
h2{font-size:25px;margin:1.25em 0 .45em}
h3{font-size:20px}
p{margin:.5em 0 1em}
.intro,.note,small{color:#4d6790}
<?php if (!empty($page['isMode']) || in_array($page['calculator'] ?? '', ['age', 'business-days'], true)): ?>
main>h1,main>.intro{text-align:center;text-wrap:balance}
form#calculator-form{padding:0;--inset:clamp(10px,2.4vw,24px)}
#calculator-form .fields{display:block;padding:0 var(--inset) var(--inset)}
#calculator-form h2{background:#1066ce;color:white;margin:0 calc(-1 * var(--inset)) var(--inset);border-radius:13px 13px 0 0;padding:14px var(--inset);font-size:clamp(17px,5.2vw,22px)}
.birth{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:14px}
.workday,.event-dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
#calculator-form button{background:#1066ce;width:100%;padding-inline:6px}
#calculator-form button:hover{background:#0d54aa}
@media(max-width:800px){.birth,.workday,.event-dates{grid-template-columns:minmax(0,1fr)}}
<?php endif; ?>
.note,small{font-size:15px}
.clock{background:#102b3d;color:#fff;border-radius:13px;padding:20px;margin-block:12px;box-shadow:0 8px 24px #0c213814}
.clock small{display:block;color:#bcd3e0}
.clock small:first-child:before{content:"";display:inline-block;width:7px;height:7px;background:#ffc17a;border-radius:8px;margin-right:8px;vertical-align:middle}
.clock time{display:block;font-size:clamp(24px,8vw,60px);font-weight:700;line-height:1.12;font-variant-numeric:tabular-nums;margin:.15em 0}
.clock p{color:#bfd5df;margin:.35em 0 1em}
.clock a{display:inline-block;border:1px solid #578096;border-radius:6px;padding:9px 15px;color:#fff;background:#1b4054;text-decoration:none}
.clock dl{border-top:1px solid #52788e;display:flex;justify-content:space-between;gap:.6em;margin:1em 0 .3em;padding-top:.8em}
dt{color:#c2d8e3;font-size:14px}dd{margin:4px 0;font-weight:600}
.grid,.cities{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;border:1px solid #d3e1f1;background:#d3e1f1;border-radius:9px;overflow:hidden}
.grid a,.cities a{display:flex;justify-content:space-between;align-items:center;gap:.5em;background:#fff;padding:14px;text-decoration:none;font-weight:600}
.grid a:after{content:"›";font-size:20px;color:#075bb4}
.grid a:hover,.cities a:hover{background:#f0f7ff}
.cities time{display:block;text-align:right;font-variant-numeric:tabular-nums;color:#102b3d;flex:none}
small{display:block;font-weight:400}
form{background:white;border:1px solid #ccd9e9;padding:clamp(14px,4vw,26px);border-radius:14px}
.fields,.split{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.split{grid-template-columns:1fr 1.65fr 1.2fr;gap:7px;grid-column:1/-1}
label{display:block;font-size:16px;font-weight:600;min-width:0}
input,select,button{display:block;min-width:0;width:100%;min-height:46px;margin:5px 0 0;border:1px solid #95a9bf;border-radius:8px;padding:9px 10px;font:400 16px/1.2 SourceSans,Arial,sans-serif;background:#fff;color:#142c48}
select{text-overflow:ellipsis}
button{width:auto;cursor:pointer;background:#075bb4;color:#fff;padding-inline:22px;border-color:transparent;font-size:18px;font-weight:650;margin-top:18px}
.timezone button{background:#126940}
.pair{display:grid;grid-template-columns:1fr 1fr;border-top:1px solid #d3e1f1;margin-top:18px;padding-top:12px;text-align:center}
.pair p{grid-column:1/-1;font-size:15px;text-align:left;color:#50637b;margin:0 0 12px}
.pair time{display:block;font:700 clamp(19px,6vw,30px)/1.2 Georgia,serif;letter-spacing:-.015em;color:#1b2b3d;margin-bottom:6px}
.pair small{font-size:14px}
.pair strong{font-weight:600}
.pair svg{display:block;margin:0 auto 8px;width:64px;height:64px}
.tzc-shortcuts,.tzc-cities{list-style:none;padding:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}
.tzc-shortcuts a{display:block;text-align:center;border-radius:6px;background:#f3f8f5;color:#126940;border:1px solid #c6dcd1;margin:0;width:100%;padding:6px;font-size:16px}
details{border-bottom:1px solid #d3e1f1;padding:14px 0}
summary{cursor:pointer;font-weight:600}
table{border-collapse:collapse;width:100%;font-size:16px;table-layout:fixed}
td,th{padding:8px;text-align:left;border-bottom:1px solid #d3e1f1}
@media(max-width:900px){
 .fields,.cities{grid-template-columns:minmax(0,1fr)}
 nav{display:grid;grid-template-columns:56% 44%;gap:0;padding-top:6px;font-size:15px}
 nav .tools{grid-area:1/2;line-height:44px}
 nav .tools,nav .zones{text-align:right}
 nav .tool-dropdown{grid-template-columns:minmax(0,1fr);padding:5px}
}
@media(max-width:640px){
 .split,.grid,.tzc-cities,.tzc-shortcuts{grid-template-columns:minmax(0,1fr)}
 .grid a,.cities a{padding:10px;font-size:16px}
 .clock,form{padding:12px}
 .clock dl{flex-direction:column}
 .clock dl div{display:flex;align-items:center;justify-content:space-between}
 button{width:100%;padding-inline:6px}
 td,th{font-size:14px;padding:6px 3px}
}
@media(max-width:460px){
 .brand{font-size:15px}
 nav{font-size:14px}
 .pair{grid-template-columns:minmax(0,1fr);row-gap:10px}
 .cities a{display:block}
 .cities time{text-align:left;margin-top:4px}
 .cities small{display:inline;margin-left:6px}
 input[type=datetime-local]{padding-inline:2px;font-size:clamp(12px,3.5vw,16px)}
}
</style>
</head>
<body>
<header><nav aria-label="Main navigation">
<a href="/?amp=1" class="brand">WhatDateTime</a>
<details><summary>Calculators</summary>
<?php require __DIR__.'/../views/calculator-menu.php'; ?>
</details>
<a href="/timezone-converter" class="zones">Time Zones</a>
<a href="/?amp=1#tools" class="tools">Tools</a>
</nav></header>
<main>
<h1><?= self::e($page['h1']) ?></h1>
<?php if ($intro !== ''): ?><p class="intro"><?= self::e($intro) ?></p><?php endif; ?>
<?php
        if ($slug === '') {
            echo self::clock($instant, '/', 'UTC');
            echo '<div id="tools">' . self::tools(array_slice(self::TOOLS, 0, 4)) . '</div>';
            echo '<h2>World Clock</h2>' . self::cityList(array_slice($cities, 0, 6), $instant);
            echo '<h2>More date and time tools</h2>' . self::tools(array_slice(self::TOOLS, 4));
        } elseif ($isTool) {
            echo self::form($page, $cities, $instant);
            echo '<p class="note">Results open on the full page. <a href="' . self::e($path) . '">Open the interactive calculator</a></p>';
        } elseif ($slug === 'time' || str_starts_with($slug, 'time/')) {
            echo self::world($slug, $cities, $instant);
        }
        // Content comes from the local, curated catalog, never from form inputs.
        if ($isTool && !empty($page['guide'])) echo $page['guide'];
        if ($slug === 'timezone-converter' && is_callable([Converter::class, 'guide'])) {
            // AMP prohibits form-associated buttons outside the form. Use
            // ordinary links to the same canonical calculator with presets.
            $guide = preg_replace('~<p>Choose a pair to update[^<]+</p>~',
                '<p>Open the full converter with both time zones selected.</p>', Converter::guide());
            echo preg_replace_callback('~<button [^>]*value="([A-Z]+)-([A-Z]+)"[^>]*>([^<]+)</button>~',
                static function ($parts) {
                    $query = http_build_query(['calculate'=>1, 'wdt_action'=>'calculate', 'convert_zone'=>'calculate',
                        'fromZone'=>$parts[1], 'toZone'=>$parts[2], 'now'=>1]);
                    return '<a href="/timezone-converter?' . self::e($query) . '">' . self::e($parts[3]) . '</a>';
                }, $guide);
        }
        if (is_string($content) && $content !== '' && ($isTool || $page['kind'] === 'trust')) echo $content;
        if (!empty($page['faq'])) {
            echo '<h2>Frequently asked questions</h2>';
            foreach ($page['faq'] as $faq) {
                echo '<details><summary>' . self::e($faq['question']) . '</summary><p>' . self::e($faq['answer']) . '</p></details>';
            }
        }
        ?>
</main>
<footer><a href="<?= self::e($path) ?>">Full version</a><a href="/about?amp=1">About</a><a href="/calculation-methodology?amp=1">Methodology</a><a href="/privacy-policy?amp=1">Privacy</a></footer>
</body>
</html>
<?php
        return trim(ob_get_clean());
    }

    private static function tools(array $links): string
    {
        $html = '<div class="grid">';
        foreach ($links as $path => $name) {
            $html .= '<a href="/' . self::e($path) . '?amp=1">' . self::e($name) . '</a>';
        }
        return $html . '</div>';
    }

    private static function clock(DateTimeImmutable $now, string $path, string $name): string
    {
        return '<section class="clock" aria-label="Time at page load"><small>' . self::e($name) . ' · UTC' . $now->format('P') . ' at page load</small>'
            . '<time datetime="' . $now->format('c') . '">' . $now->format('g:i:s A') . '</time><p>' . $now->format('l, F j, Y') . '</p>'
            . '<a href="' . self::e($path) . '">Open live clock</a><dl><div><dt>Day of year</dt><dd>' . ((int)$now->format('z') + 1) . '</dd></div>'
            . '<div><dt>ISO week</dt><dd>' . $now->format('W') . '</dd></div><div><dt>Days left in year</dt><dd>' . (364 + (int)$now->format('L') - (int)$now->format('z')) . '</dd></div></dl></section>';
    }

    private static function cityList(array $cities, DateTimeImmutable $instant): string
    {
        $html = '<p class="note">Local times at ' . $instant->format('H:i') . ' UTC on ' . $instant->format('j M Y') . '</p><div class="cities">';
        foreach ($cities as $city) {
            $local = $instant->setTimezone(new DateTimeZone($city['zone']));
            $html .= '<a href="/time/' . self::e($city['slug']) . '?amp=1"><span>' . self::e($city['name']) . '<small>' . self::e($city['country']) . '</small></span>'
                . '<time datetime="' . $local->format('c') . '">' . $local->format('g:i A') . '<small>' . $local->format('D, M j') . '</small></time></a>';
        }
        return $html . '</div>';
    }

    private static function world(string $slug, array $cities, DateTimeImmutable $instant): string
    {
        $links = [];
        $all = array_column($cities, null, 'slug');
        $current = $all[substr($slug, 5)] ?? null;
        if ($current) {
            $local = $instant->setTimezone(new DateTimeZone($current['zone']));
            $links['time/regions/' . $current['region']] = ucwords(str_replace('-', ' ', $current['region']));
            $links['time'] = 'World Clock';
            $nearby = array_filter($cities, static fn($c) => $c['region'] === $current['region'] && $c['slug'] !== $current['slug']);
            return self::clock($local, '/' . $slug, $current['name'])
                . '<p><a href="/timezone-converter#from=' . self::e($current['slug']) . '">Convert ' . self::e($current['name']) . ' time</a></p>'
                . '<h2>More city clocks</h2>' . self::tools($links) . self::cityList(array_slice($nearby, 0, 6), $instant);
        }
        if ($slug === 'time') {
            foreach (array_unique(array_column($cities, 'region')) as $region) {
                $links['time/regions/' . $region] = ucwords(str_replace('-', ' ', $region));
            }
        } else {
            $region = substr($slug, strlen('time/regions/'));
            $cities = array_filter($cities, static fn($c) => $c['region'] === $region);
            $links['time'] = 'All city clocks';
            $links['timezone-converter'] = 'Time zone converter';
        }
        return self::tools($links) . self::cityList($cities, $instant);
    }

    private static function pairSnapshot(DateTimeImmutable $instant): string
    {
        $html = '<div class="pair"><p>New York and London at page load</p>';
        foreach (['America/New_York'=>'New York','Europe/London'=>'London'] as $zone => $name) {
            $local = $instant->setTimezone(new DateTimeZone($zone));
            $hour = 30 * (int)$local->format('g') + .5 * (int)$local->format('i');
            $minute = 6 * (int)$local->format('i');
            $html .= '<div><svg aria-hidden="true" width="64" height="64" viewBox="0 0 64 64" stroke="#1b2b3d" fill="none">'
                . '<circle cx="32" cy="32" r="31" stroke="#d3dce5"/>';
            for ($n = 0; $n < 360; $n += 30) $html .= '<path d="M32 3v3" transform="rotate(' . $n . ' 32 32)"/>';
            $html .= '<path d="M32 32V17" stroke-width="2" transform="rotate(' . $hour . ' 32 32)"/>'
                . '<path d="M32 32V10" stroke-width="1.5" transform="rotate(' . $minute . ' 32 32)"/>'
                . '<circle cx="32" cy="32" r="1.6" fill="#126940" stroke="none"/></svg>'
                . '<time datetime="' . $local->format('c') . '">' . $local->format('g:i A') . '</time><strong>' . $name . '</strong><small>' . $local->format('D, j M Y') . '</small></div>';
        }
        return $html . '</div>';
    }

    private static function ageFields(array $months, DateTimeImmutable $instant): string
    {
        $html = '<h2>Enter Your Birthdate</h2><div class="birth">'
            . '<label>Year *<input required type="number" min="1" max="9999" inputmode="numeric" name="birthYear" placeholder="1990" list="age-years"></label>'
            . '<datalist id="age-years">';
        $currentYear = (int)$instant->format('Y');
        for ($year = 1950; $year <= $currentYear; $year++) {
            $html .= '<option value="' . $year . '"></option>';
        }
        $html .= '</datalist><label>Month *<select required name="birthMonth"><option value="" disabled selected>Month</option>';
        foreach ($months as $number => $name) {
            $html .= '<option value="' . $number . '">' . self::e($name) . '</option>';
        }
        return $html . '</select></label>'
            . '<label>Day *<input required type="number" min="1" max="31" inputmode="numeric" name="birthDay" placeholder="15"></label></div>'
            . '<label>Calculate age on<input type="date" name="asof" min="0001-01-01" max="9999-12-31" value="' . $instant->format('Y-m-d') . '"></label>'
            . '<button type="submit">Calculate Age</button>';
    }

    private static function form(array $page, array $cities, DateTimeImmutable $instant): string
    {
        $tool = $page['slug'] === 'timezone-converter' ? 'timezone' : $page['calculator'];
        $in = Tools::defaults(['kind' => 'calculator', 'calculator' => $tool]);
        if ($tool === 'business-days') [$in['startDate'], $in['startTime']] = explode('T', $in['start']);
        $formId = $tool === 'timezone' ? 'tzc-form' : 'calculator-form';
        $html = '<form method="get" id="' . $formId . '" action="/' . self::e($page['slug']) . '" target="_top" class="' . self::e($tool) . '">'
            . (!empty($page['isMode']) ? '<input type="hidden" name="calc" value="' . self::e($tool) . '">' : '')
            . '<input type="hidden" name="calculate" value="1"><input type="hidden" name="wdt_action" value="calculate">'
            . '<input type="hidden" name="tool" value="' . self::e($tool) . '"><input type="hidden" name="mode" value="custom"><div class="fields">';
        $input = static fn($name, $label, $type, $extra = '') => '<label>' . $label . '<input required type="' . $type . '" name="' . $name . '" value="' . self::e($in[$name]) . '" ' . $extra . '></label>';
        if (!empty($page['isMode'])) {
            $date = static fn($name, $label) => $input($name, $label, 'date', 'min="0001-01-01" max="9999-12-31"');
            [$heading, $fields, $button] = match ($tool) {
                'week-number' => ['Choose a Date', $date('date', 'Date'), 'Find Week Number'],
                'anniversary' => ['Enter Your Dates', '<div class="event-dates">'
                    . $date('birth', 'Event date') . $date('asof', 'Calculate as of') . '</div>', 'Calculate Anniversary'],
                'leap-year' => ['Enter a Year', $input('year', 'Year', 'number',
                    'min="1" max="9999" step="1" inputmode="numeric"'), 'Check Leap Year'],
            };
            return $html . '<h2>' . $heading . '</h2>' . $fields . '<button type="submit">' . $button . '</button></div></form>';
        }
        $select = static function ($name, $label, $values, $current) {
            $markup = '<label>' . $label . '<select name="' . $name . '">';
            foreach ($values as $key => $nameLabel) {
                $markup .= '<option value="' . self::e($key) . '"' . ((string)$key === (string)$current ? ' selected' : '') . '>' . self::e($nameLabel) . '</option>';
            }
            return $markup . '</select></label>';
        };
        $zones = ['UTC' => 'UTC'];
        foreach ($cities as $city) $zones[$city['zone']] ??= $city['name'];
        $months = array_combine(range(1, 12), explode(' ', 'January February March April May June July August September October November December'));
        if ($tool === 'timezone') {
            $now = $instant->setTimezone(new DateTimeZone('America/New_York'));
            $ids = [];
            foreach ($cities as $city) {
                $id = isset($ids[$city['zone']]) ? 'city:' . $city['slug'] : $city['zone'];
                $ids[$id] = $city['name'];
            }
            foreach (Tools::CONVERTER_ZONES as $id => $info) $ids[$id] = $id . ' — ' . $info[0];
            $html .= '<input type="hidden" name="convert_zone" value="calculate"><div class="split">'
                . $select('day', 'Day', array_combine(range(1,31),range(1,31)), $now->format('j'))
                . $select('month', 'Month', $months, $now->format('n'))
                . $input('year', 'Year', 'number', 'min="1" max="9999"') . '</div>'
                . '<label>Time<input required type="time" name="time" value="' . $now->format('H:i') . '"></label>'
                . $select('fromZone', 'From this zone', $ids, 'America/New_York') . $select('toZone', 'To this zone', $ids, 'Europe/London');
        } elseif ($tool === 'business-days') {
            return $html . '<h2>Add or Subtract Business Days</h2><input type="hidden" name="unit" value="business-day">'
                . '<div class="workday">'
                . $input('startDate', 'Start date', 'date', 'min="0001-01-01" max="9999-12-31"')
                . $input('startTime', 'Start time', 'time')
                . $select('direction', 'Operation', ['future'=>'Add', 'past'=>'Subtract'], $in['direction'])
                . $input('amount', 'Business days', 'number', 'min="0" max="10000" step="1" inputmode="numeric"')
                . $select('zone', 'Time zone', $zones, $in['zone'])
                . $select('occurrence', 'Repeated hour (DST)', ['earlier'=>'Earlier occurrence', 'later'=>'Later occurrence'], $in['occurrence'])
                . '</div><button type="submit">Calculate Date</button></div></form>';
        } elseif (in_array($tool, ['date', 'weeks-and-days-ago'], true)) {
            $html .= $input('start', 'Starting date and time', 'datetime-local');
            if ($tool === 'weeks-and-days-ago') {
                $html .= $input('weeks', 'Weeks ago', 'number', 'min="0" max="1428"') . $input('days','Additional days','number','min="0" max="6"');
            } else {
                $html .= $input('amount','Amount','number','min="0" max="10000" step="any"')
                    . $select('direction','Operation',['future'=>'Add','past'=>'Subtract'],$in['direction'])
                    . $select('unit','Unit',['hour'=>'Hours','day'=>'Days','week'=>'Weeks','month'=>'Months','year'=>'Years','business-day'=>'Business days'],$in['unit']);
            }
        } elseif ($tool === 'difference' || $tool === 'days-until') {
            $html .= $input('start','Start date','date') . $input('end','End date','date');
        } elseif ($tool === 'age') {
            return $html . self::ageFields($months, $instant) . '</div></form>'
                . '<p><a href="/calculators/age-calculator#birth-years">Browse birth years by decade</a></p>';
        } elseif ($tool === 'countdown') {
            $html .= $input('name','Event name','text','maxlength="120"') . $input('target','Target date and time','datetime-local');
        } elseif ($tool === 'half-birthday' || $tool === 'day-of-week') {
            $html .= $input('date','Date','date');
        } else {
            $html .= $input('year','Year','number','min="1" max="9999"');
            if ($tool !== 'weeks-in-year') $html .= $select('month','Month',$months,$in['month']);
        }
        if ($tool !== 'timezone') $html .= $select('zone','Time zone',$zones,$in['zone']);
        return $html . '</div><button type="submit">' . ($tool === 'timezone' ? 'Convert time' : 'Calculate') . '</button>'
            . ($tool === 'timezone' ? self::pairSnapshot($instant) : '') . '</form>';
    }
}
