<?php
/** Run php tests/site.php from any directory. Only private loopback servers are contacted. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(2);

$dir = dirname(__DIR__);
$log = tmpfile();
function startLoopbackServer(string $mode): string {
    global $dir, $log;
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $err);
    if (!$listener) throw new RuntimeException($err);
    $address = stream_socket_get_name($listener, false);
    fclose($listener);
    $environment = getenv();
    $environment['WDT_ENV'] = $mode;
    unset($environment['PHP_CLI_SERVER_WORKERS']);
    $process = proc_open(
        [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-S', $address, '-t', 'public', 'router.php'],
        [0=>['pipe','r'], 1=>$log, 2=>$log], $pipes, $dir, $environment
    );
    if (!is_resource($process)) throw new RuntimeException('Cannot start PHP development server');
    fclose($pipes[0]);
    register_shutdown_function(static function () use ($process) {
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }
    });
    for ($i = 0; $i < 100; ++$i) {
        if ($sock = @stream_socket_client("tcp://$address", $errno, $err, 0.2)) {
            fclose($sock);
            break;
        }
        if (!proc_get_status($process)['running']) break;
        usleep(25000);
    }
    if (!$sock) {
        rewind($log);
        throw new RuntimeException(stream_get_contents($log) ?: 'No loopback listener');
    }
    return $address;
}
$failures = [];
$requests = 0;
function expect(bool $ok, string $message): void {
    global $failures;
    if (!$ok) $failures[$message] = true;
}
function request(string $path, int $expected = 200, string $method = 'GET', string $body = '', string $type = 'application/json', bool $production = false): array {
    global $requests;
    static $servers = [];
    $mode = $production ? 'production' : 'preview';
    $address = $servers[$mode] ??= startLoopbackServer($mode);
    ++$requests;
    if (!str_starts_with($path, '/') || preg_match('/[\s\r\n]/', $path)) throw new RuntimeException('Invalid local path');
    $socket = stream_socket_client("tcp://$address", $errno, $error, 3);
    if (!$socket) throw new RuntimeException($error);
    stream_set_timeout($socket, 5);
    $content = $method === 'POST' ? "Content-Type: $type\r\nContent-Length: ".strlen($body)."\r\n" : '';
    fwrite($socket, "$method $path HTTP/1.0\r\nHost: $address\r\nConnection: close\r\n$content\r\n$body");
    $raw = stream_get_contents($socket);
    fclose($socket);
    [$head, $html] = array_pad(explode("\r\n\r\n", $raw, 2), 2, '');
    $lines = explode("\r\n", $head);
    $status = (int)(explode(' ', array_shift($lines))[1] ?? 0);
    $headers = [];
    foreach ($lines as $line) {
        [$name,$value] = explode(':', $line, 2);
        $headers[strtolower($name)] = trim($value);
    }
    expect($status === $expected, "$method $path returned $status instead of $expected");
    if (!preg_match('~^/(?:assets/|icons/|favicon\.ico$|manifest\.webmanifest$|sw\.js$|offline\.html$)~', $path)) {
        if (!$production) expect(str_contains($headers['x-robots-tag'] ?? '', 'noindex'), "$path missing preview robots header");
        expect(!preg_match('~(?:<b>)?(?:Warning|Deprecated|Fatal error|Notice)(?:</b>)?:\s+.+? on line ~i', $html), "PHP error in $path");
    }
    return [$headers, $html];
}
function api(array $params): array {
    [$headers, $json] = request('/api/calculate', 200, 'POST', json_encode($params, JSON_THROW_ON_ERROR));
    expect(str_contains($headers['content-type'] ?? '', 'application/json'), 'API response type');
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}
function checkSidebar(string $html): void {
    preg_match('~<aside class="age-side"[^>]*>(.*?)</aside>~s', $html, $sidebar);
    expect(substr_count($html, 'Other Date Tools')===1 && str_contains($sidebar[1] ?? '', 'Other Date Tools'),
        'Related tools belong in the sidebar exactly once');
    expect(preg_match_all('~<a href="/[^"]+" class="age-card">~', $sidebar[1] ?? '')===4, 'Four related tools in the sidebar');
}

function expectFaq(string $entry, array $questions, string $label): void {
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $entry, $ld);
    $graph = json_decode($ld[1] ?? '{}', true)['@graph'] ?? [];
    $faqItems = array_column($graph, 'mainEntity', '@type')['FAQPage'] ?? [];
    expect(count($questions) === count($faqItems), "$label FAQ schema count");
    foreach ($questions as $i=>$qa) {
        expect(str_contains($entry, '<summary>'.htmlspecialchars($qa['question']).'</summary>') &&
            str_contains($entry, '<p>'.htmlspecialchars($qa['answer']).'</p>') &&
            ($faqItems[$i]['name'] ?? null) === $qa['question'] &&
            ($faqItems[$i]['acceptedAnswer']['text'] ?? null) === $qa['answer'], "$label FAQ mismatch $i");
    }
}

$base = 'https://whatdatetime.com';
[$head,$robots] = request('/robots.txt');
expect((bool)preg_match('~^Disallow:\s*/\s*$~m', $robots), 'Preview allows crawlers');
[$head,$xml] = request('/sitemap.xml');
expect(str_contains($head['content-type'] ?? '', 'application/xml'), 'Sitemap MIME type');
preg_match_all('~<loc>([^<]+)</loc>~', $xml, $loc);
$paths = [];
foreach ($loc[1] as $url) {
    expect(str_starts_with($url, $base.'/'), 'Invalid sitemap host '.$url);
    $paths[] = substr($url, strlen($base));
}
$pages = json_decode(file_get_contents($dir.'/data/pages.json'), true, 64, JSON_THROW_ON_ERROR);
$cities = json_decode(file_get_contents($dir.'/data/cities.json'), true, 64, JSON_THROW_ON_ERROR);
$expected = array_map(static fn($k)=>'/'.$k, array_keys($pages));
foreach ($cities as $city) $expected[] = '/time/'.$city['slug'];
$modes = [
    'week-number'=>['day-of-week', 'Week Number Calculator', 'date=2021-01-01', 'Week 53 of 2020'],
    'anniversary'=>['age-calculator', 'Anniversary Calculator', 'birth=2020-02-29&asof=2023-02-28', '3 years'],
    'leap-year'=>['weeks-in-year', 'Leap Year Calculator', 'year=1900', '1900 is not a leap year'],
];
foreach ($modes as $mode=>[$slug]) $expected[] = '/'.$slug.'?calc='.$mode;
$toolPaths = array_filter($expected, static fn($url) => ($pages[explode('?', substr($url,1))[0]]['kind'] ?? '')==='calculator');
$regions = ['africa','asia','europe','north-america','south-america','oceania'];
sort($paths);
sort($expected);
expect($paths === $expected && count(array_unique($paths)) === 121, 'Sitemap must list exactly the 121 canonical paths');
[$public,$allow] = request('/robots.txt',production:true);
expect(!isset($public['x-robots-tag']) && !str_contains($allow,'Disallow: /') && str_contains($allow, "Sitemap: $base/sitemap.xml"), "Production robots");
foreach ($expected as $clean) {
    [$indexHeaders,$doc] = request($clean,production:true);
    expect(!str_contains($indexHeaders['x-robots-tag'] ?? '', 'noindex') &&
        str_contains($doc, 'name="robots" content="index,follow') &&
        str_contains($doc, 'rel="canonical" href="'.$base.$clean.'"'), "Blocked or noncanonical $clean");
}
expect(count($cities) === 82 && count($pages) === 36, 'Unexpected inventory');
$metadata = $assets = $ids = $fragments = $links = $graph = [];
$anchorCount = 0;
foreach ($expected as $path) {
    $ampQuery = (str_contains($path,'?') ? '&' : '?').'amp=1';
    foreach (['', $ampQuery] as $query) {
        $url = $path.$query;
        $amp = $query !== '';
        [$headers, $html] = request($url);
        if (!$amp && in_array($path, $toolPaths, true)) {
            checkSidebar($html);
        }
        expect(str_contains($html,'class="footer-inner"') && str_contains($html,'class="footer-brand"') &&
            !str_contains($html,'>All tools</a>') && !str_contains($html,'Date calculators and world clocks'), "$url simplified footer");
        expect(!str_contains($html,'/countdown"') && !str_contains($html,'Popular Countdowns'), "$url no retired countdown");
        expect(!str_contains($html,'<h2>Related tools</h2>'), "$url no standalone related tools");
        preg_match('~<main\b[^>]*>(.*)</main>\s*<footer class="site-footer">~s', $html, $matches);
        $main = $matches[1] ?? '';
        expect(substr_count($html,'class="home-directory"')===1 && substr_count($main,'id="all-tools"')===1, "$url one tool directory");
        $directory = explode('class="home-directory"', $main, 2)[1] ?? '';
        preg_match_all('~<h2>([^<]+)</h2>~', $directory, $sections);
        expect($sections[1]===['Time Zones','Calculators','Date Tools','Calendar'] &&
            substr_count($directory,'<li>')===32 && !str_contains($directory,'class="wdt-faq"'), "$url four groups above footer");
        foreach ($expected as $href) {
            if (str_ends_with($href,'-widget') || in_array($href,$toolPaths,true) || in_array($href,['/calendar','/countries','/time-zone-map','/holidays','/online-timer'],true) || in_array(substr($href,1),$regions,true)) {
                expect(substr_count($directory, 'href="'.$href.'"')===1, "$url one directory link for $href");
            }
        }
        if ($path === '/') {
            expect(str_contains($main, '<h1>Date and Time.</h1>') && str_contains($main, $pages['']['intro']), "$url home heading");
            expect(str_contains($main, $amp ? 'class="clock"' : 'data-home-clock'), "$url home clock");
            expect(substr_count($main, 'data-offset=')===36, "$url city, country and zone readings");
            expect(!str_contains($html,'half-birthday') && !str_contains($directory,'Age &amp; Anniversaries'), "$url no retired birthday group");
            expect(preg_match('~<h2>Calculators</h2>[^<]*<ul>.*?href="/age-calculator".*?href="/age-calculator[?]calc=anniversary".*?</ul>~s',$directory)===1, "$url age tools in Calculators");
            expect(!preg_match('~home-quick-links|home-dashboard|home-tools|id="tools"~', $main), "$url no retired homepage panels");
            expect((bool)preg_match('~class="home-times".*class="home-guide".*class="wdt-faq".*class="home-directory"~s', $main),
                "$url guide and FAQ before the tools directory");
            expectFaq($html, $pages['']['faq'], "$url home");
        }
        if ($path==='/countries' || in_array(substr($path,1),$regions,true)) {
            expect(str_contains($html,'id="ct-list"') && str_contains($html,'class="ct-regions"'), "$url country and region directory");
            if ($path==='/europe') {
                expect(str_contains($html,'53 countries and territories') && str_contains($html,'>Cyprus</strong>'), "$url Europe coverage");
                expect(str_contains($html,'>Barcelona</strong>') && str_contains($html,'>Saint Petersburg</strong>'), "$url regional clocks");
            }
            expect(str_contains($html,'<dialog class="ct-detail"')===!$amp, "$url live directory only");
            if ($path==='/countries') expect(str_contains($html,'247 countries and territories'), "$url country count");
            else foreach ($cities as $city) if ($path==='/'.$city['region']) {
                expect(str_contains($html,'href="/time/'.$city['slug'].'"'), "$url missing ".$city['name']);
            }
        }
        if ($path==='/time-zone-map') {
            expect(substr_count($html,'data-city-pin=')===82 && str_contains($html,'class="map-land"'), "$url map and city markers");
            expect(str_contains($html,'id="map-city"')===!$amp,"$url interactive map picker");
        }
        if ($path==='/holidays') {
            expect(str_contains($html,'class="holiday-board"') && str_contains($html,'class="holiday-list"'), "$url holiday list");
            expect(str_contains($html,'id="holiday-country"')===!$amp, "$url holiday filter");
            $days = json_decode(file_get_contents($dir.'/data/holidays.json'), true, 16, JSON_THROW_ON_ERROR)['days'];
            $start = new DateTimeImmutable('today', new DateTimeZone('UTC'));
            $today = $start->format('Y-m-d');
            $next = $start->modify('first day of next month');
            $end = $next->modify('+'.min((int)$next->format('t'), (int)$start->format('j')-1).' days');
            $until = $end->format('Y-m-d');
            $monthly = array_filter($days, static fn($row) => $row[0]>=$today && $row[0]<$until);
            preg_match_all('~<li data-country="([A-Z]+)"[^>]*>.*?<time datetime="([0-9-]+)">~s', $html, $holidayList);
            expect($holidayList[1]===array_column($monthly,1) && $holidayList[2]===array_column($monthly,0) &&
                str_contains($html,'id="holiday-heading">'.$start->format('M j, Y').' – '.$end->modify('-1 day')->format('M j, Y').'</h2>') &&
                !str_contains($html,'data-holiday-more') && !str_contains($html,'Show more holidays'), "$url rolling month from today");
            preg_match_all('~<span class="holiday-count">([^<]+)</span>~', $html, $counts);
            $labels = array_map(static function ($day) use ($start) {
                $n = $start->diff(new DateTimeImmutable($day, new DateTimeZone('UTC')))->days;
                return $n===0 ? 'Today' : 'in '.$n.($n===1?' day':' days');
            },array_column($monthly,0));
            expect($counts[1]===$labels,"$url holiday countdowns");
        }
        if (str_ends_with($path,'-widget')) {
            $widget = $pages[substr($path,1)];
            expect(str_contains($html,'id="widget-builder"') && str_contains($html,$widget['content']), "$url widget guide and builder");
            expect($amp ? str_contains($html,'Customize your '.$widget['h1']) :
                (str_contains($html,'data-kind="'.$widget['widget'].'"') && str_contains($html,'data-widget-code') &&
                 str_contains($html,'data-widget-preview') && str_contains($html,'data-widget-copy')), "$url widget controls");
            expectFaq($html, $widget['faq'], "$url widget questions");
        }
        if ($path==='/online-timer') {
            expect(str_contains($html, '<h1>Online Timer</h1>') && str_contains($html, $pages['online-timer']['content']), "$url timer guide");
            expect($amp ? substr_count($html, 'href="/online-timer#minutes=')===6 :
                (str_contains($html, 'data-timer-display') && str_contains($html,'/assets/online-timer.js')), "$url timer controls");
            expectFaq($html, $pages['online-timer']['faq'], "$url online timer");
        }
        if ($path === '/Calendar-Generator') {
            expect(str_contains($html,'<h1>Create calendar</h1>') && str_contains($html,'>Create calendar</button>'), "$url generator heading and action");
            expect(str_contains($html,'action="/Calendar-Generator"') && str_contains($html, $pages['Calendar-Generator']['content']), "$url generator form and guide");
            expectFaq($html, $pages['Calendar-Generator']['faq'], "$url generator");
        }
        if ($path === '/calendar') {
            expect(str_contains($html, 'class="month-grid"') && substr_count($html,'scope="col"')===7, "$url month grid");
            expect(substr_count($html, 'aria-current="date"')===1, "$url current date");
            expect(str_contains($html,'data-month-next')===!$amp, "$url month controls");
            expect((bool)preg_match('~<h1>Calendar</h1>\s*(?:</div>\s*)?<section class="month-grid"~', $html), "$url title only");
            expect((bool)preg_match('~class="month-grid".*id="monthly-calendar-guide".*class="wdt-faq"~s', $html), "$url guide after calendar");
            expect(str_contains($html, $pages['calendar']['content']) && count($pages['calendar']['faq'])>=6, "$url guide and answers");
            expectFaq($html, $pages['calendar']['faq'], "$url calendar");
        }
        expect(!preg_match('~search-toggle|data-site-search|role="search"|aria-label="Search"~i', explode('</header>', $html, 2)[0]), "$url has a header search control");
        expect(str_contains($headers['content-type'] ?? '', 'text/html'), "$url HTML MIME type");
        expect(preg_match_all('~<h1\b~i', $html) === 1, "$url must have one h1");
        $head = explode('</head>', $html, 2)[0];
        expect(preg_match_all('~<title>([^<]*)</title>~i', $head, $titles) === 1, "$url must have one title");
        expect(preg_match_all('~<meta name="description" content="([^"]*)"~i', $head, $descriptions) === 1, "$url must have one description");
        foreach (['title'=>$titles[1][0] ?? '', 'description'=>$descriptions[1][0] ?? ''] as $field=>$encoded) {
            $value = trim(html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            expect($value !== '', "$url empty $field");
            if ($amp) {
                expect($metadata[$path][$field] === $value, "$url $field differs from canonical");
            } else {
                expect(!in_array($value, array_column($metadata, $field), true), "$url duplicate $field");
                $metadata[$path][$field] = $value;
            }
            expect(str_contains($head, 'property="og:'.$field.'" content="'.$encoded.'"') &&
                str_contains($head, 'name="twitter:'.$field.'" content="'.$encoded.'"'), "$url social $field mismatch");
        }
        expect((bool)preg_match('~<meta name="robots" content="[^"]*noindex~i', $html), "$url not marked noindex");
        expect(substr_count($html, 'rel="canonical"') === 1 && str_contains($html, 'rel="canonical" href="'.$base.$path.'"'), "$url canonical");
        expect(!preg_match('~wp-(?:content|json|includes|admin)/|googletagmanager\.com|google-analytics\.com~i', $html), "$url contains CMS or analytics code in preview");
        expect(!str_contains($html, '\\$el.') && !str_contains($html, '\\$nextTick'), 'Escaped dollar in Alpine expression');
        expect(str_contains($html, '<html amp') === $amp, "$url wrong AMP variant");
        expect(str_contains($html, 'rel="manifest" href="/manifest.webmanifest"'), "$url missing manifest");
        expect(substr_count($html,'property="og:image"')===1 && str_contains($html,'property="og:url" content="'.$base.$path.'"'), "$url social card or canonical mismatch");
        if (!$amp) expect(str_contains($html, 'rel="amphtml" href="'.$base.$path.htmlspecialchars($ampQuery).'"'), "$url missing AMP link");
        preg_match_all('~<script[^>]+type="application/(ld\+)?json"[^>]*>(.*?)</script>~is', $html, $states, PREG_SET_ORDER);
        $hasSchema = false;
        foreach ($states as $state) {
            try {
                $data = json_decode($state[2], true, 128, JSON_THROW_ON_ERROR);
                if ($state[1] === 'ld+') $hasSchema = isset($data['@context']);
            } catch (JsonException $e) {
                expect(false, "$url invalid embedded JSON");
            }
        }
        expect($hasSchema, "$url missing structured data");
        preg_match_all('~\sid="([^"]+)"~i', $html, $matches);
        $ids[$url] = array_flip($matches[1]);
        expect(count($ids[$url]) === count($matches[1]), "$url duplicate HTML ids");
        preg_match_all('~\s(?:href|src|action)="([^"]*)"~i', $html, $refs);
        foreach ($refs[1] as $href) {
            $href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5);
            if (str_starts_with($href, $base.'/')) $href = substr($href, strlen($base));
            elseif (preg_match('~^(?:https?://|mailto:|tel:)~', $href)) continue;
            if (str_starts_with($href, '/assets/') || str_starts_with($href, '/icons/') || $href === '/manifest.webmanifest') {
                $assets[explode('?', $href, 2)[0]] = true;
                continue;
            }
            [$dest,$fragment] = array_pad(explode('#', $href, 2), 2, '');
            if ($dest === '') $dest = $url;
            $route = explode('?', $dest, 2)[0];
            expect(in_array($route, $expected, true), "$url links to noncanonical path $dest");
            if ($fragment !== '' && !str_contains($fragment,'=') && !str_contains($fragment,'-to-')) $fragments[$dest.'#'.$fragment] = [$url,$dest,$fragment];
            $links[$dest] = true;
        }
        preg_match_all('~<a\s[^>]*?href="(/[^"#]*)~i', $html, $anchors);
        $anchorCount += count($anchors[1]);
        if (!$amp) $graph[$path] = array_unique($anchors[1]);
    }
}
foreach ($fragments as [$from,$target,$fragment]) {
    expect(isset($ids[$target][$fragment]), "$from links to missing anchor $target#$fragment");
}
[, $frame] = request('/assets/time-widget.html');
expect(str_contains($frame,'name="robots" content="noindex') && !str_contains($frame, 'googletagmanager.com'), 'Widget iframe metadata');
$queue = ['/'];
$seen = [];
while ($queue) {
    $key = array_pop($queue);
    if (isset($seen[$key])) continue;
    $seen[$key] = true;
    foreach ($graph[$key] ?? [] as $link) $queue[] = $link;
}
$missing = array_diff($expected, array_keys($seen));
expect(!$missing, 'Unreachable from home via regular page links: '.implode(', ', $missing));
[$meta,$body] = request('/manifest.webmanifest');
expect(str_contains($meta['content-type'] ?? '', 'application/manifest+json'), 'Invalid app manifest MIME type');
$manifest = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
expect($manifest['scope']==='/' && $manifest['start_url']==='/' && $manifest['display']==='standalone','Invalid manifest');
foreach ($manifest['icons'] as $icon) {
    [, $bytes] = request($icon['src']);
    $size = unpack('Nwidth/Nheight',substr($bytes,16,8));
    expect($size['width'].'x'.$size['height']===$icon['sizes'], 'App icon dimension mismatch');
}
foreach ($manifest['shortcuts'] as $item) expect(in_array($item['url'],$expected,true), 'Invalid app shortcut');
[, $image] = request('/assets/whatdatetime-share.png');
expect(unpack('Nwidth/Nheight',substr($image,16,8))===['width'=>1200,'height'=>630], 'Social preview size');
[, $offline] = request('/offline.html');
expect(str_contains($offline,'noindex'), 'Offline fallback is indexable');
[, $worker] = request('/sw.js');
expect(str_contains($worker,'/offline.html'), 'Missing offline shell');
foreach (array_keys($assets) as $asset) {
    [$h, $data] = request($asset);
    expect($data !== '' && !str_contains($h['content-type'] ?? '', 'text/html'), "Missing file $asset");
    if (!str_ends_with($asset,'.css')) continue;
    preg_match_all('~url\([\x22\x27]?([^\x22\x27)]+)~', $data, $matches);
    foreach (array_unique($matches[1]) as $file) {
        if (str_starts_with($file, 'data:')) continue;
        if (!str_starts_with($file, '/')) $file = '/assets/'.ltrim($file,'./');
        request($file);
    }
}
$redirects = [
    '/countdown' => [301,'/countdown-timer'],
    '/calculators/countdown' => [301,'/countdown-timer'],
    '/countdown/?amp=1' => [301,'/countdown-timer?amp=1'],
    '/calculators/half-birthday' => [301,'/date-calculator#amount=6&unit=month&direction=future'],
    '/half-birthday' => [301,'/date-calculator#amount=6&unit=month&direction=future'],
    '/calculators/calendar' => [301,'/Calendar-Generator'],
    '/calendar-generator' => [301,'/Calendar-Generator'],
    '/calculators/calendar/?amp=1' => [301,'/Calendar-Generator?amp=1'],
    '/calculators/calendar?calculate=1&month=2&year=2028' => [301,'/Calendar-Generator?calculate=1&month=2&year=2028'],
    '/new-york-to-london-time' => [301,'/timezone-converter#new-york-to-london'],
    '/toronto-to-buenos-aires-time' => [301,'/timezone-converter#toronto-to-buenos-aires'],
    '/calculators/timezone-converter?lang=en' => [301,'/timezone-converter?lang=en'],
    '/time-zone-converter' => [301,'/timezone-converter'],
    '/time' => [301,'/countries'],
    '/90-days-from-today' => [301,'/date-calculator#amount=90&unit=day&direction=future'],
    '/24-hours-ago' => [301,'/date-calculator#amount=24&unit=hour&direction=past'],
    '/10-business-days-from-today' => [301,'/business-days#amount=10&unit=business-day&direction=future'],
    '/calculations/business-days-from-today/2' => [301,'/business-days#amount=1&unit=business-day&direction=future'],
    '/days-between-january-1-2026-and-january-2-2026' => [301,'/time-difference#start=2026-01-01&end=2026-01-02'],
    '/time/new-york/conversions/2' => [301,'/timezone-converter#from=new-york'],
    '/calculations/days-ago/2' => [301,'/date-calculator#amount=1&unit=day&direction=past'],
    '/time/london/?x=1' => [308,'/time/london?x=1'],
];
foreach ($regions as $region) $redirects['/time/regions/'.$region] = [301,'/'.$region];
foreach ($toolPaths as $path) {
    if (in_array($path, ['/Calendar-Generator','/countdown-timer'], true)) continue;
    $redirects['/calculators'.$path]=[301,$path];
}
$redirects['/calculators/date-calculator?amp=1']=[301,'/date-calculator?amp=1'];
foreach ($redirects as $old => [$code, $target]) {
    [$h] = request($old, $code);
    expect(($h['location'] ?? '') === $target, "$old wrong destination");
    expect(in_array(preg_split('~[?#]~', $target)[0], $expected, true), "$old indirect redirect");
}
[$h] = request('/calculators/calendar?ref=old',308,'POST','month=2&year=2028','application/x-www-form-urlencoded');
expect(($h['location'] ?? '')==='/Calendar-Generator?ref=old', 'Preserve generator POST and query');
foreach (['GET','POST'] as $method) {
    $query = $method==='GET' ? '?calculate=1&month=2&year=2028' : '';
    [, $html] = request('/Calendar-Generator'.$query,200,$method,$query===''?'month=2&year=2028':'','application/x-www-form-urlencoded');
    expect(str_contains($html,'<h2 data-answer>February 2028</h2>') && str_contains($html,'datetime="2028-02-29"'), "$method generator leap month");
}
foreach (['/sitemap-4.xml','/sitemap-0.xml','/sitemap-index.xml','/sitemap_index.xml','/wp-sitemap.xml','/sitemap-core.xml','/sitemap-city-hubs.xml','/sitemap.xml/'] as $previous) {
    [$header] = request($previous,301,production:true);
    expect(($header['location']??'')==='/sitemap.xml', "$previous must point to current sitemap");
}
[$iconHeaders,$iconData] = request('/favicon.ico');
expect(str_starts_with($iconData,"\0\0\1\0\1\0") && substr($iconData,22)===file_get_contents($dir.'/public/icons/icon-192.png'), 'Missing favicon');
foreach (['/wp-admin', '/wp-admin/?timestamp=1798651706696','/?p=123','/?page_id=42','/?attachment_id=12','/?s=clock','/?rest_route=/','/?feed=rss2','/?preview=true'] as $retiredAdmin) {
    [$head,$body] = request($retiredAdmin,410);
    expect(($head['x-robots-tag']??'')==='noindex' && trim($body)==='Gone', "Retired CMS request $retiredAdmin");
}
foreach (['/?utm_source=example','/?amp=1','/?p=partner','/?ref=homepage'] as $publicHome) {
    [, $doc] = request($publicHome,production:true);
    expect(str_contains($doc,'name="robots" content="index,follow') && str_contains($doc,'rel="canonical" href="'.$base.'/"'),"Homepage $publicHome");
}
[$invalidMode] = request('/age-calculator?calc=unknown&amp=1',301);
expect(($invalidMode['location']??'')==='/age-calculator?amp=1','Keep AMP when removing invalid mode');
[, $converterAmp] = request('/timezone-converter?amp=1',production:true);
expect(!str_contains($converterAmp, 'href="/timezone-converter?calculate=') && substr_count($converterAmp,'name="shortcut"')===10,'AMP shortcuts use a form');
[$resultHead,$resultDoc] = request('/timezone-converter?calculate=1&now=1&convert_zone=calculate&shortcut=EST-PST',production:true);
expect(str_contains($resultHead['x-robots-tag']??'','noindex') && !str_contains($resultDoc,'rel="amphtml"')
    && str_contains($resultDoc,'value="EST" selected') && str_contains($resultDoc,'value="PST" selected'), 'AMP converter preset works but result remains private');
