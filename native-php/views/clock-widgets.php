<?php
namespace WhatDateTime;
(static function (string $kind, array $cities): void {
    $timer = in_array($kind, ['countdown','count-up'], true);
    $styles = match ($kind) {
        'analog' => ['classic'=>'Classic','roman'=>'Roman','minimal'=>'Minimal'],
        'digital' => ['classic'=>'Classic','panel'=>'Panel','compact'=>'Compact'],
        'word' => ['classic'=>'Classic','compact'=>'Underline','panel'=>'Glow'],
        default => [],
    };
    $countryNames = json_decode(file_get_contents(__DIR__.'/../data/countries.json'),true,8,JSON_THROW_ON_ERROR);
    $zones = ['local'=>'Visitor’s local time','UTC'=>'UTC'];
    $aliases = [];
    foreach ($cities as $city) {
        $label = $city['name'].', '.$city['country'];
        if (isset($zones[$city['zone']])) $aliases[] = [$city['zone'], $label];
        else $zones[$city['zone']] = $label;
    }
    foreach (\DateTimeZone::listIdentifiers() as $tz) {
        if (isset($zones[$tz])) continue;
        $country = (new \DateTimeZone($tz))->getLocation()['country_code'] ?? '';
        $zones[$tz] = str_replace('_',' ',basename($tz)).', '.($countryNames[$country][0] ?? $country);
    }
    $colors = ['bg'=>'Background','fg'=>'Text'];
    if ($kind !== 'text') $colors['accent'] = 'Accent';
    if ($timer) $colors['box'] = 'Cards';
?>
<noscript><p>Enable JavaScript to customize this widget and copy the embed code.</p></noscript>
<form class="clock-widgets" data-kind="<?=$kind?>" autocomplete="off" aria-label="Clock widget builder" hidden>
 <div class="cw-preview">
  <div class="cw-sticky">
   <div class="cw-heading"><h2>Live preview</h2><span data-widget-dimensions></span></div>
   <div class="cw-stage">
    <iframe data-widget-preview title="Clock widget preview" referrerpolicy="no-referrer"></iframe>
    <p role="alert" data-widget-error></p>
   </div>
   <?php if ($kind==='word'): ?><small>Each lit dot adds one minute to the time shown in words.</small><?php endif; ?>
   <label>Widget type
    <select name="type">
     <?php foreach (Site::WIDGETS as $href=>$label):
        $mode = preg_replace('/-(clock|timer)-widget$/', '', substr($href,1)); ?>
     <option value="<?=$mode?>" data-path="<?=$href?>" data-label="<?=h($label)?>"<?=$kind===$mode?' selected':''?>><?=h(str_replace(' Widget','',$label))?></option>
     <?php endforeach; ?>
    </select>
   </label>
  </div>
 </div>
 <div class="cw-settings">
  <div class="cw-heading"><h2>Customize</h2><button type="button" data-widget-reset>Reset</button></div>
  <div class="cw-search">
   <label for="widget-zone">Time zone</label>
   <input id="widget-zone" type="search" autocomplete="off" placeholder="City, country or time zone"
      role="combobox" aria-haspopup="listbox" aria-autocomplete="list" aria-controls="widget-zones" aria-expanded="false">
   <input type="hidden" name="zone" value="local">
   <div id="widget-zones" role="listbox" aria-label="Time zones" hidden></div>
   <script type="application/json" data-widget-zones><?=jsonForPage($zones)?></script>
   <script type="application/json" data-widget-aliases><?=jsonForPage($aliases)?></script>
  </div>
  <?php if ($timer): ?>
  <label>Popular events
   <select data-event>
    <option value="">Custom date</option>
    <option value="01-01">New Year’s Day</option>
    <option value="02-14">Valentine’s Day</option>
    <option value="07-04">US Independence Day</option>
    <option value="10-31">Halloween</option>
    <option value="12-25">Christmas Day</option>
   </select>
  </label>
  <label><?=$kind==='countdown'?'Target':'Start'?> date and time
   <input name="at" type="datetime-local" min="0001-01-01T00:00" max="9999-12-31T23:59" required aria-describedby="widget-time-note">
   <small id="widget-time-note"></small>
  </label>
  <?php endif; ?>
  <label><?=$kind==='text'?'Time prefix':'Title'?>
   <input name="title" type="text" maxlength="60" placeholder="Optional">
  </label>
  <?php if ($kind==='countdown'): ?>
  <label>Message when finished<input name="finish" maxlength="60" value="Time’s up!"></label>
  <?php endif; ?>
  <div class="cw-group">
   <?php if ($styles): ?>
   <label>Style<select name="style">
    <?php foreach ($styles as $value=>$name): ?><option value="<?=$value?>"><?=$name?></option><?php endforeach; ?>
   </select></label>
   <?php elseif ($timer): ?>
   <label>Layout<select name="layout">
    <option value="cards">Cards</option><option value="plain">Plain</option><option value="stacked">Stacked</option>
   </select></label>
   <?php endif; ?>
   <label>Font<select name="font">
    <option value="sans">Sans serif</option><option value="serif">Serif</option><option value="mono">Monospace</option>
   </select></label>
   <?php if ($kind==='text'): ?>
   <label>Text size (px)<input name="size" type="number" inputmode="numeric" min="10" max="40" value="20" required></label>
   <?php elseif ($timer): ?>
   <label>Text scale (%)<input name="scale" type="number" inputmode="numeric" min="50" max="150" value="100" required></label>
   <?php endif; ?>
  </div>
  <?php if ($kind!=='word'): ?>
  <div class="cw-switches">
   <?php if ($kind==='text'): ?><label><input name="showTime" type="checkbox" checked>Show time</label><?php endif; ?>
   <label><input name="seconds" type="checkbox" checked>Show seconds</label>
   <?php if ($kind==='analog'): ?><label><input name="numerals" type="checkbox" checked>Show numbers</label><?php endif; ?>
   <?php if ($kind==='digital'||$kind==='text'): ?><label><input name="h12" type="checkbox">12-hour time</label><?php endif; ?>
   <?php if ($kind==='text'): ?><label><input name="weekday" type="checkbox">Show weekday</label><?php endif; ?>
   <?php if (!$timer): ?>
   <label><input name="date" type="checkbox">Show date</label>
   <?php else: ?>
   <?php if ($kind==='count-up'): ?><label><input name="years" type="checkbox">Show years</label><?php endif; ?>
   <label><input name="bold" type="checkbox" checked>Bold</label>
   <label><input name="italic" type="checkbox">Italic</label>
   <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($kind==='text'): ?>
  <label>Date format<select name="format">
   <option value="short">Jun 15, 2027</option><option value="long">June 15, 2027</option>
   <option value="iso">2027-06-15</option><option value="us">06/15/2027</option><option value="uk">15/06/2027</option>
  </select></label>
  <?php endif; ?>
  <div class="cw-themes" role="group" aria-label="Color themes">
   <button type="button" data-theme="sky">Sky</button>
   <button type="button" data-theme="night">Night</button>
   <button type="button" data-theme="mint">Mint</button>
  </div>
  <div class="cw-colors">
   <?php foreach ($colors as $key=>$label): ?><label><?=$label?><input name="<?=$key?>" type="color"></label><?php endforeach; ?>
  </div>
  <?php if ($timer): ?>
  <label>Background image
   <input type="url" maxlength="2048" name="image" placeholder="https://…">
   <small>Optional. The preview and the embedded timer will load this image from its host.</small>
  </label>
  <?php endif; ?>
  <div class="cw-width">
   <label>Width (px)<input type="range" min="160" max="620" data-widget-slider></label>
   <input aria-label="Width in pixels" name="width" type="number" inputmode="numeric" min="160" max="620" required>
  </div>
  <div class="cw-group">
   <label>Height (px)<input name="height" type="number" inputmode="numeric" max="900" required></label>
   <label>Radius (px)<input name="radius" type="number" inputmode="numeric" min="0" max="40" value="14" required></label>
  </div>
  <p data-widget-validation></p>
 </div>
 <div class="cw-export">
  <div class="cw-heading">
   <h2><label for="widget-embed">Embed code</label></h2>
   <button type="button" data-widget-copy disabled>Copy embed code</button>
  </div>
  <textarea id="widget-embed" data-widget-code readonly rows="7" spellcheck="false"></textarea>
  <p role="status" data-widget-status></p>
 </div>
</form>
<?php })($page['widget'], $cities); ?>
