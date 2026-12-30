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
} elseif ($tool==='date' || $tool==='weeks-and-days-ago') {
    $start = $state['start'];
    $end = $state['result'];
    $day = Calculator::calendar(substr($end['local'],0,10));
    $unit = str_replace('-',' ',$state['unit']).($state['amount']==1?'':'s');
    $when = $state['direction']==='past' ? 'before' : 'after';
    $caption = $state['amount'].' '.$unit.' '.$when.' '.$start['date'].' at '.$start['time'];
    $note = $end['time'].' · '.$end['zone'].' (UTC'.$end['offset'].')';
    $stats = ['Calendar days'=>number_format(abs($state['dateShift'])),'Day of year'=>(int)$day->format('z')+1,'ISO week'=>$day->format('o-\WW')];
} elseif ($tool==='difference' || $tool==='days-until') {
    $caption = $state['range'];
    $days = abs($state['calendarDays']);
    $stats = ['Complete weeks'=>number_format(intdiv($days,7)),'Remaining days'=>$days%7,'Counting both dates'=>number_format($days+1)];
    $note = 'The starting date counts as day zero.';
    if (array_key_exists('elapsedSeconds',$state)) {
        $caption .= ' · '.$state['zone'];
        $seconds = $state['elapsedSeconds'];
        $stats = ['Weeks and days'=>intdiv($days,7).'w '.($days%7).'d',
            'Total elapsed hours'=>$seconds===null?'Unavailable':number_format($seconds/3600,$seconds%3600?2:0),
            '24-hour units'=>$seconds===null?'Unavailable':number_format($seconds/86400,$seconds%86400?4:0)];
        $note = $state['rules'];
    }
} elseif ($tool==='countdown') {
    $caption = $state['target']['name'];
    $units = ['Total hours'=>3600,'Total minutes'=>60,'Total seconds'=>1];
    $stats = array_map(static fn($unit)=>number_format(intdiv($state['remainingSeconds'],$unit)),$units);
} elseif ($tool==='day-of-week' || $tool==='half-birthday') {
    $day = Calculator::calendar(substr($state['result']['local'],0,10));
    $caption = $tool==='half-birthday' ? 'Six calendar months after '.$state['inputDate'] : 'Day of the week';
    $note = $day->format('N')>5 ? 'Weekend' : 'Weekday';
    $stats = array_column($state['table'],1,0);
    $stats['Days left in year'] = 364+(int)$day->format('L')-(int)$day->format('z');
} elseif (in_array($tool,['calendar','days-in-month','weeks-in-year'],true)) {
    $month = Calculator::calendar($state['monthStart']);
    $caption = match ($tool) {
        'calendar'=>'Monthly calendar',
        'days-in-month'=>$month->format('F Y'),
        default=>'ISO week year '.$month->format('Y'),
    };
    $stats = array_column($state['table'],1,0);
    if ($tool==='weeks-in-year') {
        $note = 'Week 1 is the week that contains January 4.';
        $stats['January 1'] = $month->setDate((int)$month->format('Y'),1,1)->format('l');
    } else {
        $note = $month->format('l, F j').' – '.$month->modify('last day of this month')->format('l, F j');
        if ($tool==='calendar') $stats=['Days in month'=>$month->format('t')]+$stats;
        else $stats['First day']=$month->format('l');
    }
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
  <div class="age-card"><span><?=h($label)?></span><strong<?=strlen((string)$value)>7 || $tool==='countdown'?' class="date-text"':''?><?php if ($tool==='countdown'): ?> data-countdown-unit="<?=$units[$label]?>"<?php endif; ?>><?=h($value)?></strong></div>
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
