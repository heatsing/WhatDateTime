<?php
namespace WhatDateTime;
?>
<?php foreach (Site::toolMenus() as $menuTitle=>$links): ?>
<details class="nav-group"<?=empty($ampMenu)?' name="tool-menu"':''?>>
 <summary><?=h($menuTitle)?></summary>
 <div class="tool-dropdown">
  <?php if ($menuTitle === 'Time & Date'): ?>
   <a href="/countries"><?=h($links['/countries'])?></a>
   <details class="date-tools-menu" open>
    <summary>Date Tools</summary>
    <?php foreach (array_diff_key($links, ['/countries'=>true]) as $target=>$label): ?>
     <a href="<?=h($target)?>"><?=h($label)?></a>
    <?php endforeach; ?>
   </details>
  <?php else: ?>
   <?php foreach ($links as $target=>$label): ?>
   <?php if (str_starts_with($target, '/timezone-converter#zone=')): ?>
    <?php [$code,$name] = explode(' ', $label, 2); ?>
    <a href="<?=h($target)?>"><?=h($code)?> <span class="zone-name"><?=h($name)?></span></a>
   <?php else: ?>
    <a href="<?=h($target)?>"><?=h($label)?></a>
   <?php endif; ?>
   <?php endforeach; ?>
  <?php endif; ?>
 </div>
</details>
<?php endforeach; ?>
<a class="nav-link" href="/holidays">Holidays</a>
