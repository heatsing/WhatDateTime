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
    if ($page['kind']==='calculator') {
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
    $dateTool=($page['calculator'] ?? '')==='business-days' || !empty($page['isMode']);
    if ($isAge) {
        require_once __DIR__.'/AgePage.php';
        $age=new AgePage($submission);
        if ($age->result) $page['faq']=$age->questions();
    }
    $cities=$site->cities;
    $crumbs=[];
    if (!$isHome && $kind!=='error') {
        $crumbs['/']='Home';
        if (str_starts_with($slug,'time/')) $crumbs['/time']='World Clock';
        if (isset($page['city'])) {
            $region=$site->bySlug[$page['city']]['region'];
            $crumbs['/time/regions/'.$region]=ucwords(str_replace('-',' ',$region));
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
            if ($defaults['tool']==='business-days') {
                // Keep existing datetime-local links and split fields from compact and AMP forms.
                if (isset($submission['startDate']) || isset($submission['startTime'])) {
                    $submission['start']=($submission['startDate']??'').'T'.($submission['startTime']??'');
                }
                if (isset($submission['pickAmount'])) $submission['amount']=$submission['pickAmount'];
            }
            if ($defaults['tool']==='leap-year' && isset($submission['pickLeapYear'])) $submission['year']=$submission['pickLeapYear'];
            $input=array_replace($defaults,array_intersect_key($submission,$defaults),['mode'=>'custom','tool'=>$defaults['tool']]);
            $result=Tools::run($input);
        } catch (InvalidArgumentException $e) {
            $error=$e->getMessage();
            if (empty($page['isMode'])) $input=$defaults;
        }
    }
    $result??=Tools::run($defaults);
    if (isset($result['start']['local']) && $input['mode']==='live') $input['start']=$result['start']['local'];
    [$answer,$details]=View::parts($result,$input['tool']);
    $state=['endpoint'=>Site::API,'slug'=>$page['slug'],'input'=>$input,'result'=>$result,'submitted'=>$submission!==null];
    if ($input['tool']==='business-days' || !empty($page['isMode'])) {
        ob_start();
        require __DIR__.'/../views/date-tool.php';
        return ob_get_clean();
    }
    $form=View::form($input,$cities);
    if ($error!=='') $form=str_replace('data-error role="alert">','data-error role="alert">'.h($error),$form);
    ob_start(); ?>
    <div class="wdt-calculator panel calculator-workspace layout-split" data-tool-root>
      <div class="calculator-columns">
        <div class="wdt-inputs calculator-inputs"><h2>Set up your calculation</h2><?= $form ?></div>
        <div class="wdt-result calculator-output" data-result aria-live="polite"><?= $answer ?></div>
        <div class="wdt-details" data-details><?= $details ?></div>
      </div>
      <noscript><p>Use the form to calculate. Live updates, local saving and sharing require JavaScript.</p></noscript>
      <script type="application/json" data-tool-state><?=jsonForPage($state)?></script>
      <?= $page['guide'] ?>
    </div>
    <?php return ob_get_clean();
}