foreach (['/not-a-page','/time/fake-place','/9999-days-from-today','/sitemap-time-zone-conversions-1.xml'] as $missing) {
    [, $html] = request($missing, 404);
    expect(!str_contains($html, 'rel="canonical"') && str_contains($html, 'Page not found'), "$missing wrong error view");
}
[, $head] = request('/timezone-converter', 200, 'HEAD');
expect($head === '', 'HEAD sent a body');
request('/api/calculate', 405);
request('/api/calculate', 400, 'POST', '{oops');
request('/api/calculate', 413, 'POST', str_repeat('x',8193));
request('/api/calculate', 400, 'POST', '{"tool":"clock","city":"invalid"}');
$ny = api(['tool'=>'clock','city'=>'new-york']);
expect(($ny['result']['result']['zone'] ?? '') === 'America/New_York' && str_contains($ny['cityDetails'] ?? '', 'New York'), 'City clock API');
$home = api(['tool'=>'clock','zone'=>'Asia/Shanghai','home'=>true]);
expect(count($home['homepage']['answers'] ?? []) === 6 && count($home['homepage']['cities'] ?? []) === 3, 'Home API');
$conv = api(['tool'=>'timezone','mode'=>'custom','fromZone'=>'America/New_York','toZone'=>'Europe/London','start'=>'2026-12-28T15:00']);
expect(($conv['result']['result']['local'] ?? '') === '2026-12-28T20:00', 'Time zone API');
foreach (['/', '/?amp=1'] as $url) {
    [, $html] = request($url);
    $header = explode('</header>', $html, 2)[0];
    expect(!preg_match('~<summary>(World Clock|Calendars)</summary>~i', $header), "$url shows a retired navigation item");
    $header = preg_replace('~<span class="zone-name">([^<]+)</span>~', '$1', $header);
    preg_match_all('~<summary>([^<]+)</summary>(.*?)</details>~s', $header, $menus);
    expect($menus[1] === ['Calculators','Date Tools','Calendar','Time Zones'], "$url must have four tool menus");
    expect(substr_count($header,'<summary>Date Tools</summary>')===1 && substr_count($header,'<details')===4 &&
        !str_contains($menus[2][1],'<details'), "$url one flat Date Tools menu");
    $timeTools = ['/countries', '/online-timer', '/countdown-timer', '/analog-clock-widget', '/digital-clock-widget', '/text-clock-widget', '/word-clock-widget', '/countdown-timer-widget', '/count-up-timer-widget'];
    $zones = array_map(static fn($code)=>'/timezone-converter#zone='.$code,
        ['EST','PST','GMT','CET','JST','AEST','IST','CST','UTC','MST','EET','SGT']);
    preg_match_all('~<a href="(/timezone-converter#zone=[A-Z]+)">([^<]+)</a>~', $menus[2][3], $menuZones);
    preg_match_all('~<a href="(/timezone-converter#zone=[A-Z]+)">([^<]+)</a>~', explode('</header>', $html, 2)[1], $homeZones);
    expect($menuZones[1]===$zones && $menuZones===$homeZones, "$url zone presets match the home list in order");
    array_unshift($zones, '/time-zone-map');
    expect(str_contains($header,'href="/holidays">Holidays</a>'), "$url Holidays top link");
    $calendarTools = ['/calendar','/Calendar-Generator','/day-of-week','/days-in-month',
        '/day-of-week?calc=week-number','/weeks-in-year','/weeks-in-year?calc=leap-year'];
    $calculators = array_diff($toolPaths, $timeTools, $calendarTools, ['/timezone-converter']);
    expect(count($calculators)===7, "$url calculator count");
    foreach ([$calculators,$timeTools,$calendarTools,$zones] as $i=>$targets) {
        preg_match_all('~<a href="([^"]+)">([^<]+)</a>~', $menus[2][$i], $entries);
        expect(!str_contains($menus[2][$i],'<strong>') && substr_count($menus[2][$i],'<div')===1, "$url flat menu for ".$menus[1][$i]);
        sort($entries[1]);
        sort($targets);
        expect($entries[1]===$targets, "$url incorrect targets under ".$menus[1][$i]);
        expect(count(array_unique($entries[2]))===count($targets), "$url duplicate menu label");
    }
    foreach ($modes as $mode=>[$slug,$label]) {
        $group = $mode==='anniversary' ? 0 : 2;
        expect(str_contains($menus[2][$group], 'href="/'.$slug.'?calc='.$mode.'">'.$label.'</a>'), "$url link to $mode");
    }
}
$guides = json_decode(file_get_contents($dir.'/data/calculator-modes.json'),true,64,JSON_THROW_ON_ERROR);
foreach ($modes as $mode=>[$slug,$label,$body,$answer]) {
    $key = $slug;
    $path = '/'.$key.'?calc='.$mode;
    foreach (['','&amp=1'] as $variant) {
        [$headers, $html] = request($path.$variant, production: true);
        expect(str_contains($html, '<h1>'.$label.'</h1>') && str_contains($html, 'rel="canonical" href="'.$base.$path.'"'), "Mode $mode");
        expect(!str_contains($headers['x-robots-tag']??'', 'noindex') && str_contains($html,'name="robots" content="index,follow'), "Public $mode$variant");
        expect(str_contains($html, $guides[$mode]['content']) && count($guides[$mode]['faq'])>=6, "Guide $mode$variant");
        expectFaq($html,$guides[$mode]['faq'],"$mode$variant");
        if ($variant) expect(str_contains($html,'name="calc" value="'.$mode.'"'), "AMP handoff $mode");
    }
    foreach (['POST','GET'] as $method) {
        [$headers,$html] = request($path.($method==='GET'?'&calculate=1&'.$body:''),200,$method,$method==='POST'?$body:'','application/x-www-form-urlencoded',true);
        expect(str_contains($html, 'data-answer>'.$answer.'<'), "Server form $mode $method");
        expect(str_contains($headers['x-robots-tag']??'', 'noindex') && str_contains($html,'name="robots" content="noindex,follow"'),"Private result $mode $method");
    }
    $reset = api(['resetSlug'=>$key,'tool'=>$mode,'zone'=>'Asia/Shanghai']);
    expect(($reset['input']['tool'] ?? null)===$mode, "Reset $mode");
    [, $search] = request('/api/search?q='.rawurlencode($label));
    expect((json_decode($search,true)[0]['path'] ?? '') === $path, "Search $mode");
}
[$wrongMode] = request('/business-days?calc=anniversary',301);
expect(($wrongMode['location']??'')==='/business-days', 'Drop the unrelated calculator mode');
[, $html] = request('/business-days');
expect(str_contains($html,'<h1>Business Days Calculator</h1>'), 'Unrelated mode selected on wrong tool');
foreach ($pages as $key=>$page) {
    if (!isset($page['calculator']) || $key === 'timezone-converter') continue;
    $reset = api(['resetSlug'=>$key,'zone'=>'Asia/Shanghai']);
    expect(!preg_match('~<(details|summary)\b~i', $reset['details'] ?? ''), "Always show result details for $key");
    expect(!empty($reset['result']['answer']) && !empty($reset['html']) && isset($reset['details']) && ($reset['input']['tool'] ?? null)===$page['calculator'], "Reset API $key");
}
[, $search] = request('/api/search?q=new%20york%20to%20london');
expect((json_decode($search,true)[0]['path'] ?? '') === '/timezone-converter#new-york-to-london', 'Search API');
[, $form] = request('/time-difference',200,'POST','start=2028-02-28&end=2028-03-01','application/x-www-form-urlencoded');
expect(str_contains($form,'data-answer>2 days<'), 'HTML form fallback');

