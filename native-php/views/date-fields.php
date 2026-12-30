<?php
namespace WhatDateTime;
// The form, API, and no-script submissions use the same PHP defaults.
$dateInput = static fn($key,$label) => View::input($key,$label,'date',$input[$key],'min="0001-01-01" max="9999-12-31"');
$yearInput = static fn() => View::input('year','Year','number',$input['year'],'min="1" max="9999" inputmode="numeric"');
$zoneSelect = static fn() => View::select('zone','Time zone',View::zones($input,$cities),$input['zone']);
$occurrence = static fn($key='occurrence',$label='Repeated hour (DST)') => View::select($key,$label,[
    'earlier'=>'Earlier occurrence','later'=>'Later occurrence',
],$input[$key]);
$operation = static fn() => View::select('direction','Operation',['future'=>'Add','past'=>'Subtract'],$input['direction']);
if (in_array($tool,['business-days','date','weeks-and-days-ago'],true)):
    [$startDate,$startTime] = explode('T',$input['start'],2);
?>
<div class="age-fields<?=$tool==='date'?' two-dates':''?>">
 <?=View::input('startDate','Start date','date',$startDate,'min="0001-01-01" max="9999-12-31"')?>
 <?php if ($tool==='weeks-and-days-ago'): ?>
  <?=View::input('weeks','Weeks ago','number',$input['weeks'],'min="0" max="1428" inputmode="numeric"')?>
  <?=View::input('days','Additional days','number',$input['days'],'min="0" max="6" inputmode="numeric"')?>
 <?php elseif ($tool==='business-days'): ?>
  <input type="hidden" name="unit" value="business-day">
  <?=$operation()?>
  <?=View::input('amount','Business days','number',$input['amount'],'min="0" max="10000" step="1" inputmode="numeric"')?>
 <?php else: ?>
  <?=$operation()?>
  <?=View::input('amount','Amount','number',$input['amount'],'min="0" max="10000" step="any" inputmode="decimal"')?>
  <?=View::select('unit','Unit',['day'=>'Days','week'=>'Weeks','month'=>'Months','year'=>'Years','hour'=>'Hours','business-day'=>'Business days'],$input['unit'])?>
 <?php endif; ?>
</div>
<details class="business-options"<?=$error!=='' || $input['unit']==='hour'?' open':''?>>
 <summary>Time and time zone <span data-zone-summary><?=h($startTime.' · '.$input['zone'])?></span></summary>
 <div class="age-fields">
  <?=View::input('startTime','Start time','time',$startTime)?>
  <?=$zoneSelect()?>
  <?=$occurrence()?>
 </div>
</details>
<?php if ($tool==='business-days'): ?>
<p class="business-note">Counting starts on the next or previous weekday. Weekday holidays count.</p>
<?php elseif ($tool==='weeks-and-days-ago'): ?>
<p class="business-note">Enter 0 to 6 additional days. The total can be up to 10,000 days.</p>
<?php endif; ?>
<?php elseif ($tool==='difference' || $tool==='days-until'): ?>
<div class="age-fields two-dates">
 <?=$dateInput('start','Start date')?>
 <?=$dateInput('end','End date')?>
</div>
<?php if ($tool==='difference'): ?>
<label class="difference-mode"><input type="checkbox" name="includeTime" value="1"<?= (string)$input['includeTime']==='1'?' checked':''?>> Include time</label>
<fieldset class="difference-time">
 <legend>Times and time zone</legend>
 <div class="age-fields two-dates">
  <label>Start time<input type="time" name="startTime" value="<?=h($input['startTime'])?>"></label>
  <label>End time<input type="time" name="endTime" value="<?=h($input['endTime'])?>"></label>
  <div class="all-columns"><?=$zoneSelect()?></div>
  <?=$occurrence('occurrence','Start repeated hour (DST)')?>
  <?=$occurrence('endOccurrence','End repeated hour (DST)')?>
 </div>
</fieldset>
<?php else: ?>
 <?=$zoneSelect()?>
<?php endif; ?>
<?php elseif ($tool==='countdown'): ?>
<?php [$targetDate,$targetTime] = explode('T',$input['target'],2); ?>
<?=View::input('name','Event name','text',$input['name'],'maxlength="120"')?>
<div class="age-fields two-dates">
 <?=View::input('targetDate','Target date','date',$targetDate,'min="0001-01-01" max="9999-12-31"')?>
 <?=View::input('targetTime','Target time','time',$targetTime)?>
 <?=$zoneSelect()?>
 <?=$occurrence()?>
</div>
<?php elseif ($tool==='anniversary'): ?>
<div class="age-fields two-dates">
 <?=$dateInput('birth','Event date')?>
 <?=$dateInput('asof','Calculate as of')?>
</div>
<?php elseif (in_array($tool,['week-number','day-of-week','half-birthday'],true)): ?>
<div class="age-fields one-date">
 <?=$dateInput('date',$tool==='half-birthday'?'Date of birth':'Date')?>
</div>
<?php elseif ($tool==='calendar' || $tool==='days-in-month'): ?>
<div class="age-fields two-dates">
 <?=View::select('month','Month',array_combine(range(1,12),explode(' ','January February March April May June July August September October November December')),$input['month'])?>
 <?=$yearInput()?>
</div>
<?php else: ?>
<div class="age-fields one-date"><?=$yearInput()?></div>
<?php endif; ?>
