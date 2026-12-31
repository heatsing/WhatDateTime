(() => {
  const directory = document.querySelector('.ct-directory');
  if (!directory) return;
  const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f.’']/g, '').trim();
  const input = directory.querySelector('input[type=search]');
  const status = directory.querySelector('[role=status]');
  const dialog = directory.querySelector('dialog');
  const aliases = { US:'usa', GB:'uk', AE:'uae', CZ:'czechia', TR:'turkiye', CV:'cabo verde' };
  const clocks = new Map();
  const groups = ['.ct-major', '.ct-countries'].map(selector => {
    const section = directory.querySelector(selector);
    const rows = Array.from(section.querySelectorAll('li'), item => {
      const clock = item.querySelector('time');
      const {code, shifts} = clock.dataset;
      const row = {
        item, clock, code:code.toLowerCase(), alias:aliases[code],
        keys:Array.from(item.querySelectorAll('.ct-name > *'), node => normalize(node.textContent)),
        shifts:JSON.parse(shifts).reverse(), day:clock.querySelector('span'), digits:clock.querySelector('b'),
        detailed:selector === '.ct-major'
      };
      clocks.set(clock, row);
      return row;
    });
    return {section, rows};
  });
  function filter() {
    const query = normalize(input.value);
    let count = 0;
    for (const {section, rows} of groups) {
      let shown = 0;
      for (const {item, keys, code, alias} of rows) {
        item.hidden = !(query === code || query === alias || keys.some(key => key.includes(query)));
        if (!item.hidden) shown++;
      }
      section.hidden = !shown;
      count += shown;
    }
    status.textContent = !query ? '' : count ? count + (count === 1 ? ' match' : ' matches') : 'No matches. Try another country or city.';
  }
  input.addEventListener('input', filter);
  directory.querySelector('.ct-controls').hidden = false;
  filter();

  // Apply the same zone transitions as PHP, even if the browser's time-zone database is older.
  const weekday = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const month = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const fullDate = new Intl.DateTimeFormat('en-US', {dateStyle:'full', timeZone:'UTC'});
  const pad = n => String(n).padStart(2, '0');
  let selected, minute, timer;
  function update(row, now) {
    const rule = row.shifts.find(([start]) => start * 1000 <= now);
    if (!rule) return;
    const local = new Date(now + rule[1] * 1000);
    const iso = local.toISOString();
    let label = weekday[local.getUTCDay()];
    if (row.detailed) label += ', ' + local.getUTCDate() + ' ' + month[local.getUTCMonth()];
    const time = iso.slice(11, row.detailed ? 19 : 16);
    if (row.day.textContent !== label) row.day.textContent = label;
    if (row.digits.textContent !== time) row.digits.textContent = time;
    row.clock.dateTime = new Date(now).toISOString();
    if (selected === row) {
      const minutes = Math.abs(rule[1] / 60);
      const offset = (rule[1] < 0 ? '−' : '+') + pad(Math.floor(minutes / 60)) + ':' + pad(minutes % 60);
      const reading = dialog.querySelector('time');
      reading.textContent = iso.slice(11,19);
      reading.dateTime = row.clock.dateTime;
      dialog.querySelector('.ct-date').textContent = fullDate.format(local);
      dialog.querySelector('.ct-offset').textContent = 'UTC' + offset;
    }
  }
  function tick() {
    clearTimeout(timer);
    if (document.hidden) return;
    const now = Date.now();
    const next = Math.floor(now / 60000);
    for (const row of clocks.values()) {
      if (row.detailed || minute !== next || row === selected) update(row, now);
    }
    if (minute !== next) {
      directory.querySelector('.ct-stamp').textContent = 'Updated ' + new Date(now).toISOString().slice(11,16) + ' UTC';
      minute = next;
    }
    timer = setTimeout(tick, 1000 - Date.now() % 1000);
  }
  for (const button of directory.querySelectorAll('button.ct-place')) {
    button.disabled = false;
    button.addEventListener('click', () => {
      selected = clocks.get(button.querySelector('time'));
      dialog.querySelector('h2').textContent = button.querySelector('strong').textContent;
      dialog.querySelector('.ct-location').textContent = button.querySelector('small')?.textContent || '';
      update(selected, Date.now());
      dialog.showModal();
    });
  }
  dialog.querySelector('button').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => { selected = null; });
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
  });
  document.addEventListener('visibilitychange', tick);
  window.addEventListener('pageshow', () => {filter(); tick();});
  tick();
})();
