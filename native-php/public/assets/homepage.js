/* Use the main clock's sync and PHP time-zone offsets for all 36 local readings. */
(() => {
  const list = document.querySelector('.home-times');
  if (!list) return;
  const rows = [...list.querySelectorAll('time')];
  const weekday = new Intl.DateTimeFormat('en-US', {weekday:'short',timeZone:'UTC'});
  let timer, epoch = Number(list.dataset.epoch) * 1000, synced = performance.now();

  function update() {
    clearTimeout(timer);
    if (document.hidden) return;
    const now = epoch + (performance.now() - synced);
    const instant = new Date(now).toISOString();
    for (const row of rows) {
      const local = new Date(now + Number(row.dataset.offset) * 1000);
      row.dateTime = instant;
      row.querySelector('span').textContent = weekday.format(local);
      row.querySelector('b').textContent = local.toISOString().slice(11,16);
    }
    timer = setTimeout(update, 60000 - now % 60000 + 25);
  }
  window.addEventListener('whatdatetime:homepage', ({detail}) => {
    for (const el of document.querySelectorAll('[data-home-fact]')) {
      const value = String(detail.facts[el.dataset.homeFact]);
      if (el.textContent !== value) el.textContent = value;
    }
    if (!Number.isFinite(detail.epoch)) return;
    epoch = detail.epoch * 1000;
    synced = performance.now();
    for (const row of rows) {
      const offset = detail.offsets[row.dataset.city];
      if (Number.isFinite(offset)) row.dataset.offset = offset;
    }
    update();
  });
  document.addEventListener('visibilitychange',update);
  update();
})();
