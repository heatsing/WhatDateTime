<?php
declare(strict_types=1);

namespace WhatDateTime;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Renders working forms and results without JavaScript, enhanced by converter.js. */
final class Converter
{
    public static function render(array $cities, ?array $submission = null): string
    {
        return '<div class="wdt-calculator">' . self::card($cities,$submission) . '</div>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function guide(bool $amp = false): string
    {
        $shortcuts = ['EST-PST', 'PST-EST', 'EST-IST', 'IST-EST', 'PST-IST', 'GMT-IST', 'EST-GMT', 'UTC-EST', 'CST-EST', 'EST-CET'];
        $clocks = [
            ['new-york' => 'New York'], ['london' => 'London'], ['los-angeles' => 'Los Angeles'],
            ['mumbai' => 'India (Mumbai)'], ['tokyo' => 'Tokyo'], ['sydney' => 'Sydney', 'melbourne' => 'Melbourne'],
            ['dubai' => 'Dubai'], ['paris' => 'Paris', 'berlin' => 'Berlin'], ['singapore' => 'Singapore'],
            ['beijing' => 'Beijing', 'shanghai' => 'Shanghai'],
        ];
        ob_start();
        ?>
        <h2>How time zone conversion works</h2>
        <p>In winter, <strong>3:00 PM in New York is 8:00 PM in London</strong>. To see why, compare each city’s offset from Coordinated Universal Time (UTC). New York is five hours behind UTC (UTC−5), while London is on Greenwich Mean Time (UTC+0). Add the five-hour difference to the New York time to get the London time.</p>
        <p>When you select two cities, the converter looks up both offsets in the time zone database for the date you enter. That date matters if either city changes its clocks.</p>

        <h2>Why daylight saving time changes the gap</h2>
        <p>Most of the US and Europe move their clocks forward in spring and back in autumn, but they do it on different Sundays. New York moves its clocks forward before London does in March. London moves them back in late October, before New York does in early November.</p>
        <p>During those weeks, the time difference between New York and London drops from five hours to four. A weekly call at 3:00 PM in New York then starts at 7:00 PM in London. Check the next meeting date before you change a recurring invitation.</p>

        <h2>Reading a UTC offset</h2>
        <p>UTC+5:30 means five and a half hours ahead of UTC. At noon UTC, it’s 5:30 PM in India and 5:45 PM in Nepal (UTC+5:45). A minus sign means the local clock is behind UTC. At that same moment, it’s 4:00 AM in Los Angeles in winter (UTC−8).</p>
        <p>For a meeting in a city, select the city or its regional time zone. For example, <strong>ET</strong> follows New York’s clock changes. <strong>EST</strong> always means UTC−5, and <strong>EDT</strong> always means UTC−4.</p>

        <h2>Crossing the date line</h2>
        <p>When it’s 6:00 PM on Monday in New York, it’s already Tuesday morning in Tokyo and Sydney. At 9:00 AM on Monday in Los Angeles, it’s early Tuesday in Auckland. Check the date under each clock before you send a calendar invitation.</p>

        <h2>Popular time zone conversions</h2>
        <?php if ($amp): ?>
        <p>Choose a pair to see the current time in both zones in the full converter.</p>
        <form action="/timezone-converter" method="get" target="_top">
          <input type="hidden" name="calculate" value="1">
          <input type="hidden" name="now" value="1">
          <input type="hidden" name="convert_zone" value="calculate">
        <?php else: ?>
        <p>Choose a pair to update both clocks and the hour-by-hour table above. The date and time you entered stay the same.</p>
        <?php endif; ?>
        <ul class="tzc-shortcuts">
          <?php foreach ($shortcuts as $pair): ?>
            <li><button type="submit"<?= $amp ? '' : ' form="tzc-form"' ?> name="shortcut" value="<?= self::e($pair) ?>"><?= self::e(str_replace('-', ' to ', $pair)) ?></button></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($amp): ?></form><?php endif; ?>

        <h2>Live clocks by city</h2>
        <p>Open a city clock to see the current local time and date, or browse the <a href="/countries">world clock</a>.</p>
        <ul class="tzc-cities">
          <?php foreach ($clocks as $group):
              $links = [];
              foreach ($group as $slug => $city) {
                  $label = $links ? $city : 'Time in ' . $city;
                  $links[] = '<a href="' . self::e('/time/' . $slug) . '">' . self::e($label) . '</a>';
              }
              echo '<li>' . implode(' / ', $links) . '</li>';
          endforeach; ?>
        </ul>

        <h2>India’s time difference with the US, UK and Gulf</h2>
        <p>India Standard Time (IST) stays at UTC+5:30 all year. The time difference changes when New York, San Francisco and London move their clocks. Dubai and Singapore keep the same hours year-round.</p>
        <table class="tzc-india">
          <caption>How far ahead or behind is India?</caption>
          <thead><tr><th scope="col">City</th><th scope="col">In July</th><th scope="col">In January</th></tr></thead>
          <tbody>
            <tr><th scope="row">New York</th><td>9 h 30 min ahead</td><td>10 h 30 min ahead</td></tr>
            <tr><th scope="row">San Francisco</th><td>12 h 30 min ahead</td><td>13 h 30 min ahead</td></tr>
            <tr><th scope="row">London</th><td>4 h 30 min ahead</td><td>5 h 30 min ahead</td></tr>
            <tr><th scope="row">Dubai</th><td colspan="2">1 h 30 min ahead all year</td></tr>
            <tr><th scope="row">Singapore</th><td colspan="2">2 h 30 min behind all year</td></tr>
          </tbody>
        </table>
        <p>A 9:00 AM meeting in New York starts at <strong>6:30 PM in India</strong> during US daylight saving time and <strong>7:30 PM</strong> during US standard time. Select New York and Mumbai (India, IST) above to check your meeting date.</p>
        <?php
        return ob_get_clean();
    }

    /** The standalone converter uses the same PHP calculation as the city tools. */
    private static function card(array $cities, ?array $submission): string
    {
        $page = ['kind' => 'calculator', 'calculator' => 'timezone'];
        $zones = [];
        $popular = [
            'America/New_York' => 'New York (Eastern, ET)', 'Europe/London' => 'London (GMT / BST)',
            'America/Los_Angeles' => 'Los Angeles (Pacific, PT)', 'America/Chicago' => 'Chicago (Central, CT)',
            'Asia/Tokyo' => 'Tokyo (JST)', 'Asia/Kolkata' => 'Mumbai (India, IST)', 'Asia/Shanghai' => 'Shanghai',
        ];
        // Keep distinct cities selectable even if they share an IANA time zone.
        $cityIds = $aliasZones = [];
        foreach ($cities as $city) {
            $id = $city['zone'];
            if (isset($zones[$id])) {
                $id = 'city:' . $city['slug'];
                $aliasZones[$id] = $city['zone'];
            }
            $cityIds[$city['slug']] = $id;
            $zones[$id] = $city['name'];
        }
        asort($zones);
        $zones = array_replace(array_intersect_key($popular, $zones), $zones);
        $codes = Tools::CONVERTER_ZONES;
        foreach ($codes as $code => $_) $zones[$code] = $code;
        $pairs = [
            'ACST' => 'AEST AWST NZST',
            'AEDT' => 'EST IST',
            'AEST' => 'ACST AEDT AWST BDT BST CET EST IST JST MYT NZST PHT PKT PST SAST UTC',
            'AKST' => 'HST JST MST PST',
            'ART' => 'EST',
            'AST' => 'EST IST',
            'AWST' => 'ACST AEST',
            'BRT' => 'EST IST',
            'BST' => 'AEST CDT CST EDT EST ET GMT IST MST NZST PDT PHT PST SGT UTC WIB',
            'CAT' => 'EST IST UTC',
            'CDT' => 'CST EDT EST ET GMT IST PST PT',
            'CEST' => 'BST CET CST EST GMT IST NZST PST',
            'CET' => 'AEST CST EET EST ET GMT IST JST KST MSK MYT PST SGT UTC WAT',
            'CST' => 'AEST AST CET EST HKT IST JST KST MST NZST PHT PKT PST PT SAST SGT UTC WIB',
            'CT' => 'EST IST',
            'EAT' => 'IST UTC',
            'EDT' => 'AEST CST EST GMT IST NZST PST UTC',
            'EET' => 'CET MSK',
            'EST' => 'AEST ART BRT BST CAT CDT CET CST EAT EDT ET GMT HKT HST IST JST KST MST NPT NST NZDT NZST PDT PHT PKT PST SAST SGT UTC WAT WIB Z',
            'ET' => 'BRT CAT CDT CET CST CT EAT EST GMT HKT HST IST KST MST MYT NPT PKT PST PT SAST SGT UTC WIB',
            'GMT' => 'AEST BST CET CST EAT EDT EST GST IST KST MYT NZST PST UTC WEST WIB',
            'GST' => 'IST',
            'GYT' => 'IST',
            'HKT' => 'EST IST MST',
            'HST' => 'AKST CST EST NZDT PST PT',
            'ICT' => 'WIB',
            'IST' => 'AEST BST CET CST EST GMT HKT MYT NZDT PKT SGT UTC',
            'JST' => 'AEST CET CST EST GMT IST KST NPT NZDT PST SGT UTC WIB',
            'KST' => 'BRT CST CT EST ET GMT IST JST NPT NZST PDT PHT PKT PST PT SGT UTC WIB',
            'MDT' => 'EST IST MST PST',
            'MMT' => 'IST SGT',
            'MSK' => 'CET PST',
            'MST' => 'AKST CST CT EDT EST HKT IST PHT PST',
            'MUT' => 'IST',
            'NPT' => 'IST',
            'NZDT' => 'EST IST PHT PST UTC',
            'NZST' => 'AEST EST IST PST UTC',
            'PDT' => 'AEST BRT BST CDT CST EDT EST ET GMT IST JST KST MYT NZDT NZST PHT PST WIB',
            'PHT' => 'BST EST IST KST PST WIB',
            'PKT' => 'EST IST',
            'PST' => 'AEST AKST BST CAT CST EST ET GMT HKT HST IST JST KST MSK MST MYT NZDT NZST PHT PKT SAST SGT UTC WIB',
            'PT' => 'AEST BST CST EST GMT IST PHT PKT PST WIB',
            'SAST' => 'EST IST',
            'SGT' => 'EST HKT IST JST MMT NZST PHT PKT PST SAST',
            'UTC' => 'AEST CAT CDT CET CST EAT EST GMT HKT IST JST KST MST NZDT PDT PST SGT WIB',
            'UYT' => 'IST',
            'WAT' => 'EAT',
            'WEST' => 'GMT',
            'WIB' => 'EST IST PHT PST UTC',
            'WIT' => 'WIB',
            'WITA' => 'WIB',
            'Z' => 'EST'
        ];
        $defaults = Tools::defaults($page);
        $input = $defaults;
        $error = '';
        $posted = $submission !== null || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['convert_zone']);
        if ($posted) {
            try {
                foreach (($submission ?? $_POST) as $value) if (!is_string($value)) throw new InvalidArgumentException('Enter valid calculator inputs.');
                $post = $submission ?? $_POST;
                $input['mode'] = 'custom';
                $input['start'] = $post['start'] ?? sprintf('%04d-%02d-%02dT%s', (int)($post['year'] ?? 0), (int)($post['month'] ?? 0), (int)($post['day'] ?? 0), $post['time'] ?? '');
                $input['occurrence'] = $post['occurrence'] ?? 'earlier';
                $from = $post['fromZone'] ?? ''; $to = $post['toZone'] ?? '';
                if (isset($post['shortcut'])) $post['pair'] = $post['shortcut'];
                if (!empty($post['pair']) && preg_match('/^([A-Z]{1,4})-([A-Z]{1,4})$/D', $post['pair'], $parts) && isset($codes[$parts[1]], $codes[$parts[2]])) {
                    [, $from, $to] = $parts;
                }
                if (!isset($zones[$from], $zones[$to])) throw new InvalidArgumentException('Choose a time zone from each list.');
                $input['fromZone'] = $from;
                $input['toZone'] = $to;
                if (isset($post['swap'])) {
                    [$input['fromZone'], $input['toZone']] = [$to, $from];
                    $input['mode'] = 'swap';
                }
                if (isset($post['now'])) $input['mode'] = 'live';
                if (isset($post['nine'])) $input['mode'] = 'nine';
                $calc = $input;
                foreach (['fromZone','toZone'] as $side) $calc[$side] = $aliasZones[$input[$side]] ?? $input[$side];
                $state = Tools::run($calc);
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }
        $state ??= Tools::run($defaults);
        $when = $error === '' ? $state['start']['local'] : $input['start'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d\d:\d\d$/D', $when)) $when = $state['start']['local'];
        [$year,$month,$day] = array_map('intval',explode('-',substr($when, 0, 10)));
        $year = max(1,min(9999,$year));
        $month = max(1,min(12,$month));
        $option = static fn($value, $text, $current) => '<option value="' . self::e((string)$value) . '"' . ((string)$value === (string)$current ? ' selected' : '') . '>' . self::e((string)$text) . '</option>';
        $zoneList = static function ($value) use ($zones,$codes,$popular,$option) {
            echo '<optgroup label="Cities · local time">';
            foreach ($zones as $id => $label) if (!isset($codes[$id])) echo $option($id, $popular[$id] ?? $label, $value);
            echo '</optgroup><optgroup label="US time zones · daylight saving">';
            foreach (['ET','CT','PT'] as $code) echo $option($code, $code . ' — ' . $codes[$code][0], $value);
            echo '</optgroup><optgroup label="Abbreviations · fixed offsets">';
            foreach ($codes as $code => [$title,$offset]) if (!str_contains($offset, '/')) echo $option($code, "$code (UTC$offset) — $title", $value);
            echo '</optgroup>';
        };
        ob_start();
        ?>
        <section class="tzc" aria-label="Time zone converter" data-tzc <?= $posted ? 'data-submitted' : '' ?> data-endpoint="/api/calculate">
          <div class="tzc-card">
            <form id="tzc-form" method="post" action="/timezone-converter" class="tzc-form age-card age-entry">
              <h2>Choose a Time and Two Zones</h2>
              <input type="hidden" name="convert_zone" value="calculate">
              <div class="tzc-first">
                <div><label for="tzc-day">Date</label>
                  <div class="tzc-date">
                    <select id="tzc-day" aria-label="Day" name="day"><?php for ($n=1; $n<=31; $n++) echo $option($n,$n,$day); ?></select>
                    <select aria-label="Month" name="month"><?php foreach (explode(' ','January February March April May June July August September October November December') as $n=>$title) echo $option($n+1,$title,$month); ?></select>
                    <select aria-label="Year" name="year"><?php
                      $years = range(1900,2100);
                      if ($year < 1900) array_unshift($years, $year);
                      if ($year > 2100) $years[] = $year;
                      foreach ($years as $n) echo $option($n,$n,$year);
                    ?></select>
                    <span class="tzc-calendar" hidden>
                      <svg width="21" height="21" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
                      <input aria-label="Pick a date" type="date" min="0001-01-01" max="9999-12-31" value="<?= self::e(substr($when,0,10)) ?>">
                    </span>
                  </div>
                </div>
                <div><div class="tzc-time-label"><label for="tzc-time">Time</label><button class="tzc-now age-button outline" name="now" type="submit" formnovalidate>NOW</button></div>
                  <input name="time" type="time" id="tzc-time" step="60" required value="<?= self::e(substr($when,11,5)) ?>">
                </div>
              </div>
              <div class="tzc-zones">
                <div><label for="tzc-from">From this zone</label><select id="tzc-from" name="fromZone"><?php $zoneList($input['fromZone']); ?></select></div>
                <button class="tzc-swap age-button outline" name="swap" type="submit" title="Swap time zones" aria-label="Swap time zones"><svg aria-hidden="true" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18m-5-5 5 5-5 5m5 5H3m5-5-5 5 5 5"/></svg></button>
                <div><label for="tzc-to">To this zone</label><select id="tzc-to" name="toZone"><?php $zoneList($input['toZone']); ?></select></div>
              </div>
              <label class="tzc-fold" <?= empty($state['ambiguous']) ? 'hidden' : '' ?>>This hour occurs twice
                <select name="occurrence"><?= $option('earlier','First occurrence',$state['occurrence']) . $option('later','Second occurrence',$state['occurrence']) ?></select>
              </label>
              <div class="tzc-actions">
                <button class="tzc-go age-button" type="submit" name="convert">Convert time</button>
                <select aria-label="Quick conversions" name="pair">
                  <option value="">Quick conversions (<?= array_sum(array_map(static fn($group) => 1 + substr_count($group,' '), $pairs)) ?>)</option>
                  <?php foreach ($pairs as $a=>$targets) {
                    echo '<optgroup label="From ' . self::e($a) . '">';
                    foreach (explode(' ', $targets) as $b) echo $option("$a-$b", "$a → $b", '');
                    echo '</optgroup>';
                  } ?>
                </select>
              </div>
              <p class="tzc-error age-error" role="alert"><?= self::e($error) ?></p>
            </form>
            <div class="tzc-output age-hero" aria-live="polite" aria-atomic="true" <?= $error !== '' ? 'hidden' : '' ?>>
              <h2 class="tzc-heading">The same moment in both zones</h2>
              <div class="tzc-pair">
              <?php foreach (['start'=>'From','result'=>'To'] as $key=>$caption):
                $value = $state[$key]; $clock = new DateTimeImmutable($value['local'], new DateTimeZone('UTC'));
                if ($key === 'result') echo '<span class="tzc-arrow" aria-hidden="true">→</span>'; ?>
                <div class="tzc-face">
                  <svg width="96" height="96" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <circle cx="50" cy="50" r="48" fill="white" stroke="#d8dcdf"/>
                    <?php for ($n=0; $n<12; $n++): ?><path stroke="currentColor" d="M50 4v<?= $n%3 ? 4 : 6 ?>" transform="rotate(<?= 30*$n ?> 50 50)"/><?php endfor; ?>
                    <path data-hour stroke="currentColor" stroke-linecap="round" stroke-width="2.1" d="M50 50V27" transform="rotate(<?= ($clock->format('G')%12)*30 + $clock->format('i')/2 ?> 50 50)"/>
                    <path data-minute stroke="currentColor" stroke-linecap="round" stroke-width="1.7" d="M50 50V16" transform="rotate(<?= $clock->format('i')*6 ?> 50 50)"/>
                    <circle cx="50" cy="50" r="2.5" fill="#1066ce"/>
                  </svg>
                  <div class="tzc-caption"><?= $caption ?></div>
                  <time datetime="<?= self::e($value['instant']) ?>"><?= self::e($value['time']) ?></time>
                  <strong><?= self::e($zones[$input[$key === 'start' ? 'fromZone' : 'toZone']] ?? $value['zone']) ?></strong>
                  <div data-date><?= self::e($clock->format('D, j M Y')) ?></div>
                  <small><?= self::e($value['abbreviation'] . ' · UTC' . $value['offset']) ?></small>
                </div>
              <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="tzc-extras age-actions">
            <button class="tzc-other age-button outline" type="submit" form="tzc-form" name="nine" formnovalidate>Today at 9 AM</button>
            <button class="tzc-other age-button outline" data-copy type="button" hidden>Copy result</button>
            <form method="get" action="/timezone-converter" class="tzc-reset">
              <button class="tzc-other age-button outline" data-reset type="submit">Reset</button>
            </form>
            <span role="status"></span>
          </div>
          <section class="tzc-details" aria-labelledby="tzc-hourly-title" <?= $error !== '' ? 'hidden' : '' ?>>
            <h2 id="tzc-hourly-title">24-hour conversion table</h2>
            <?= View::table($state['table'], ['From', 'To']) ?>
          </section>
          <script type="application/json" data-tzc-start><?= json_encode(['names'=>$zones,'cityIds'=>$cityIds,'aliasZones'=>$aliasZones,'copy'=>$state['copyText'],'defaultFrom'=>$defaults['fromZone'],'defaultTo'=>$defaults['toZone']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
        </section>
        <?php
        return ob_get_clean();
    }
}
