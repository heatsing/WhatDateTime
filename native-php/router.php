<?php
// Local server: php -S 127.0.0.1:8090 -t public router.php
$asset=explode('?',$_SERVER['REQUEST_URI'],2)[0];
if ($asset==='/favicon.ico') return false;
if (in_array($asset, ['/sw.js','/offline.html','/manifest.webmanifest'],true)) {
    header('Cache-Control: no-cache');
    header('Content-Type: '.match($asset) {
        '/manifest.webmanifest'=>'application/manifest+json',
        '/sw.js'=>'text/javascript',
        default=>'text/html; charset=UTF-8'
    });
    readfile(__DIR__.'/public'.$asset);
    return;
}
if (preg_match('~^/(?:assets|icons)/[A-Za-z0-9_.-]+$~D',$asset) && is_file(__DIR__.'/public'.$asset)) return false;
require __DIR__.'/public/index.php';