// Preview forbids indexing globally. Test public and personalized responses in production mode on loopback.
$businessPath = '/business-days';
$businessFaq = $pages['business-days']['faq'];
expect(count($businessFaq) >= 6, 'Business days FAQ coverage');
foreach (['HTML'=>'', 'AMP'=>'?amp=1'] as $variant=>$suffix) {
    [$headers, $entry] = request($businessPath.$suffix, production: true);
    expect(!str_contains($headers['x-robots-tag'] ?? '', 'noindex'), "$variant business calculator must be indexable");
    expect(substr_count($entry, 'id="how-to-count-business-days"') === 1, "$variant business guide");
    expectFaq($entry, $businessFaq, "$variant business");
    preg_match('~<form\b[^>]*>.*?</form>~s', $entry, $match);
    $form = $match[0] ?? '';
    foreach (['startDate','startTime','amount','direction','zone','occurrence'] as $field) {
        expect(substr_count($form, 'name="'.$field.'"') === 1, "$variant business form missing or duplicate $field");
    }
    if ($variant === 'AMP') {
        expect(str_contains($form,'method="get"') && str_contains($form,'action="'.$businessPath.'"') &&
            str_contains($form,'name="calculate" value="1"'), 'AMP business calculator handoff');
    } else {
        expect(str_contains($form,'method="post"'), 'Business calculator POST fallback');
    }
}
$business = ['tool'=>'business-days','mode'=>'custom','amount'=>1,
    'unit'=>'business-day','direction'=>'future','zone'=>'America/New_York','occurrence'=>'earlier'];
