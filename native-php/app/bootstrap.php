<?php
declare(strict_types=1);
namespace WhatDateTime;

date_default_timezone_set('UTC');
require_once __DIR__.'/Legacy.php';
foreach (['Calculator','Tools','View','Converter','Site','Pages'] as $module) require_once __DIR__.'/'.$module.'.php';
