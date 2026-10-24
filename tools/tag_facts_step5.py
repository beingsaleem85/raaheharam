import glob
import re
import os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

# 24 Fact definitions with keywords and metadata
FACT_DEFS = {
    'F-01': {
        'name': 'Meningococcal Vaccination (ACYW/ACYWX 3yr/5yr window)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'kws': ['meningococcal', 'acyw', 'conjugate', 'polysaccharide', 'meningitis']
    },
    'F-02': {
        'name': 'Polio Vaccination Requirement for Pakistan (bOPV/IPV)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'kws': ['polio', 'bopv', 'ipv', 'oral polio']
    },
    'F-03': {
        'name': 'Single-Entry Umrah Visa Entry Window (30d) & Stay (90d)',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Saudi MOFA',
        'kws': ['entry window', '30 days from issuance', '30-day window', '90 days stay', 'validity and expiry', 'single-entry umrah']
    },
    'F-04': {
        'name': '1-Year Multiple-Entry Tourist/Umrah Visa Rules & Stay Caps',
        'portal': 'Saudi Tourism Authority / MOFA (https://visa.mofa.gov.sa)',
        'kws': ['multiple-entry', '1-year', '365 days', 'tourist e-visa', 'tourist visa', 'multiple entry', '365-day validity']
    },
    'F-05': {
        'name': 'Visa Health Insurance Premium & Government Fee Breakdown',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk (https://www.nusuk.sa)',
        'kws': ['insurance', 'sar 87', 'sar 235', 'portal fee', 'ground handling fee', 'fee breakdown', 'mandatory insurance']
    },
    'F-06': {
        'name': 'Visa Application Processing Timelines & Nuances',
        'portal': 'Nusuk Portal (https://www.nusuk.sa)',
        'kws': ['processing time', 'turnaround', 'working days', 'issuance timeline', 'operational queue']
    },
    'F-07': {
        'name': 'Visa Eligibility & Nusuk Platform Application Routes',
        'portal': 'Nusuk Portal (https://www.nusuk.sa)',
        'kws': ['eligibility', 'nusuk package', 'direct application', 'who may apply', 'authorized umrah company', 'qualified tier']
    },
    'F-08': {
        'name': 'Annual Umrah Season Opening & Hajj Blackout Dates',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'kws': ['year-round', 'blackout', 'hajj pause', 'opening date', 'closing date', 'dhu al-qi', 'muharram opening']
    },
    'F-09': {
        'name': 'Rawdah Mubarak Permit Regulations & Booking Limits',
        'portal': 'Nusuk Application (General Authority for Care of Two Holy Mosques)',
        'kws': ['rawdah', '365-day', '365 days', 'permit', 'slot', 'rawda']
    },
    'F-10': {
        'name': 'Zamzam Water 5-Litre Airport Luggage Allowance',
        'portal': 'Saudi GACA / Operating Airlines (PIA, Saudia)',
        'kws': ['zamzam', '5-liter', '5l', '5 litre', 'water allowance']
    },
    'F-11': {
        'name': 'Saudi Visa Bio Mobile App Biometric Enrollment',
        'portal': 'Saudi Ministry of Foreign Affairs (https://visa.mofa.gov.sa)',
        'kws': ['visa bio', 'biometric', 'fingerprint', 'facial scan', 'biometrics']
    },
    'F-12': {
        'name': 'Transit / Stopover & Family Visit Visa Umrah Eligibility',
        'portal': 'Saudi MOFA / Saudia Airline (https://www.saudia.com)',
        'kws': ['stopover', 'family visit', '96 hours', 'transit visa', 'stopover visa']
    },
    'F-13': {
        'name': 'Airline Baggage Allowances & Cabin Baggage Restrictions',
        'portal': 'Operating Airlines (PIA, Saudia, Airblue, Serene Air)',
        'kws': ['baggage', 'luggage', '23kg', '20kg', 'weight allowance', 'clippers', 'cabin bag', 'check-in baggage', 'scissor', 'razor']
    },
    'F-14': {
        'name': 'Flight Schedules, PNR Verification & Direct Carrier Routing',
        'portal': 'Global Airline Distribution Systems / Airlines',
        'kws': ['pnr', 'flight schedule', 'scheduled network carrier', 'feeder flight', 'direct flight', '6-character', 'e-ticket']
    },
    'F-15': {
        'name': 'Hotel Distance Bands & Shuttle Transport Operating Margins',
        'portal': 'Makkah & Madinah Municipalities / Hotel Operators',
        'kws': ['distance', 'walking distance', 'shuttle', 'meter', 'metres', 'clock tower', 'hotel lodging', 'kudai', 'mahbas', 'shuttle service']
    },
    'F-16': {
        'name': 'Infant & Child Airfare / Bedding Policy Calculation',
        'portal': 'IATA / Operating Airlines',
        'kws': ['infant', 'child fare', '10%', '24 months', 'infant fare', 'lap infant']
    },
    'F-17': {
        'name': 'Daily Meal & Incidental SAR Living Budget Estimations',
        'portal': 'Makkah/Madinah Consumer Pricing Guidelines',
        'kws': ['meal', 'budget', 'incidental', 'food', 'sar 40', 'sar 70', 'sar 120', 'sar 50', 'sar 150', 'sar 250', 'catering']
    },
    'F-18': {
        'name': 'Haramain High-Speed Railway Transit Times & Schedules',
        'portal': 'Saudi Railway Company (SAR) (https://sar.hhr.sa)',
        'kws': ['haramain', 'train', '300 km/h', 'high-speed', 'railway', 'rail']
    },
    'F-19': {
        'name': 'Saudi Electrical Grid Voltage & Plug Standards (230V/60Hz)',
        'portal': 'Saudi Standards, Metrology and Quality Organization (SASO)',
        'kws': ['230v', 'voltage', 'plug', 'adapter', 'type g']
    },
    'F-20': {
        'name': 'Passport Validity & Photo Specifications for Pakistani Pilgrims',
        'portal': 'Directorate General of Immigration & Passports (https://dgip.gov.pk)',
        'kws': ['passport', 'photo', '6 months', 'validity', 'dgip', 'white background']
    },
    'F-21': {
        'name': 'Wheelchair & Electric Tawaf / Sa\'i Mobility Cart Fees',
        'portal': 'General Authority for the Care of the Two Holy Mosques',
        'kws': ['wheelchair', 'mobility cart', 'tawaf cart', 'electric cart']
    },
    'F-22': {
        'name': 'Regulatory Licensing (DTS) & Unlawful Practice Reporting',
        'portal': 'Pakistan Ministry of Religious Affairs (MORA) & FIA (https://complaint.fia.gov.pk)',
        'kws': ['dts', 'department of tourist services', 'licensing', 'fia', 'police', 'unlawful']
    },
    'F-23': {
        'name': 'Seasonal Weather & Temperature Ranges in Makkah / Madinah',
        'portal': 'Saudi National Center for Meteorology (NCM)',
        'kws': ['°c', 'temperature', 'afternoon temperatures', 'weather', 'winter peak', 'spring shoulder', 'autumn post-hajj']
    },
    'F-24': {
        'name': 'Solo Female Pilgrim Regulatory & Airline Travel Policies',
        'portal': 'Saudi Ministry of Hajj & Umrah / Airline Boarding Regulations',
        'kws': ['female', 'mahram', 'solo female', 'women traveling', '45 years', 'independent female']
    }
}

# Tag mapping function
def find_fact_id(context):
    cl = context.lower()
    best_fid = None
    best_score = 0
    for fid, d in FACT_DEFS.items():
        score = sum(1 for kw in d['kws'] if kw in cl)
        if score > best_score:
            best_score = score
            best_fid = fid
    # Fallbacks based on specific keywords if no multi-match
    if not best_fid:
        if '°c' in cl or 'temperature' in cl:
            best_fid = 'F-23'
        elif 'hotel' in cl or 'distance' in cl or 'shuttle' in cl:
            best_fid = 'F-15'
        elif 'visa' in cl or 'stay' in cl:
            best_fid = 'F-03'
        elif 'vaccin' in cl or 'health' in cl:
            best_fid = 'F-01'
        elif 'luggage' in cl or 'baggage' in cl:
            best_fid = 'F-13'
        elif 'meal' in cl or 'sar' in cl:
            best_fid = 'F-17'
        else:
            best_fid = 'F-03' # default regulatory
    return best_fid

# Process files
total_updated = 0
fact_occurrences = {fid: [] for fid in FACT_DEFS}

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies')
    with open(f, 'r', encoding='utf-8') as fp:
        content = fp.read()
    
    # Regex find all <span class="verify"...>[VERIFY]</span>
    def replace_verify(match):
        start = max(0, match.start() - 120)
        end = min(len(content), match.end() + 120)
        ctx = content[start:end]
        fid = find_fact_id(ctx)
        fact_occurrences[fid].append(rel)
        return f'<span class="verify" data-fact="{fid}">[VERIFY]</span>'

    new_content, count = re.subn(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', replace_verify, content)
    total_updated += count
    
    with open(f, 'w', encoding='utf-8') as fp:
        fp.write(new_content)

print(f"Updated {total_updated} verify tags across all bodies.")

# Output breakdown by Fact ID
for fid in sorted(FACT_DEFS.keys()):
    pages = sorted(list(set(fact_occurrences[fid])))
    count = len(fact_occurrences[fid])
    print(f"Fact {fid} ({FACT_DEFS[fid]['name']}): {count} tags across {len(pages)} pages")
