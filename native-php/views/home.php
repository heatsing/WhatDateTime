<?php
namespace WhatDateTime;
$clock = Tools::run(['tool'=>'clock','zone'=>'UTC']);
?>
<h1><?=h($page['h1'])?></h1>
<div class="homepage-introduction"><p><?=h($page['intro'])?></p></div>
<div class="wdt-clock home-clock"><?=View::clock($clock,Site::API,$cities,false,true)?></div>
<?php
$instant = Calculator::instant($clock['result']['instant']);
require __DIR__.'/home-times.php';
require __DIR__.'/home-guide.php';
