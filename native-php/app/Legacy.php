<?php
declare(strict_types=1);

/**
 * Exact redirects from the retired page families. Fragments preselect a tool
 * without making a new server URL. Unknown slugs fall through to the router.
 */
final class Legacy
{
    private const ALIASES = [
        'time-difference-calculator' => ['/time-difference', 308],
        'countdown' => ['/countdown-timer', 301],
        'calculators/date-calculator' => ['/date-calculator', 301],
        'calculators/business-days' => ['/business-days', 301],
        'calculators/time-difference' => ['/time-difference', 301],
        'calculators/age-calculator' => ['/age-calculator', 301],
        'calculators/countdown' => ['/countdown-timer', 301],
        'calculators/days-until' => ['/days-until', 301],
        'calculators/day-of-week' => ['/day-of-week', 301],
        'calculators/days-in-month' => ['/days-in-month', 301],
        'calculators/weeks-in-year' => ['/weeks-in-year', 301],
        'calculators/half-birthday' => ['/date-calculator#amount=6&unit=month&direction=future', 301],
        'half-birthday' => ['/date-calculator#amount=6&unit=month&direction=future', 301],
        'calculators/weeks-and-days-ago' => ['/weeks-and-days-ago', 301],
        'calculators/calendar'      => ['/Calendar-Generator', 301],
        'time/regions/africa' => ['/africa', 301],
        'time/regions/asia' => ['/asia', 301],
        'time/regions/europe' => ['/europe', 301],
        'time/regions/north-america' => ['/north-america', 301],
        'time/regions/south-america' => ['/south-america', 301],
        'time/regions/oceania' => ['/oceania', 301],
        'time'                      => ['/countries', 301],
        'calendar-generator'        => ['/Calendar-Generator', 301],
        'time-zone-converter'       => ['/timezone-converter', 301],
        'calculators/timezone-converter' => ['/timezone-converter', 301],
    ];

    public static function status(string $slug): int
    {
        return self::ALIASES[$slug][1] ?? 301;
    }

    /** Only retired sitemap entry points, never arbitrary XML resources. */
    public static function sitemapAlias(string $slug): bool
    {
        return in_array($slug, ['sitemap_index.xml','sitemap-index.xml','wp-sitemap.xml','sitemap-core.xml','sitemap-city-hubs.xml'], true)
            || preg_match('~^sitemap-[0-9]{1,2}\.xml$~D', $slug) === 1;
    }

    /** Old CMS permalinks and feeds must not silently render the live homepage. */
    public static function retiredHomeQuery(array $query): bool
    {
        foreach (['p','page_id','attachment_id'] as $key) {
            if (is_string($query[$key] ?? null) && preg_match('/^[1-9][0-9]*$/D', $query[$key])) return true;
        }
        return isset($query['s']) || isset($query['rest_route']) || isset($query['feed'])
            || in_array($query['preview'] ?? null, ['true','1'], true);
    }

    public static function target(string $slug): ?string
    {
        if (isset(self::ALIASES[$slug])) return self::ALIASES[$slug][0];
        if ($slug === '' || strlen($slug) > 120) return null;

        if (str_ends_with($slug, '-time')) {
            $pair = substr($slug, 0, -5);
            [$from, $to] = array_pad(explode('-to-', $pair, 2), 2, '');
            $cities = self::catalog()['cities'];
            if ($from === $to || !isset($cities[$from], $cities[$to])) return null;
            // Some cities only appeared as destinations, and one had a partial list.
            $targets = $cities[$from]['to'];
            if ($targets !== '*' && !in_array($to, $targets, true)) return null;
            return '/timezone-converter#' . $pair;
        }

        if (str_starts_with($slug, 'days-between-')) {
            $dates = self::catalog()['dates'][$slug] ?? null;
            return $dates ? "/time-difference#start={$dates[0]}&end={$dates[1]}" : null;
        }

        if (preg_match('~^time/([a-z-]+)/conversions(?:/([2-9]))?$~D', $slug, $m)) {
            $limit = self::catalog()['cities'][$m[1]]['pages'] ?? 0;
            return (int) ($m[2] ?? 1) <= $limit ? '/timezone-converter#from=' . $m[1] : null;
        }

        if (preg_match('~^calculations/([a-z-]+)(?:/([2-9]))?$~D', $slug, $m)) {
            $rule = self::catalog()['relative'][$m[1]] ?? null;
            return $rule && (int) ($m[2] ?? 1) <= $rule['pages'] ? self::relative($rule, 1) : null;
        }

        if (preg_match('~^([1-9][0-9]{0,3})-(business-day|day|week|month|year|hour)(s?)-(from-today|from-now|ago)$~D', $slug, $m)) {
            $amount = (int) $m[1];
            if ($m[3] !== ($amount === 1 ? '' : 's')) return null;
            $rule = self::catalog()['relative'][$m[2] . 's-' . $m[4]] ?? null;
            return $rule && $amount <= $rule['max'] ? self::relative($rule, $amount) : null;
        }
        return null;
    }

    private static function relative(array $rule, int $amount): string
    {
        $tool = $rule['unit'] === 'business-day' ? 'business-days' : 'date-calculator';
        return "/$tool#amount=$amount&unit={$rule['unit']}&direction={$rule['direction']}";
    }

    private static function catalog(): array
    {
        static $data;
        return $data ??= json_decode(file_get_contents(__DIR__ . '/../data/legacy.json'), true, 32, JSON_THROW_ON_ERROR);
    }
}
