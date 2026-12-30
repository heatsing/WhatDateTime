<?php
declare(strict_types=1);
namespace WhatDateTime;

use DateTimeImmutable;
use InvalidArgumentException;

final class Site
{
    public const DOMAIN = 'https://whatdatetime.com';
    public const API = '/api/calculate';
    // Only these approved combinations of route and query are distinct tools.
    private const MODES = [
        'week-number'=>['slug'=>'day-of-week', 'h1'=>'Week Number Calculator'],
        'anniversary'=>['slug'=>'age-calculator', 'h1'=>'Anniversary Calculator'],
        'leap-year'=>['slug'=>'weeks-in-year', 'h1'=>'Leap Year Calculator'],
    ];

    public static function modePath(string $tool): string
    {
        return '/'.self::MODES[$tool]['slug'].'?calc='.$tool;
    }

    public function canonicalPaths(): array
    {
        $paths = array_map(static fn($slug) => '/'.$slug, array_keys($this->pages));
        foreach (self::MODES as $tool=>$mode) $paths[] = self::modePath($tool);
        return $paths;
    }

    public const WIDGETS = [
        '/analog-clock-widget'=>'Analog Clock Widget',
        '/digital-clock-widget'=>'Digital Clock Widget',
        '/text-clock-widget'=>'Text Clock Widget',
        '/word-clock-widget'=>'Word Clock Widget',
        '/countdown-timer-widget'=>'Countdown Timer Widget',
        '/count-up-timer-widget'=>'Count Up Timer Widget',
    ];

