<?php
namespace WhatDateTime;
$groups=[
'Date Calculators'=>[
'/calculators/date-calculator'=>'Date Calculator','/calculators/time-difference'=>'Days Between Dates','/calculators/days-until'=>'Days Until Date',
'/calculators/business-days'=>'Business Days Calculator','/calculators/weeks-and-days-ago'=>'Weeks and Days Ago','/calculators/age-calculator'=>'Age Calculator','/calculators/countdown'=>'Countdown Timer',
'/calculators/date-calculator#amount=1&unit=hour&direction=future'=>'Hours From Now','/calculators/date-calculator#amount=1&unit=hour&direction=past'=>'Hours Ago'],
'World Clock & Time Zones'=>[
'/timezone-converter'=>'Time Zone Converter','/time'=>'World Clock by Region','/time/new-york'=>'New York City Time','/time/london'=>'London City Time','/time/tokyo'=>'Tokyo City Time',
'/timezone-converter#new-york-to-london'=>'New York to London','/timezone-converter#london-to-tokyo'=>'London to Tokyo','/timezone-converter#tokyo-to-new-york'=>'Tokyo to New York'],
'Calendars'=>['/calculators/calendar'=>'Calendar by Month and Year','/calculators/day-of-week'=>'Day of the Week','/calculators/days-in-month'=>'Days in a Month','/calculators/weeks-in-year'=>'Weeks in a Year','/calculators/half-birthday'=>'Half Birthday']];
?>
<header class="site-header" x-data="{expanded:false,search:false}" @keydown.escape.window="expanded=false; search=false" @click.outside="expanded=false; search=false">
 <div class="topbar">
 <a class="wordmark" href="/">WhatDateTime</a>
 <button type="button" class="menu-toggle" aria-label="Menu" aria-controls="main-menu" :aria-expanded="expanded" @click="expanded=!expanded; search=false">
 <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path stroke="currentColor" stroke-width="1.6" d="M3 6h18M3 12h18M3 18h18"/></svg></button>
 <nav id="main-menu" aria-label="Main navigation" :class="{'open':expanded}">
 <?php foreach ($groups as $heading=>$links): ?>
 <details class="nav-group" @toggle="$el.open && (search=false)">
 <summary><?=h($heading)?></summary>
 <ul><?php foreach ($links as $path=>$name): ?><li><a href="<?=h($path)?>"><?=h($name)?></a></li><?php endforeach; ?></ul>
 </details>
 <?php endforeach; ?>
 </nav>
 <button class="search-toggle" type="button" aria-label="Search" :aria-expanded="search" @click="search=!search; expanded=false; search && $nextTick(()=>$refs.query.focus())">
 <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6"/></svg></button>
 <form class="search-panel" data-site-search data-endpoint="/api/search" role="search" x-show="search" x-cloak>
 <label for="site-q">Find tools and cities</label><div><input type="search" id="site-q" x-ref="query" name="q" maxlength="110" placeholder="City or calculator" required><button>Search</button></div>
 <ul data-search-results aria-live="polite"></ul></form>
 </div>
 <noscript><style>.menu-toggle,.search-toggle{display:none}#main-menu{display:flex;position:static;flex-wrap:wrap}.topbar{flex-wrap:wrap}</style></noscript>
</header>
