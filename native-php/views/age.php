<?php
namespace WhatDateTime;
$asof = $age->asof->format('Y-m-d');
?>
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
