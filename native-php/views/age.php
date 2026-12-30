<?php
namespace WhatDateTime;
$today = new \DateTimeImmutable('today');
$yearNow = (int)$today->format('Y');
$agePath = '/calculators/age-calculator';
$asof = $age->asof->format('Y-m-d');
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
 <?php if ($age->result): ?>
  <?php require __DIR__.'/age-result.php'; ?>
 <?php else: ?>
 <form class="age-card age-entry" id="age-form" method="post" action="<?=$agePath?>">
  <h2>Enter Your Birthdate</h2>
  <?php if ($age->error): ?><p class="age-error" role="alert"><?=h($age->error)?></p><?php endif; ?>
  <div class="age-fields">
   <label>Year *<input name="birthYear" type="number" inputmode="numeric" min="1" max="9999" value="<?=$age->year?>" required></label>
   <label>Month *<select name="birthMonth" required>
   <?php for ($m=1; $m<=12; ++$m): ?>
    <option value="<?=$m?>"<?=$m===$age->month?' selected':''?>><?=$today->setDate(2000,$m,1)->format('F')?></option>
   <?php endfor; ?>
   </select></label>
   <label>Day *<input name="birthDay" type="number" inputmode="numeric" min="1" max="31" value="<?=$age->day?>" required></label>
  </div>
  <label class="age-asof">Calculate age on<input name="asof" type="date" min="0001-01-01" max="9999-12-31" value="<?=$asof?>"<?=$submission===null?' data-today':''?> required></label>
  <button class="age-button">Calculate Age</button>
 </form>
 <section id="birth-years" class="age-card">
  <h2>How Old Am I If I Was Born In…</h2>
  <p>Select a year to calculate your age using the month and day above.</p>
  <?php for ($decade=1950; $decade<=$yearNow; $decade+=10): ?>
  <div class="age-decade">
   <h3><?=$decade?>s</h3>
   <div class="age-years">
   <?php for ($year=$decade; $year<=min($decade+9,$yearNow); $year++): ?>
    <button type="submit" form="age-form" name="pickYear" value="<?=$year?>"><?=$year?></button>
   <?php endfor; ?>
   </div>
  </div>
  <?php endfor; ?>
 </section>
 <section class="age-discover">
  <h2>What You’ll Discover</h2>
  <ul>
   <li>Your age in years, months, and days</li>
   <li>How many days until your next birthday</li>
   <li>Your zodiac sign and Chinese zodiac animal</li>
   <li>Your generation by birth year</li>
   <li>Total weeks, days, hours, minutes, and seconds</li>
   <li>Dates for your next age milestones</li>
  </ul>
 </section>
 <section class="age-links">
  <h2>Other Date Tools</h2>
  <div>
  <?php foreach ([
    'time-difference'=>['Days Between','Count calendar days','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M8 15h8m-2-2 2 2-2 2'],
    'business-days'=>['Business Days','Skip weekends','M4 7h16v13H4z M9 7V4h6v3M4 12h16M11 12v2h2v-2'],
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