    public static function toolMenus(): array
    {
        return [
            'Calculators'=>[
                '/date-calculator'=>'Date Calculator',
                '/time-difference'=>'Days Between Dates',
                '/business-days'=>'Business Days Calculator',
                '/weeks-and-days-ago'=>'Weeks and Days Ago',
                '/age-calculator'=>'Age Calculator',
                self::modePath('anniversary')=>self::MODES['anniversary']['h1'],
                '/days-until'=>'Days Until Date',
            ],
            'Time & Date'=>[
                '/countries'=>'World Clock',
                '/online-timer'=>'Online Timer',
                '/countdown-timer'=>'Countdown Timer',
            ] + self::WIDGETS,
            'Calendar'=>[
                '/calendar'=>'Calendar',
                '/Calendar-Generator'=>'Create calendar',
                '/day-of-week'=>'Day of the Week',
                '/days-in-month'=>'Days in a Month',
                self::modePath('week-number')=>self::MODES['week-number']['h1'],
                '/weeks-in-year'=>'Weeks in a Year',
                self::modePath('leap-year')=>self::MODES['leap-year']['h1'],
            ],
            'Time Zones'=>['/time-zone-map'=>'Time Zone Map'] + array_column(self::zonePresets(), 'label', 'url'),
        ];
    }
    public static function calculatorMode(array $page, string $tool): array
    {
        $mode = self::MODES[$tool] ?? null;
        if (!$mode || $mode['slug'] !== $page['slug']) return $page;
        static $copy;
        $copy ??= self::load('calculator-modes');
        return $mode + $copy[$tool] + [
            'kind'=>'calculator', 'calculator'=>$tool, 'isMode'=>true, 'path'=>self::modePath($tool),
            'title'=>$mode['h1'].' | WhatDateTime', 'guide'=>'',
        ];
    }
    public const QUICK = [
        '30-days-from-today'=>[30,'day','future','30 days from today'],
        '90-days-from-today'=>[90,'day','future','90 days from today'],
        '100-days-from-today'=>[100,'day','future','100 days from today'],
        '30-days-ago'=>[30,'day','past','30 days ago'],
        '6-weeks-from-today'=>[6,'week','future','6 weeks from today'],
        '1-year-from-today'=>[1,'year','future','1 year from today'],
    ];
    public array $cities;
    public array $bySlug;
    public array $pages;
    public bool $preview;
    public function __construct()
    {
        $this->preview = getenv('WDT_ENV') !== 'production';
        $this->pages = self::load('pages');
        $this->cities = self::load('cities');
        $this->bySlug = array_column($this->cities,null,'slug');
        foreach ($this->cities as $city) {
            ['slug'=>$id,'name'=>$name,'country'=>$country,'zone'=>$zone] = $city;
            $slug = "time/$id";
            $this->pages[$slug] = [
                'kind'=>'hub','hubKind'=>'city','slug'=>$slug,'city'=>$id,'content'=>'',
                'title'=>"Current Local Time in $name, $country | WhatDateTime",
                'h1'=>"Current Time in $name, $country",
                'description'=>"See the current time in $name, $country. Check the date, UTC offset, upcoming clock changes and local working hours.",
                'intro'=>"Check $name's local time in $zone, UTC offset and clock-change schedule. Compare city clocks and convert 9 AM–5 PM working hours.",
                'faq'=>[], 'related'=>$this->pages['countries']['related'],
            ];
        }
    }
    private static function load(string $name): array
    {
        return json_decode(file_get_contents(__DIR__.'/../data/'.$name.'.json'),true,64,JSON_THROW_ON_ERROR);
    }
    public function page(string $slug): ?array
    {
        $page = $this->pages[$slug] ?? null;
        if (!$page || !isset($page['city'])) return $page;
        $city = $this->bySlug[$page['city']];
        $state = Tools::cityClock($city,$this->cities);
        $now = $state['result'];
        $cityName = $city['name'];
        $zone = $city['zone'];
        $page['state'] = $state;
        $page['faq'] = [
            ['question'=>"What time zone is $cityName in?", 'answer'=>"$cityName, {$city['country']}, uses $zone."],
            ['question'=>"What is the UTC offset in $cityName?", 'answer'=>"On {$now['date']}, the current offset is UTC{$now['offset']} ({$now['abbreviation']})."],
            ['question'=>"Does $cityName change its clocks this year?",'answer'=> ((int)$state['facts'][3][1] === 0 ? 'No clock changes are scheduled this year.' : "The clock changes {$state['facts'][3][1]} times this year. Check a specific date in the time zone converter.")],
            ['question'=>"When is the next clock change in $cityName?",'answer'=> $state['facts'][4][1].'. Future time zone rules can change.'],
        ];
        return $page;
    }
    public const HOME_CITIES = ['washington-dc','london','toronto','berlin','new-york','sydney',
        'tokyo','paris','dubai','singapore','los-angeles','chicago'];
    // Countries with more than one zone use the clock of the linked city.
    public const HOME_COUNTRIES = ['US'=>'washington-dc','GB'=>'london','CA'=>'toronto','AU'=>'sydney',
        'JP'=>'tokyo','FR'=>'paris','CN'=>'beijing','DE'=>'berlin','IN'=>'delhi','BR'=>'sao-paulo',
        'RU'=>'moscow','ZA'=>'johannesburg'];
    private const HOME_ZONES = ['EST','PST','GMT','CET','JST','AEST','IST','CST','UTC','MST','EET','SGT'];

    /** One ordered list for the home clocks and the Time Zones menu. */
    public static function zonePresets(): array
    {
        $presets = [];
        foreach (self::HOME_ZONES as $code) {
            [$name, $offset] = Tools::CONVERTER_ZONES[$code];
            $presets[] = ['label'=>"$code ($name)", 'url'=>'/timezone-converter#zone='.$code, 'offset'=>$offset];
        }
        return $presets;
    }

