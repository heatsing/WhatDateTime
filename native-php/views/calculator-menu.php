<?php
namespace WhatDateTime;
?>
<?php foreach (Site::toolMenus() as $menuTitle=>$links): ?>
<details class="nav-group"<?=empty($ampMenu)?' name="tool-menu"':''?>>
 <summary><?=htmlspecialchars($menuTitle)?></summary>
 <div class="tool-dropdown">
  <?php foreach ($links as $target=>$label): ?>
  <a href="<?=htmlspecialchars($target)?>"><?=htmlspecialchars($label)?></a>
  <?php endforeach; ?>
 </div>
</details>
<?php endforeach; ?>
