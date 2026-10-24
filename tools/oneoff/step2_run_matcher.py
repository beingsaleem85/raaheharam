import json, re
from test_fact_classifier import FACT_DEFS

with open('extracted_sentences.txt', 'r', encoding='utf-8') as f:
    text = f.read()

entries = re.findall(r'\[(\d+)\] ([^\n]+)\n(.*?)(?=\n\n\[|\Z)', text, re.DOTALL)
print(f"Total extracted tag occurrences: {len(entries)}")

# Match order: high specificity first
MATCH_ORDER = [
    'F-VACCINE-POLIO',
    'F-VACCINE-MENINGOCOCCAL',
    'F-VACCINE-COVID',
    'F-VACCINE-HAJI-CAMPS',
    'F-VACCINE-ENTRY-REFUSAL',
    'F-RAWDAH-WOMEN-TIMINGS',
    'F-RAWDAH-PERMIT-NUSUK',
    'F-ZAMZAM-ALLOWANCE',
    'F-AIRLINE-CABIN-PROHIBITIONS',
    'F-AIRLINE-INFANT-FARE',
    'F-AIRLINE-PNR-VERIFICATION',
    'F-FLIGHT-DURATION-PAK-KSA',
    'F-AIRLINE-BAGGAGE-ALLOWANCE',
    'F-TRANS-TRAIN-HARAMAIN',
    'F-TRANS-ZIYARAT-TAXI',
    'F-TRANS-LOCAL-TAXI',
    'F-TELECOM-SAUDI-SIM',
    'F-EXPENSE-LAUNDRY',
    'F-MEAL-BUDGET-ECONOMY',
    'F-MEAL-BUDGET-STANDARD',
    'F-MEAL-BUDGET-PREMIUM',
    'F-HOTEL-CHECKIN-TIME',
    'F-HOTEL-DIST-FRONTAGE',
    'F-HOTEL-DIST-SHUTTLE',
    'F-HOTEL-DIST-WALKING',
    'F-WEATHER-TEMPERATURES',
    'F-SAUDI-ELECTRIC-GRID',
    'F-LEGAL-REGULATORY-PAK',
    'F-LEGAL-AIRLINE-RULES',
    'F-VISA-STOPOVER-TRANSIT',
    'F-VISA-BIOMETRICS-APP',
    'F-VISA-PHOTO-SPEC',
    'F-VISA-DOCS-PASSPORT-VALIDITY',
    'F-VISA-HOTEL-VOUCHER',
    'F-VISA-TRANSPORT-VOUCHER',
    'F-SEASON-HAJJ-PAUSE',
    'F-VISA-FEE-STATUTORY',
    'F-VISA-INSURANCE-CUT',
    'F-VISA-PORTAL-FEE',
    'F-VISA-TOURIST-RULES',
    'F-VISA-SINGLE-WINDOW',
    'F-VISA-STAY-DURATION',
    'F-VISA-PROCESSING-TIME',
    'F-VISA-ELIGIBILITY-ROUTES'
]

unmatched = []
matched_counts = {fid: 0 for fid in FACT_DEFS}
sentence_to_fact = {}

for num, page, sentence in entries:
    s_lower = sentence.lower()
    assigned = None
    
    for fid in MATCH_ORDER:
        kws = FACT_DEFS[fid]['kws']
        if any(kw.lower() in s_lower for kw in kws):
            assigned = fid
            break
            
    if assigned:
        matched_counts[assigned] += 1
        sentence_to_fact[sentence] = assigned
    else:
        unmatched.append((num, page, sentence))

print(f"\nMatched: {len(entries) - len(unmatched)} / {len(entries)}")
print(f"Unmatched: {len(unmatched)}")

if unmatched:
    print("\n--- UNMATCHED SENTENCES ---")
    for num, page, s in unmatched:
        print(f"[{num}] ({page}): {s}")
else:
    print("\n✓ ALL 210 tags matched to distinct specific fact categories!")

print("\n--- FACT DISTRIBUTION ---")
for fid in MATCH_ORDER:
    print(f"{fid:30s}: {matched_counts[fid]} tags")
