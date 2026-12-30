(() => {
  const directory = document.querySelector('.ct-directory');
  if (!directory) return;

  const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f.]/g, '');
  const input = directory.querySelector('input[type=search]');
  const status = directory.querySelector('[role=status]');
  const rows = Array.from(directory.querySelectorAll('#ct-list li'), item => {
    const code = item.querySelector('time').dataset.code;
    const alias = {US:'usa',GB:'uk',AE:'uae'}[code];
    const keys = Array.from(item.querySelectorAll('.ct-name > *'), node => normalize(node.textContent));
    return {item, keys, code:code.toLowerCase(), alias};
  });
  function filter() {
    const query = normalize(input.value.trim());
    let count = 0;
    for (const {item, keys, code, alias} of rows) {
      item.hidden = !(query === code || query === alias || keys.some(key => key.includes(query)));
      if (!item.hidden) count++;
    }
    status.textContent = !query ? rows.length + ' countries and territories'
      : count ? count + (count === 1 ? ' match' : ' matches') : 'No matches. Try a different country or city.';
  }
  input.addEventListener('input', filter);
  input.parentElement.hidden = false;
  filter();

  // Keep PHP and browser clocks on the same time-zone rules. Re-evaluate the
  // offset on every tick so a suspended tab can cross a daylight-saving change.
  const weekday = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const month = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const bind = (clock, detailed) => {
    const shifts = JSON.parse(clock.dataset.shifts).reverse();
    const day = clock.querySelector('span');
    const digits = clock.querySelector('b');
    return now => {
      const rule = shifts.find(([start]) => start * 1000 <= now);
      if (!rule) return;
      const local = new Date(now.getTime() + rule[1] * 1000);
      let label = weekday[local.getUTCDay()];
      if (detailed) label += ', ' + local.getUTCDate() + ' ' + month[local.getUTCMonth()];
      if (day.textContent !== label) day.textContent = label;
      digits.textContent = local.toISOString().slice(11, detailed ? 19 : 16);
      clock.dateTime = now.toISOString();
    };
  };
  const featured = Array.from(directory.querySelectorAll('.ct-featured time, .ct-cities time'), el => bind(el, true));
  const countries = rows.map(({item}) => bind(item.querySelector('time'), false));
  let minute, timer;
  function tick() {
    clearTimeout(timer);
    if (document.hidden) return;
    const now = new Date();
    featured.forEach(update => update(now));
    const next = Math.floor(now.getTime() / 60000);
    if (minute !== next) {
      countries.forEach(update => update(now));
      directory.querySelector('.ct-stamp').textContent = 'Updated ' + now.toISOString().slice(11,16) + ' UTC';
      minute = next;
    }
    timer = setTimeout(tick, 1000 - Date.now() % 1000);
  }
  document.addEventListener('visibilitychange', tick);
  window.addEventListener('pageshow', tick);
  tick();
})();
