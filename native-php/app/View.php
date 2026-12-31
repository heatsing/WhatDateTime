<?php
declare(strict_types=1);
namespace WhatDateTime;

final class View
{
    public static function e(mixed $text): string { return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    public static function clock(array $state, string $endpoint, array $cities, bool $fixed = false, bool $home = false): string
    {
        $result = $state['result'];
        $date = new \DateTimeImmutable($result['instant']);
        $local = $date->setTimezone(Calculator::zone($result['zone']));
        $hour = ((int)$local->format('G') % 12) * 30 + (int)$local->format('i') / 2;
        $minute = (int)$local->format('i') * 6;
        $second = (int)$local->format('s') * 6;
        $zones = ['UTC' => 'UTC'];
        foreach ($cities as $city) $zones[$city['zone']] ??= $city['name'];
        $zones[$result['zone']] ??= $result['zone'];
        $value = '<div class="clock-value" data-clock>' . self::e($state['answer']) . '</div>'
               . '<p data-clock-date>' . self::e($result['date']) . '</p>';
        $offset = 'UTC' . $result['offset'];
        $cityClock = isset($state['city']);
        $display = $home
            ? '<p data-clock-zone>' . self::e($zones[$result['zone']] . ' · ' . $offset) . '</p>' . $value
            : $value . '<p data-clock-zone>' . self::e($result['zone'] . ' (' . $offset . ')') . '</p>';
        if ($cityClock) {
            $display = '<p data-clock-zone>' . self::e($result['abbreviation'] . ' · ' . $offset) . '</p>' . $value;
        }
        $html = '<section class="' . ($cityClock ? 'city-clock' : 'panel') . '" data-clock-root data-endpoint="' . self::e($endpoint) . '"'
              . ' data-fixed="' . ($fixed ? 'true' : 'false') . '"' . ($home ? ' data-home-clock' : '') . '>'
              . ($cityClock ? '<div class="city-face">' : '')
              . '<div class="clock-layout"><div>' . $display . '</div>'
              . '<svg class="analog-clock" viewBox="0 0 220 220" aria-hidden="true">'
              . '<circle cx="110" cy="110" r="104" fill="white" stroke="#536b8d" stroke-width="2"/>';
        if ($cityClock) {
            $html .= '<circle cx="110" cy="110" r="97" fill="none" stroke="#7295aa" pathLength="60" stroke-dasharray=".10 .90" stroke-width="4"/>';
        }
        for ($number = 1; $number <= 12; $number++) {
            $angle = $number * M_PI / 6;
            $html .= '<text x="' . (110 + 84 * sin($angle)) . '" y="' . (115 - 84 * cos($angle)) . '" text-anchor="middle" fill="#10264b" font-size="15">' . $number . '</text>';
        }
        foreach (['hour' => [60, $hour, 5], 'minute' => [32, $minute, 3], 'second' => [24, $second, 1]] as $hand => $values) $html .= '<line data-hand="' . $hand . '" x1="110" y1="110" x2="110" y2="' . $values[0] . '" transform="rotate(' . $values[1] . ' 110 110)" stroke="' . ($hand === 'second' ? '#b42318' : '#10264b') . '" stroke-width="' . $values[2] . '" stroke-linecap="round"/>';
        $html .= '<circle cx="110" cy="110" r="4" fill="#b42318"/></svg></div><div class="actions">';
        if (!$fixed) $html .= self::select('clock-zone', 'Location / time zone', $zones, $result['zone']);
        $html .= '<button type="button" class="secondary" data-clock-format aria-label="Use 24-hour format">'
               . ($home || $cityClock ? 'Use 24h' : 'Use 24-hour format') . '</button>'
               . '<button type="button" class="secondary" data-clock-copy aria-label="Copy time">'
               . ($home ? 'Copy' : 'Copy time') . '</button></div>';
        if ($home) {
            $html .= '<dl class="home-clock-facts" aria-label="Today">'
                   . '<div><dt>Day of year</dt><dd data-home-fact="day">' . self::e($state['dayOfYear'] . ' of ' . $state['daysInYear']) . '</dd></div>'
                   . '<div><dt>ISO week</dt><dd data-home-fact="week">' . self::e($state['isoWeek']) . '</dd></div>'
                   . '<div><dt>Days left in year</dt><dd data-home-fact="left">' . ($state['daysInYear'] - $state['dayOfYear']) . '</dd></div></dl>';
        }
        $html .= '<p data-clock-status role="status" class="muted">Reference zone shown above. The clock synchronizes after loading.</p>'
               . '<script type="application/json" data-clock-state>' . json_encode($state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) . '</script>';
        if ($cityClock) $html .= '</div><div data-city-details>' . self::cityDetails($state) . '</div>';
        if ($fixed) $html .= self::cityFacts($state);
        return $html . '</section>';
    }
    public static function cityFacts(array $state): string
    {
        return '<section data-clock-facts><h2>Time zone and clock changes</h2>'
            . self::table($state['facts'], ['Time-zone fact', 'Value']) . '</section>';
    }
    public static function cityDetails(array $state): string
    {
        $source = $state['city'];
        $html = '<section class="city-comparison"><h2>Compare current city times</h2><div class="city-times">';
        foreach ($state['comparisons'] as $city) {
            $moment = $city['result'];
            $html .= '<div data-comparison-clock data-offset="' . self::e($moment['offsetMinutes']) . '"><a href="/time/' . self::e($city['slug']) . '">' . self::e($city['name']) . '</a>'
                . '<p data-comparison-time>' . self::e($moment['time']) . '</p><p data-comparison-date>' . self::e($moment['date']) . '</p>'
                . '<p class="city-gap">' . self::e($city['difference']) . '</p>'
                . '<p class="city-zone">' . self::e($moment['abbreviation'] . ' · UTC' . $moment['offset']) . '</p>'
                . '<a class="city-convert" href="/timezone-converter#' . $source['slug'] . '-to-' . $city['slug'] . '">'
                . self::e($source['name'] . ' to ' . $city['name']) . ' <span aria-hidden="true">→</span></a></div>';
        }
        return $html . '</div></section>' . self::cityOffice($state);
    }
    public static function cityOffice(array $state): string
    {
        $source = $state['city'];
        $city = self::e($source['name']);
        return '<section class="city-office"><h2>9 AM–5 PM in ' . $city . '</h2>'
            . '<p>Local times for ' . self::e($state['result']['date']) . ' in ' . $city . '.</p>'
            . self::table($state['office'], ['City', '9 AM source time', '5 PM source time'])
            . '<a class="city-convert" href="/timezone-converter#from=' . $source['slug'] . '">Convert from ' . $city . ' <span aria-hidden="true">→</span></a></section>';
    }
    public static function table(array $rows, array $head = ['Input', 'Result']): string
    {
        $html = '<div class="table-scroll" tabindex="0"><table><thead><tr>';
        foreach ($head as $title) $html .= '<th scope="col">' . self::e($title) . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) $html .= '<td>' . self::e($cell) . '</td>';
            $html .= '</tr>';
        }
        return $html . '</tbody></table></div>';
    }
    private static function answer(array $state): string
    {
        $html = '<div class="answer"><p class="eyebrow">' . (($state['mode'] ?? '') === 'live' ? 'Current calculation' : 'Calculated result') . '</p>';
        $html .= '<p class="answer-value" data-answer>' . self::e($state['answer']) . '</p>';
        if (isset($state['unit'], $state['start'])) {
            $start = Calculator::calendar(substr($state['start']['local'], 0, 10));
            $html .= '<p class="muted" data-answer-basis>Based on ' . self::e($start->format('M j, Y') . ' in ' . $state['start']['zone']) . '.</p>';
        }
        $html .= '<p data-formula>' . self::e($state['formula']) . '</p>';
        if (isset($state['unit'], $state['start'], $state['result'])) {
            $html .= '<dl class="answer-conditions" data-answer-conditions>';
            foreach (['start' => 'Starting point', 'result' => 'Result date and time'] as $key => $label) {
                $moment = $state[$key];
                $html .= '<div><dt>' . $label . '</dt><dd><time datetime="' . self::e($moment['instant']) . '">'
                       . self::e($moment['date'] . ' — ' . $moment['time']) . '</time><br><span class="muted">'
                       . self::e($moment['zone'] . ' (UTC' . $moment['offset'] . ')') . '</span></dd></div>';
            }
            $html .= '</dl>';
        }
        if (isset($state['differenceHours'])) {
            $html .= '<div class="paired-times">';
            foreach (['start' => 'Source time', 'result' => 'Destination time'] as $key => $label) {
                $moment = $state[$key];
                $html .= '<div><strong>' . $label . '</strong><p>' . self::e($moment['time'] . ' — ' . $moment['date']) . '</p><p>' . self::e($moment['zone'] . ' (UTC' . $moment['offset'] . ')') . '</p></div>';
            }
            $html .= '</div>';
        }
        if (isset($state['dateShift'])) {
            $days = abs($state['dateShift']);
            $shift = $days . ($days === 1 ? ' calendar day' : ' calendar days') . ($state['dateShift'] > 0 ? ' later.' : ' earlier.');
            $html .= '<p>' . ($days === 0 ? 'The result stays on the starting calendar date.' : $shift) . '</p>';
        }
        if (isset($state['rules'])) $html .= '<p class="note">' . self::e($state['rules']) . '</p>';
        return $html . '</div>';
    }

    public static function result(array $state, string $tool = ''): string
    {
        $dateTool = in_array($tool, [
            'business-days','week-number','anniversary','leap-year','date','weeks-and-days-ago',
            'difference','days-until','countdown','day-of-week','calendar','days-in-month','weeks-in-year',
        ], true);
        if ($dateTool) {
            ob_start();
            require __DIR__.'/../views/date-result.php';
            $html = ob_get_clean();
            // Keep the hourly comparison table. Other totals now appear in the cards.
            if (($state['unit'] ?? '') !== 'hour') unset($state['table']);
        } else {
            $html = self::answer($state);
        }
        $html .= '<!--wdt-details-->';
        if (isset($state['timeline'])) {
            $html .= '<section class="business-timeline"><h2>Calculation timeline</h2>';
            $html .= '<ol class="timeline">';
            foreach ($state['timeline'] as $i => $step) $html .= '<li><strong>' . ['Starting time', 'Halfway', 'Result'][$i] . '</strong><br>' . self::e($step['time']) . '<br>' . self::e($step['date']) . '</li>';
            $html .= '</ol></section>';
        }
        if (isset($state['calendar'])) {
            $html .= '<section class="calendar-details"><h2>Result calendar</h2>';
            if ($dateTool || isset($state['unit'], $state['direction'], $state['dateShift'])) $html .= '<p class="muted">The Week column shows the ISO week number of the Monday in each row.</p>';
            $html .= '<div class="table-scroll"><table class="calendar"><thead><tr>';
            foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Week'] as $day) $html .= '<th scope="col">' . $day . '</th>';
            $html .= '</tr></thead><tbody>';
            foreach (array_chunk($state['calendar'], 7) as $week) {
                $html .= '<tr>';
                foreach ($week as $day) {
                    $selected = $day['date'] === substr($state['result']['local'] ?? '', 0, 10);
                    $html .= '<td class="' . ($selected ? 'selected-date' : ($day['inMonth'] ? '' : 'muted')) . '"><time datetime="' . self::e($day['date']) . '">' . $day['day'] . '</time></td>';
                }
                $html .= '<td title="ISO week of this row’s Monday">' . self::e($week[1]['isoWeek']) . '</td></tr>';
            }
            $html .= '</tbody></table></div></section>';
        }
        if (isset($state['table'])) $html .= '<h2>' . (isset($state['differenceHours']) ? '24-hour conversion table' : 'Calculation details') . '</h2>' . self::table($state['table']);
        if (isset($state['overlap'])) $html .= '<h2>Working-hour overlap</h2>' . ($state['overlap'] ? self::table($state['overlap'], ['Source local time', 'Destination local time']) : '<p>No shared 9 AM–5 PM weekday slots on the selected date.</p>');
        if (isset($state['transitions'])) {
            $html .= '<h2>Clock changes in the selected year</h2>';
            foreach ($state['transitions'] as $zone => $rows) {
                $html .= '<h3>' . self::e($zone) . '</h3>';
                $html .= $rows ? self::table(array_map(fn($r) => [$r['instant'], $r['offset'] . ' minutes from UTC (' . $r['abbreviation'] . ')'], $rows), ['Transition instant', 'New offset']) : '<p>No clock changes in this year.</p>';
            }
        }
        if (isset($state['periods'])) $html .= '<h2>Time difference through the selected year</h2><p>Each interval ends at the next transition; boundaries are UTC instants.</p>' . self::table($state['periods'], ['From (inclusive)', 'Until (exclusive)', 'Destination minus source']);
        if (isset($state['nearby'])) {
            $html .= '<h2>Nearby calculations</h2><p>These comparisons use the same starting point and time zone as your calculation.</p><div class="table-scroll" tabindex="0"><table><thead><tr><th>Calculation</th><th>Result</th></tr></thead><tbody>';
            foreach ($state['nearby'] as $row) $html .= '<tr><td>' . ($row['path'] ? '<a href="' . self::e($row['path']) . '">' . self::e($row['label']) . '</a>' : self::e($row['label'])) . '</td><td>' . self::e($row['answer']) . '</td></tr>';
            $html .= '</tbody></table></div>';
        }
        return $html;
    }
    public static function parts(array $state, string $tool = ''): array
    {
        return explode('<!--wdt-details-->', self::result($state, $tool), 2);
    }
    public static function input(string $name, string $label, string $type, mixed $value, string $extra = ''): string
    {
        return '<label>' . self::e($label) . '<input name="' . self::e($name) . '" type="' . self::e($type) . '" value="' . self::e($value) . '" ' . $extra . ' required></label>';
    }
    public static function select(string $name, string $label, array $options, mixed $value): string
    {
        $html = '<label>' . self::e($label) . '<select name="' . self::e($name) . '">';
        foreach ($options as $key => $text) $html .= '<option value="' . self::e($key) . '"' . ((string)$key === (string)$value ? ' selected' : '') . '>' . self::e($text) . '</option>';
        return $html . '</select></label>';
    }
    public static function zones(array $in, array $cities): array
    {
        $zones = ['UTC' => 'UTC'];
        foreach ($cities as $city) $zones[$city['zone']] ??= $city['name'] . ' — ' . $city['zone'];
        if (!isset($zones[$in['zone']])) $zones[$in['zone']] = $in['zone'];
        return $zones;
    }
}
