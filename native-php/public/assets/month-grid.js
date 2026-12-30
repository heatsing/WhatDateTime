(() => {
  const calendar = document.querySelector('.month-grid');
  if (!calendar) return;
  const input = calendar.querySelector('input[type=month]');
  if (!input) return;
  const heading = calendar.querySelector('h2');
  const table = calendar.querySelector('table');
  const prev = calendar.querySelector('[data-month-prev]');
  const next = calendar.querySelector('[data-month-next]');
  const reset = calendar.querySelector('[data-month-today]');
  const share = calendar.querySelector('[data-month-share]');
  const status = calendar.querySelector('.month-status');
  const monthLabel = new Intl.DateTimeFormat('en-US', {month:'long',year:'numeric',timeZone:'UTC'});
  const isMonth = value => /^(?!0000)\d{4}-(0[1-9]|1[0-2])$/.test(value);
  const localDate = () => {
    const now = new Date();
    return [now.getFullYear(), now.getMonth() + 1, now.getDate()]
      .map((n,i) => String(n).padStart(i ? 2 : 4,'0')).join('-');
  };
  let today = localDate(), selected;
  let followToday = true;

  // Work in UTC to avoid short or long days when daylight saving changes.
  function render(month) {
    selected = input.value = month;
    status.textContent = '';
    const first = new Date(month + '-01T00:00:00Z');
    heading.textContent = monthLabel.format(first);
    table.setAttribute('aria-label', heading.textContent);
    prev.disabled = month === '0001-01';
    next.disabled = month === '9999-12';
    reset.disabled = followToday;
    const cursor = new Date(first);
    cursor.setUTCDate(1 - cursor.getUTCDay());
    const body = document.createElement('tbody');
    do {
      const row = body.insertRow();
      for (let day = 0; day < 7; day++) {
        const cell = row.insertCell();
        if (cursor.getUTCFullYear() >= 1 && cursor.getUTCFullYear() <= 9999) {
          const date = cursor.toISOString().slice(0,10);
          if (!date.startsWith(month)) cell.className = 'outside';
          if (date === today) cell.setAttribute('aria-current', 'date');
          const time = document.createElement('time');
          time.dateTime = date;
          time.textContent = cursor.getUTCDate();
          cell.append(time);
        }
        cursor.setUTCDate(cursor.getUTCDate() + 1);
      }
    } while (cursor.getUTCMonth() === first.getUTCMonth());
    table.tBodies[0].replaceWith(body);
  }

  function openLink() {
    const hash = location.hash.slice(1);
    followToday = !isMonth(hash);
    render(followToday ? today.slice(0,7) : hash);
  }
  function choose(month) {
    if (!isMonth(month)) {
      input.value = selected;
      return;
    }
    followToday = month === today.slice(0,7);
    const link = new URL(location.href);
    link.hash = followToday ? '' : month;
    history.replaceState(history.state, '', link);
    render(month);
  }
  function step(delta) {
    const first = new Date(selected + '-01T00:00:00Z');
    first.setUTCMonth(first.getUTCMonth() + delta);
    choose(first.toISOString().slice(0,7));
  }
  function syncDate() {
    const date = localDate();
    if (date === today) return;
    today = date;
    render(followToday ? today.slice(0,7) : selected);
  }
  input.addEventListener('change', () => choose(input.value));
  prev.addEventListener('click', () => step(-1));
  next.addEventListener('click', () => step(1));
  reset.addEventListener('click', () => choose(today.slice(0,7)));
  share.addEventListener('click', async () => {
    const link = location.origin + location.pathname + '#' + selected;
    try {
      await navigator.clipboard.writeText(link);
      status.textContent = 'Month link copied.';
    } catch {
      status.textContent = link;
    }
  });
  openLink();
  calendar.querySelector('.month-steps').hidden = calendar.querySelector('.month-actions').hidden = false;
  window.addEventListener('hashchange', openLink);
  window.addEventListener('pageshow', syncDate);
  document.addEventListener('visibilitychange', syncDate);
  setInterval(syncDate, 30000);
})();
