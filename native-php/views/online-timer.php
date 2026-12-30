<noscript><p>Turn on JavaScript to run the timer in this tab.</p></noscript>
<form class="online-timer" data-state="ready" aria-label="Timer" autocomplete="off" novalidate hidden>
 <div class="ot-face">
  <p role="status" data-timer-status>Ready</p>
  <div role="timer" aria-label="Time remaining" data-timer-display>00:05:00</div>
  <progress max="300" value="300" aria-label="Time remaining"></progress>
 </div>
 <div class="ot-controls">
  <fieldset>
   <legend>Set duration</legend>
   <div class="ot-duration">
    <label>Hours<input type="number" inputmode="numeric" name="hours" value="00" min="0" max="99" required></label>
    <label>Minutes<input type="number" inputmode="numeric" name="minutes" value="05" min="0" max="59" required></label>
    <label>Seconds<input type="number" inputmode="numeric" name="seconds" value="00" min="0" max="59" required></label>
   </div>
   <div class="ot-presets" role="group" aria-label="Quick timers">
    <?php foreach ([1, 5, 10, 15, 25, 30] as $minutes): ?>
    <button type="button" data-timer-minutes="<?=$minutes?>"><?=$minutes?> min</button>
    <?php endforeach; ?>
   </div>
  </fieldset>
  <p id="timer-error" role="alert"></p>
  <label class="ot-sound"><input type="checkbox" name="sound" checked>Sound on finish</label>
  <p role="status" data-timer-audio></p>
  <div class="ot-actions">
   <button type="submit" data-timer-main>Start</button>
   <button type="button" data-timer-reset>Reset</button>
  </div>
 </div>
</form>
