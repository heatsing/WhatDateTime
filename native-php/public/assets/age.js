(() => {
  'use strict';
  const now = new Date();
  for (const choice of document.querySelectorAll('button[name="pickYear"]')) {
    choice.addEventListener('click', () => { choice.form.elements.birthYear.value = choice.value; });
  }
  const dateString = date => [date.getFullYear(), date.getMonth() + 1, date.getDate()]
    .map(value => String(value).padStart(2, '0')).join('-');
  document.querySelectorAll('[data-today]').forEach(input => {
    const date = new Date(now);
    date.setDate(date.getDate() + Number(input.dataset.today));
    input.value = dateString(date);
  });

  // Work out the zodiac year from the lunar calendar, including January and February.
  const lunar = document.querySelector('[data-lunar]');
  if (lunar) {
    try {
      const birth = new Date(lunar.dataset.lunar + 'T00:00:00Z');
      const fmt = new Intl.DateTimeFormat('en-u-ca-chinese', { year: 'numeric', timeZone: 'UTC' });
      const year = Number(fmt.formatToParts(birth).find(part => part.type === 'relatedYear')?.value);
      if (Number.isInteger(year) && year >= 1900 && year <= 2100) {
        const animals = ['Rat', 'Ox', 'Tiger', 'Rabbit', 'Dragon', 'Snake', 'Horse', 'Goat', 'Monkey', 'Rooster', 'Dog', 'Pig'];
        lunar.textContent = 'Year of the ' + animals[(year - 4) % 12];
      }
    } catch { /* Keep the generation range when the browser lacks a Chinese calendar. */ }
  }
  // A countdown always targets the next occurrence in the visitor's time zone.
  function setCountdown(form, time) {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (zone) form.elements.zone.value = zone;
    const original = lunar && form.elements.name.value === 'My birthday' ? lunar.dataset.lunar : null;
    const date = original || form.elements.target.value.slice(0, 10);
    const month = Number(date.slice(5, 7)) - 1;
    const day = Number(date.slice(8));
    const onYear = year => new Date(year, month, Math.min(day, new Date(year, month + 1, 0).getDate()));
    const year = Math.max(time.getFullYear(), original ? Number(original.slice(0, 4)) + 1 : 0);
    const target = onYear(year);
    form.elements.target.value = dateString(target > time ? target : onYear(year + 1)) + 'T00:00';
  }
  for (const form of document.querySelectorAll('.age-countdown')) {
    setCountdown(form, now);
    form.addEventListener('submit', () => setCountdown(form, new Date()));
  }

  // Follow the local calendar only for today's result. Leave other dates fixed.
  const edit = document.querySelector('.age-update');
  if (!edit || edit.elements.asof.value !== dateString(now)) return;
  const birth = new Date(edit.elements.birth.value);
  const birthYear = birth.getUTCFullYear();
  const birthMonth = birth.getUTCMonth();
  const dayOfMonth = birth.getUTCDate();
  const format = new Intl.NumberFormat('en-US').format;
  const fullDate = new Intl.DateTimeFormat('en-US', {dateStyle:'long', timeZone:'UTC'}).format;
  const birthdayDate = new Intl.DateTimeFormat('en-US', {
    weekday:'long', month:'short', day:'numeric', year:'numeric', timeZone:'UTC'
  }).format;
  const count = (n, unit) => format(n) + ' ' + unit + (n === 1 ? '' : 's');
  const daysBetween = (a, b) => (b - a) / 86400000;
  const cards = Object.fromEntries(Array.from(document.querySelectorAll('[data-total]'),
    card => [card.dataset.total, card.querySelector('strong')]));
  const update = (key, value) => {
    const text = format(Math.floor(value));
    if (cards[key].textContent !== text) cards[key].textContent = text;
  };
  // UTC midnight is just a calendar coordinate. Clamp each target month to
  // the original birth day, including when the previous month was shorter.
  function anniversary(months) {
    const date = new Date(0);
    date.setUTCFullYear(birthYear, birthMonth + months + 1, 0);
    date.setUTCDate(Math.min(dayOfMonth, date.getUTCDate()));
    return date;
  }

  function rollDate(iso, totalDays) {
    const day = new Date(iso);
    let months = (day.getUTCFullYear() - birthYear) * 12 + day.getUTCMonth() - birthMonth;
    if (anniversary(months) > day) months--;
    const years = Math.floor(months / 12);
    const parts = [years, months % 12, daysBetween(anniversary(months), day)];
    const units = ['year', 'month', 'day'];
    document.querySelectorAll('.age-digits > div').forEach((box, i) => {
      box.classList.toggle('age-long', parts[i] > 999);
      box.querySelector('strong').textContent = parts[i];
      box.lastChild.textContent = units[i] + (parts[i] === 1 ? '' : 's');
    });
    document.querySelector('.age-hero small').textContent = 'Age on ' + fullDate(day);
    edit.elements.asof.value = iso;
    update('days', totalDays);
    update('weeks', totalDays / 7);
    update('months', months);

    const birthday = years > 0 && +anniversary(years * 12) === +day ? day : anniversary((years + 1) * 12);
    const until = daysBetween(day, birthday);
    const card = document.querySelector('.age-highlights .age-card');
    card.querySelector('strong').textContent = format(until);
    card.querySelector('span').textContent = (until === 1 ? 'Day' : 'Days') + ' Until Birthday';
    card.querySelector('small').textContent = birthdayDate(birthday);

    const list = document.querySelector('[data-ages]');
    if (list) {
      const ages = JSON.parse(list.dataset.ages).filter(age => age > years).slice(0, 3);
      const template = list.firstElementChild;
      list.closest('section').hidden = ages.length === 0;
      if (ages.length) list.replaceChildren(...ages.map(age => {
        const li = template.cloneNode(true);
        const when = anniversary(age * 12);
        li.querySelector('strong').textContent = 'Age ' + age;
        li.querySelector('time').dateTime = when.toISOString().slice(0, 10);
        li.querySelector('time').textContent = fullDate(when);
        li.querySelector('span').textContent = count(daysBetween(day, when), 'day');
        return li;
      }));
    }
    const age = parts.map((n,i) => count(n,units[i])).join(', ');
    document.querySelector('.age-questions details p').textContent =
      'On ' + fullDate(day) + ', your age is ' + age + ' (' + count(totalDays, 'day') + ' in total).';
  }

  let today = edit.elements.asof.value;
  let days = daysBetween(birth, new Date(today));
  let timer;
  function tick() {
    clearTimeout(timer);
    if (document.hidden) return;
    const time = new Date();
    const iso = dateString(time);
    if (iso !== today) {
      today = iso;
      days = daysBetween(birth, new Date(iso));
      rollDate(iso, days);
    }
    // Read the clock on each tick so sleeping tabs catch up without drift.
    const seconds = days * 86400 + time.getHours() * 3600 + time.getMinutes() * 60 + time.getSeconds();
    update('hours', seconds / 3600);
    update('minutes', seconds / 60);
    update('seconds', seconds);
    update('beats', seconds * 80 / 60);
    update('breaths', seconds * 16 / 60);
    timer = setTimeout(tick, 1000 - time.getMilliseconds());
  }
  document.querySelector('[data-age-basis]').textContent =
    'Live totals start at midnight on your birth date and use your local clock.';
  document.addEventListener('visibilitychange', tick);
  window.addEventListener('pageshow', tick);
  tick();
})();
