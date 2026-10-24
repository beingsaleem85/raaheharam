import glob
import re
import os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))
print(f"Total HTML files: {len(files)}")

samples = []
for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies')
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    matches = list(re.finditer(r'<span class=[\'"]verify[\'"]>\[VERIFY\]</span>', c))
    for m in matches:
        start = max(0, m.start() - 100)
        end = min(len(c), m.end() + 100)
        snippet = c[start:end].replace('\n', ' ')
        samples.append((rel, snippet))

print(f"Total verify matches: {len(samples)}")

# Let's inspect unique patterns in snippets
patterns = {
    'F-01': ('Meningococcal vaccine', ['meningococcal', 'acyw', 'conjugate', 'polysaccharide']),
    'F-02': ('Polio vaccine', ['polio', 'bopv', 'ipv', 'oral polio']),
    'F-03': ('Visa entry validity / stay window', ['30 days', '30-day', '90 days', 'entry window', 'stay']),
    'F-04': ('Multiple-entry tourist/Umrah visa', ['multiple-entry', '1-year', '365 days', 'tourist e-visa', 'tourist visa', 'multiple entry']),
    'F-05': ('Visa fee / insurance premium / service charge', ['insurance', 'sar 87', 'sar 235', 'fee', 'breakdown', 'tariff', 'portal fee']),
    'F-06': ('Visa processing time', ['processing time', 'turnaround', 'working days', 'issuance timeline']),
    'F-07': ('Visa eligibility & Nusuk application', ['eligibility', 'nusuk package', 'direct application', 'who may apply']),
    'F-08': ('Annual season opening & Hajj blackout dates', ['year-round', 'blackout', 'hajj pause', 'opening date', 'closing date', 'dhu al-qi']),
    'F-09': ('Rawdah permits & booking window', ['rawdah', '365-day', '365 days', 'permit', 'slot']),
    'F-10': ('Zamzam water 5L airport allowance', ['zamzam', '5-liter', '5l', '5 litre', 'water allowance']),
    'F-11': ('Saudi Visa Bio mobile application', ['visa bio', 'biometric', 'fingerprint', 'facial']),
    'F-12': ('Transit / Stopover & Family Visit Visa', ['stopover', 'family visit', '96 hours', 'transit visa']),
    'F-13': ('Luggage & baggage allowance', ['baggage', 'luggage', '23kg', '20kg', 'weight allowance']),
    'F-14': ('Flight schedules & PNR confirmation', ['pnr', 'flight', 'airline', 'direct flight', 'feeder']),
    'F-15': ('Hotel distance bands & shuttle operational rules', ['distance', 'walking distance', 'shuttle', 'meter', 'metres', 'clock tower', 'hotel']),
    'F-16': ('Infant & child airfare calculation', ['infant', 'child fare', '10%', '24 months', 'infant fare']),
    'F-17': ('Daily meal & incidental SAR budget estimate', ['meal', 'budget', 'incidental', 'food', 'sar 40', 'sar 70', 'sar 120']),
    'F-18': ('Haramain high-speed train transit time/schedule', ['haramain', 'train', '300 km/h', 'high-speed', 'rail']),
    'F-19': ('Electrical voltage & plug specifications', ['230v', 'voltage', 'plug', 'adapter']),
    'F-20': ('Passport validity & photo requirements', ['passport', 'photo', '6 months', 'validity', 'dgip']),
    'F-21': ('Wheelchair & electric mobility cart fees', ['wheelchair', 'mobility cart', 'tawaf cart']),
    'F-22': ('Regulatory reporting & DTS licensing verification', ['dts', 'department of tourist services', 'licensing', 'fia', 'police', 'passport unlawful'])
}

categorized = []
uncategorized = []

for rel, snip in samples:
    snip_l = snip.lower()
    matched_fid = None
    for fid, (label, kws) in patterns.items():
        if any(kw in snip_l for kw in kws):
            matched_fid = fid
            break
    if matched_fid:
        categorized.append((rel, matched_fid, snip))
    else:
        uncategorized.append((rel, snip))

print(f"Categorized: {len(categorized)}, Uncategorized: {len(uncategorized)}")
if uncategorized:
    print("Sample uncategorized:")
    for rel, snip in uncategorized[:10]:
        print(f"  [{rel}] {snip}")
