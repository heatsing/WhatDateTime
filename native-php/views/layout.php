<?php
namespace WhatDateTime;
$isDirectory = $kind==='hub' && !isset($page['city']);
?>
<!doctype html>
<html lang="en-US">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($page['title']) ?></title>
<meta name="description" content="<?=h($page['description'])?>">
<meta name="robots" content="<?= $site->preview ? 'noindex,nofollow' : (($kind==='error' || $submission!==null) ? 'noindex,follow' : 'index,follow,max-image-preview:large') ?>">
<?php if ($kind!=='error'): ?>
<link rel="canonical" href="<?=h($canonical)?>">
<?php if ($submission===null): ?><link rel="amphtml" href="<?=h($canonical.(isset($page['path'])?'&':'?').'amp=1')?>"><?php endif; ?>
<?php $preview = $site->preview; require __DIR__.'/metadata.php'; ?>
<script type="application/ld+json"><?=jsonForPage(pageSchema($page,$canonical,$crumbs))?></script>
<?php endif; ?>
<link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/site.css">
<link rel="stylesheet" href="/assets/menu.css">
<?php if ($kind==='calculator'): ?>
<link rel="stylesheet" href="/assets/age.css">
<script defer src="/assets/age.js"></script>
<?php if ($dateTool): ?><link rel="stylesheet" href="/assets/date-tools.css"><?php endif; ?>
<?php endif; ?>
<?php if ($isConverter): ?><link rel="stylesheet" href="/assets/converter.css"><?php endif; ?>
<script defer src="/assets/alpine.min.js"></script>
<?php if (!$site->preview && $kind!=='error'): ?><script defer src="/assets/pwa.js"></script><?php endif; ?>
<?php if ($kind==='calendar'): ?>
<link rel="stylesheet" href="/assets/month-grid.css">
<script defer src="/assets/month-grid.js"></script>
<?php endif; ?>
<?php if ($slug==='time-zone-map'): ?>
<link rel="stylesheet" href="/assets/time-zone-map.css">
<script defer src="/assets/time-zone-map.js"></script>
<?php elseif (isset($page['widget'])): ?>
<link rel="stylesheet" href="/assets/clock-widgets.css">
<link rel="stylesheet" href="/assets/widget-guide.css">
<script defer src="/assets/clock-widgets.js"></script>
<?php elseif ($slug==='online-timer'): ?>
<link rel="stylesheet" href="/assets/online-timer.css">
<script defer src="/assets/online-timer.js"></script>
<?php elseif ($slug==='holidays'): ?>
<link rel="stylesheet" href="/assets/holidays.css">
<script defer src="/assets/holidays.js"></script>
<?php elseif ($isDirectory): ?>
<link rel="stylesheet" href="/assets/countries.css">
<script defer src="/assets/countries.js"></script>
<?php endif; ?>
<?php if ($isHome): ?>
<link rel="stylesheet" href="/assets/home.css">
<script defer src="/assets/homepage.js"></script>
<?php endif; ?>
<script defer src="/assets/tools.js"></script>
<?php if ($isConverter): ?><script defer src="/assets/converter.js"></script><?php endif; ?>
<?php if (!$site->preview && $kind!=='error' && $submission===null): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=G-LLS4S0NQH8"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','G-LLS4S0NQH8',{page_location:location.origin+location.pathname});</script>
<?php endif; ?>
</head>
<body class="page-<?=h($kind)?>">
<a class="skip" href="#content">Skip to content</a>
<?php require __DIR__.'/navigation.php'; ?>
<main id="content" class="wdt-main">
<?php if ($isHome): require __DIR__.'/home.php'; else: ?>
<div class="wdt-page-heading<?= (in_array($kind,['calculator','calendar','utility'],true) || $isDirectory) ? ' centered-heading' : '' ?>">
<?php if ($crumbs): ?>
<nav aria-label="Breadcrumb" class="breadcrumb">
<?php foreach ($crumbs as $path=>$label): ?>
<?php if ($path===$pagePath && empty($age->result)): ?><span aria-current="page"><?=h($label)?></span><?php else: ?><a href="<?=h($path)?>"><?=h($label)?></a> / <?php endif; ?>
<?php endforeach; ?>
<?php if (!empty($age->result)): ?><span aria-current="page">Born <?=h($age->birth->format('F j, Y'))?></span><?php endif; ?>
</nav>
<?php endif; ?>
<?php if (empty($age->result)): ?>
<h1><?=h($page['h1'])?></h1>
<?php if ($page['intro']!==''): ?><p><?=h($page['intro'])?></p><?php endif; ?>
<?php endif; ?>
</div>
<?php
if ($kind==='calculator') {
    require __DIR__.'/date-layout.php';
    if ($isConverter) echo '<div class="wdt-content tzc-guide">'.Converter::guide().'</div>';
} elseif ($kind==='calendar') {
    $calendarToday = gmdate('Y-m-d');
    $calendarAmp = false;
    require __DIR__.'/month-grid.php';
} elseif (isset($page['widget'])) {
    echo '<div id="widget-builder">';
    require __DIR__.'/clock-widgets.php';
    echo '</div>';
} elseif ($kind==='utility' || $isDirectory) {
    $isAmpView = false;
    $viewName = $isDirectory ? 'countries' : $slug;
    require __DIR__.'/'.$viewName.'.php';
} elseif ($kind==='hub') {
    require __DIR__.'/city.php';
} elseif ($kind==='error') {
    echo listLinks(['/'=>'Home','/date-calculator'=>'Date Calculator','/timezone-converter'=>'Time Zone Converter','/countries'=>'World Clock']);
}
if ($kind!=='calculator' && !empty($page['related'])): ?>
<section class="wdt-related related-tools"><h2>Related tools</h2><nav aria-label="Related tools"><?= listLinks($page['related']) ?></nav></section>
<?php endif; if (empty($age->result)) echo $page['content']??''; endif; ?>
<?php if ($page['faq'] && empty($age->result)): ?>
<section class="wdt-faq"><h2>Frequently asked questions</h2>
<?php foreach ($page['faq'] as $faq): ?>
<details><summary><?= h($faq['question']) ?></summary><p><?=h($faq['answer'])?></p></details>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php require __DIR__.'/home-directory.php'; ?>
</main>
<?php require __DIR__.'/footer.php'; ?>
</body>
</html>