$businessAnswer = 'Monday, January 12, 2026';
$legacyBusiness = $business + ['start'=>'2026-01-09T12:00'];
$response = api($legacyBusiness);
expect(str_contains($response['details'], '<h2>Calculation timeline</h2>') &&
    str_contains($response['details'], '<h2>Result calendar</h2>') &&
    !str_contains($response['details'], '<details'), 'Show business timeline and calendar without a toggle');
expect(($response['result']['answer'] ?? '') === $businessAnswer && str_contains($response['html'], $businessAnswer),
    'Business calculator API must return the same date in JSON and HTML');
[, $html] = request($businessPath, 200, 'POST', http_build_query($legacyBusiness), 'application/x-www-form-urlencoded');
expect(str_contains($html, 'data-answer>'.$businessAnswer.'<'), 'Legacy combined start date and time');
$fields = http_build_query($business + ['startDate'=>'2026-01-09', 'startTime'=>'12:00']);
foreach (['POST','GET'] as $method) {
    $url = $method === 'POST' ? $businessPath : $businessPath.'?calculate=1&'.$fields;
    [$headers, $html] = request($url, 200, $method, $method === 'POST' ? $fields : '', 'application/x-www-form-urlencoded', true);
    expect(str_contains($headers['x-robots-tag'] ?? '', 'noindex') &&
        str_contains($html,'rel="canonical" href="'.$base.$businessPath.'"'), "$method business result indexing");
    expect(str_contains($html, 'data-answer>'.$businessAnswer.'<'), "$method business result");
    expect(str_contains($html, $response['details']), "$method timeline and calendar match the API");
}

