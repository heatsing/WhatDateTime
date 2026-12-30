<?php
// Local server: php -S 127.0.0.1:8090 -t public router.php
$asset=explode('?',$_SERVER['REQUEST_URI'],2)[0];
if (preg_match('~^/assets/[A-Za-z0-9_.-]+$~D',$asset) && is_file(__DIR__.'/public'.$asset)) return false;
require __DIR__.'/public/index.php';
