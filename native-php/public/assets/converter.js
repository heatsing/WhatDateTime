(() => {
  'use strict';
  const root = document.querySelector('[data-tzc]');
  if (!root) return;
  const form = root.querySelector('.tzc-form');
  const resetForm = root.querySelector('.tzc-reset');
  const field = name => form.elements.namedItem(name);
  const calendar = form.querySelector('input[type=date]');
  const fold = form.querySelector('.tzc-fold');
  const status = root.querySelector('[role=status]');
  const error = root.querySelector('[role=alert]');
  const output = root.querySelector('.tzc-output');
  const details = root.querySelector('.tzc-details');
  const copyButton = root.querySelector('[data-copy]');
  const cards = root.querySelectorAll('.tzc-face');
  const { names, cityIds, aliasZones, copy, defaultFrom, defaultTo } = JSON.parse(root.querySelector('[data-tzc-start]').textContent);
  let copyText = copy;
  let request = null;
  let delay;
  const pad = n => String(n).padStart(2,'0');
  const track = action => {
    if (typeof window.gtag === 'function') window.gtag('event', action, {tool:'timezone'});
  };
  function syncDate() {
    const y = Number(field('year').value), m = Number(field('month').value);
    const leap = y%4 === 0 && (y%100 !== 0 || y%400 === 0);
    const days = [31,leap ? 29 : 28,31,30,31,30,31,31,30,31,30,31][m-1];
    const day = field('day');
    day.value = Math.min(days, Number(day.value));
    for (const opt of day.options) opt.disabled = opt.hidden = Number(opt.value) > days;
    calendar.value = [String(y).padStart(4,'0'),pad(m),pad(day.value)].join('-');
  }
  function setDate(iso) {
    const [y,m,d] = iso.slice(0,10).split('-').map(Number);
    const years = field('year');
    if (!Array.from(years.options).some(o => Number(o.value) === y)) {
      const before = Array.from(years.options).find(o => Number(o.value) > y);
      years.add(new Option(String(y),String(y)),before || null);
    }
    years.value = y; field('month').value = m; field('day').value = d;
    syncDate();
  }
  function syncPair() {
    const list = field('pair');
    list.value = field('fromZone').value + '-' + field('toZone').value;
    if (!list.value) list.value = '';
    list.classList.toggle('tzc-picked', !!list.value);
  }
  const formatDate = new Intl.DateTimeFormat('en-GB', {
    weekday:'short', day:'numeric', month:'short', year:'numeric', timeZone:'UTC'
  });
  function showClock(card, moment) {
    const [hour,min] = moment.local.slice(11,16).split(':').map(Number);
    card.querySelector('[data-hour]').setAttribute('transform','rotate(' + ((hour%12)*30+min/2) + ' 50 50)');
    card.querySelector('[data-minute]').setAttribute('transform','rotate(' + min*6 + ' 50 50)');
    const time = card.querySelector('time');
    time.dateTime = moment.instant;
    time.textContent = moment.time;
    const selected = field(card === cards[0] ? 'fromZone' : 'toZone').value;
    card.querySelector('strong').textContent = names[selected] || moment.zone;
    card.querySelector('[data-date]').textContent = formatDate.format(new Date(moment.local + ':00Z'));
    card.querySelector('small').textContent = moment.abbreviation + ' · UTC' + moment.offset;
  }
  function cancel() {
    clearTimeout(delay);
    request?.abort();
    request = null;
    status.textContent = '';
    root.removeAttribute('aria-busy');
  }
  async function convert(mode, explicit = false) {
    cancel();
    const from = field('fromZone').value, to = field('toZone').value;
    const start = calendar.value + 'T' + field('time').value;
    if ((mode === 'custom' || mode === 'swap') && !form.reportValidity()) return;
    const swap = mode === 'swap';
    const zone = id => aliasZones[id] || id;
    const body = {tool:'timezone', zone:'UTC', mode, start, fromZone:zone(swap ? to : from),
                  toZone:zone(swap ? from : to), occurrence:field('occurrence').value};
    const controller = new AbortController();
    request = controller;
    root.setAttribute('aria-busy','true');
    error.textContent = '';
    status.textContent = 'Converting…';
    copyButton.disabled = true;
    const timeout = setTimeout(() => controller.abort(), 12000);
    try {
      const response = await fetch(root.dataset.endpoint, {
        method:'POST', cache:'no-store', headers:{'Content-Type':'application/json'},
        body:JSON.stringify(body), signal:controller.signal
      });
      const data = await response.json();
      if (request !== controller) return;
      if (!response.ok || !data.result) throw new Error(data.message || 'Check your date and time.');
      const result = data.result;
      if (swap) {
        field('fromZone').value = to; field('toZone').value = from;
      }
      if (mode !== 'custom') {
        setDate(result.start.local);
        field('time').value = result.start.local.slice(11,16);
      }
      syncPair();
      field('occurrence').value = result.occurrence;
      fold.hidden = !result.ambiguous;
      showClock(cards[0],result.start);
      showClock(cards[1],result.result);
      // Only the hourly table belongs in this converter. City tools keep their other details.
      details.querySelector('tbody').replaceChildren(...result.table.map(values => {
        const row = document.createElement('tr');
        for (const text of values) row.insertCell().textContent = text;
        return row;
      }));
      output.hidden = details.hidden = copyButton.disabled = false;
      copyText = result.copyText;
      status.textContent = '';
      if (explicit) {
        track('calculator_success');
        if (mode === 'custom') output.scrollIntoView({block:'nearest'});
      }
    } catch (e) {
      if (request !== controller) return;
      error.textContent = e.name === 'Error' ? e.message : 'Could not update. Check your connection and try again.';
      status.textContent = '';
      output.hidden = details.hidden = true;
    } finally {
      clearTimeout(timeout);
      if (request === controller) { root.removeAttribute('aria-busy'); request = null; }
    }
  }
  // Restore site defaults, not a previously submitted or linked conversion.
  resetForm.addEventListener('submit', event => {
    event.preventDefault();
    history.replaceState(null, '', resetForm.action);
    field('fromZone').value = defaultFrom;
    field('toZone').value = defaultTo;
    field('occurrence').value = 'earlier';
    syncPair();
    convert('live');
  });
  form.addEventListener('keydown', event => {
    if (event.key === 'Enter' && event.target === field('time')) {
      event.preventDefault();
      convert('custom', true);
    }
  });
  form.addEventListener('submit', event => {
    event.preventDefault();
    const action = event.submitter?.name;
    if (action === 'shortcut') {
      field('pair').value = event.submitter.value;
      field('pair').dispatchEvent(new Event('change', {bubbles:true}));
      field('pair').focus({preventScroll:true});
      root.scrollIntoView({block:'start'});
      return;
    }
    convert(action === 'now' ? 'live' : action === 'swap' || action === 'nine' ? action : 'custom', true);
  });
  form.addEventListener('change', event => {
    const el = event.target;
    if (el === calendar) {
      if (!calendar.value || !calendar.validity.valid) { syncDate(); return; }
      setDate(calendar.value);
    } else if (el === field('pair')) {
      if (!el.value) return;
      const [a,b] = el.value.split('-');
      field('fromZone').value = a;
      field('toZone').value = b;
    } else if (el === field('time')) return;
    else syncDate();
    if (el !== field('occurrence') && el !== field('toZone')) field('occurrence').value = 'earlier';
    syncPair();
    convert('custom');
  });
  field('time').addEventListener('input', () => {
    cancel();
    copyButton.disabled = true;
    if (field('time').validity.valid) delay = setTimeout(() => convert('custom'),350);
    else {
      output.hidden = details.hidden = true;
      status.textContent = 'Enter a complete time.';
    }
  });
  calendar.parentElement.hidden = false;
  calendar.addEventListener('click', () => {
    try { calendar.showPicker?.(); } catch { calendar.focus(); }
  });
  copyButton.hidden = false;
  copyButton.disabled = output.hidden;
  copyButton.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(copyText);
      status.textContent = 'Result copied.';
      track('calculator_copy');
    } catch { status.textContent = 'Select either clock time to copy it.'; }
  });
  syncDate();
  syncPair();
  // The fragment is a preset on one URL. It is never sent to the server.
  function openPreset() {
    const pair = /^#([a-z-]+)-to-([a-z-]+)$/.exec(location.hash);
    const directory = /^#from=([a-z-]+)$/.exec(location.hash);
    const zone = /^#zone=([A-Z]{2,4})$/.exec(location.hash);
    if (!pair && !directory && !zone) return;
    const from = zone ? zone[1] : pair ? pair[1] : directory[1];
    const to = pair ? pair[2] : (from === 'london' ? 'new-york' : 'london');
    if (!Object.hasOwn(zone ? names : cityIds,from) || !Object.hasOwn(cityIds,to)) return;
    field('fromZone').value = zone ? from : cityIds[from];
    field('toZone').value = cityIds[to];
    field('occurrence').value = 'earlier';
    syncPair();
    output.hidden = details.hidden = true;
    convert('live');
  }
  // A second click on the active shortcut does not trigger hashchange.
  document.querySelector('#main-menu')?.addEventListener('click', event => {
    const link = event.target.closest('a[href^="/timezone-converter#zone="]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    link.closest('details').open = false;
    document.querySelector('.menu-toggle[aria-expanded="true"]')?.click();
    if (link.href === location.href) openPreset();
  });
  window.addEventListener('hashchange',openPreset);
  if (!root.hasAttribute('data-submitted')) openPreset();
  if ('ResizeObserver' in window) {
    const months = Array.from(field('month').options, option => option.text);
    let shortMonth;
    new ResizeObserver(() => {
      const compact = field('month').offsetWidth < 111;
      if (shortMonth === compact) return;
      shortMonth = compact;
      months.forEach((name,i) => { field('month').options[i].text = compact ? name.slice(0,3) : name; });
    }).observe(field('month'));
  }
})();
