<?php
namespace WhatDateTime;
?>
<?php foreach (Site::toolMenus() as $menuTitle=>$sections): ?>
<details class="nav-group"<?=empty($ampMenu)?' name="tool-menu"':''?>>
 <summary><?=htmlspecialchars($menuTitle)?></summary>
 <div class="tool-dropdown">
  <?php foreach ($sections as $heading=>$links): ?>
  <div>
   <strong><?=htmlspecialchars($heading)?></strong>
   <?php foreach ($links as $target=>$label): ?>
   <a href="<?=htmlspecialchars($target)?>"><?=htmlspecialchars($label)?></a>
   <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
 </div>
</details>
<?php endforeach; ?>
