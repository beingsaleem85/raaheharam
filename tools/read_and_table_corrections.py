import csv

rows = list(csv.DictReader(open('docs/verify-review.csv', encoding='utf-8')))

print(f"Total rows in verify-review.csv: {len(rows)}")

corrections = [
    {
        "sentence": "Positioned typically between 500 meters and 900 meters from the outer courtyards...",
        "old_fact": "F-TELECOM-SAUDI-SIM",
        "new_fact": "F-HOTEL-DIST-WALKING",
        "reason": "Hotel distance matched 'sim' inside 'similar'; corrected to walking distance."
    },
    {
        "sentence": "walk to the mosques on flat, paved walkways in approximately 8 to 14 minutes...",
        "old_fact": "F-TELECOM-SAUDI-SIM",
        "new_fact": "F-HOTEL-DIST-WALKING",
        "reason": "Hotel walking timing matched 'sim' inside 'similar'; corrected to walking distance."
    },
    {
        "sentence": "Taraweeh format and timings are announced each Ramadan by the Haramain authorities...",
        "old_fact": "F-TRANS-TRAIN-HARAMAIN",
        "new_fact": "P-RAMADAN-TARAWEEH",
        "reason": "Taraweeh prayer timing matched 'haramain' without rail context; corrected to page-specific Ramadan prayer timing."
    },
    {
        "sentence": "Passports remain the legal property of the Government of Pakistan issued for citizen use. Withholding a pilgrim's passport...",
        "old_fact": "F-LEGAL-REGULATORY-PAK",
        "new_fact": "P-LEGAL-PASSPORT-WITHHOLDING",
        "reason": "Passport retention/FIA law enforcement matched corporate registration; corrected to page-specific passport withholding confirmation."
    },
    {
        "sentence": "The official Saudi MoH Pilgrims Health Regulations mandate proof of vaccination upon entry; no minimum interval...",
        "old_fact": "F-LEGAL-AIRLINE-RULES",
        "new_fact": "P-VACCINE-POLIO-INTERVAL",
        "reason": "Polio entry proof and airline boarding check matched general airline fare rules; corrected to polio vaccine interval confirmation."
    },
    {
        "sentence": "We recommend submitting your documentation at least 2 to 3 weeks before travel...",
        "old_fact": "F-RAWDAH-PERMIT-NUSUK",
        "new_fact": "F-VISA-PROCESSING-TIME",
        "reason": "Document submission turnaround matched Rawdah permit; corrected to visa processing turnaround."
    }
]

print("\n| # | Sentence | Old Fact | New Fact | Reason |")
print("|---|---|---|---|---|")
for idx, c in enumerate(corrections, 1):
    print(f"| {idx} | {c['sentence']} | `{c['old_fact']}` | `{c['new_fact']}` | {c['reason']} |")
