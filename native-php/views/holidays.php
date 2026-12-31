<?php
namespace WhatDateTime;

(static function (bool $amp): void {
    $data = json_decode(file_get_contents(__DIR__.'/../data/holidays.json'), true, 16, JSON_THROW_ON_ERROR);
    $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
    $iso = $today->format('Y-m-d');
    // End before the same day next month. A short month ends the window on its last day.
    $last = min($today->modify('+1 month')->modify('-1 day'), $today->modify('last day of next month'));
    $through = $last->format('Y-m-d');
    $holidays = array_filter($data['days'], static fn(array $row): bool => $iso <= $row[0] && $row[0] <= $through);
?>
<section class="holiday-board" aria-labelledby="holiday-heading">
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
  <h2 id="holiday-heading"><?=$today->format('M j, Y')?> – <?=$last->format('M j, Y')?></h2>
  <p data-holiday-date><?=$today->format('D, M j, Y')?> · UTC</p>
 </div>
 <ol class="holiday-list" data-date="<?=$iso?>">
 <?php foreach ($holidays as [$day,$code,$index]):
    $date = Calculator::calendar($day);
    $days = $today->diff($date)->days;
    $label = $days===0 ? 'Today' : 'in '.$days.($days===1?' day':' days');
 ?>
  <li data-country="<?=$code?>"<?=$days===0?' class="holiday-today"':''?>>
   <p class="holiday-country"><span aria-hidden="true">&#<?=127397+ord($code[0])?>;&#<?=127397+ord($code[1])?>;</span><?=h($data['countries'][$code])?></p>
   <h3><?=h($data['names'][$index])?></h3>
   <div><time datetime="<?=$day?>"><?=$date->format('D, M j, Y')?></time>
    <span class="holiday-count"><?=$label?></span></div>
  </li>
 <?php endforeach; ?>
 </ol>
 <p class="holiday-empty" role="status"<?=$holidays?' hidden':''?>>No public holidays are listed for this date range.</p>
 <?php if (!$amp): ?>
 <script type="application/json" data-holidays><?=jsonForPage($data)?></script>
 <?php else: ?>
 <p><a href="/holidays">Filter by country</a></p>
 <?php endif; ?>
 <p class="holiday-source">Public holidays in <?=count($data['countries'])?> countries, <?=implode('–',$data['years'])?>.
  Dates from <a href="<?=h($data['source'])?>">python-holidays</a> include observed days where available.
  Regional holidays may be missing, and future dates can change. Check local notices for actual closures.</p>
</section>
<?php })($isAmpView ?? false); ?>
