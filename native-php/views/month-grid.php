<?php
namespace WhatDateTime;

// Render the full week containing either edge of the month, including spillover dates.
(static function (string $today, bool $amp): void {
    $month = substr($today, 0, 7);
    $first = Calculator::calendar($month.'-01');
    $days = Calculator::calendarGrid((int)$first->format('Y'), (int)$first->format('n'));
    $length = 7 * (int)ceil(((int)$first->format('w') + (int)$first->format('t')) / 7);
    $heading = $first->format('F Y');
?>
<section class="month-grid" aria-label="Monthly calendar">
 <div class="month-bar">
  <h2 aria-live="polite"><?=$heading?></h2>
  <?php if (!$amp): ?>
  <div class="month-steps" hidden>
   <button type="button" data-month-prev aria-label="Previous month">‹</button>
   <input type="month" min="0001-01" max="9999-12" value="<?=$month?>" aria-label="Choose month" placeholder="YYYY-MM">
   <button type="button" data-month-next aria-label="Next month">›</button>
  </div>
  <?php endif; ?>
 </div>
 <table aria-label="<?=$heading?>">
  <thead><tr>
   <?php foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $weekday): ?>
   <th scope="col" aria-label="<?=$weekday?>"><?=substr($weekday,0,1)?><span><?=substr($weekday,1,2)?></span></th>
   <?php endforeach; ?>
  </tr></thead>
  <tbody>
  <?php foreach (array_chunk(array_slice($days, 0, $length), 7) as $week): ?>
   <tr>
   <?php foreach ($week as $day):
       $date = $day['date'];
       if (strlen($date)!==10 || str_starts_with($date,'0000-')) { echo '<td></td>'; continue; } ?>
    <td<?=$day['inMonth'] ? '' : ' class="outside"'?><?=$date===$today ? ' aria-current="date"' : ''?>><time datetime="<?=$date?>"><?=$day['day']?></time></td>
   <?php endforeach; ?>
   </tr>
  <?php endforeach; ?>
  </tbody>
 </table>
 <?php if (!$amp): ?>
 <div class="month-actions" hidden>
  <button type="button" data-month-share>Copy month link</button>
  <button type="button" data-month-today>Today</button>
 </div>
 <p class="month-status" role="status"></p>
 <?php endif; ?>
</section>
<?php })($calendarToday ?? gmdate('Y-m-d'), $calendarAmp ?? false); ?>
