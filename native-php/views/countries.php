<?php
namespace WhatDateTime;

// Directory-only clocks do not create new landing pages or new routes.
$countryIndex = json_decode(file_get_contents(__DIR__.'/../data/countries.json'), true, 512, JSON_THROW_ON_ERROR);
$countryNow = $instant ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
$countryRegions = ['africa'=>'Africa', 'asia'=>'Asia', 'europe'=>'Europe', 'north-america'=>'North America', 'oceania'=>'Oceania', 'south-america'=>'South America'];
$countryRegion = $countryRegions[$slug] ?? null;
$countryCities = $countryCodes = $zoneCodes = $citySlugs = $regionCities = [];
foreach ($countryIndex as $code => [$countryName, $countryZone]) {
    $zoneCodes[$countryZone] = $countryCodes[$countryName] = $code;
}
foreach ($cities as $place) {
    $countryCities[$place['zone']] ??= $place;
    $citySlugs[$place['name']] = $place['slug'];
    if ($place['region'] !== $slug) continue;
    $code = $zoneCodes[$place['zone']] ?? $countryCodes[$place['country']];
    $regionCities[] = [$place['name'], $code, $place['zone']];
}
$countryRows = $countryIndex;
if ($countryRegion) {
    $extra = json_decode(file_get_contents(__DIR__.'/../data/region-clocks.json'), true, 32, JSON_THROW_ON_ERROR);
    $regionCities = array_merge($regionCities, $extra[$slug]);
    usort($regionCities, static fn($a, $b) => strcasecmp($a[0], $b[0]));
    // Some places are useful in both directories. Never duplicate a country in the world list.
    $alsoListed = ['europe'=>['CY'], 'asia'=>['TR','RU'], 'oceania'=>['TL']];
    $countryRows = array_filter($countryIndex, static fn($row, $code) =>
        $row[2] === $slug || in_array($code, $alsoListed[$slug] ?? [], true), ARRAY_FILTER_USE_BOTH);
}
$countryRow = static function (string $code, bool $featured = false, ?array $specificCity = null)
    use ($countryIndex, $countryNow, $countryCities, $citySlugs, $isAmpView): void {
    [$name, $zone] = $countryIndex[$code];
    $city = $countryCities[$zone] ?? null;
    $link = $city['slug'] ?? null;
    $label = match ($code) {
        'AQ'=>'McMurdo Station', 'AL'=>'Tirana', 'BR'=>'São Paulo', 'CO'=>'Bogotá', 'CV'=>'Praia',
        'CW'=>'Willemstad', 'EH'=>'El Aaiún', 'IS'=>'Reykjavík', 'MD'=>'Chișinău',
        'NC'=>'Nouméa', 'PY'=>'Asunción', 'RE'=>'Saint-Denis', 'ST'=>'São Tomé', 'FO'=>'Tórshavn',
        default=>$city['name'] ?? str_replace('_', ' ', basename($zone)),
    };
    if ($specificCity) {
        $label = $name;
        [$name, , $zone] = $specificCity;
        // Multiple cities can share an IANA zone. Barcelona must not open Madrid.
        $link = $citySlugs[$name] ?? null;
    }
    $tz = new \DateTimeZone($zone);
    $local = $countryNow->setTimezone($tz);
    if (!$isAmpView) {
        $epoch = $countryNow->getTimestamp();
        $shifts = [];
        foreach ($tz->getTransitions($epoch - 31536000, $epoch + 2 * 31536000) as $change) {
            $shifts[] = [$change['ts'], $change['offset']];
        }
    }
    $tag = $link ? 'a' : ($isAmpView ? 'div' : 'button');
    $flag = '&#'.(127397 + ord($code[0])).';&#'.(127397 + ord($code[1])).';';
?>
 <li>
  <<?=$tag?> class="ct-place"<?php if ($link): ?> href="/time/<?=h($link)?>"<?php elseif (!$isAmpView): ?> type="button" aria-haspopup="dialog" disabled<?php endif; ?>>
   <span class="ct-flag" aria-hidden="true"><?=$flag?></span>
   <span class="ct-name"><strong><?=h($name)?></strong><?php if ($label !== $name): ?><small><?=h($label)?></small><?php endif; ?></span>
   <time datetime="<?=$local->format('c')?>"<?php if (!$isAmpView): ?> data-zone="<?=h($zone)?>" data-code="<?=$code?>" data-shifts="<?=json_encode($shifts)?>"<?php endif; ?>><span><?=$local->format($featured ? 'D, j M' : 'D')?></span> <b><?=$local->format($featured ? 'H:i:s' : 'H:i')?></b></time>
  </<?=$tag?>>
 </li>
<?php }; ?>
<div class="ct-directory">
 <?php if (!$isAmpView): ?>
 <div class="ct-controls" hidden>
   <label class="ct-filter">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
    <input type="search" aria-label="Search by country or city" placeholder="Search by country or city" autocomplete="off" aria-controls="ct-cities ct-list">
   </label>
   <span role="status"></span>
 </div>
 <?php endif; ?>
 <section class="ct-major" aria-label="<?=$countryRegion ? 'Major cities' : 'Popular country clocks'?>">
 <?php if ($countryRegion): ?>
  <h2>Time in Major Cities in <?=$countryRegion?></h2>
  <ul class="ct-cities" id="ct-cities">
   <?php foreach ($regionCities as $entry) $countryRow($entry[1], true, $entry); ?>
  </ul>
 <?php else: ?>
  <ul class="ct-featured" id="ct-cities">
   <?php foreach (['US','JP','GB','AU'] as $countryCode) $countryRow($countryCode, true); ?>
  </ul>
 <?php endif; ?>
 </section>
 <section class="ct-countries" aria-labelledby="ct-heading">
  <h2 id="ct-heading"><?=$countryRegion ? 'Time in Countries in '.$countryRegion : 'All Countries'?></h2>
  <div class="ct-info">
   <span><?=count($countryRows)?> countries and territories · Local time in the listed city</span>
   <span class="ct-stamp">As of <?=$countryNow->setTimezone(new \DateTimeZone('UTC'))->format('H:i \U\T\C · j M Y')?></span>
  </div>
  <ul id="ct-list">
   <?php foreach (array_keys($countryRows) as $countryCode) $countryRow($countryCode); ?>
  </ul>
 </section>
 <section class="ct-regions" aria-labelledby="ct-regions-title">
  <h2 id="ct-regions-title"><?=$countryRegion ? 'Browse Time in Other Continents' : 'City Clocks by Region'?></h2>
  <ul>
  <?php foreach ($countryRegions as $regionSlug=>$regionLabel):
    if ($slug === $regionSlug) continue; ?>
   <li><a href="/<?=$regionSlug?>"><?=$regionLabel?> <span aria-hidden="true">→</span></a></li>
  <?php endforeach; ?>
  <?php if ($countryRegion): ?><li><a href="/countries">All Countries <span aria-hidden="true">→</span></a></li><?php endif; ?>
  </ul>
 </section>
 <?php if (!$isAmpView): ?>
 <dialog class="ct-detail" aria-labelledby="ct-place-name">
   <button type="button" aria-label="Close" autofocus>×</button>
   <h2 id="ct-place-name"></h2>
   <p class="ct-location"></p>
   <time></time>
   <p class="ct-date"></p>
   <p class="ct-offset"></p>
 </dialog>
 <?php endif; ?>
</div>
