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
  for (const form of document.querySelectorAll('.age-countdown')) {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (zone) form.elements.zone.value = zone;
    // Use the visitor's date at year boundaries. Keep Feb 29 anchored in leap years.
    const original = lunar && form.elements.name.value === 'My birthday' ? lunar.dataset.lunar : null;
    const date = original || form.elements.target.value.slice(0, 10);
    const month = Number(date.slice(5, 7)) - 1;
    const day = Number(date.slice(8));
    const onYear = year => new Date(year, month, Math.min(day, new Date(year, month + 1, 0).getDate()));
    const year = Math.max(now.getFullYear(), original ? Number(original.slice(0, 4)) + 1 : 0);
    const target = onYear(year);
    form.elements.target.value = dateString(target > now ? target : onYear(year + 1)) + 'T00:00';
  }
})();
