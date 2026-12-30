<?php
namespace WhatDateTime;

// One representative IANA zone per country/territory in the public-domain
// tzdb zone.tab. Names follow iso3166.tab with English display labels.
$countryIndex = json_decode(file_get_contents(__DIR__.'/../data/countries.json'), true, 512, JSON_THROW_ON_ERROR);
$countryNow = $instant ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
$countryCities = [];
foreach ($cities as $place) $countryCities[$place['zone']] ??= $place;
$countryRegions = ['africa'=>'Africa', 'asia'=>'Asia', 'europe'=>'Europe', 'north-america'=>'North America', 'oceania'=>'Oceania', 'south-america'=>'South America'];
$countryRegion = $countryRegions[$slug] ?? null;
$countryRows = $countryIndex;
if ($countryRegion) {
    $countryRows = array_filter($countryIndex, static fn($row) => $row[2] === $slug);
    $regionCities = array_filter($cities, static fn($city) => $city['region'] === $slug);
    usort($regionCities, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
    // Match countries by zone first (e.g. Czechia / Czech Republic), then
    // by country name for cities outside the representative zone.
    $zoneCodes = $countryCodes = [];
    foreach ($countryRows as $code => [$countryName, $countryZone]) {
        $zoneCodes[$countryZone] = $countryCodes[$countryName] = $code;
    }
}
$countryRow = static function (string $code, bool $featured = false, ?array $specificCity = null) use ($countryIndex, $countryNow, $countryCities, $isAmpView): void {
    [$name, $zone] = $countryIndex[$code];
    $city = $specificCity ?? $countryCities[$zone] ?? null;
    $label = $city['name'] ?? str_replace('_', ' ', basename($zone));
    $label = match ($code) {
        'AQ'=>'McMurdo Station', 'AL'=>'Tirana', 'BR'=>'São Paulo', 'CO'=>'Bogotá', 'CV'=>'Praia',
        'CW'=>'Willemstad', 'EH'=>'El Aaiún', 'IS'=>'Reykjavík', 'MD'=>'Chișinău',
        'NC'=>'Nouméa', 'PY'=>'Asunción', 'RE'=>'Saint-Denis', 'ST'=>'São Tomé',
        default=>$label,
    };
    if ($specificCity) {
        $name = $specificCity['name'];
        $label = $specificCity['country'];
        $zone = $specificCity['zone'];
    }
    $tz = new \DateTimeZone($zone);
    $local = $countryNow->setTimezone($tz);
    if (!$isAmpView) {
        // Supply the server's transition schedule. Browser tzdata may lag the
        // PHP database, especially for special daylight-saving schedules.
        $epoch = $countryNow->getTimestamp();
        $shifts = [];
        foreach ($tz->getTransitions($epoch - 31536000, $epoch + 2 * 31536000) as $change) {
            $shifts[] = [$change['ts'], $change['offset']];
        }
    }
    $tag = $city ? 'a' : 'div';
    $flag = '&#'.(127397 + ord($code[0])).';&#'.(127397 + ord($code[1])).';';
?>
 <li>
  <<?=$tag?> class="ct-place"<?=$city ? ' href="/time/'.h($city['slug']).'"' : ''?>>
   <span class="ct-flag" aria-hidden="true"><?=$flag?></span>
   <span class="ct-name"><strong><?=h($name)?></strong><?php if ($label !== $name): ?><small><?=h($label)?></small><?php endif; ?></span>
   <time datetime="<?=$local->format('c')?>"<?php if (!$isAmpView): ?> data-zone="<?=h($zone)?>" data-code="<?=$code?>" data-shifts="<?=json_encode($shifts)?>"<?php endif; ?>><span><?=$local->format($featured ? 'D, j M' : 'D')?></span> <b><?=$local->format($featured ? 'H:i:s' : 'H:i')?></b></time>
  </<?=$tag?>>
 </li>
<?php }; ?>
<div class="ct-directory">
 <?php if ($countryRegion): ?>
 <section class="ct-major" aria-labelledby="ct-major-title">
  <h2 id="ct-major-title">Time in Major Cities in <?=$countryRegion?></h2>
  <ul class="ct-cities">
   <?php foreach ($regionCities as $regionCity):
       $cityCode = $zoneCodes[$regionCity['zone']] ?? $countryCodes[$regionCity['country']];
       $countryRow($cityCode, true, $regionCity);
   endforeach; ?>
  </ul>
 </section>
 <?php else: ?>
 <ul class="ct-featured" aria-label="Popular country clocks">
  <?php foreach (['US','JP','GB','AU'] as $countryCode) $countryRow($countryCode, true); ?>
 </ul>
 <?php endif; ?>
 <section aria-labelledby="ct-heading">
  <div class="ct-title">
   <h2 id="ct-heading"><?=$countryRegion ? 'Time in Countries in '.$countryRegion : 'All Countries'?></h2>
   <?php if (!$isAmpView): ?>
   <label class="ct-filter" hidden>
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
    <input type="search" aria-label="Search by country or city" placeholder="Country or city" autocomplete="off" aria-controls="ct-list">
   </label>
   <?php endif; ?>
  </div>
  <p class="ct-note"><?=$countryRegion ? 'Each country or territory has one representative clock. See the city clocks above for more locations.' : 'Some countries span several time zones. The U.S. clock shows New York. For Los Angeles or Chicago, browse North America below.'?></p>
  <div class="ct-info">
   <span role="status"><?=count($countryRows)?> countries and territories</span>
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
</div>
