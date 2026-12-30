<?php
namespace WhatDateTime;
?>
<?php foreach (Site::toolMenus() as $menuTitle=>$links): ?>
<details class="nav-group"<?=empty($ampMenu)?' name="tool-menu"':''?>>
 <summary><?=htmlspecialchars($menuTitle)?></summary>
 <div class="tool-dropdown">
  <?php foreach ($links as $target=>$label): ?>
  <?php if (str_starts_with($target, '/timezone-converter#zone=')): ?>
   <?php [$code,$name] = explode(' ', $label, 2); ?>
   <a href="<?=htmlspecialchars($target)?>"><?=htmlspecialchars($code)?> <span class="zone-name"><?=htmlspecialchars($name)?></span></a>
  <?php else: ?>
   <a href="<?=htmlspecialchars($target)?>"><?=htmlspecialchars($label)?></a>
  <?php endif; ?>
  <?php endforeach; ?>
 </div>
</details>
<?php endforeach; ?>
<a class="nav-link" href="/holidays">Holidays</a>
