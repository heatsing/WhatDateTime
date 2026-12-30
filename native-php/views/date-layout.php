<?php
namespace WhatDateTime;
$agePath = '/calculators/age-calculator';
$today = new \DateTimeImmutable('today');
$yearNow = (int)$today->format('Y');
$countdown = static function(string $name, string $date, string $label) {
?>
<form method="post" action="/calculators/countdown" class="age-countdown">
 <input type="hidden" name="name" value="<?=h($name)?>">
 <input type="hidden" name="target" value="<?=h($date)?>T00:00">
 <input type="hidden" name="zone" value="UTC">
 <button class="age-button outline"><?=h($label)?></button>
</form>
<?php }; ?>
<div class="age-layout">
 <div class="age-primary">
 <?php if (!empty($age->result)): ?>
  <?php require __DIR__.'/age-result.php'; ?>
 <?php else: ?>
  <?php if ($dateTool): ?>
   <?=calculatorPanel($page, $cities, $submission)?>
  <?php else: ?>
   <?php require __DIR__.'/age.php'; ?>
  <?php endif; ?>
 <section class="age-links">
  <h2>Other Date Tools</h2>
  <div>
  <?php foreach ([
    'time-difference'=>['Days Between','Count calendar days','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M8 15h8m-2-2 2 2-2 2'],
    ...($dateTool
        ? ['age-calculator'=>['Age Calculator','Find an exact age','M4 12h16v9H4z M4 16h16 M8 8v4m4-4v4m4-4v4 M8 4v1m4-1v1m4-1v1']]
        : ['business-days'=>['Business Days','Skip weekends','M4 7h16v13H4z M9 7V4h6v3M4 12h16M11 12v2h2v-2']]),
    'day-of-week'=>['Day of the Week','Find the weekday','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16m-11 5 2 2 4-4'],
    'date-calculator'=>['Date Calculator','Add or subtract days','M5 3h14v18H5z M5 9h14M8 14h3m-1.5-1.5v3M14 14h2'],
  ] as $route=>[$name,$hint,$icon]): ?>
   <a href="/calculators/<?=$route?>" class="age-card">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?=$icon?>"/></svg>
    <strong><?=$name?></strong><small><?=$hint?></small><span>Open</span>
   </a>
  <?php endforeach; ?>
  </div>
 </section>
 <?php endif; ?>
 </div>
 <aside class="age-side" aria-label="Quick date tools">
  <form class="age-card" action="/calculators/day-of-week" method="post">
   <h2><label for="check-date">Check a Date</label></h2>
   <input id="check-date" type="date" name="date" value="<?=$today->format('Y-m-d')?>" data-today required>
   <button class="age-button">Go</button>
  </form>
  <form class="age-card" action="/calculators/time-difference" method="post">
   <h2>Days Between</h2>
   <input type="hidden" name="includeTime" value="0">
   <label>From<input type="date" name="start" value="<?=$today->modify('-30 days')->format('Y-m-d')?>" data-today="-30" required></label>
   <label>To<input type="date" name="end" value="<?=$today->format('Y-m-d')?>" data-today required></label>
   <button class="age-button">Calculate</button>
  </form>
  <section class="age-card">
   <h2>Popular Countdowns</h2>
   <?php
   $countdown('Christmas', ($yearNow+($today->format('md') >= '1225' ? 1 : 0)).'-12-25', 'Christmas');
   $countdown('New Year', ($yearNow+1).'-01-01', 'New Year');
   ?>
  </section>
 </aside>
</div>
