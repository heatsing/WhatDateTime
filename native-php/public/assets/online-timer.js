(() => {
  'use strict';
  const form = document.querySelector('.online-timer');
  if (!form) return;
  const get = selector => form.querySelector(selector);
  const fields = ['hours','minutes','seconds'].map(name => form.elements.namedItem(name));
  const presets = [...form.querySelectorAll('[data-timer-minutes]')];
  const main = get('[data-timer-main]');
  const sound = get('[name=sound]');
  const message = get('[data-timer-audio]');
  const error = get('#timer-error');
  const display = get('[data-timer-display]');
  const progress = get('progress');
  const storageKey = 'whatdatetime.online-timer.v1';
  const title = document.title;
  const labels = {
    ready:['Ready', 'Start'], running:['Running', 'Pause'],
    paused:['Paused', 'Resume'], finished:['Time’s up!', 'Start again']
  };
  let state = 'ready', duration = 300000, remaining = duration, deadline = 0;
  let timeout, audio;

  function save() {
    try {
      sessionStorage.setItem(storageKey, JSON.stringify({state, duration, remaining, deadline, sound:sound.checked}));
    } catch { /* Timers work in memory when storage is unavailable. */ }
  }
  function restore() {
    try {
      const s = JSON.parse(sessionStorage.getItem(storageKey));
      if (!s || typeof s.state !== 'string' || !Object.hasOwn(labels, s.state) ||
          !Number.isInteger(s.duration) || s.duration < 1000 || s.duration > 359999000 ||
          !Number.isInteger(s.remaining) || s.remaining < 0 || s.remaining > s.duration ||
          !Number.isSafeInteger(s.deadline)) return;
      ({state, duration, remaining, deadline} = s);
      sound.checked = s.sound === true;
    } catch { /* Fall back to the default duration. */ }
  }

  // Unlock audio on a user gesture. Never depend on sound alone for completion.
  function enableSound() {
    message.textContent = '';
    if (!sound.checked) return;
    const unavailable = () => { message.textContent = 'Sound is unavailable. Watch the timer for the finish.'; };
    try {
      audio ??= new (window.AudioContext || window.webkitAudioContext)();
      if (audio.state !== 'running') audio.resume().catch(unavailable);
    } catch { unavailable(); }
  }
  function signal() {
    if (!sound.checked || audio?.state !== 'running') return;
    for (const offset of [0, .38]) {
      const start = audio.currentTime + offset;
      const tone = audio.createOscillator();
      const volume = audio.createGain();
      tone.frequency.value = 880;
      volume.gain.setValueAtTime(0, start);
      volume.gain.linearRampToValueAtTime(.16, start + .015);
      volume.gain.exponentialRampToValueAtTime(.0001, start + .3);
      tone.connect(volume).connect(audio.destination);
      tone.start(start);
      tone.stop(start + .31);
    }
  }

  function parts(ms) {
    const seconds = Math.ceil(ms / 1000);
    return [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
      .map(n => String(n).padStart(2, '0'));
  }
  function draw() {
    const time = parts(remaining).join(':');
    display.textContent = time;
    progress.max = duration / 1000;
    progress.value = remaining / 1000;
    document.title = state === 'ready' ? title : (state === 'finished' ? 'Time’s up!' : time) + ' · Online Timer';
  }
  function render() {
    form.dataset.state = state;
    get('fieldset').disabled = state === 'running' || state === 'paused';
    const [status, action] = labels[state];
    get('[data-timer-status]').textContent = status;
    main.textContent = action;
    for (const preset of presets) {
      const selected = state === 'ready' ? remaining : duration;
      preset.setAttribute('aria-pressed', String(Number(preset.dataset.timerMinutes) * 60000 === selected));
    }
    draw();
  }
  function showDuration() {
    parts(duration).forEach((n,i) => { fields[i].value = n; });
  }
  function clearError() {
    error.textContent = '';
    for (const field of fields) {
      field.removeAttribute('aria-invalid');
      field.removeAttribute('aria-describedby');
    }
  }
  function reset(ms) {
    clearTimeout(timeout);
    clearError();
    message.textContent = '';
    state = 'ready';
    deadline = 0;
    remaining = duration = ms;
    showDuration();
    render();
    save();
  }
  function readDuration(submit) {
    clearError();
    const [h,m,s] = fields.map(field => field.valueAsNumber);
    const ms = (h * 3600 + m * 60 + s) * 1000;
    const invalid = fields.find(field => !field.validity.valid || !/^\d{1,2}$/.test(field.value));
    if (!invalid && ms > 0) return ms;
    if (submit) {
      const field = invalid || fields[2];
      error.textContent = invalid ? 'Enter whole hours (0–99), minutes (0–59) and seconds (0–59).' : 'Set at least 1 second.';
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-describedby', 'timer-error');
      field.focus();
    }
    return 0;
  }

  // The clock supplies elapsed time even when the browser throttles callbacks.
  function tick() {
    clearTimeout(timeout);
    if (state !== 'running') return;
    remaining = Math.max(0, Math.min(duration, deadline - Date.now()));
    if (remaining === 0) {
      state = 'finished';
      message.textContent = '';
      render();
      save();
      signal();
      return;
    }
    draw();
    timeout = setTimeout(tick, remaining % 1000 || 1000);
  }
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (state === 'running') {
      tick();
      if (!remaining) return;
      clearTimeout(timeout);
      state = 'paused';
    } else {
      if (state !== 'paused') {
        const ms = readDuration(true);
        if (!ms) return;
        remaining = duration = ms;
        showDuration();
      }
      enableSound();
      deadline = Date.now() + remaining;
      state = 'running';
      tick();
    }
    render();
    save();
  });
  for (const field of fields) {
    field.addEventListener('focus', () => field.select());
    field.addEventListener('input', () => {
      const ms = readDuration(false);
      state = 'ready';
      if (ms) duration = ms;
      remaining = ms;
      render();
      if (ms) save();
    });
  }
  for (const preset of presets) {
    preset.addEventListener('click', () => reset(Number(preset.dataset.timerMinutes) * 60000));
  }
  get('[data-timer-reset]').addEventListener('click', () => reset(duration));
  sound.addEventListener('change', () => { enableSound(); save(); });
  function applyPreset() {
    const minutes = new URLSearchParams(location.hash.slice(1)).get('minutes');
    const preset = presets.find(button => button.dataset.timerMinutes === minutes);
    if (!preset) return;
    if (state !== 'running' && state !== 'paused') reset(Number(minutes) * 60000);
    history.replaceState(history.state, '', location.pathname + location.search);
  }
  restore();
  showDuration();
  render();
  tick();
  applyPreset();
  if (state === 'running' && sound.checked) {
    message.textContent = 'After a reload, pause and resume to enable sound.';
  }
  form.hidden = false;
  window.addEventListener('hashchange', applyPreset);
  window.addEventListener('pageshow', tick);
  document.addEventListener('visibilitychange', tick);
})();
