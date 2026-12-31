<?php
declare(strict_types=1);

use WhatDateTime\{Site,Amp};
use function WhatDateTime\renderPage;

require_once dirname(__DIR__).'/app/bootstrap.php';
$site = new Site();
$path = explode('?',$_SERVER['REQUEST_URI']??'/',2)[0];
$slug = trim($path,'/');
$method=$_SERVER['REQUEST_METHOD']??'GET';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: private, no-store');
// The hosting layer normally handles this alias. Never return a preview on www.
if (preg_match('~^www\.whatdatetime\.com(?::[0-9]+)?$~iD', $_SERVER['HTTP_HOST'] ?? '')) {
    header('Location: '.Site::DOMAIN.'/'.ltrim($_SERVER['REQUEST_URI'] ?? '/','/'), true, $method==='POST'?308:301);
    exit;
}
if ($site->preview) header('X-Robots-Tag: noindex, nofollow');
if (!in_array($method,['GET','HEAD','POST'],true)) {
    header('Allow: GET, HEAD, POST'); http_response_code(405); exit;
}
if ($slug==='wp-admin' || ($slug==='' && Legacy::retiredHomeQuery($_GET))) {
    http_response_code(410);
    header('X-Robots-Tag: noindex');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Gone';
    exit;
}
if (Legacy::sitemapAlias($slug) || ($slug==='sitemap.xml' && $path!=='/sitemap.xml')) {
    header('Location: /sitemap.xml', true, 301);
    exit;
}
if ($slug==='robots.txt' && $path!=='/robots.txt') {
    header('Location: /robots.txt', true, 301);
    exit;
}
if ($target=Legacy::target($slug)) {
    // Preserve input from forms still open on the old calculator URLs.
    $status = $method==='POST' && !str_contains($target,'#') ? 308 : Legacy::status($slug);
    if (!str_contains($target,'#') && !empty($_SERVER['QUERY_STRING'])) {
        $target.='?'.str_replace(["\r","\n"],'',$_SERVER['QUERY_STRING']);
    }
    header('Location: '.$target,true,$status); exit;
}
if ($slug==='robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo $site->preview ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nAllow: /\nSitemap: ".Site::DOMAIN."/sitemap.xml\n";exit;
}
if ($slug==='sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($site->canonicalPaths() as $url) {
        echo '<url><loc>'.Site::DOMAIN.htmlspecialchars($url, ENT_XML1).'</loc>';
        // Significant page revisions only. Never use the ticking clock or request time.
        if (str_starts_with($url, '/time/') || in_array($url, ['/data-sources','/contact-and-corrections'], true)) {
            echo '<lastmod>2026-12-31</lastmod>';
        }
        echo '</url>';
    }
    echo '</urlset>';exit;
}
if ($slug==='api/calculate' || $slug==='api/search') {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    try {
        if ($slug==='api/search') {
            $answer=$site->search(is_string($_GET['q']??null)?$_GET['q']:'');
        } else {
            if ($method!=='POST') {http_response_code(405); header('Allow: POST'); echo '{"message":"POST required."}';exit;}
            $body=file_get_contents('php://input',false,null,0,8193);
            if (strlen($body)>8192) {http_response_code(413);echo '{"message":"Input too large."}';exit;}
            $in=json_decode($body,true,8,JSON_THROW_ON_ERROR);
            if (!is_array($in)) throw new InvalidArgumentException('Check the input fields.');
            $answer=$site->calculate($in);
        }
        echo json_encode($answer,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    } catch (InvalidArgumentException|JsonException|ValueError $e) {
        http_response_code(400);
        echo json_encode(['message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Check the input fields.']);
    }
    exit;
}
$page=$site->page($slug);
if (!$page) {
    http_response_code(404);
    header('X-Robots-Tag: noindex, follow');
    $page=['slug'=>'404','kind'=>'error','title'=>'Page not found | WhatDateTime','h1'=>'Page not found','intro'=>'Choose a calculator or open a city clock.','description'=>'This address is unavailable.','faq'=>[]];
} elseif ($path!=='/'.$slug && $method!=='POST') {
    header('Location: /'.$slug.(!empty($_SERVER['QUERY_STRING'])?'?'.$_SERVER['QUERY_STRING']:''),true,308); exit;
}
header('Content-Type: text/html; charset=utf-8');
if ($page['kind']==='calculator' && is_string($_GET['calc']??null)) $page=Site::calculatorMode($page,$_GET['calc']);
if ($page['kind']==='calculator' && isset($_GET['calc']) && empty($page['isMode'])
    && $method!=='POST' && ($_GET['calculate']??null)!=='1') {
    $query = $_GET;
    unset($query['calc']);
    header('Location: /'.$slug.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : ''), true, 301);
    exit;
}
if (($_GET['amp']??null)==='1' && $page['kind']!=='error' && $method!=='POST' && ($_GET['calculate']??null)!=='1') {
    require_once dirname(__DIR__).'/app/Amp.php';
    echo Amp::render($page,$site->cities,Site::DOMAIN,$site->preview);exit;
}
$input=null;
if ($page['kind']==='calculator') {
    if ($method==='POST') $input=$_POST;
    elseif (($_GET['calculate']??null)==='1') $input=$_GET;
}
if (!$site->preview && $input!==null) header('X-Robots-Tag: noindex, follow');
echo renderPage($site,$page,$input);
