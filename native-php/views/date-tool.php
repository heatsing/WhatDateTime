<?php
namespace WhatDateTime;
$tool = $input['tool'];
$action = $page['path'] ?? '/'.$page['slug'];
[$heading,$submit] = match ($tool) {
    'date'=>['Add or Subtract Time','Calculate Date'],
    'difference'=>['Choose Two Dates','Calculate Difference'],
    'days-until'=>['Choose Your Dates','Calculate Days Until'],
    'countdown'=>['Enter Your Event','Start Countdown'],
    'weeks-and-days-ago'=>['Count Back From a Date','Calculate Date'],
    'day-of-week'=>['Choose a Date','Find Day of the Week'],
    'half-birthday'=>['Enter Your Birthdate','Find Half Birthday'],
    'weeks-in-year'=>['Enter a Year','Calculate Weeks'],
    'days-in-month'=>['Choose a Month and Year','Calculate Days'],
    'calendar'=>['Choose a Month and Year','Show Calendar'],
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
   <?php require __DIR__.'/date-fields.php'; ?>
   <button type="submit" class="age-button"><?=$submit?></button>
   <p class="age-error" data-error role="alert"><?=h($error)?></p>
  </div>
  <noscript><a class="age-button outline" href="<?=h($action)?>">Reset</a></noscript>
  <div data-result aria-live="<?=$tool==='countdown'?'off':'polite'?>" tabindex="-1"<?=$error!==''?' hidden':''?>><?=$answer?></div>
  <div class="date-controls" hidden>
   <div class="age-actions">
    <button class="age-button outline" type="button" data-copy>Copy result</button>
    <button class="age-button outline" type="button" data-reset><?=in_array($tool,['business-days','date','weeks-and-days-ago'],true)?'Reset to now':'Reset'?></button>
    <?php if ($tool==='countdown'): ?>
     <button class="age-button outline" type="button" data-save>Save on this device</button>
     <button class="age-button outline" type="button" data-share>Copy share link</button>
     <button class="age-button outline" type="button" data-clear>Clear saved countdown</button>
    <?php endif; ?>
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
