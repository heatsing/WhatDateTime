<?php
namespace WhatDateTime;
$agePath = '/calculators/age-calculator';
$today = new \DateTimeImmutable('today');
$yearNow = (int)$today->format('Y');
$tool = $page['calculator'];
$toolsOnSide = $isAge || $isConverter;
$countdown = static function(string $name, string $date, string $label) {
?>
<form method="post" action="/calculators/countdown" class="age-countdown">
 <input type="hidden" name="name" value="<?=h($name)?>">
 <input type="hidden" name="target" value="<?=h($date)?>T00:00">
 <input type="hidden" name="zone" value="UTC">
 <button class="age-button outline"><?=h($label)?></button>
</form>
<?php }; ?>
<div class="age-layout"<?=$toolsOnSide?' data-tools-side':''?>>
 <div class="age-primary">
 <?php if (!empty($age->result)): ?>
  <?php require __DIR__.'/age-result.php'; ?>
 <?php else: ?>
  <?php if ($isConverter): ?>
   <?=Converter::render($cities, $submission)?>
  <?php elseif ($dateTool): ?>
   <?=calculatorPanel($page, $cities, $submission)?>
  <?php else: ?>
   <?php require __DIR__.'/age.php'; ?>
  <?php endif; ?>
  <?php if (!$toolsOnSide) require __DIR__.'/other-date-tools.php'; ?>
 <?php endif; ?>
 </div>
 <aside class="age-side" aria-label="Quick date tools">
  <form class="age-card" action="/calculators/day-of-week<?=$tool==='day-of-week'?'?calc=week-number':''?>" method="post">
   <h2><label for="check-date"><?=$tool==='day-of-week'?'Week Number':'Check a Date'?></label></h2>
   <input id="check-date" type="date" name="date" value="<?=$today->format('Y-m-d')?>" data-today required>
   <button class="age-button">Go</button>
  </form>
  <form class="age-card" action="/calculators/<?=$tool==='difference'?'days-until':'time-difference'?>" method="post">
   <h2><?=$tool==='difference'?'Days Until':'Days Between'?></h2>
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
  <?php if ($toolsOnSide) require __DIR__.'/other-date-tools.php'; ?>
 </aside>
</div>
