<?php
namespace WhatDateTime;
$menus = Site::toolMenus();
$ageLinks = array_intersect_key($menus['Calculators'], array_flip([
    '/calculators/age-calculator', Site::modePath('anniversary'), '/calculators/half-birthday',
]));
$directory = [
    'Time Zones'=>$menus['Time Zones'],
    'Calculators'=>array_diff_key($menus['Calculators'], $ageLinks),
    'Age & Anniversaries'=>$ageLinks,
    'Time & Date'=>$menus['Time & Date'],
    'Calendar'=>$menus['Calendar'],
];
?>
<div class="home-directory" role="navigation" aria-label="All date and time tools">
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
