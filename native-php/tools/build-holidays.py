"""Regenerate data/holidays.json offline with Python 3.12.

Install with python -m pip install holidays==0.111 Babel==2.19.0 python-dateutil==2.9.0.post0
Run python tools/build-holidays.py from the native PHP project. Review regional
scope and flag any short-notice changes before publishing a new snapshot.
For a new horizon, update YEARS and refresh the pinned dependencies as needed.
"""
from importlib.metadata import distribution
import json
from pathlib import Path

from babel import Locale
import holidays

YEARS = range(2026, 2030)
COUNTRIES = """
US GB CA AU NZ IE MX AR BR CL CO PE CR PA EC JM IT DE FR CH AT PT GR BE NL ES PL
CZ HU FI SE DK NO SK RO BG HR TR IL EG SA AE IN JP CN KR PH VN TH SG MY PK BD
ID ZA KE NG GH MA TN IS LT LU TW
""".split()
root = Path(__file__).resolve().parents[1]
labels = Locale('en').territories
regions = {cc: labels[cc] for cc in sorted(COUNTRIES, key=labels.get)}
entries = []
for code in regions:
    # Include adjacent years for observed dates that cross a year boundary.
    calendar = holidays.country_holidays(code, years=range(YEARS.start - 1, YEARS.stop + 1),
                                         language='en_US', categories='public', observed=True)
    assert all(any(day.year == year for day in calendar) for year in YEARS), code
    entries.extend((day.isoformat(), code, label) for day, label in calendar.items() if day.year in YEARS)

entries.sort(key=lambda row: (row[0], regions[row[1]]))
assert len(entries) == len({(day, code) for day, code, _ in entries})
names = sorted({name for _, _, name in entries})
indices = {name: index for index, name in enumerate(names)}
payload = {
    'source': 'https://pypi.org/project/holidays/' + holidays.__version__ + '/',
    'years': [YEARS.start, YEARS.stop - 1],
    'countries': regions, 'names': names,
    'days': [[day, code, indices[name]] for day, code, name in entries],
}
data = root / 'data/holidays.json'
data.write_text(json.dumps(payload, ensure_ascii=False, separators=(',', ':')) + '\n', encoding='utf-8')
pkg = distribution('holidays')
notices = [Path(p.locate()).read_text(encoding='utf-8') for p in pkg.files
           if p.name in {'LICENSE', 'CONTRIBUTORS'} and 'licenses' in p.parts]
assert len(notices) == 2
(root / 'tools/holidays-LICENSE.txt').write_text(
    'python-holidays ' + holidays.__version__ + ' | ' + payload['source'] +
    '\n\n' + '\n'.join(sorted(notices, key=lambda text: 'Permission is hereby granted' not in text)),
    encoding='utf-8')
print(len(regions), 'countries,', len(entries), 'entries,', data.stat().st_size, 'bytes')
