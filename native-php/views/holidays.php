<?php
namespace WhatDateTime;

(static function (bool $amp): void {
    $data = json_decode(file_get_contents(__DIR__.'/../data/holidays.json'), true, 16, JSON_THROW_ON_ERROR);
    $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
    $iso = $today->format('Y-m-d');
    $lastYear = $data['years'][1];
    $batch = 18;
    $upcoming = [];
    foreach ($data['days'] as $row) {
        if ($row[0] < $iso) continue;
        $upcoming[] = $row;
        if (count($upcoming) === $batch) break;
    }
?>
<section class="holiday-board" aria-labelledby="holiday-heading" data-batch="<?=$batch?>">
 <?php if (!$amp): ?>
 <div class="holiday-controls" hidden>
  <label for="holiday-country">Country
   <select id="holiday-country">
    <option value="">All countries</option>
    <?php foreach ($data['countries'] as $code=>$name): ?>
    <option value="<?=h($code)?>"><?=h($name)?></option>
    <?php endforeach; ?>
   </select>
  </label>
  <button type="button" data-holiday-share>Copy share link</button>
 </div>
 <p class="holiday-status" role="status"></p>
 <?php endif; ?>
 <div class="holiday-heading">
  <h2 id="holiday-heading">Today and upcoming</h2>
  <p data-holiday-date><?=$today->format('D, M j, Y')?> · UTC</p>
 </div>
 <ol class="holiday-list">
 <?php foreach ($upcoming as [$day,$code,$index]):
    $date = Calculator::calendar($day);
    $days = (int)$today->diff($date)->days;
 ?>
  <li data-country="<?=$code?>"<?=$days===0?' class="holiday-today"':''?>>
   <p class="holiday-country"><span aria-hidden="true">&#<?=127397+ord($code[0])?>;&#<?=127397+ord($code[1])?>;</span><?=h($data['countries'][$code])?></p>
   <h3><?=h($data['names'][$index])?></h3>
   <div><time datetime="<?=$day?>"><?=$date->format('D, M j, Y')?></time>
    <span class="holiday-count"><?=$days===0?'Today':('in '.$days.($days===1?' day':' days'))?></span></div>
  </li>
 <?php endforeach; ?>
 </ol>
 <p class="holiday-empty"<?=$upcoming?' hidden':''?>>No more public holidays are listed through December <?=$lastYear?>.</p>
 <?php if (!$amp): ?>
 <button type="button" data-holiday-more hidden>Show more holidays</button>
 <script type="application/json" data-holidays><?=jsonForPage($data)?></script>
 <?php else: ?>
 <p><a href="/holidays">Filter by country and see more dates</a></p>
 <?php endif; ?>
 <p class="holiday-source">Public holidays in <?=count($data['countries'])?> countries, <?=implode('–',$data['years'])?>.
  Dates from <a href="<?=h($data['source'])?>">python-holidays</a> include observed days where available.
  Regional holidays may be missing, and future dates can change. Check local notices for actual closures.</p>
</section>
<?php })($isAmpView ?? false); ?>
