<?php
namespace WhatDateTime;
?>
 <section class="age-links">
  <h2>Other Date Tools</h2>
  <div>
  <?php
  $cards = [
    'difference'=>['time-difference','Days Between','Count calendar days','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M8 15h8m-2-2 2 2-2 2'],
    'age'=>['age-calculator','Age Calculator','Find an exact age','M4 12h16v9H4z M4 16h16 M8 8v4m4-4v4m4-4v4 M8 4v1m4-1v1m4-1v1'],
    'business'=>['business-days','Business Days','Skip weekends','M4 7h16v13H4z M9 7V4h6v3M4 12h16M11 12v2h2v-2'],
    'day'=>['day-of-week','Day of the Week','Find the weekday','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16m-11 5 2 2 4-4'],
    'date'=>['date-calculator','Date Calculator','Add or subtract days','M5 3h14v18H5z M5 9h14M8 14h3m-1.5-1.5v3M14 14h2'],
    'calendar'=>['calendar','Monthly Calendar','View a whole month','M3 5h18v16H3z M7 3v4m10-4v4M3 10h18M8 10v11m8-11v11M3 15h18'],
    'until'=>['days-until','Days Until','Count down by date','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M12 12v6m-3-3 3 3 3-3'],
    'timer'=>['countdown','Countdown Timer','Track a live event','M9 2h6M12 2v3M18 7l2-2M20 13a8 8 0 1 1-16 0 8 8 0 0 1 16 0M12 9v4l3 2'],
    'week'=>['day-of-week?calc=week-number','Week Number','Find the ISO week','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M7 14h10M7 17h6'],
    'leap'=>['weeks-in-year?calc=leap-year','Leap Year','Check February','M4 5h16v15H4z M8 3v5m8-5v5M4 10h16M12 12v6m-3-3h6'],
  ];
  $related = match ($tool) {
    'age'=>['difference','business','day','date'],
    'date'=>['difference','business','until','calendar'],
    'difference'=>['date','business','until','timer'],
    'countdown'=>['until','difference','date','calendar'],
    'timezone'=>['timer','difference','business','date'],
    'days-until'=>['timer','difference','business','date'],
    'day-of-week'=>['calendar','week','difference','date'],
    'days-in-month','weeks-in-year'=>['calendar','leap','week','date'],
    'calendar'=>['day','week','business','date'],
    default=>['difference','age','day','date'],
  };
  foreach ($related as $key):
   [$route,$name,$hint,$icon]=$cards[$key];
  ?>
   <a href="/calculators/<?=h($route)?>" class="age-card">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?=$icon?>"/></svg>
    <strong><?=$name?></strong><small><?=$hint?></small><?php if (!$toolsOnSide): ?><span>Open</span><?php endif; ?>
   </a>
  <?php endforeach; ?>
  </div>
 </section>
