<?php
namespace WhatDateTime;
?>
<div class="tool-dropdown">
 <?php foreach (Site::calculatorGroups() as $heading=>$links): ?>
 <div>
  <strong><?=htmlspecialchars($heading)?></strong>
  <?php foreach ($links as $target=>$label): ?>
  <a href="<?=htmlspecialchars($target)?>"><?=htmlspecialchars($label)?></a>
  <?php endforeach; ?>
 </div>
 <?php endforeach; ?>
</div>