[, $converter] = request('/timezone-converter?calculate=1&year=2026&month=12&day=28&time=15%3A00&fromZone=America%2FNew_York&toZone=Europe%2FLondon');
checkSidebar($converter);
expect((bool)preg_match('~<section class="tzc-details"[^>]*>(.*?)</section>~s',$converter,$hourly)
    && !str_contains($hourly[0],'hidden') && !str_contains($hourly[1],'<summary>')
    && str_contains($hourly[1],'24-hour conversion table') && substr_count($hourly[1],'<tr>')===25,
    'Hourly table is visible without a click and includes 24 rows on an ordinary day');
$agePath = '/age-calculator';
$today = gmdate('Y-m-d');
[$headers, $form] = request($agePath, production: true);
checkSidebar($form);
expect(!str_contains($headers['x-robots-tag'] ?? '', 'noindex') && str_contains($form, 'name="robots" content="index,'),
    'The main age calculator must remain indexable');
expect((bool)preg_match('~<form[^>]*id="age-form"[^>]*method="post"[^>]*action="'.$agePath.'"~', $form), 'Age form POST');
expect(str_contains($form, 'form="age-form" name="pickYear" value="2000"'), 'Birth year picker submits the same form');

[, $amp] = request($agePath.'?amp=1', production: true);
expect((bool)preg_match('~<form method="get"[^>]*action="'.$agePath.'"~', $amp) &&
    str_contains($amp, 'name="calculate" value="1"'), 'AMP age calculator handoff');
