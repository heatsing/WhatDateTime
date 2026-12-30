<?php
namespace WhatDateTime;
?>
<header class="site-header" x-data="{expanded:false}" @keydown.escape.window="expanded=false" @click.outside="expanded=false">
 <div class="topbar">
 <a class="wordmark" href="/">WhatDateTime</a>
 <button type="button" class="menu-toggle" aria-label="Menu" aria-controls="main-menu" :aria-expanded="expanded" @click="expanded=!expanded">
 <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path stroke="currentColor" stroke-width="1.6" d="M3 6h18M3 12h18M3 18h18"/></svg></button>
 <nav id="main-menu" aria-label="Main navigation" :class="{'open':expanded}">
 <details class="nav-group">
 <summary>Calculators</summary>
 <ul><?php foreach (Site::calculatorLinks() as $path=>$name): ?><li><a href="<?=h($path)?>"><?=h($name)?></a></li><?php endforeach; ?></ul>
 </details>
 <a class="nav-link" href="/timezone-converter"<?= $slug==='timezone-converter' ? ' aria-current="page"' : '' ?>>Time Zones</a>
 </nav>
 </div>
 <noscript><style>.menu-toggle{display:none}#main-menu{display:flex;position:static;flex-wrap:wrap}.topbar{flex-wrap:wrap}</style></noscript>
</header>
