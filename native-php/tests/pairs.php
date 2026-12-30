<?php
declare(strict_types=1);
use WhatDateTime\{Converter,Tools};
if (PHP_SAPI !== 'cli') exit(2);
require_once dirname(__DIR__).'/app/bootstrap.php';
set_error_handler(function ($severity, $message) {throw new ErrorException($message);});
$cities = json_decode(file_get_contents(dirname(__DIR__).'/data/cities.json'),true);
$html=Converter::render($cities);
preg_match_all('/<option value="([A-Z]{1,4})-([A-Z]{1,4})"/', $html,$pairs,PREG_SET_ORDER);
if (count($pairs)!==370) throw new Exception("Incorrect pair count");
echo count($pairs)," pairs\n";
$tested=0;
foreach ($pairs as [$match,$a,$b]) foreach(['2027-01-01T13:40','2027-07-01T13:40'] as $start){
 $out=Tools::run(['tool'=>'timezone','zone'=>'UTC','fromZone'=>$a,'toZone'=>$b,'mode'=>'custom','start'=>$start]);
 if($out['start']['local']!==$start || $out['start']['instant']!==$out['result']['instant'] || !$out['table']) throw new Exception("$a-$b result");
 $back=Tools::run(['tool'=>'timezone','zone'=>'UTC','fromZone'=>$b,'toZone'=>$a,'mode'=>'custom','start'=>$out['result']['local']]);
 if($back['result']['local']!==$start) throw new Exception("$a-$b reverse");
 $tested++;
}
echo "$tested dual-direction cases passed.\n";
