<?php
declare(strict_types=1);
namespace WhatDateTime;

use DateTimeImmutable;
use InvalidArgumentException;

final class Site
{
    public const DOMAIN = 'https://whatdatetime.com';
    public const API = '/api/calculate';
    // Each mode shares the canonical URL of a related tool.
    private const MODES = [
        'week-number'=>[
            'slug'=>'calculators/day-of-week',
            'h1'=>'Week Number Calculator',
            'intro'=>'Choose a date to find its ISO week number, week-year and Monday to Sunday date range.',
            'guide'=>'<h2>Which week is January 1 in?</h2><p>ISO weeks start on Monday. Week 1 contains the first Thursday of the year. For example, January 1, 2021 fell on a Friday in week 53 of 2020. Week 1 of 2021 began on January 4.</p>',
        ],
        'anniversary'=>[
            'slug'=>'calculators/age-calculator',
            'h1'=>'Anniversary Calculator',
            'intro'=>'Enter the original event date and a date to count up to. See how many years have passed and how many days are left until your anniversary.',
            'guide'=>'<h2>How anniversaries are counted</h2><p>The first anniversary is one year after the event. If the date you choose is an anniversary, the countdown shows zero days. For a February 29 event, this calculator uses February 28 in years without a leap day.</p>',
        ],
        'leap-year'=>[
            'slug'=>'calculators/weeks-in-year',
            'h1'=>'Leap Year Calculator',
            'intro'=>'Enter a year to check whether February has 29 days and find the next leap year.',
            'guide'=>'<h2>Why was 2000 a leap year but 1900 was not?</h2><p>Under the Gregorian calendar, a year divisible by 4 is a leap year unless it is also divisible by 100. Century years must be divisible by 400. That gives 2000 an extra day, while 1900 and 2100 have 365 days each.</p>',
        ],
    ];
    public static function calculatorLinks(): array
    {
        $links = [
            '/calculators/age-calculator'=>'Age Calculator',
            '/calculators/business-days'=>'Business Days Calculator',
        ];
        foreach (self::MODES as $tool=>$mode) {
            $links['/'.$mode['slug'].'?calc='.$tool] = $mode['h1'];
        }
        return $links;
    }
    public static function calculatorMode(array $page, string $tool): array
    {
        $mode = self::MODES[$tool] ?? null;
        if (!$mode || $mode['slug'] !== $page['slug']) return $page;
        return [
            'kind'=>'calculator', 'calculator'=>$tool, 'isMode'=>true, 'slug'=>$mode['slug'],
            'h1'=>$mode['h1'], 'title'=>$mode['h1'].' | WhatDateTime',
            'intro'=>$mode['intro'], 'description'=>$mode['intro'],
            'guide'=>'<section class="wdt-tool-guide">'.$mode['guide'].'</section>',
            'faq'=>[], 'related'=>['/'.$page['slug']=>$page['h1']]+($page['related'] ?? []),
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
                'faq'=>[], 'related'=>$this->pages['time']['related'],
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
        return ['cityLabel'=>$label,'baseDate'=>$now->format('M j, Y'),'answers'=>$answers,'cities'=>$cities,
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
        [$html,$details]=View::parts($result);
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
        foreach (self::calculatorLinks() as $path=>$label) {
            if (str_contains($path,'?calc=') && str_contains(strtolower($label),$q)) $out[]=compact('label','path');
        }
        foreach ($this->pages as $p) {
            $key=strtolower($p['h1'].' '.str_replace(['-','/'],' ',$p['slug']));
            if (str_contains($key,$q)) $out[]=['label'=>$p['h1'],'path'=>'/'.$p['slug']];
        }
        return array_slice($out,0,8);
    }
}