foreach (['HTML'=>$form, 'AMP'=>$amp] as $variant => $entry) {
    expect(substr_count($entry, 'id="how-to-calculate-age"') === 1, "$variant missing age guide");
    expect(str_contains($entry, 'href="/date-calculator"') &&
        str_contains($entry, 'href="/time-difference"'), "$variant missing relevant age tool links");
    expectFaq($entry, $pages['age-calculator']['faq'], "$variant age");
    foreach (['birthYear', 'birthMonth', 'birthDay', 'asof'] as $field) {
        expect(substr_count($entry, 'name="'.$field.'"') === 1, "Age form $variant missing or duplicate $field");
    }
    preg_match('~<input[^>]*name="asof"[^>]*value="([^"]+)"~', $entry, $date);
    expect(in_array($date[1] ?? '', [$today, gmdate('Y-m-d')], true), "Age form $variant must default to today");
}

$submitAge = static function (array $input, string $method = 'POST') use ($agePath, $base): string {
    $fields = http_build_query($input);
    $path = $method === 'GET' ? $agePath.'?'.$fields : $agePath;
    [$headers, $html] = request($path, 200, $method, $method === 'POST' ? $fields : '', 'application/x-www-form-urlencoded', true);
    expect(str_contains($headers['x-robots-tag'] ?? '', 'noindex') && str_contains($html, 'name="robots" content="noindex'),
        "$method age submission must not be indexed");
    expect(str_contains($headers['cache-control'] ?? '', 'no-store') && !str_contains($html, 'googletagmanager.com'),
        "$method age submission must not be cached or tracked");
    expect(str_contains($html, 'rel="canonical" href="'.$base.$agePath.'"') &&
        !preg_match('~href="[^"]*(?:birth|asof|pickYear)=~i', $html), "$method age submission exposes a personal URL");
    return $html;
};
$example = ['birthYear'=>1990, 'birthMonth'=>3, 'birthDay'=>15, 'asof'=>'2026-12-30'];
$handoff = ['calculate'=>1, 'wdt_action'=>'calculate', 'tool'=>'age', 'mode'=>'custom'] + $example;
foreach (['POST'=>$submitAge($example), 'AMP'=>$submitAge($handoff, 'GET')] as $variant => $result) {
    checkSidebar($result);
    preg_match('~<main\b[^>]*>(.*?)</main>~s', $result, $main);
    $text = preg_replace('~(?:<[^>]+>|\s)+~', ' ', $main[1] ?? '');
    foreach (['Born March 15, 1990', '36 years 9 months 15 days', 'Total Days 13,439', '75 Days Until Birthday',
              'Pisces', 'Age 40 March 15, 2030', 'Age 50 March 15, 2040', 'Age 60 March 15, 2050'] as $value) {
        expect(str_contains($text, $value), "$variant age result missing $value");
    }
    expect(str_contains($result, 'name="edit" value="1"'), "$variant age result missing update action");
    expect(!str_contains($result, 'id="how-to-calculate-age"') &&
        substr_count($result, 'data-total="') === 8 && str_contains($result, 'data-age-basis'),
        "$variant should show the personal result and eight lifetime counters");
}
$oldLink = $submitAge(['calculate'=>1, 'birth'=>'1990-03-15', 'asof'=>'2026-12-31'], 'GET');
expect((bool)preg_match('~<strong>74</strong>\s*<span>Days Until Birthday</span>~', $oldLink),
    'Legacy GET must count one fewer day to the birthday on December 31');
