<?php
namespace WhatDateTime;
$clock = Tools::run(['tool'=>'clock','zone'=>'UTC']);
$dashboard=$site->dashboard($clock);
?>
<h1><?=h($page['h1'])?></h1>
<div class="homepage-introduction"><p><?=h($page['intro'])?></p></div>
<div class="wdt-clock home-clock"><?=View::clock($clock,Site::API,$cities,false,true)?></div>
<?=$page['quick']?>
<div class="home-dashboard">
 <section class="wdt-home-answers"><h2>Quick Date Answers</h2>
 <p class="home-dashboard-context" data-home-answer-basis>Based on <?=h($dashboard['baseDate'])?> in UTC.</p>
 <ul class="home-answer-list">
 <?php foreach ($dashboard['answers'] as $key=>$row): ?>
 <li><a href="<?=h(\Legacy::target($key))?>" data-home-answer="<?=h($key)?>"><span><?=h($row['label'])?></span><time datetime="<?=h($row['date'])?>"><?=h($row['display'])?></time></a></li>
 <?php endforeach; ?>
 </ul></section>
 <section class="wdt-home-world"><h2>World Clock</h2>
 <p class="home-dashboard-context">Local times in three cities.</p>
 <ul class="home-world-list">
 <?php foreach ($dashboard['cities'] as $key=>$row): ?>
 <li data-home-city="<?=h($key)?>"><a href="/time/<?=h($key)?>"><?=h($row['label'])?></a><span class="home-city-value"><time datetime="<?=h($row['local'])?>"><?=h($row['time'])?></time><small><?=h(($row['day']?$row['day'].' · ':'').$row['date'])?></small></span></li>
 <?php endforeach; ?>
 </ul>
 <div class="home-world-links"><a href="/timezone-converter">Compare time zones</a><a href="/time">All city clocks</a></div>
 </section>
</div>
<?=$page['tools']?>
