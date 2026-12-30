<?php
declare(strict_types=1);
namespace WhatDateTime;

use InvalidArgumentException;

function h(mixed $value): string {return View::e($value);}
function jsonForPage(mixed $data): string {
    return json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}
function listLinks(array $links): string {
    $html='<ul class="tool-links">';
    foreach ($links as $path=>$text) $html.='<li><a href="'.h($path).'">'.h($text).'</a></li>';
    return $html.'</ul>';
}
function pageSchema(array $page, string $canonical, array $crumbs): array {
    $graph = [['@type'=>'WebSite','@id'=>Site::DOMAIN.'/#site','name'=>'WhatDateTime','url'=>Site::DOMAIN.'/']];
    $primary = ['@type'=>'WebPage','@id'=>$canonical.'#page','name'=>$page['title'],'url'=>$canonical,'description'=>$page['description'],'isPartOf'=>['@id'=>Site::DOMAIN.'/#site'],'inLanguage'=>'en'];
    if ($page['kind']==='calculator' || $page['slug']==='online-timer' || isset($page['widget'])) {
        $primary['mainEntity']=['@type'=>'WebApplication','name'=>$page['h1'],'url'=>$canonical,'applicationCategory'=>'UtilitiesApplication','operatingSystem'=>'Any','offers'=>['@type'=>'Offer','price'=>'0','priceCurrency'=>'USD']];
    }
    if ($crumbs) {
        $items=[]; foreach ($crumbs as $path=>$name) $items[]=['@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'item'=>Site::DOMAIN.$path];
        $primary['breadcrumb']=['@type'=>'BreadcrumbList','itemListElement'=>$items];
    }
    $graph[]=$primary;
    if ($page['faq']) {
        $entities=[];
        foreach ($page['faq'] as $faq) $entities[]=['@type'=>'Question','name'=>$faq['question'],'acceptedAnswer'=>['@type'=>'Answer','text'=>$faq['answer']]];
        $graph[]=['@type'=>'FAQPage','@id'=>$canonical.'#faq','mainEntity'=>$entities];
    }
    return ['@context'=>'https://schema.org','@graph'=>$graph];
}
function renderPage(Site $site, array $page, ?array $submission=null): string {
    $slug=$page['slug'];
    $kind=$page['kind'];
    $pagePath=$page['path'] ?? '/'.$slug;
    $canonical=Site::DOMAIN.$pagePath;
    $isHome=$slug==='';
    $isConverter=$slug==='timezone-converter';
    $isAge=($page['calculator'] ?? '')==='age';
    $dateTool=$kind==='calculator' && !$isAge && !$isConverter;
    if ($isAge) {
        require_once __DIR__.'/AgePage.php';
        $age=new AgePage($submission);
        if ($age->result) $page['faq']=$age->questions();
    }
    $cities=$site->cities;
    $crumbs=[];
    if (!$isHome && $kind!=='error') {
        $crumbs['/']='Home';
        if (str_starts_with($slug,'time/') || ($page['hubKind']??'')==='region') $crumbs['/countries']='World Clock';
        if (isset($page['city'])) {
            $region=$site->bySlug[$page['city']]['region'];
            $crumbs['/'.$region]=ucwords(str_replace('-',' ',$region));
        }
        $crumbs[$pagePath]=$page['h1'];
    }
    ob_start();
    require __DIR__.'/../views/layout.php';
    return ob_get_clean();
}
function calculatorPanel(array $page,array $cities,?array $submission): string {
    $defaults=Tools::defaults($page);
    $input=$defaults;
    $error='';
    if ($submission!==null) {
        try {
            Site::validate($submission);
            // The compact and AMP forms split the clock from the date. Existing
            // links and sidebar forms can still send their original combined value.
            $tool=$defaults['tool'];
            $split = match ($tool) {
                'business-days','date','weeks-and-days-ago'=>'start',
                'countdown'=>'target',
                default=>null,
            };
            if ($split && (isset($submission[$split.'Date']) || isset($submission[$split.'Time']))) {
                $submission[$split]=($submission[$split.'Date']??'').'T'.($submission[$split.'Time']??'');
            }
            if ($tool==='business-days' && isset($submission['pickAmount'])) $submission['amount']=$submission['pickAmount'];
            if ($tool==='leap-year' && isset($submission['pickLeapYear'])) $submission['year']=$submission['pickLeapYear'];
            $input=array_replace($defaults,array_intersect_key($submission,$defaults),['mode'=>'custom','tool'=>$defaults['tool']]);
            $result=Tools::run($input);
        } catch (InvalidArgumentException $e) {
            $error=$e->getMessage();
            // Retain scalar entries so the visitor can fix a single invalid field.
            if (!empty($split) && !str_contains((string)$input[$split], 'T')) $input[$split]=$defaults[$split];
        }
    }
    $result??=Tools::run($defaults);
    if (isset($result['start']['local']) && $input['mode']==='live') $input['start']=$result['start']['local'];
    [$answer,$details]=View::parts($result,$input['tool']);
    $state=['endpoint'=>Site::API,'slug'=>$page['slug'],'input'=>$input,'result'=>$result,'submitted'=>$submission!==null];
    ob_start();
    require __DIR__.'/../views/date-tool.php';
    return ob_get_clean();
}
