<?php
namespace WhatDateTime;
$c=$site->bySlug[$page['city']]; $key=$c['slug'];
$near=[];
foreach ($cities as $t) {
    $id=$t['slug'];
    if ($id===$key) continue;
    if ($c['country']===$t['country'] || $c['zone']===$t['zone']) $near['/time/'.$id]=$t['name'];
}
?>
<div class="wdt-clock"><?=View::clock($page['state'],Site::API,$cities,true)?>
<?php readfile(__DIR__.'/../data/clock-guide.html'); ?></div>
<?php if ($near): ?><section class="wdt-directory"><h2>Cities in the same country or time zone</h2><?=listLinks($near)?></section><?php endif; ?>
