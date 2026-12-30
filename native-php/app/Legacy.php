<?php
declare(strict_types=1);

/**
 * Exact redirects from the retired page families. Fragments preselect a tool
 * without making a new server URL. Unknown slugs fall through to the router.
 */
final class Legacy
{
    private const ALIASES = [
        'date-calculator'           => ['/calculators/date-calculator', 308],
        'time-difference-calculator'=> ['/calculators/time-difference', 308],
        'age-calculator'            => ['/calculators/age-calculator', 308],
        'countdown-timer'           => ['/calculators/countdown', 308],
        'time-zone-converter'       => ['/timezone-converter', 301],
        'calculators/timezone-converter' => ['/timezone-converter', 301],
    ];

    public static function status(string $slug): int
    {
        return self::ALIASES[$slug][1] ?? 301;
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
            return $dates ? "/calculators/time-difference#start={$dates[0]}&end={$dates[1]}" : null;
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
        return "/calculators/$tool#amount=$amount&unit={$rule['unit']}&direction={$rule['direction']}";
    }

    private static function catalog(): array
    {
        static $data;
        return $data ??= json_decode(file_get_contents(__DIR__ . '/../data/legacy.json'), true, 32, JSON_THROW_ON_ERROR);
    }
}
