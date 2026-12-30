<?php
namespace WhatDateTime;
$tool = $input['tool'];
$action = $page['path'] ?? '/'.$page['slug'];
[$heading,$submit] = match ($tool) {
    'business-days'=>['Add or Subtract Business Days','Calculate Date'],
    'week-number'=>['Choose a Date','Find Week Number'],
    'anniversary'=>['Enter Your Event Date','Calculate Anniversary'],
    'leap-year'=>['Enter a Year','Check Leap Year'],
};
?>
<div class="date-tool" data-tool-root>
 <form data-calculator method="post" action="<?=h($action)?>">
  <input type="hidden" name="tool" value="<?=h($tool)?>">
  <input type="hidden" name="mode" value="<?=h($input['mode'])?>">
  <div class="age-card age-entry">
   <h2><?=$heading?></h2>
   <?php if ($tool==='business-days'): ?>
   <?php [$startDate,$startTime] = explode('T', $input['start']); ?>
   <input type="hidden" name="unit" value="business-day">
   <div class="age-fields">
    <label>Start date<input type="date" name="startDate" value="<?=h($startDate)?>" min="0001-01-01" max="9999-12-31" required></label>
    <label>Operation<select name="direction">
     <option value="future"<?=$input['direction']==='future'?' selected':''?>>Add</option>
     <option value="past"<?=$input['direction']==='past'?' selected':''?>>Subtract</option>
    </select></label>
    <label>Business days<input type="number" inputmode="numeric" name="amount" value="<?=h($input['amount'])?>" min="0" max="10000" step="1" required></label>
   </div>
   <details class="business-options"<?=$error!==''?' open':''?>>
    <summary>Time and time zone <span data-zone-summary><?=h($startTime.' · '.$input['zone'])?></span></summary>
    <div class="age-fields">
     <label>Start time<input type="time" name="startTime" value="<?=h($startTime)?>" required></label>
     <label>Time zone<select name="zone">
     <?php foreach (View::zones($input,$cities) as $zone=>$name): ?>
      <option value="<?=h($zone)?>"<?=$zone===$input['zone']?' selected':''?>><?=h($name)?></option>
     <?php endforeach; ?>
     </select></label>
     <label>Repeated hour (DST)<select name="occurrence">
      <option value="earlier"<?=$input['occurrence']==='earlier'?' selected':''?>>Earlier occurrence</option>
      <option value="later"<?=$input['occurrence']==='later'?' selected':''?>>Later occurrence</option>
     </select></label>
    </div>
   </details>
   <p class="business-note">Counting starts on the next or previous weekday. Weekday holidays count.</p>
   <?php elseif ($tool==='anniversary'): ?>
   <div class="age-fields two-dates">
    <label>Event date<input type="date" name="birth" value="<?=h($input['birth'])?>" min="0001-01-01" max="9999-12-31" required></label>
    <label>Calculate as of<input type="date" name="asof" value="<?=h($input['asof'])?>" min="0001-01-01" max="9999-12-31" required></label>
   </div>
   <?php elseif ($tool==='week-number'): ?>
   <div class="age-fields one-date">
    <label>Date<input type="date" name="date" value="<?=h($input['date'])?>" min="0001-01-01" max="9999-12-31" required></label>
   </div>
   <?php else: ?>
   <div class="age-fields one-date">
    <label>Year<input type="number" inputmode="numeric" min="1" max="9999" name="year" value="<?=h($input['year'])?>" required></label>
   </div>
   <?php endif; ?>
   <button type="submit" class="age-button"><?=$submit?></button>
   <p class="age-error" data-error role="alert"><?=h($error)?></p>
  </div>
  <div data-result aria-live="polite" tabindex="-1"<?=$error!==''?' hidden':''?>><?=$answer?></div>
  <div class="date-controls" hidden>
   <div class="age-actions">
    <button class="age-button outline" type="button" data-copy>Copy result</button>
    <button class="age-button outline" type="button" data-reset><?=$tool==='business-days'?'Reset to now':'Reset'?></button>
   </div>
   <p data-status role="status"></p>
  </div>
  <div data-details<?=$error!==''?' hidden':''?>><?=$details?></div>
  <?php if ($tool==='business-days'): ?>
  <section class="age-card business-picks">
   <h2>Common Business Day Intervals</h2>
   <p>Choose an interval to use with the start date and operation above.</p>
   <div class="age-years">
    <?php foreach ([1,2,3,5,7,10,15,20,30,60] as $days): ?>
     <button type="submit" name="pickAmount" value="<?=$days?>"><?=$days?> <?=$days===1?'day':'days'?></button>
    <?php endforeach; ?>
   </div>
  </section>
  <?php elseif ($tool==='leap-year'): ?>
  <section class="age-card business-picks">
   <h2>Compare Leap Years</h2>
   <p>Pick a year to check the rule, including the exceptions for century years.</p>
   <div class="age-years">
    <?php foreach ([1900,2000,2024,2028,2100] as $year): ?>
     <button type="submit" name="pickLeapYear" value="<?=$year?>"><?=$year?></button>
    <?php endforeach; ?>
   </div>
  </section>
  <?php endif; ?>
 </form>
 <script type="application/json" data-tool-state><?=jsonForPage($state)?></script>
</div>
