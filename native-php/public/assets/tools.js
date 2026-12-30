/* Native browser interactions. Calculations and validation are performed by PHP. */
(() => {
  'use strict';
  const storageKey = 'whatdatetime.countdown.v1';
  const zone = () => Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
  const displayZoneKey = 'whatdatetime.display-time-zone.v1';
  let temporaryZone = '';
  const preferredZone = () => {
    let chosen = temporaryZone;
    try { chosen ||= localStorage.getItem(displayZoneKey) || ''; } catch {}
    try { chosen ||= sessionStorage.getItem(displayZoneKey) || ''; } catch {}
    try { if (chosen) new Intl.DateTimeFormat('en', {timeZone:chosen}); } catch { chosen = ''; }
    return chosen || zone();
  };
  const rememberZone = chosen => {
    temporaryZone = chosen;
    try { localStorage.setItem(displayZoneKey, chosen); } catch {
      try { sessionStorage.setItem(displayZoneKey, chosen); } catch {}
    }
  };
  const track = (action, tool) => { if (typeof window.gtag === 'function') window.gtag('event', action, { tool }); };
  const navigation = Array.from(document.querySelectorAll('.nav-group'));
  for (const menu of navigation) menu.addEventListener('toggle', () => { if (menu.open) for (const other of navigation) if (other !== menu) other.open = false; });
  document.addEventListener('keydown', event => { if (event.key === 'Escape') for (const menu of navigation) menu.open = false; });
  document.addEventListener('click', event => { if (!event.target.closest('.nav-group')) for (const menu of navigation) menu.open = false; });
  for (const root of document.querySelectorAll('[data-clock-root]')) {
    let state = JSON.parse(root.querySelector('[data-clock-state]').textContent);
    let fetchedAt = performance.now(), hour12 = true, version = 0;
    const clock = root.querySelector('[data-clock]');
    const status = root.querySelector('[data-clock-status]');
    const select = root.querySelector('[name="clock-zone"]');
    // Preserve an explicit choice even while its request is pending or the tab resumes.
    const home = root.hasAttribute('data-home-clock');
    let selectedZone = root.dataset.fixed === 'true' ? state.result.zone : home ? preferredZone() : zone();
    const tick = () => {
      // Format a shifted UTC instant: do not overwrite PHP's newer IANA offsets with an older browser database.
      const date = new Date(Date.parse(state.result.instant) + performance.now() - fetchedAt + state.result.offsetMinutes * 60000);
      clock.textContent = new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', hour: 'numeric', minute: '2-digit', second: '2-digit', hour12 }).format(date);
      root.querySelector('[data-clock-date]').textContent = new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', dateStyle: 'full' }).format(date);
      const option = Array.from(select?.options ?? []).find(entry => entry.value === state.result.zone);
      root.querySelector('[data-clock-zone]').textContent = home
        ? `${option?.label || state.result.zone} · UTC${state.result.offset}`
        : `${state.result.zone} (UTC${state.result.offset})`;
      const angles = { hour: date.getUTCHours() % 12 * 30 + date.getUTCMinutes() / 2, minute: date.getUTCMinutes() * 6 + date.getUTCSeconds() / 10, second: date.getUTCSeconds() * 6 };
      for (const [name, angle] of Object.entries(angles)) root.querySelector(`[data-hand="${name}"]`).setAttribute('transform', `rotate(${angle} 110 110)`);
      for (const city of root.querySelectorAll('[data-comparison-clock]')) {
        const shifted = new Date(Date.parse(state.result.instant) + performance.now() - fetchedAt + Number(city.dataset.offset) * 60000);
        city.querySelector('[data-comparison-time]').textContent = new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', hour: 'numeric', minute: '2-digit', second: '2-digit', hour12 }).format(shifted);
        city.querySelector('[data-comparison-date]').textContent = new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', dateStyle: 'full' }).format(shifted);
      }
    };
    const refresh = async (requestedZone = selectedZone) => {
      const requestVersion = ++version;
      try {
        const response = await fetch(root.dataset.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tool: 'clock', zone: requestedZone, ...(state.city ? { city: state.city.slug } : {}), ...(home ? { home:true } : {}) }), cache: 'no-store' });
        const data = await response.json();
        if (requestVersion !== version) return;
        if (!response.ok) throw new Error(data.message || 'Clock could not sync.');
        state = data.result; fetchedAt = performance.now(); tick();
        const facts = root.querySelector('[data-clock-facts] tbody');
        if (facts && state.facts) {
          facts.replaceChildren();
          for (const row of state.facts) { const tr = document.createElement('tr'); for (const value of row) { const td = document.createElement('td'); td.textContent = value; tr.append(td); } facts.append(tr); }
        }
        if (state.city && data.cityDetails) { root.querySelector('[data-city-details]').innerHTML = data.cityDetails; tick(); }
        for (const summary of document.querySelectorAll('[data-today-summary]')) if (root.dataset.fixed !== 'true') {
          summary.querySelector('[data-today-date]').textContent = state.result.date;
          summary.querySelector('[data-today-day]').textContent = `${state.dayOfYear} of ${state.daysInYear}`;
          summary.querySelector('[data-today-week]').textContent = state.isoWeek;
          summary.querySelector('[data-today-remaining]').textContent = state.daysInYear - state.dayOfYear;
        }
        if (select) { if (!Array.from(select.options).some(o => o.value === requestedZone)) select.add(new Option(requestedZone, requestedZone)); select.value = requestedZone; }
        if (data.homepage) window.dispatchEvent(new CustomEvent('whatdatetime:homepage', {detail: data.homepage}));
        status.dataset.state = 'ready'; status.textContent = 'Clock synchronized in the selected time zone.';
      } catch { if (requestVersion === version) { status.dataset.state = 'error'; status.textContent = 'Could not synchronize. The clock is continuing from its last server reference.'; } }
    };
    root.querySelector('[data-clock-format]').addEventListener('click', event => { hour12 = !hour12; const hours = hour12 ? '24' : '12'; event.currentTarget.textContent = home ? `Use ${hours}h` : `Use ${hours}-hour format`; event.currentTarget.setAttribute('aria-label', `Use ${hours}-hour format`); tick(); });
    root.querySelector('[data-clock-copy]').addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(`${clock.textContent}, ${root.querySelector('[data-clock-date]').textContent} (${state.result.zone})`); status.dataset.state = 'notice'; status.textContent = 'Time copied.'; track('calculator_copy', 'clock'); }
      catch { status.dataset.state = 'error'; status.textContent = 'Select the displayed time to copy it.'; }
    });
    select?.addEventListener('change', () => { selectedZone = select.value; if (home) rememberZone(selectedZone); refresh(); });
    tick(); refresh();
    setInterval(() => { if (!document.hidden) tick(); }, 1000);
    setInterval(() => { if (!document.hidden) refresh(); }, 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    window.addEventListener('pageshow', () => refresh());
    window.addEventListener('focus', () => refresh());
  }
  for (const root of document.querySelectorAll('[data-tool-root]')) {
    const config = JSON.parse(root.querySelector('[data-tool-state]').textContent);
    const form = root.querySelector('form');
    const error = form.querySelector('[data-error]');
    const status = form.querySelector('[data-status]');
    const output = root.querySelector('[data-result]');
    const copy = form.querySelector('[data-copy]');
    let result = config.result;
    let live = config.input.mode === 'live';
    let pending = false;
    let controller;
    let revision = 0;
    let debounce;
    const tool = config.input.tool;
    const usesDisplayZone = ['relative', 'date', 'business-days', 'weeks-and-days-ago'].includes(tool);
    const liveSupported = ['relative', 'date', 'business-days', 'timezone', 'weeks-and-days-ago'].includes(tool);
    const dateTool = root.classList.contains('date-tool');
    const business = dateTool && tool === 'business-days';
    const splitStart = dateTool && ['date', 'business-days', 'weeks-and-days-ago'].includes(tool);
    const details = root.querySelector('[data-details]');
    const read = () => {
      const fields = Object.fromEntries(new FormData(form));
      if (splitStart) fields.start = fields.startDate + 'T' + fields.startTime;
      if (tool === 'countdown') fields.target = fields.targetDate + 'T' + fields.targetTime;
      return fields;
    };
    const refreshOptions = () => {
      if (!splitStart) return;
      form.querySelector('[data-zone-summary]').textContent = form.elements.startTime.value + ' · ' + form.elements.zone.value;
    };
    if (dateTool) {
      form.querySelector('.date-controls').hidden = false;
      for (const button of form.querySelectorAll('[name=pickAmount],[name=pickLeapYear]')) {
        // Apply shortcuts before the browser validates a previously blank field.
        button.addEventListener('click', () => set(business ? 'amount' : 'year', button.value));
      }
    }
    if (splitStart) {
      form.elements.startTime.addEventListener('invalid', () => { form.querySelector('.business-options').open = true; });
      form.addEventListener('input', refreshOptions);
    }
    const set = (name, value) => {
      if ((splitStart && name === 'start') || (tool === 'countdown' && name === 'target')) {
        [form.elements[name + 'Date'].value, form.elements[name + 'Time'].value] = value.split('T');
        return;
      }
      const field = form.elements.namedItem(name);
      if (!field || value === undefined || value === null) return;
      if (field instanceof HTMLInputElement && field.type === 'checkbox') { field.checked = String(value) === '1'; return; }
      if (field instanceof HTMLSelectElement && !Array.from(field.options).some(o => o.value === String(value))) field.add(new Option(String(value), String(value)));
      field.value = String(value);
    };
    const countdownTick = () => {
      if (tool !== 'countdown' || !result.target) return;
      const seconds = Math.max(0, Math.ceil((Date.parse(result.target.instant) - Date.now()) / 1000));
      const days = Math.floor(seconds / 86400), hours = Math.floor(seconds % 86400 / 3600), minutes = Math.floor(seconds % 3600 / 60);
      const unit = (n, name) => n + ' ' + name + (n === 1 ? '' : 's');
      const text = seconds ? [unit(days,'day'), unit(hours,'hour'), unit(minutes,'minute'), unit(seconds % 60,'second')].join(', ') : "Time's up";
      const answer = output.querySelector('[data-answer]');
      if (answer) answer.textContent = text;
      for (const el of output.querySelectorAll('[data-countdown-unit]')) {
        el.textContent = Math.floor(seconds / Number(el.dataset.countdownUnit)).toLocaleString('en-US');
      }
      result.answer = text;
      result.copyText = `${result.target.name}: ${text}. Target: ${result.target.instant} (${result.target.zone}).`;
    };
    const calculate = async ({ user = false, values = null, keepInstant = false } = {}) => {
      controller?.abort(); controller = new AbortController(); const version = ++revision;
      const input = values || read(); input.tool = tool; input.mode = live && liveSupported ? 'live' : 'custom'; input.pageSlug = config.slug;
      if (keepInstant && result.target) input.instant = result.target.instant;
      copy.disabled = true;
      try {
        const response = await fetch(config.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(input), signal: controller.signal, cache: 'no-store' });
        const payload = await response.json();
        if (version !== revision) return;
        if (!response.ok) throw new Error(payload.message || 'Check the entered values.');
        result = payload.result; output.innerHTML = payload.html;
        const restoringDefaults = values && Object.hasOwn(values, 'resetSlug');
        const expanded = new Map();
        if (dateTool && !restoringDefaults) {
          for (const item of details.querySelectorAll('details')) expanded.set(item.className, item.open);
        }
        details.innerHTML = payload.details;
        if (dateTool) {
          output.hidden = details.hidden = false;
          for (const item of details.querySelectorAll('details')) {
            if (expanded.has(item.className)) item.open = expanded.get(item.className);
          }
        }
        if (restoringDefaults) {
          for (const [key, value] of Object.entries(payload.input)) set(key, value);
          if (splitStart) form.querySelector('.business-options').open = payload.input.unit === 'hour';
        }
        error.textContent = ''; pending = false; copy.disabled = false;
        if (live && result.start) set('start', result.start.local);
        if (tool === 'countdown' && result.target) { set('target', result.result.local); set('zone', result.target.zone); set('name', result.target.name); countdownTick(); }
        status.textContent = live && liveSupported ? 'Live mode. Editing inputs pauses automatic updates.' : 'Custom result. Your inputs remain unchanged until you reset.';
        if (dateTool) {
          refreshOptions();
          status.textContent = '';
          if (user) {
            output.focus({preventScroll:true});
            output.scrollIntoView({block:'nearest'});
          }
        }
        if (user) track('calculator_success', tool);
      } catch (problem) {
        if (problem.name === 'AbortError' || version !== revision) return;
        error.textContent = problem.message + (dateTool ? '' : ' The displayed result is unchanged.');
        if (dateTool) {
          output.hidden = details.hidden = true;
          status.textContent = '';
          if (user) error.scrollIntoView({block:'nearest'});
        }
        pending = true; copy.disabled = true;
      }
    };
    const dirty = () => {
      controller?.abort(); revision++; live = false; set('mode', 'custom'); pending = true; copy.disabled = true;
      status.textContent = tool === 'countdown' ? 'Unapplied edits. Select Start Countdown to apply them.' : 'Updating the calculation from your inputs…';
      clearTimeout(debounce);
    };
    form.addEventListener('input', event => {
      if (tool === 'countdown' && event.target.name === 'zone' && result.target && !pending) return;
      if (tool === 'date' && event.target.name === 'unit' && event.target.value === 'hour') {
        form.querySelector('.business-options').open = true;
      }
      dirty();
      if (tool !== 'countdown') debounce = setTimeout(() => calculate(), 350);
    });
    form.addEventListener('change', event => {
      if (tool === 'countdown' && event.target.name === 'zone' && result.target) {
        if (pending) return;
        calculate({ keepInstant: true });
      }
    });
    form.addEventListener('submit', event => {
      event.preventDefault();
      clearTimeout(debounce);
      live = false;
      calculate({ user: true });
    });
    const reset = async () => {
      clearTimeout(debounce); controller?.abort(); revision++; error.textContent = '';
      pending = true; live = liveSupported; set('mode', live ? 'live' : 'custom');
      await calculate({ values: { resetSlug: config.slug, zone: usesDisplayZone ? preferredZone() : zone() } });
    };
    form.querySelector('[data-reset]').addEventListener('click', () => {
      if (dateTool) history.replaceState(null, '', form.action);
      reset();
    });
    form.querySelector('[data-nine-am]')?.addEventListener('click', async () => {
      clearTimeout(debounce); live = false;
      await calculate({ user: true, values: { resetSlug: config.slug, meetingStart: true, zone: zone(), fromZone: form.elements.fromZone.value, toZone: form.elements.toZone.value } });
    });
    copy.addEventListener('click', async () => {
      if (pending) return;
      try { countdownTick(); await navigator.clipboard.writeText(result.copyText); status.textContent = 'Result copied.'; track('calculator_copy', tool); }
      catch { status.textContent = 'Clipboard is unavailable. Select and copy the answer above.'; }
    });
    const applyTarget = async target => {
      if (!target || typeof target.instant !== 'string' || typeof target.zone !== 'string' || typeof target.name !== 'string') throw new Error('This countdown link is incomplete.');
      live = false;
      await calculate({ values: { tool, mode: 'custom', instant: target.instant, zone: target.zone, name: target.name } });
    };
    const restore = async () => {
      const hash = new URLSearchParams(location.hash.slice(1));
      if (hash.has('due')) return applyTarget({ instant: hash.get('due'), zone: hash.get('zone') || zone(), name: hash.get('event') || 'My event' });
      let saved;
      try { saved = JSON.parse(localStorage.getItem(storageKey)); } catch {}
      if (saved) return applyTarget(saved);
      return reset();
    };
    // A shortcut keeps the canonical tool URL and fills its inputs locally.
    const applyShortcut = () => {
      const params = new URLSearchParams(location.hash.slice(1));
      if (['date','business-days'].includes(tool) && /^[0-9]{1,4}$/.test(params.get('amount') || '')) {
        const unit = params.get('unit'), direction = params.get('direction');
        if (!(tool === 'business-days' ? ['business-day'] : ['hour','day','week','month','year','business-day']).includes(unit)
            || !['past','future'].includes(direction)) return false;
        clearTimeout(debounce);
        for (const key of ['unit','direction','amount']) set(key, params.get(key));
        live = true; set('mode','live'); set('zone',preferredZone());
      } else if (tool === 'difference' && ['start','end'].every(k => /^\d{4}-\d{2}-\d{2}$/.test(params.get(k) || ''))) {
        clearTimeout(debounce);
        live = false; set('mode','custom'); set('includeTime',0);
        set('start',params.get('start')); set('end',params.get('end')); set('zone',zone());
      } else return false;
      pending = true;
      calculate();
      return true;
    };
    if (tool === 'countdown') {
      form.querySelector('[data-save]').addEventListener('click', () => {
        if (pending) { status.textContent = 'Start the edited countdown before saving it.'; return; }
        try { localStorage.setItem(storageKey, JSON.stringify(result.target)); status.textContent = 'Target saved on this device.'; }
        catch { status.textContent = 'This browser could not save the target. Use a share link instead.'; }
      });
      form.querySelector('[data-share]').addEventListener('click', async () => {
        if (pending) { status.textContent = 'Start the edited countdown before sharing it.'; return; }
        const url = new URL(location.href); url.search = ''; url.hash = new URLSearchParams({ event: result.target.name, due: result.target.instant, zone: result.target.zone }).toString();
        try { await navigator.clipboard.writeText(url.href); status.textContent = 'Share link copied. It preserves the exact target instant.'; track('calculator_share', tool); }
        catch { status.textContent = `Copy this share link: ${url.href}`; }
      });
      form.querySelector('[data-clear]').addEventListener('click', () => {
        try { localStorage.removeItem(storageKey); } catch { status.textContent = 'Saved data could not be removed.'; }
        history.replaceState(null, '', form.action); reset();
      });
      window.addEventListener('hashchange', () => restore().catch(e => { error.textContent = e.message; }));
      setInterval(() => { if (!document.hidden) countdownTick(); }, 1000);
      if (!config.submitted) restore().catch(e => { error.textContent = e.message; });
      else {
        // An invalid submitted event has only the hidden fallback result.
        pending = copy.disabled = Boolean(error.textContent);
        if (!pending) countdownTick();
      }
    } else {
      window.addEventListener('hashchange', () => {
        if (!location.hash) reset(); else applyShortcut();
      });
      if (config.submitted) {
        live = false;
        copy.disabled = !!error.textContent;
      } else if (!applyShortcut() && (config.input.mode === 'live' || (tool === 'difference' && Object.hasOwn(config.input, 'includeTime')))) {
        reset();
      }
    }
    const resume = () => {
      if (document.hidden) return;
      if (tool === 'countdown') countdownTick();
      else if (live && liveSupported && !pending && !form.contains(document.activeElement)) {
        if (usesDisplayZone && read().zone !== preferredZone()) reset();
        else calculate();
      }
    };
    document.addEventListener('visibilitychange', resume);
    window.addEventListener('pageshow', resume); window.addEventListener('focus', resume);
    setInterval(resume, 60000);
  }
})();
