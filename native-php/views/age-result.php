<?php
namespace WhatDateTime;
$asof = $age->asof->format('Y-m-d');
$birth = $age->birth;
$facts = $age->facts;
$result = $age->result;
$parts = $result['ageParts'];
$birthday = $result['birthday'];
$totalDays = $result['table'][0][1];
$totals = [
    'days'=>['Total Days',number_format($totalDays)],
    'weeks'=>['Total Weeks',number_format(intdiv($totalDays,7))],
    'months'=>['Total Months',number_format($parts['years']*12+$parts['months'])],
    'hours'=>['Total Hours',$result['table'][2][1]],
    'minutes'=>['Total Minutes',$result['table'][3][1]],
    'seconds'=>['Total Seconds',$result['table'][4][1]],
    'beats'=>['Estimated Heartbeats',number_format($totalDays*1440*80)],
    'breaths'=>['Estimated Breaths',number_format($totalDays*1440*16)],
];
?>
<section class="age-hero">
 <svg class="age-pattern" aria-hidden="true" viewBox="0 0 600 250" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <g transform="translate(54 84) rotate(-12)"><circle r="29"/><path d="M0-17V0L14 7M0-25v3M-25 0h3M0 25v-3M25 0h-3"/></g>
  <g transform="translate(484 132) rotate(13)"><rect width="57" height="51" rx="6"/><path d="M1 14h55M14-6V5m29-11V5M12 25h5m9 0h5m9 0h5M12 37h5m9 0h5m9 0h5"/></g>
  <path d="M101 185h28m-28 36h28m-26-35c0 18 24 18 24 34m0-34c0 18-24 18-24 34M520 57h33m-33 9h33m-15-19v30"/>
 </svg>
 <h1>Born <?=$birth->format('F j, Y')?></h1>
 <div class="age-digits">
 <?php foreach ($parts as $unit=>$num): ?>
  <div<?=$num>999?' class="age-long"':''?>><strong><?=$num?></strong><?=h($num===1 ? rtrim($unit,'s') : $unit)?></div>
 <?php endforeach; ?>
 </div>
 <p>Born on a <?=$birth->format('l')?></p>
 <small>Age on <?=$age->asof->format('F j, Y')?></small>
</section>
<form class="age-update" action="<?=$agePath?>" method="post">
 <input type="hidden" name="birth" value="<?=$birth->format('Y-m-d')?>">
 <input type="hidden" name="asof" value="<?=$asof?>">
 <button class="age-button outline" name="edit" value="1">Update Birthday</button>
</form>
<section class="age-highlights" aria-label="Birthday facts">
 <div class="age-card">
 <?php if ($birthday): ?>
  <strong><?=number_format($birthday['days'])?></strong>
  <span><?=$birthday['days']===1?'Day':'Days'?> Until Birthday</span>
  <small><?=Calculator::calendar($birthday['date'])->format('l, M j, Y')?></small>
 <?php else: ?>
  <strong><?=$birth->format('M j')?></strong><span>Birthday</span>
 <?php endif; ?>
 </div>
 <div class="age-card">
  <span class="age-symbol" aria-hidden="true"><?=$facts['symbol']?>&#xfe0e;</span>
  <strong><?=h($facts['sign'])?></strong>
  <span>Zodiac Sign</span><small><?=h($facts['element'])?> sign</small>
 </div>
 <div class="age-card">
  <strong><?=h($facts['generation'] ?? $birth->format('Y'))?></strong>
  <span><?=$facts['generation']?'Generation':'Birth Year'?></span>
  <small data-lunar="<?=$birth->format('Y-m-d')?>"><?=h($facts['years'] ?? '')?></small>
 </div>
</section>
<section class="age-totals" aria-label="Lifetime totals" aria-live="off">
 <?php foreach ($totals as $key=>[$label,$value]): ?>
 <div class="age-card" data-total="<?=$key?>"><span><?=$label?></span><strong><?=$value?></strong></div>
 <?php endforeach; ?>
</section>
<p class="age-method"><span data-age-basis>Totals run to the start of the selected date.</span> Each full day counts as 24 hours. Estimates assume 80 heartbeats and 16 breaths per minute.</p>
<?php if ($result['milestones']): ?>
<section class="age-card age-milestones">
 <h2>Upcoming Age Milestones</h2>
 <ul data-ages="<?=h(jsonForPage(Tools::AGE_MILESTONES))?>">
 <?php foreach ($result['milestones'] as $milestone): ?>
  <li>
   <div><strong>Age <?=$milestone['age']?></strong><time datetime="<?=$milestone['date']?>"><?=Calculator::calendar($milestone['date'])->format('F j, Y')?></time></div>
   <span><?=number_format($milestone['days'])?> <?=$milestone['days']===1?'day':'days'?></span>
  </li>
 <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
<section class="age-card age-questions">
 <h2>Frequently Asked Questions</h2>
 <?php foreach ($page['faq'] as $i=>$faq): ?>
 <details<?=$i===0?' open':''?>><summary><?=h($faq['question'])?></summary><p><?=h($faq['answer'])?></p></details>
 <?php endforeach; ?>
</section>
<div class="age-actions">
 <a class="age-button" href="<?=$agePath?>">Calculate Another Age</a>
 <form method="post" action="/calculators/day-of-week">
  <input type="hidden" name="date" value="<?=$birth->format('Y-m-d')?>">
  <button class="age-button outline">View <?=$birth->format('M j, Y')?></button>
 </form>
 <?php
 // A live countdown always needs a future date, even when the user selected a past as-of date.
 $nextYear = max((int)$birth->format('Y')+1, $yearNow);
 if ($nextYear <= 9999) {
     $target = Calculator::relative($birth, $nextYear-(int)$birth->format('Y'), 'year', 'future');
     if ($target <= $today) $target = Calculator::relative($birth, $nextYear+1-(int)$birth->format('Y'), 'year', 'future');
     $countdown('My birthday', $target->format('Y-m-d'), 'Create Birthday Countdown');
 }
 ?>
</div>
