<?php
namespace WhatDateTime;
$menus = Site::toolMenus();
$directory = [
    'Time Zones'=>[
        '/timezone-converter'=>'Time Zone Converter',
        '/time-zone-map'=>'Time Zone Map',
        '/africa'=>'Africa',
        '/asia'=>'Asia',
        '/europe'=>'Europe',
        '/north-america'=>'North America',
        '/south-america'=>'South America',
        '/oceania'=>'Oceania',
    ],
    'Calculators'=>$menus['Calculators'],
    'Time & Date'=>$menus['Time & Date'],
    'Calendar'=>$menus['Calendar'] + ['/holidays'=>'Holidays'],
];
?>
<div class="home-directory" id="all-tools" role="navigation" aria-label="All date and time tools">
 <?php foreach ($directory as $heading=>$links): ?>
 <div>
  <h2><?=h($heading)?></h2>
  <ul>
   <?php foreach ($links as $url=>$label): ?>
   <li><a href="<?=h($url)?>"><?=h($label)?></a></li>
   <?php endforeach; ?>
  </ul>
 </div>
 <?php endforeach; ?>
</div>
