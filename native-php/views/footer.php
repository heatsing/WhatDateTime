<?php
namespace WhatDateTime;
?>
<footer class="site-footer">
 <div class="footer-inner">
  <div class="footer-links" role="navigation" aria-label="Footer">
   <?php foreach (['about'=>'About','calculation-methodology'=>'How we check','data-sources'=>'Data sources',
       'contact-and-corrections'=>'Contact','privacy-policy'=>'Privacy','terms-of-use'=>'Terms'] as $to=>$name): ?>
   <a href="/<?=$to?>"><?=$name?></a>
   <?php endforeach; ?>
   <?php if (!empty($ampMenu)): ?><a href="<?=h($path)?>">Full version</a><?php endif; ?>
  </div>
  <p>© <?=gmdate('Y')?> <a class="footer-brand" href="/">WhatDateTime<span>.com</span></a></p>
 </div>
</footer>
