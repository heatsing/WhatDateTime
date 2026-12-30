/* Homepage display only; the same PHP response drives time, date answers, and facts. */
(() => {
  'use strict';
  const text = (el, value) => { if (el && el.textContent !== String(value)) el.textContent = value; };
  const groups = [...document.querySelectorAll('.home-tool-group')];
  const mobile = window.matchMedia('(max-width: 767px)');
  const setGroups = () => { for (const group of groups) group.open = !mobile.matches; };
  setGroups();
  mobile.addEventListener('change', setGroups);
  window.addEventListener('whatdatetime:homepage', ({detail}) => {
    text(document.querySelector('[data-home-answer-basis]'), `Based on ${detail.baseDate} in ${detail.cityLabel}.`);
    for (const el of document.querySelectorAll('[data-home-fact]')) text(el, detail.facts[el.dataset.homeFact]);
    for (const link of document.querySelectorAll('[data-home-answer]')) {
      const row = detail.answers[link.dataset.homeAnswer];
      if (!row) continue;
      const time = link.querySelector('time');
      text(time, row.display);
      time.dateTime = row.date;
    }
    for (const li of document.querySelectorAll('[data-home-city]')) {
      const row = detail.cities[li.dataset.homeCity];
      if (!row) continue;
      const time = li.querySelector('time');
      text(time, row.time);
      time.dateTime = row.local;
      text(li.querySelector('small'), row.day ? `${row.day} · ${row.date}` : row.date);
    }
  });
})();
