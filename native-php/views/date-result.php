<?php
namespace WhatDateTime;
$note = $state['formula'];
if ($tool==='business-days') {
    $count = (int)$state['amount'];
    $total = abs($state['dateShift']);
    $when = $state['direction']==='past' ? 'before' : 'after';
    $start = $state['start'];
    $end = $state['result'];
    $caption = ($count===0?'Same day as':number_format($count).' business '.($count===1?'day':'days').' '.$when).' '.$start['date'];
    $stats = ['Business days'=>number_format($count),'Weekend days skipped'=>number_format($total-$count),'Calendar days'=>number_format($total)];
} elseif ($tool==='week-number') {
    $caption = $state['table'][0][1];
    $monday = Calculator::calendar($state['weekStart']);
    $stats = ['ISO week date'=>$state['table'][1][1],'Day of week'=>$state['isoDay'].' of 7','Weeks in ISO year'=>$state['weeksInYear']];
} elseif ($tool==='anniversary') {
    $caption = $state['table'][0][1];
    $stats = ['Total days elapsed'=>number_format($state['table'][1][1]),'Anniversary date'=>$state['anniversaryDate'] ?? 'After 9999',
        'Days until anniversary'=>$state['table'][2][1]];
} else {
    $caption = 'Gregorian calendar';
    $stats = array_column($state['table'],1,0);
}
?>
<section class="age-hero">
 <p><?=h($caption)?></p>
 <h2 data-answer><?=h($state['answer'])?></h2>
 <?php if ($tool==='business-days'): ?>
 <small><?=h($end['time'].' · '.$end['zone'])?> <span>(UTC<?=h($end['offset'])?>)</span></small>
 <?php else: ?>
 <small data-formula><?=h($note)?></small>
 <?php endif; ?>
</section>
<div class="date-stats">
 <?php foreach ($stats as $label=>$value): ?>
  <div class="age-card"><span><?=h($label)?></span><strong<?=strlen((string)$value)>7?' class="date-text"':''?>><?=h($value)?></strong></div>
 <?php endforeach; ?>
</div>
<?php if ($tool==='week-number'): ?>
<section class="age-card">
 <h2>Dates in This Week</h2>
 <ol class="date-week">
  <?php for ($i=0;$i<7;++$i): $day=$monday->modify("+$i days"); ?>
   <li<?=$state['isoDay']===$i+1?' class="chosen" aria-current="date"':''?>>
    <span><?=$day->format('D')?></span>
    <strong><?=$day->format('j')?></strong>
    <span><?=$day->format('M')?></span>
   </li>
  <?php endfor; ?>
 </ol>
</section>
<?php elseif ($tool==='anniversary' && !empty($state['milestones'])): ?>
<section class="age-card age-milestones">
 <h2>Upcoming Anniversaries</h2>
 <ul>
  <?php foreach ($state['milestones'] as $milestone): ?>
  <li><div><strong><?=$milestone['years']===1?'1 year':$milestone['years'].' years'?></strong>
   <time datetime="<?=$milestone['date']?>"><?=Calculator::calendar($milestone['date'])->format('F j, Y')?></time></div>
   <span><?=number_format($milestone['days'])?> <?=$milestone['days']===1?'day':'days'?> away</span></li>
  <?php endforeach; ?>
 </ul>
</section>
<?php endif; ?>
<?php if ($tool==='anniversary' && isset($state['rules'])): ?>
 <div class="age-discover"><p><?=h($state['rules'])?></p></div>
<?php endif; ?>