    public function dashboard(array $state): array
    {
        $zone = $state['result']['zone'];
        $now = Calculator::instant($state['result']['instant'])->setTimezone(Calculator::zone($zone));
        $label = $zone;
        foreach ($this->cities as $city) if ($city['zone']===$zone) { $label=$city['name']; break; }
        $answers = $cities = [];
        foreach (self::QUICK as $slug=>[$count,$unit,$dir,$title]) {
            $when = Calculator::relative($now->setTime(12,0),$count,$unit,$dir);
            $answers[$slug]=['label'=>$title,'date'=>$when->format('Y-m-d'),'display'=>$when->format('D, M j, Y')];
        }
        foreach (['new-york','london','tokyo'] as $slug) {
            $row=$this->bySlug[$slug];
            $dt=$now->setTimezone(Calculator::zone($row['zone']));
            $delta=Calculator::calendarDays($now->format('Y-m-d'),$dt->format('Y-m-d'));
            $cities[$slug]=['label'=>$row['name'],'local'=>$dt->format('c'),'time'=>$dt->format('g:i A'),'date'=>$dt->format('D, M j'),'day'=>$delta<0?'Yesterday':($delta>0?'Tomorrow':'')];
        }
        $offsets = [];
        foreach (array_unique(array_merge(self::HOME_CITIES, self::HOME_COUNTRIES)) as $slug) {
            $offsets[$slug] = Calculator::zone($this->bySlug[$slug]['zone'])->getOffset($now);
        }
        return ['epoch'=>$now->getTimestamp(), 'offsets'=>$offsets, 'cityLabel'=>$label,'baseDate'=>$now->format('M j, Y'),'answers'=>$answers,'cities'=>$cities,
            'facts'=>['day'=>$state['dayOfYear'].' of '.$state['daysInYear'],'week'=>$state['isoWeek'],'left'=>$state['daysInYear']-$state['dayOfYear']]];
    }
    public static function validate(array $in): void
    {
        foreach ($in as $value) {
            if ((!is_scalar($value) && $value !== null) || strlen((string)$value)>512) throw new InvalidArgumentException('Please check the input fields.');
        }
    }
    public function calculate(array $in): array
    {
        self::validate($in);
        if (isset($in['resetSlug'])) {
            $page=$this->pages[$in['resetSlug']]??null;
            if (empty($page['calculator'])) throw new InvalidArgumentException('Unknown calculator.');
            $page=self::calculatorMode($page,(string)($in['tool']??''));
            $in=Tools::defaults($page,(string)($in['zone']??'UTC'));
        }
        $tool=$in['tool']??'';
        if ($tool==='clock') {
            if (!empty($in['city'])) {
                $city=$this->bySlug[$in['city']]??null;
                if (!$city) throw new InvalidArgumentException('Unknown city.');
                $result=Tools::cityClock($city,$this->cities);
                return ['result'=>$result,'cityDetails'=>View::cityDetails($result)];
            }
            $result=Tools::run($in);
            return ['result'=>$result,'homepage'=>!empty($in['home'])?$this->dashboard($result):null];
        }
        if (!isset(self::MODES[$tool]) && !in_array($tool,array_column($this->pages,'calculator'),true)) throw new InvalidArgumentException('Choose a calculator.');
        $result=Tools::run($in);
        if ($tool==='timezone') return ['result'=>$result];
        [$html,$details]=View::parts($result,$tool);
        return compact('result','html','details')+['input'=>$in];
    }
    public function search(string $query): array
    {
        $q=strtolower(trim(substr($query,0,110)));
        $q=preg_replace('~[^a-z0-9]+~',' ',$q);
        if (strlen($q)<2) return [];
        $pairs=preg_split('~ +to +~',$q);
        if (count($pairs)===2) {
            [$a,$b]=array_map(static fn($v)=>str_replace(' ','-',trim($v)),$pairs);
            if (isset($this->bySlug[$a],$this->bySlug[$b])) return [['label'=>$this->bySlug[$a]['name'].' to '.$this->bySlug[$b]['name'],'path'=>"/timezone-converter#$a-to-$b"]];
        }
        if ($result=\Legacy::target(str_replace(' ','-',$q))) return [['label'=>ucfirst($q),'path'=>$result]];
        $out=[];
        foreach (self::MODES as $tool=>$mode) {
            if (str_contains(strtolower($mode['h1']),$q)) $out[]=['label'=>$mode['h1'],'path'=>self::modePath($tool)];
        }
        foreach ($this->pages as $p) {
            $key=strtolower($p['h1'].' '.str_replace(['-','/'],' ',$p['slug']));
            if (str_contains($key,$q)) $out[]=['label'=>$p['h1'],'path'=>'/'.$p['slug']];
        }
        return array_slice($out,0,8);
    }
}
