(() => {
  const map = document.querySelector('.zone-map');
  if (!map) return;
  const city = map.querySelector('#map-city');
  const rules = JSON.parse(map.querySelector('[data-map-rules]').textContent);
  const canvas = map.querySelector('.map-canvas');
  const marker = map.querySelector('.map-selected');
  const time = map.querySelector('[data-map-time]');
  const offset = map.querySelector('[data-map-offset]');
  const day = map.querySelector('[data-map-day]');
  const link = map.querySelector('[data-map-convert]');
  const dateFormat = new Intl.DateTimeFormat('en-US', {timeZone:'UTC',month:'short',day:'numeric',year:'numeric',weekday:'short'});
  const pins = new Map(Array.from(map.querySelectorAll('[data-city-pin]'),pin=>[pin.dataset.cityPin,pin]));
  const pad = n => String(n).padStart(2,'0');
  const getOffset = (zone,now) => {
    const list = rules[zone];
    let i = 0;
    while (i+1 < list.length && list[i+1]*1000 <= now) i+=2;
    return list[i];
  };
  const utc = seconds => 'UTC'+(seconds<0?'−':'+')+pad(Math.floor(Math.abs(seconds)/3600))+':'+pad(Math.abs(seconds)/60%60);
  let lastMinute = -1;
  function tick() {
    const now = Date.now();
    const seconds = getOffset(city.selectedOptions[0].dataset.zone,now);
    const local = new Date(now+seconds*1000);
    time.textContent = local.toISOString().slice(11,19);
    if (lastMinute === Math.floor(now/60000)) return;
    lastMinute = Math.floor(now/60000);
    offset.textContent = utc(seconds);
    day.textContent = dateFormat.format(local);
    for (const shape of map.querySelectorAll('[data-region-zone]')) {
      const hours = getOffset(shape.dataset.regionZone,now)/3600;
      shape.setAttribute('class','band-'+[-6,0,3,6,9,Infinity].findIndex(limit=>hours<limit));
    }
    for (const option of city.options) {
      pins.get(option.value).querySelector('title').textContent = option.text+' · '+utc(getOffset(option.dataset.zone,now));
    }
  }
  function center() {
    canvas.scrollLeft = Number(marker.getAttribute('cx'))/1080*canvas.scrollWidth - canvas.clientWidth/2;
  }
  function choose(slug) {
    if (!pins.has(slug)) return;
    city.value=slug;
    const pin=pins.get(slug);
    for (const key of ['cx','cy']) marker.setAttribute(key,pin.getAttribute(key));
    link.href='/timezone-converter#from='+slug;
    center();
    lastMinute=-1;
    tick();
  }
  city.addEventListener('change',()=>choose(city.value));
  canvas.addEventListener('click',e=>{
    const target=e.target.closest('[data-city-pin],[data-label-city]');
    if (target) choose(target.dataset.cityPin || target.dataset.labelCity);
  });
  city.parentNode.hidden=false;
  choose(city.value);
  window.addEventListener('resize',center);
  document.addEventListener('visibilitychange',tick);
  setInterval(()=>{if (!document.hidden) tick();},1000);
})();
