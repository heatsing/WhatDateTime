<?php
namespace WhatDateTime;

// Both representations start with the same clock instant and use existing site links.
$bySlug = array_column($cities, null, 'slug');
$cityRows = $countryRows = $zoneRows = [];
foreach (Site::HOME_CITIES as $id) {
    $city = $bySlug[$id];
    $cityRows[] = [$city['name'], '/time/'.$id, $city['zone'], $id, ''];
}
foreach (Site::HOME_COUNTRIES as $code=>$id) {
    $city = $bySlug[$id];
    $countryRows[] = [$city['country'], '/time/'.$id, $city['zone'], $id, $code];
}
foreach (Site::HOME_ZONES as $code) {
    [$label,$offset] = Tools::CONVERTER_ZONES[$code];
    $zoneRows[] = ["$code ($label)", '/timezone-converter#zone='.$code, $offset, '', ''];
}
$columns = [
    ['Time Now in Major Cities', $cityRows, '/time', 'View all cities'],
    ['Current Time by Country', $countryRows, '/time', 'Browse by region'],
    ['Current Time in Major World Time Zones', $zoneRows, '/timezone-converter', 'Compare time zones'],
];
?>
<div class="home-times" data-epoch="<?=$instant->getTimestamp()?>">
 <?php foreach ($columns as [$heading,$rows,$more,$action]): ?>
 <section>
  <h2><?=h($heading)?></h2>
  <ul>
  <?php foreach ($rows as [$label,$url,$zone,$id,$country]):
    $local = $instant->setTimezone(new \DateTimeZone($zone));
    $place = $country ? $label.' ('.$bySlug[$id]['name'].')' : '';
  ?>
   <li>
    <a href="<?=h($url)?>"<?php if ($country): ?> title="<?=h($place)?>" aria-label="<?=h($place)?>"<?php endif; ?>><?php if ($country): ?><small aria-hidden="true"><?=$country?></small><?php endif; ?><?=h($label)?></a>
    <time datetime="<?=$local->format('c')?>" data-offset="<?=$local->getOffset()?>"<?php if ($id): ?> data-city="<?=h($id)?>"<?php endif; ?>><span><?=$local->format('D')?></span> <b><?=$local->format('H:i')?></b></time>
   </li>
  <?php endforeach; ?>
  </ul>
  <a class="home-more" href="<?=$more?>"><?=h($action)?> <span aria-hidden="true">→</span></a>
 </section>
 <?php endforeach; ?>
</div>
<p class="home-time-note">Country times use the linked city. City clocks follow local daylight saving rules. Time zone abbreviations here use fixed UTC offsets.</p>