$legacy = ['birth'=>'2000-02-29', 'asof'=>'2025-02-28'];
$result = $submitAge($legacy);
expect(str_contains($result, '<h1>Born February 29, 2000</h1>') && str_contains($result, '<strong>25</strong>years'),
    'Legacy birth date and leap day anniversary');
$edit = $submitAge($legacy + ['edit'=>1]);
foreach (['birthYear'=>'2000', 'birthDay'=>'29', 'asof'=>'2025-02-28'] as $field=>$value) {
    expect((bool)preg_match('~<input[^>]*name="'.$field.'"[^>]*value="'.$value.'"~', $edit), "Edit lost $field");
}
expect(str_contains($edit, '<option value="2" selected>February</option>') && !str_contains($edit, '<h1>Born '), 'Edit must restore the month and form');
$invalid = ['birthYear'=>2001, 'birthMonth'=>2, 'birthDay'=>29, 'asof'=>'2025-02-28'];
$error = $submitAge($invalid);
expect(str_contains($error, 'role="alert"') && str_contains($error, 'id="age-form"') && !str_contains($error, '<h1>Born '),
    'An invalid February 29 must show a correctable error');
expect(str_contains($submitAge($invalid + ['pickYear'=>2000]), '<h1>Born February 29, 2000</h1>'),
    'The year picker must override the typed year and retain the month and day');

rewind($log);
$serverOutput = stream_get_contents($log);
if (preg_match('~PHP (?:Warning|Deprecated|Fatal error|Notice|Parse error):[^\r\n]*~', $serverOutput, $message)) {
    expect(false, $message[0]);
}
printf("%d HTTP checks on loopback. %d pages and their AMP variants, %d internal anchors, %d unique link targets, %d assets, %d redirects.\n",
    $requests, count($paths), $anchorCount, count($links), count($assets), count($redirects));
foreach (array_keys($failures) as $message) fwrite(STDERR, "FAIL $message\n");
if (!$failures) echo "PASS: site structure, preview metadata, canonical links, API, forms, business days and age results, indexing and redirects.\n";
exit((int)(bool)$failures);
