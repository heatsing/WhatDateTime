(() => {
  const board = document.querySelector('.holiday-board');
  const source = board?.querySelector('[data-holidays]');
  if (!source) return;
  const {countries, names, days} = JSON.parse(source.textContent);
  const country = board.querySelector('#holiday-country');
  const list = board.querySelector('.holiday-list');
  const status = board.querySelector('.holiday-status');
  const share = board.querySelector('[data-holiday-share]');
  const rangeDisplay = new Intl.DateTimeFormat('en-US', {
    month:'short', day:'numeric', year:'numeric', timeZone:'UTC'
  });
  const display = new Intl.DateTimeFormat('en-US', {
    weekday:'short', month:'short', day:'numeric', year:'numeric', timeZone:'UTC'
  });
  // Compare calendar dates, not elapsed local hours across daylight saving changes.
  function localDate() {
    const now = new Date();
    return [now.getFullYear(), now.getMonth()+1, now.getDate()].map(n => String(n).padStart(2,'0')).join('-');
  }
  // End the day before next month's matching date, or on its last day if shorter.
  function lastDate(iso) {
    const [year, month, day] = iso.split('-').map(Number);
    const last = Math.min(Date.UTC(year, month, day - 1), Date.UTC(year, month + 1, 0));
    return new Date(last).toISOString().slice(0, 10);
  }
  let today = localDate();
  let renderedCountry = '';

  function element(tag, text, css) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (css) node.className = css;
    return node;
  }
  function card([date, code, index]) {
    const gap = (Date.parse(date) - Date.parse(today)) / 86400000;
    const item = element('li', '', gap === 0 ? 'holiday-today' : '');
    item.dataset.country = code;
    const place = element('p', countries[code], 'holiday-country');
    const flag = element('span', String.fromCodePoint(...Array.from(code, c => 127397 + c.charCodeAt(0))));
    flag.setAttribute('aria-hidden','true');
    place.prepend(flag);
    const footer = element('div');
    const time = element('time', display.format(Date.parse(date)));
    time.dateTime = date;
    const countdown = gap === 0 ? 'Today' : 'in ' + gap + (gap === 1 ? ' day' : ' days');
    footer.append(time, element('span', countdown, 'holiday-count'));
    item.append(place, element('h3', names[index]), footer);
    return item;
  }
  function refresh() {
    status.textContent = '';
    board.querySelector('[data-holiday-date]').textContent = display.format(Date.parse(today)) + ' · Your local date';
    // Reuse the server-rendered calendar when the local date matches UTC.
    if (today === list.dataset.date && country.value === renderedCountry) return;
    const through = lastDate(today);
    board.querySelector('#holiday-heading').textContent =
      rangeDisplay.format(Date.parse(today)) + ' – ' + rangeDisplay.format(Date.parse(through));
    const matches = days.filter(([date, code]) =>
      date >= today && date <= through && (!country.value || code === country.value));
    list.replaceChildren(...matches.map(card));
    list.dataset.date = today;
    renderedCountry = country.value;
    board.querySelector('.holiday-empty').hidden = matches.length > 0;
  }
  function fromLink() {
    const code = new URLSearchParams(location.hash.slice(1)).get('country');
    country.value = Object.hasOwn(countries, code) ? code : '';
    refresh();
  }
  let midnight;
  function updateDate() {
    clearTimeout(midnight);
    const now = new Date();
    const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
    midnight = setTimeout(updateDate, tomorrow - now);
    const next = localDate();
    if (next === today) return;
    today = next;
    refresh();
  }
  function link() {
    return location.origin + location.pathname + (country.value ? '#country=' + country.value : '');
  }
  country.addEventListener('change', () => {
    history.replaceState(history.state, '', link());
    refresh();
  });
  share.addEventListener('click', async () => {
    const url = link();
    try {
      await navigator.clipboard.writeText(url);
      status.textContent = 'Link copied.';
    } catch {
      status.textContent = url;
    }
  });
  fromLink();
  board.querySelector('.holiday-controls').hidden = false;
  window.addEventListener('hashchange', fromLink);
  window.addEventListener('pageshow', updateDate);
  document.addEventListener('visibilitychange', updateDate);
  updateDate();
})();
