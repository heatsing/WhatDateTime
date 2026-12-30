<?php
namespace WhatDateTime;

(static function (array $cities, bool $amp): void {
    $shapes = json_decode(file_get_contents(__DIR__.'/../data/map-shapes.json'),true,16,JSON_THROW_ON_ERROR);
    $points = json_decode(file_get_contents(__DIR__.'/../data/map-points.json'),true,16,JSON_THROW_ON_ERROR);
    $now = new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
    $initial = $now->setTimezone(new \DateTimeZone('America/New_York'));
    $band = static fn($s) => match(true) {
        $s < -6*3600=>0, $s < 0=>1, $s < 3*3600=>2, $s < 6*3600=>3, $s < 9*3600=>4, default=>5,
    };
    $labels = ['los-angeles'=>[-11,22],'new-york'=>[15,27],'london'=>[-12,-21],
        'sao-paulo'=>[15,12],'nairobi'=>[-10,23],'tokyo'=>[13,0],'sydney'=>[-12,25]];
    $offsets = [];
    foreach (array_unique(array_merge(array_column($cities,'zone'),array_keys($shapes))) as $tz) {
        $zone = new \DateTimeZone($tz);
        $offsets[$tz]=[$zone->getOffset($now)];
        $changes=$zone->getTransitions($now->getTimestamp(), $now->getTimestamp()+370*86400);
        foreach (array_slice($changes,1) as $change) {
            $offsets[$tz][]=$change['ts'];
            $offsets[$tz][]=$change['offset'];
        }
    }
    usort($cities,static fn($a,$b)=>strcmp($a['name'],$b['name']));
?>
<section class="zone-map" aria-label="World time zones">
 <div class="map-toolbar">
 <?php if (!$amp): ?>
  <label for="map-city" hidden>City
   <select id="map-city">
    <?php foreach ($cities as $city): ?>
    <option value="<?=h($city['slug'])?>" data-zone="<?=h($city['zone'])?>" <?=$city['slug']==='new-york'?'selected':''?>><?=h($city['name'].', '.$city['country'])?></option>
    <?php endforeach; ?>
   </select>
  </label>
  <noscript><strong>New York</strong></noscript>
 <?php else: ?><strong>New York</strong><?php endif; ?>
  <div class="map-clock"><strong data-map-time><?=$initial->format('H:i:s')?></strong><span data-map-offset>UTC<?=$initial->format('P')?></span>
   <small data-map-day><?=$initial->format('D, M j, Y')?></small>
  </div>
  <a data-map-convert href="/timezone-converter#from=new-york">Convert time</a>
 </div>
 <div class="map-canvas">
 <svg viewBox="0 0 1080 429" role="img" aria-label="Time zones by current UTC offset, with 82 city markers" xmlns="http://www.w3.org/2000/svg">
  <g class="map-grid">
   <?php for ($x=90;$x<1080;$x+=90): ?><path d="M<?=$x?> 0v429"/><?php endfor; ?>
   <?php for ($y=75;$y<429;$y+=90): ?><path d="M0 <?=$y?>h1080"/><?php endfor; ?>
  </g>
  <g class="map-land" fill-rule="evenodd">
   <?php foreach ($shapes as $tz=>$d): ?>
   <path class="band-<?=$band($offsets[$tz][0])?>" data-region-zone="<?=h($tz)?>" d="<?=$d?>"/>
   <?php endforeach; ?>
  </g>
  <?php foreach ($cities as $city):
    $id=$city['slug']; [$lat,$lon]=$points[$id];
    $x=round(($lon+180)*3,2); $y=round((85-$lat)*3,2);
    $local=$now->setTimezone(new \DateTimeZone($city['zone']));
    if ($id==='new-york') { $cx=$x; $cy=$y; }
  ?>
  <circle data-city-pin="<?=$id?>" cx="<?=$x?>" cy="<?=$y?>" r="4"><title><?=h($city['name'])?> · UTC<?=$local->format('P')?></title></circle>
  <?php if (isset($labels[$id])): [$dx,$dy]=$labels[$id]; ?>
  <text class="map-label" x="<?=$x+$dx?>" y="<?=$y+$dy?>" text-anchor="<?=$dx<0?'end':'start'?>" data-label-city="<?=$id?>"><?=h($city['name'])?></text>
  <?php endif; endforeach; ?>
  <circle class="map-selected" cx="<?=$cx?>" cy="<?=$cy?>" r="8"/>
 </svg>
 </div>
 <ul class="map-key" aria-label="UTC offset ranges in hours">
  <?php foreach (['−12 to −7','−6 to −1','0 to +2','+3 to +5:45','+6 to +8:45','+9 to +14'] as $i=>$label): ?>
   <li><span class="band-<?=$i?>"></span><?=$label?></li>
  <?php endforeach; ?>
 </ul>
 <?php if (!$amp): ?>
 <script type="application/json" data-map-rules><?=jsonForPage($offsets)?></script>
 <noscript><p>Map snapshot at <?=$now->format('H:i')?> UTC. <a href="/countries">Browse local times by country</a>.</p></noscript>
 <?php else: ?>
 <p>Snapshot at <?=$now->format('H:i')?> UTC. <a href="/time-zone-map">Select a city on the interactive map</a>.</p>
 <?php endif; ?>
</section>
<p class="map-credit">Approximate time zones by UTC offset. Small islands and local exceptions may be omitted.
 <a href="https://github.com/evansiroky/timezone-boundary-builder">Timezone Boundary Builder</a> ·
 <a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors</a> ·
 <a href="https://opendatacommons.org/licenses/odbl/1-0/">ODbL</a> ·
 <a href="https://github.com/heatsing/WhatDateTime/blob/main/native-php/data/map-shapes.json">Map data</a> ·
 <a href="https://www.naturalearthdata.com/">Natural Earth</a>
</p>
<?php })($cities,$isAmpView); ?>
