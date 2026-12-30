<?php
namespace WhatDateTime;
if ($page['hubKind']==='region') {
    $links=[];
    foreach ($cities as $c) if ($c['region']===basename($slug)) $links['/time/'.$c['slug']]=$c['name'].', '.$c['country'];
    echo '<div class="wdt-directory">'.listLinks($links).'</div>';
} else {
    $c=$site->bySlug[$page['city']]; $key=$c['slug'];
    $others=$near=[];
    foreach ($cities as $t) {
        $id=$t['slug'];
        if ($id===$key) continue;
        if ($c['country']===$t['country'] || $c['zone']===$t['zone']) $near['/time/'.$id]=$t['name'];
        if (count($others)<6) $others['/timezone-converter#'.$key.'-to-'.$id]=$c['name'].' to '.$t['name'];
    }
    $others['/timezone-converter#from='.$key]='Convert from '.$c['name'];
    ?>
    <div class="wdt-clock"><?=View::clock($page['state'],Site::API,$cities,true)?>
    <?php readfile(__DIR__.'/../data/clock-guide.html'); ?></div>
    <section class="wdt-directory"><h2>Convert <?=h($c['name'])?> time</h2><?=listLinks($others)?>
    <?php if ($near): ?><h2>Cities in the same country or time zone</h2><?=listLinks($near)?><?php endif; ?></section>
<?php } ?>
