(() => {
  'use strict';
  const form = document.querySelector('.clock-widgets');
  if (!form) return;
  const get = selector => form.querySelector(selector);
  const field = name => form.elements.namedItem(name);
  const kind = form.dataset.kind;
  const type = field('type');
  const timer = Boolean(field('at'));
  const frame = get('[data-widget-preview]');
  const error = get('[data-widget-error]');
  const code = get('[data-widget-code]');
  const copy = get('[data-widget-copy]');
  const status = get('[data-widget-status]');
  const slider = get('[data-widget-slider]');
  const resource = '/assets/time-widget.html';
  const [baseWidth, baseHeight, minHeight] = {
    analog:[300,330,178], digital:[360,158,105], text:[360,96,72],
    word:[360,330,165], countdown:[420,184,152], 'count-up':[420,184,152]
  }[kind];
  const themes = {
    sky:['#f4f8ff','#10264b','#0966c8','#e3edfa'],
    night:['#10264b','#d4e2f9','#ffffff','#203f6b'],
    mint:['#ebfaf6','#113b37','#057268','#d5efe6']
  };
  let currentHash = '', markup = '', rendererError = '', verified = false, autoHeight = true, invalidForm = false;

  function showError(message) {
    error.textContent = message;
    get('[data-widget-validation]').textContent = message;
    frame.style.display = message ? 'none' : 'block';
    copy.disabled = Boolean(message) || !verified;
    code.value = copy.disabled ? '' : markup;
  }
  // Only the current same-origin preview can confirm that the clock time is valid.
  window.addEventListener('message', event => {
    const data = event.data;
    if (event.source !== frame.contentWindow || event.origin !== location.origin ||
        data?.type !== 'wdt-widget' || data.hash !== currentHash || typeof data.error !== 'string') return;
    rendererError = data.error;
    verified = !rendererError;
    if (!invalidForm) showError(rendererError);
  });
  frame.addEventListener('error', () => showError('The preview could not load. Please reload this page.'));

  function configure() {
    status.textContent = '';
    for (const input of form.querySelectorAll('[aria-invalid]')) input.removeAttribute('aria-invalid');
    if (timer) {
      get('#widget-time-note').textContent = field('zone').value === 'local'
        ? 'Each visitor uses their own local time. Choose a city for one shared moment.'
        : 'The date and time use the selected time zone.';
    }
    const invalid = get('input:invalid');
    let problem = '';
    if (invalid) {
      invalid.setAttribute('aria-invalid','true');
      problem = invalid.name === 'at' ? 'Enter a valid date and time.' :
        invalid.name === 'image' ? 'Enter a full HTTPS image address.' :
        'Choose a whole number from ' + invalid.min + ' to ' + invalid.max + ' for ' + invalid.name + '.';
    }
    if (kind === 'text' && !['showTime','date','weekday'].some(name => field(name).checked)) {
      problem = 'Select time, date or weekday to display.';
    }
    invalidForm = Boolean(problem);
    if (invalidForm) {
      showError(problem);
      return;
    }
    const params = new URLSearchParams();
    for (const input of form.querySelectorAll('[name]:enabled')) {
      if (input.name === 'width' || input.name === 'height') continue;
      const value = input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value.trim();
      params.set(input.name, value);
    }
    const hash = '#' + params.toString();
    const width = field('width').valueAsNumber;
    const height = field('height').valueAsNumber;
    const style = 'display:block;border:0;width:100%;max-width:' + width +
      'px;height:auto;aspect-ratio:' + width + '/' + height + ';min-height:' + minHeight + 'px';
    const label = type.selectedOptions[0].dataset.label;
    frame.width = width;
    frame.height = height;
    frame.title = label + ' preview';
    frame.style.cssText = style;
    get('[data-widget-dimensions]').textContent = width + ' × ' + height + ' px';
    // Serialize a detached element. Quotes or markup in a label remain plain data.
    const embed = document.createElement('iframe');
    embed.title = label;
    embed.src = 'https://whatdatetime.com' + resource + hash;
    embed.width = width;
    embed.height = height;
    embed.style.cssText = style;
    embed.referrerPolicy = 'no-referrer';
    embed.loading = 'lazy';
    markup = embed.outerHTML;
    if (currentHash !== hash) {
      verified = false;
      rendererError = '';
      currentHash = hash;
      showError('');
      if (frame.hasAttribute('src')) frame.contentWindow.location.replace(resource + hash);
      else frame.src = resource + hash;
    } else showError(rendererError);
  }

  const zone = field('zone');
  const zones = JSON.parse(get('[data-widget-zones]').textContent);
  const aliases = JSON.parse(get('[data-widget-aliases]').textContent);
  const search = get('#widget-zone');
  const list = get('#widget-zones');
  const clean = text => text.replaceAll('_',' ').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const zoneOptions = [...Object.entries(zones), ...aliases]
    .map(([id,label]) => ({id,label,key:clean(label + ' ' + id)}));
  let selected = -1;
  let zoneLabel = zones.local;
  function closeList() {
    search.value = zoneLabel;
    list.hidden = true;
    search.setAttribute('aria-expanded','false');
    search.removeAttribute('aria-activedescendant');
  }
  function openList(term) {
    const needle = clean(term);
    list.replaceChildren();
    selected = -1;
    search.removeAttribute('aria-activedescendant');
    const matches = zoneOptions.filter(item => item.key.includes(needle));
    for (const {id,label} of matches) {
      const option = document.createElement('div');
      option.id = 'zone-option-' + list.children.length;
      option.setAttribute('role','option');
      option.dataset.zone = id;
      option.dataset.label = label;
      option.textContent = label;
      if (id.includes('/')) {
        const hint = document.createElement('small');
        hint.textContent = id;
        option.append(hint);
      }
      list.append(option);
    }
    if (!matches.length) {
      const empty = document.createElement('p');
      empty.textContent = 'No matches. Try a city or time zone.';
      list.append(empty);
    }
    list.hidden = false;
    list.scrollTop = 0;
    search.setAttribute('aria-expanded','true');
  }
  function chooseZone(option) {
    zone.value = option.dataset.zone;
    zoneLabel = option.dataset.label;
    if (timer && get('[data-event]').value) setEvent(get('[data-event]').value);
    closeList();
    configure();
  }
  search.addEventListener('focus', () => { search.select(); openList(''); });
  search.addEventListener('click', () => { if (list.hidden) { search.select(); openList(''); } });
  search.addEventListener('input', () => openList(search.value));
  search.addEventListener('blur', closeList);
  list.addEventListener('mousedown', event => event.preventDefault());
  list.addEventListener('click', event => {
    const option = event.target.closest('[data-zone]');
    if (option) chooseZone(option);
  });
  search.addEventListener('keydown', event => {
    if (event.key === 'Escape') { closeList(); return; }
    if (!['ArrowDown','ArrowUp','Enter'].includes(event.key)) return;
    event.preventDefault();
    if (list.hidden) openList('');
    const options = list.querySelectorAll('[role=option]');
    if (!options.length) return;
    if (event.key === 'Enter') { chooseZone(options[Math.max(0,selected)]); return; }
    if (selected >= 0) options[selected].setAttribute('aria-selected','false');
    selected = event.key === 'ArrowDown' ? (selected + 1) % options.length : selected <= 0 ? options.length - 1 : selected - 1;
    options[selected].setAttribute('aria-selected','true');
    search.setAttribute('aria-activedescendant', options[selected].id);
    options[selected].scrollIntoView({block:'nearest'});
  });

  function applyTheme(name) {
    ['bg','fg','accent','box'].forEach((key,i) => {
      if (field(key)) field(key).value = themes[name][i];
    });
    for (const button of form.querySelectorAll('[data-theme]')) {
      button.setAttribute('aria-pressed',String(button.dataset.theme === name));
    }
  }
  function setWidth(width) {
    if (width < 160 || width > 620 || !Number.isInteger(width)) return;
    slider.value = field('width').value = width;
    if (autoHeight) field('height').value = Math.max(minHeight, Math.round(width * baseHeight / baseWidth));
  }
  function setEvent(monthDay) {
    const tz = zone.value === 'local' ? undefined : zone.value;
    const day = new Intl.DateTimeFormat('sv-SE',{timeZone:tz}).format(new Date());
    let year = Number(day.slice(0,4));
    const passed = monthDay <= day.slice(5);
    if (kind === 'countdown' && passed) year++;
    if (kind === 'count-up' && !passed) year--;
    field('at').value = year + '-' + monthDay + 'T00:00';
  }
  function reset() {
    form.reset();
    zone.value = 'local';
    zoneLabel = zones.local;
    closeList();
    autoHeight = true;
    field('height').min = minHeight;
    setWidth(baseWidth);
    applyTheme(kind === 'word' ? 'night' : 'sky');
    if (timer) setEvent('01-01');
    configure();
  }
  form.addEventListener('submit', event => event.preventDefault());
  form.addEventListener('input', event => {
    const input = event.target;
    if (input === search || input === type || input === code) return;
    if (input === slider || input === field('width')) setWidth(input.valueAsNumber);
    if (input === field('height')) autoHeight = false;
    if (input.type === 'color') {
      for (const button of form.querySelectorAll('[data-theme]')) button.setAttribute('aria-pressed','false');
    }
    if (input.hasAttribute('data-event') && input.value) {
      setEvent(input.value);
      field('title').value = input.selectedOptions[0].textContent;
    }
    if (input.name === 'at') get('[data-event]').value = '';
    configure();
  });
  type.addEventListener('change', () => location.assign(type.selectedOptions[0].dataset.path));
  for (const button of form.querySelectorAll('[data-theme]')) {
    button.addEventListener('click', () => { applyTheme(button.dataset.theme); configure(); });
  }
  get('[data-widget-reset]').addEventListener('click', reset);
  copy.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(code.value);
      status.textContent = 'Embed code copied.';
    } catch {
      code.focus();
      code.select();
      status.textContent = 'Code selected. Use your device’s Copy command.';
    }
  });
  form.hidden = false;
  reset();
})();
