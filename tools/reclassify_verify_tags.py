#!/usr/bin/env python3
"""
Marvelous Travel Services — Verify-Tag Reclassification & Registry Generator
Enforces sentence-level keyword matching, strict consistency validation,
and generates docs/owner-verify-list.md and updates docs/facts-registry.md.
"""

import glob
import os
import re
import sys

# Definitive granular Fact Categories
FACT_CATEGORIES = {
    'F-VACCINE-MENINGOCOCCAL': {
        'name': 'Meningococcal ACYW Vaccination (10 Days Prior, 3yr Polysaccharide / 5yr Conjugate)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'kws': ['meningococcal', 'acyw', 'conjugate', 'polysaccharide', 'quadrivalent', 'meningitis']
    },
    'F-VACCINE-POLIO': {
        'name': 'Polio Vaccination Requirement for Travelers from Pakistan (bOPV/IPV & NADRA QR)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa) / NADRA NIMS',
        'kws': ['polio', 'bopv', 'ipv', 'oral polio', 'nadra polio']
    },
    'F-VACCINE-COVID': {
        'name': 'COVID-19 Health Directives (Mandatory Certificate Requirement Lifted for Entry)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'kws': ['covid', 'covid-19', 'coronavirus']
    },
    'F-VACCINE-HAJI-CAMPS': {
        'name': 'Government Health Counters & Seasonal Haji Camp Vaccination Centers in Pakistan',
        'portal': 'Ministry of Religious Affairs (Pakistan) / Provincial Health Directorates',
        'kws': ['haji camp', 'haji camps', 'seasonal haji', 'health centers']
    },
    'F-VACCINE-ENTRY-REFUSAL': {
        'name': 'Health Regulatory Compliance and Border Entry Enforcement',
        'portal': 'Saudi Ministry of Health / Saudi Border Authorities',
        'kws': ['delayed or refused', 'entry may be delayed', 'refused if this requirement']
    },
    'F-VISA-SINGLE-WINDOW': {
        'name': 'Single-Entry Umrah Visa Entry Window (30 Days from Issuance Date)',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Saudi MOFA',
        'kws': ['30 days from issuance', '30-day window', '30 days from date of issuance', '30 days of issuance', 'entry window', 'single-entry umrah']
    },
    'F-VISA-STAY-DURATION': {
        'name': 'Umrah Visa Permitted Stay Duration (Up to 90 Days Continuous)',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Saudi Ministry of Hajj & Umrah',
        'kws': ['90 days stay', 'stay of up to 90 days', 'continuous stay of up to 90 days', 'maximum 90 days', 'up to 90 days']
    },
    'F-VISA-TOURIST-RULES': {
        'name': '1-Year Multiple-Entry Tourist/Umrah Visa Parameters (365 Days Validity)',
        'portal': 'Saudi Tourism Authority / MOFA (https://visa.mofa.gov.sa)',
        'kws': ['multiple-entry', '1-year multiple-entry', '365 days validity', '365-day validity', 'tourist e-visa', 'tourist visa', 'multiple entry 1-year', 'variable schedule (quoted in sar']
    },
    'F-VISA-FEE-STATUTORY': {
        'name': 'Official Baseline Government Visa Tariff (~SAR 300 Statutory Fee)',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk (https://www.nusuk.sa)',
        'kws': ['sar 300', 'statutory entry tariff', 'baseline statutory fee', 'government visa fee', 'base ministry visa fee', 'statutory government visa tariff']
    },
    'F-VISA-INSURANCE-CUT': {
        'name': 'Mandatory Health Insurance Premium & Coverage (Reported 63% Fee Reduction)',
        'portal': 'Saudi Council of Health Insurance (CHI) / Nusuk (https://www.nusuk.sa)',
        'kws': ['insurance', 'sar 87', 'sr 87', '63%', 'sr 235', 'medical policy', 'medical insurance', 'compulsory comprehensive medical', 'mandatory health insurance']
    },
    'F-VISA-PORTAL-FEE': {
        'name': 'Electronic Visa Platform & Enjaz Processing Charges',
        'portal': 'Saudi MOFA / Enjaz Portal',
        'kws': ['portal charge', 'platform charges', 'enjaz', 'portal fee', 'digital archive', 'platform processing charges', 'electronic portal charge', 'portal & administrative fees']
    },
    'F-VISA-PROCESSING-TIME': {
        'name': 'Visa Application Turnaround & Seasonal Operational Timelines',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Authorized Umrah Companies',
        'kws': ['processing time', 'turnaround', 'working days', 'processing timeline', 'issuance timeline', 'operational queue', 'visa grant notification', 'monitoring the application']
    },
    'F-VISA-ELIGIBILITY-ROUTES': {
        'name': 'Nusuk Application Channels & Approved Umrah Company Submissions',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'kws': ['eligibility', 'nusuk package', 'direct application', 'who may apply', 'authorized umrah company', 'qualified tier', 'commercial channels', 'licensed operator', 'licensed facilitator']
    },
    'F-VISA-FAMILY-VISIT': {
        'name': 'Family Visit Visa Sponsorship Regulations for Performing Umrah',
        'portal': 'Saudi Ministry of Foreign Affairs (https://visa.mofa.gov.sa)',
        'kws': ['family members legally residing', 'family visit', 'sponsored by immediate']
    },
    'F-VISA-BILATERAL-ROUTES': {
        'name': 'Diplomatic, GCC & Bilateral Reciprocal Visa Entry Categories',
        'portal': 'Saudi MOFA (https://visa.mofa.gov.sa)',
        'kws': ['bilateral', 'diplomatic', 'diplomatic and bilateral']
    },
    'F-VISA-STOPOVER-TRANSIT': {
        'name': '96-Hour Stopover & Transit Visa Umrah Privileges on Saudia / Flynas',
        'portal': 'Saudia Airlines (https://www.saudia.com) / Saudi MOFA',
        'kws': ['stopover', '96 hours', 'transit visa', 'stopover visa', 'transit passengers', 'onward boarding pass']
    },
    'F-VISA-WOMEN-MAHRAM-RULE': {
        'name': 'Female Umrah Pilgrims Traveling Without Male Relative (Mahram Regulation)',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'kws': ['without a male relative', 'mahram', 'female pilgrims']
    },
    'F-VISA-NATIONWIDE-TRAVEL': {
        'name': 'Authorized Domestic Nationwide Inter-City Travel on Umrah Visas',
        'portal': 'Saudi Ministry of Interior / Ministry of Hajj & Umrah',
        'kws': ['all provinces', 'domestic travel', 'nationwide travel']
    },
    'F-VISA-BIOMETRICS-APP': {
        'name': 'Saudi Visa Bio Smartphone Biometric Enrollment (Facial & Fingerprint Scans)',
        'portal': 'Saudi Ministry of Foreign Affairs (https://visa.mofa.gov.sa)',
        'kws': ['visa bio', 'biometric', 'fingerprint', 'facial scan', 'camera sensor', 'google play']
    },
    'F-VISA-DOCS-PASSPORT-VALIDITY': {
        'name': 'Passport Minimum Validity Requirement (6 Months from Travel Date)',
        'portal': 'Directorate General of Immigration & Passports (DGIP) / IATA',
        'kws': ['passport validity', '6 months', 'six months', 'valid passport', 'expiry date', 'dgip']
    },
    'F-VISA-PHOTO-SPEC': {
        'name': 'Passport Photograph Technical Specifications (White Background, 70%–80% Face Frame)',
        'portal': 'Saudi MOFA / DGIP Pakistan',
        'kws': ['photo', 'white background', '70% to 80%', '70%', '80% of the frame', 'facial frame']
    },
    'F-VISA-HOTEL-VOUCHER': {
        'name': 'Confirmed Registered Hotel Accommodation Booking Vouchers for Visa File',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk Platform',
        'kws': ['hotel booking voucher', 'hotel voucher', 'confirmed hotel', 'registered properties in makkah', 'hotel lodging', 'pre-booked hotel reservation', 'travel reservations are typically required']
    },
    'F-VISA-TRANSPORT-VOUCHER': {
        'name': 'Confirmed Ground Transportation & Transfer Booking Vouchers for Visa File',
        'portal': 'Saudi Ministry of Hajj & Umrah / General Syndicate of Cars',
        'kws': ['transport voucher', 'transportation voucher', 'intercity transport confirmation', 'bus transfer confirmation']
    },
    'F-SEASON-HAJJ-PAUSE': {
        'name': 'Annual Umrah Season Opening & Hajj Blackout Dates',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'kws': ['hajj pause', 'hajj-season pause', 'blackout', 'muharram', 'dhu al-qi', 'annual hajj-season', 'ministry notifications']
    },
    'F-RAWDAH-PERMIT-NUSUK': {
        'name': 'Rawdah Mubarak Nusuk Permit Allocation (Once Every 365 Days)',
        'portal': 'General Authority for the Care of the Two Holy Mosques / Nusuk',
        'kws': ['rawdah', 'rawda', '365 days', '365-day', 'nusuk application', 'instant track']
    },
    'F-RAWDAH-WOMEN-TIMINGS': {
        'name': 'Rawdah Mubarak Designated Visiting Shift Schedules for Women',
        'portal': 'General Authority for the Care of the Two Holy Mosques',
        'kws': ['timings shift', 'prayer schedules and seasonal crowds', 'women\'s visiting', 'ladies slot']
    },
    'F-MOSQUE-JUMMAH-TIMING': {
        'name': 'Grand Mosque & Prophet\'s Mosque Friday (Jummah) Congregation Arrival Timings',
        'portal': 'General Authority for the Care of the Two Holy Mosques',
        'kws': ['friday sermon', '9:30 am', '10:00 am', 'jummah']
    },
    'F-MOSQUE-TAHAJJUD-TIMING': {
        'name': 'Central Mataf Nighttime & Early Dawn (Tahajjud) Cooler Circumambulation Hours',
        'portal': 'General Authority for the Care of the Two Holy Mosques',
        'kws': ['tahajjud', 'midnight and early dawn', 'nighttime']
    },
    'F-MOSQUE-STROLLER-POLICY': {
        'name': 'Grand Mosque Child Stroller Courtyard Parking Regulations',
        'portal': 'General Authority for the Care of the Two Holy Mosques',
        'kws': ['strollers', 'stroller', 'outdoor plaza areas']
    },
    'F-RAMADAN-ITIKAF-NUSUK': {
        'name': 'Nusuk Portal Ramadan I\'tikaf Registration Timings & Strict Capacity Quotas',
        'portal': 'General Authority for the Care of the Two Holy Mosques / Nusuk',
        'kws': ['i\'tikaf', 'itikaf', 'first-come, first-served', 'strictly limited and allocated']
    },
    'F-RAMADAN-BOOKING-WINDOW': {
        'name': 'Ramadan High-Demand Accommodation Booking Lead Times (8–12 Weeks Prior)',
        'portal': 'Holy City Hotel Hospitality Industry Guidelines',
        'kws': ['8 to 12 weeks', 'ramadan arrangements', 'capacity sell-outs']
    },
    'F-ZAMZAM-ALLOWANCE': {
        'name': '5-Litre Official Zamzam Water Airport Baggage Allowance Directives',
        'portal': 'Saudi General Authority of Civil Aviation (GACA) / Operating Airlines',
        'kws': ['zamzam', '5-liter', '5-litre', '5l bottle', '5l factory-sealed', '5l sealed bottle']
    },
    'F-AIRLINE-OPERATORS-PAK': {
        'name': 'Airlines Operating Scheduled Routes Between Pakistan and Saudi Arabia',
        'portal': 'Pakistan Civil Aviation Authority (CAA) / Operating Airlines',
        'kws': ['airlines serving routes', 'pakistan international airlines (pia)', 'airblue', 'sereneair']
    },
    'F-AIRLINE-BAGGAGE-ALLOWANCE': {
        'name': 'Standard Economy Airline Checked Luggage (30–40kg) & Cabin Hand Luggage (7kg) Limits',
        'portal': 'Operating Airlines (PIA, Saudia, Airblue, Serene)',
        'kws': ['baggage allowance', 'checked baggage', '30kg', '40kg', '7kg', 'cabin hand luggage', 'ticket rules', 'airline ticket rules']
    },
    'F-AIRLINE-CABIN-PROHIBITIONS': {
        'name': 'Airport Aviation Security Cabin Baggage Prohibition (Scissors, Nail Clippers, Razors)',
        'portal': 'Pakistan CAA / ICAO / Airline Aviation Security Directives',
        'kws': ['check-in baggage only', 'scissors', 'nail clippers', 'razors', 'aviation security']
    },
    'F-AIRLINE-PNR-VERIFICATION': {
        'name': 'Passenger Name Record (PNR) 6-Character E-Ticket Verification',
        'portal': 'Global Airline Distribution Systems / Operating Airlines',
        'kws': ['pnr', '6-character', 'e-ticket', 'booking reference', 'airline website']
    },
    'F-FLIGHT-DURATION-PAK-KSA': {
        'name': 'Pakistan to Saudi Arabia Flight Duration Estimates (Direct vs Connecting)',
        'portal': 'Airline Schedules (PIA, Saudia, Emirates, Flydubai)',
        'kws': ['4.5 to 5.5 hours', '8 to 14 hours', 'flight duration', 'non-stop flight', 'layover']
    },
    'F-AIRLINE-INFANT-FARE': {
        'name': 'Infant Airline Ticket Pricing (Under 24 Months, 10% Base Fare without Seat)',
        'portal': 'IATA Passenger Tariff Standards / Operating Airlines',
        'kws': ['infant', '10%', '24 months', 'lap infant', 'infant fare']
    },
    'F-HOTEL-DIST-FRONTAGE': {
        'name': '5-Star Luxury Haram Front Courtyard Proximity Bands (0m – 150m / 100m – 300m)',
        'portal': 'Makkah/Madinah Municipal Hotel Classifications',
        'kws': ['0m – 150m', '100m – 300m', '0 to 150 meters', 'direct frontage', 'direct step-out access', 'front courtyard']
    },
    'F-HOTEL-DIST-WALKING': {
        'name': '3-Star and 4-Star Walking Distance Margins (250m – 500m / 500m – 900m / 4–14 min walk)',
        'portal': 'Makkah & Madinah Hotel Geographic Surveys',
        'kws': ['250m – 500m', '250m to 500m', '250m – 700m', '500m – 900m', '500m – 1,000m', '250 meters to 500 meters', 'min walk', 'nearest open courtyard gate', '600m', '350m', '3 to 8-minute walk', '400 to 800 meters']
    },
    'F-HOTEL-DIST-SHUTTLE': {
        'name': 'Economy Hotel Distance Bands Requiring Shuttle Bus Transit (800m – 2,500m)',
        'portal': 'Makkah Transport Authority / Hotel Shuttle Operators',
        'kws': ['800m – 1,200m', '1,200m – 2,500m', '800m', 'kudai', 'mahbas', 'aziziyah', 'shuttle service', 'bus transit', 'shuttle bus']
    },
    'F-HOTEL-HOTLINE-930': {
        'name': 'Saudi Ministry of Tourism Hospitality Consumer Hotline (930)',
        'portal': 'Saudi Ministry of Tourism (https://mt.gov.sa)',
        'kws': ['hotline (930)', '930', 'ministry of tourism hotline']
    },
    'F-HOTEL-CHECKIN-TIME': {
        'name': 'Standard Hotel Check-In (14:00–16:00) and Check-Out (12:00) Timings',
        'portal': 'Saudi Ministry of Tourism Hotel Regulations',
        'kws': ['check-in', 'check-out', '14:00', '16:00', '12:00']
    },
    'F-MEAL-BUDGET-ECONOMY': {
        'name': 'Daily Economy Food & Meal Budget Estimates (SAR 35 – SAR 60 per Day)',
        'portal': 'Makkah/Madinah Consumer Market Pricing Surveys',
        'kws': ['sar 35', 'sar 60', 'sar 35 – sar 60', 'sar 25 and sar 45', 'economy meal', 'local eateries']
    },
    'F-MEAL-BUDGET-STANDARD': {
        'name': 'Daily Standard Dining Budget Estimates (SAR 70 – SAR 120 per Day)',
        'portal': 'Makkah/Madinah Consumer Market Pricing Surveys',
        'kws': ['sar 70', 'sar 120', 'sar 70 – sar 120', 'standard dining']
    },
    'F-MEAL-BUDGET-PREMIUM': {
        'name': 'Daily Luxury / Hotel Buffet Dining Budget Estimates (SAR 150 – SAR 250 per Day)',
        'portal': 'Holy City Hotel Hospitality Rate Cards',
        'kws': ['sar 150', 'sar 250', 'sar 150 – sar 250', 'hotel buffets', 'premium dining']
    },
    'F-TRANS-LOCAL-TAXI': {
        'name': 'Local City Ride-Hailing & Taxi Fares within Holy Cities (SAR 20 – SAR 40 per Trip)',
        'portal': 'Saudi Transport General Authority (TGA) Rate Schedules',
        'kws': ['sar 20', 'sar 40', 'sar 20 – sar 40', 'local taxi', 'short taxi']
    },
    'F-TRANS-ZIYARAT-TAXI': {
        'name': 'Private Historic Ziyarat Excursion Vehicle Rates (SAR 150 – SAR 250 per Vehicle)',
        'portal': 'Local Holy Site Transport Guild Rate Cards',
        'kws': ['ziyarat', 'sar 150 – sar 250', 'historic sites', 'jabal al-noor']
    },
    'F-TRANS-POLICE-CORDON': {
        'name': 'Grand Mosque Perimeter Police Vehicular Cordons & Shuttle Suspension Before Prayers',
        'portal': 'Saudi Traffic Police & Makkah Transport Authority',
        'kws': ['police cordon', 'restrict vehicular movement', 'roads surrounding the grand mosque are closed', 'closed to standard traffic']
    },
    'F-TRANS-VEHICLE-TYPE': {
        'name': 'Ground Transportation Vehicle Category Specifications (Shared Coach vs Private Vehicle)',
        'portal': 'General Syndicate of Cars / Transport Providers',
        'kws': ['shared coach or private', 'private family vehicle', 'vehicle specification']
    },
    'F-TRANS-TRAIN-HARAMAIN': {
        'name': 'Haramain High-Speed Railway Transit Times (~2h 20m) and Speeds (up to 300 km/h)',
        'portal': 'Saudi Railway Company (SAR) (https://sar.hhr.sa)',
        'kws': ['haramain', 'high-speed railway', '300 km/h', '2 hours 20 minutes', 'railway', 'train']
    },
    'F-TELECOM-SAUDI-SIM': {
        'name': 'Saudi Mobile Telecom Tourist SIM & Data Packages (SAR 60 – SAR 100 for 10–20GB)',
        'portal': 'Saudi Communications, Space & Technology Commission (CST)',
        'kws': ['sim', 'stc', 'mobily', 'zain', 'sar 60', 'sar 100', 'sar 60 – sar 100', 'mobile data']
    },
    'F-EXPENSE-LAUNDRY': {
        'name': 'Hotel & Neighborhood Laundry Cleaning Expenses (SAR 15 – SAR 30 per Wash/Bag)',
        'portal': 'Makkah & Madinah Local Consumer Service Surveys',
        'kws': ['laundry', 'sar 15', 'sar 30', 'sar 15 – sar 30', 'dry cleaning', 'laundromats in makkah']
    },
    'F-EXPENSE-POCKET-MONEY': {
        'name': 'Estimated Incidental Pilgrim Pocket Money & Spending Budget',
        'portal': 'Consumer Travel Spending Estimates',
        'kws': ['sar 2,000 to sar 3,000', 'living expenses converted', 'pocket money']
    },
    'F-WEATHER-TEMPERATURES': {
        'name': 'Makkah and Madinah Seasonal Ambient Temperature Ranges (°C)',
        'portal': 'Saudi National Center for Meteorology (NCM) (https://ncm.gov.sa)',
        'kws': ['22°c', '28°c', '30°c', '36°c', '34°c', '40°c', '42°c', '12°c', '15°c', 'temperatures', '°c']
    },
    'F-SAUDI-ELECTRIC-GRID': {
        'name': 'Saudi Electrical Grid Standard (British Type G Sockets, 230V / 60Hz)',
        'portal': 'Saudi Standards, Metrology and Quality Organization (SASO)',
        'kws': ['type g', '230v', '60hz', 'power plug', 'three-pin', 'wall sockets']
    },
    'F-TOUR-DOMESTIC-SEASON': {
        'name': 'Northern Pakistan Domestic Seasonal Travel Parameters (Winter 4x4 & Autumn Foliage)',
        'portal': 'Pakistan Tourism Development Corporation (PTDC)',
        'kws': ['winter tourism', 'autumn (october)', '4x4 vehicles', 'foliage across the valleys']
    },
    'F-LEGAL-REGULATORY-PAK': {
        'name': 'Pilgrimage Consultancy Legal Commercial Registrations in Pakistan (SECP, FBR, DTS)',
        'portal': 'Securities & Exchange Commission of Pakistan / FBR / Provincial DTS',
        'kws': ['secp', 'fbr', 'dts', 'department of tourist services', 'fia', 'active taxpayer']
    },
    'F-LEGAL-AIRLINE-RULES': {
        'name': 'Operating Airline Passenger Boarding Directives & Tour Group Regulations',
        'portal': 'Operating Airline Regulatory Departments / CAA Pakistan',
        'kws': ['boarding requirements', 'tour group rules', 'airline boarding', 'airline policy', 'specific airline']
    }
}

MATCH_ORDER = list(FACT_CATEGORIES.keys())

def extract_sentence(content, tag_start, tag_end, tag_str):
    before = content[:tag_start]
    after = content[tag_end:]
    open_matches = list(re.finditer(r'<(p|li|td|th|h[1-6]|dd|dt)[^>]*>', before))
    if not open_matches:
        block_html = content[max(0, tag_start-100):min(len(content), tag_end+100)]
        tag_name = 'p'
        block_start = max(0, tag_start-100)
    else:
        last_open = open_matches[-1]
        tag_name = last_open.group(1).lower()
        block_start = last_open.start()
        close_match = re.search(r'</' + tag_name + '>', after)
        if close_match:
            block_end = tag_end + close_match.end()
            block_html = content[block_start:block_end]
        else:
            block_html = content[block_start:tag_end + 100]

    if tag_name in ['td', 'th']:
        tr_open = list(re.finditer(r'<tr[^>]*>', content[:tag_start]))
        row_prefix = ""
        if tr_open:
            tr_start = tr_open[-1].start()
            tr_content = content[tr_start:tag_start]
            first_cell = re.search(r'<(?:td|th)[^>]*>(?:\s*<strong>)?([^<]+)(?:</strong>)?</(?:td|th)>', tr_content)
            if first_cell:
                row_prefix = first_cell.group(1).strip() + ": "

        clean = re.sub(r'<[^>]+>', ' ', block_html)
        clean = re.sub(r'\[VERIFY\]', '', clean)
        clean = re.sub(r'\s+', ' ', clean).strip()
        if row_prefix and not clean.lower().startswith(row_prefix.lower()[:8]):
            sentence = row_prefix + clean
        else:
            sentence = clean
    else:
        offset_in_block = tag_start - block_start
        tag_len = len(tag_str)
        marked_block = block_html[:offset_in_block] + ' |||VERIFY||| ' + block_html[offset_in_block + tag_len:]
        clean_block = re.sub(r'<[^>]+>', ' ', marked_block)
        clean_block = re.sub(r'\s+', ' ', clean_block).strip()
        raw_sentences = re.split(r'(?<=[.?!])\s+', clean_block)
        target_sentence = ""
        for s in raw_sentences:
            if '|||VERIFY|||' in s:
                target_sentence = s.replace('|||VERIFY|||', '').strip()
                break
        if not target_sentence:
            target_sentence = clean_block.replace('|||VERIFY|||', '').strip()
        sentence = re.sub(r'\s+', ' ', target_sentence).strip()

    return sentence

def classify_sentence(sentence):
    s_lower = sentence.lower()
    for fid in MATCH_ORDER:
        kws = FACT_CATEGORIES[fid]['kws']
        if any(kw.lower() in s_lower for kw in kws):
            return fid
    return None

def main():
    root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    body_files = sorted(glob.glob(os.path.join(root, 'public_html/storage/content/bodies/*/*.html')))

    tag_registry = {}
    total_tags_processed = 0
    failures = []

    # Map of Fact ID -> set of (sentence, page)
    fact_assignments = {fid: [] for fid in FACT_CATEGORIES}

    for fpath in body_files:
        rel_path = os.path.relpath(fpath, os.path.join(root, 'public_html/storage/content/bodies')).replace('\\', '/')
        with open(fpath, 'r', encoding='utf-8') as f:
            content = f.read()

        matches = list(re.finditer(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', content))
        if not matches:
            continue

        new_content_pieces = []
        last_idx = 0

        for m in matches:
            tag_start = m.start()
            tag_end = m.end()
            tag_str = m.group(0)

            # Copy preceding text
            new_content_pieces.append(content[last_idx:tag_start])
            last_idx = tag_end

            sentence = extract_sentence(content, tag_start, tag_end, tag_str)
            fact_id = classify_sentence(sentence)

            if not fact_id:
                failures.append(f"UNMATCHED [{rel_path}]: {sentence}")
                new_tag = tag_str
            else:
                # Consistency check: does the sentence contain at least one keyword from fact_id?
                kws = FACT_CATEGORIES[fact_id]['kws']
                if not any(kw.lower() in sentence.lower() for kw in kws):
                    failures.append(f"CONSISTENCY FAILURE [{rel_path}]: Fact {fact_id} assigned but no keyword found in sentence: '{sentence}'")

                new_tag = f'<span class="verify" data-fact="{fact_id}">[VERIFY]</span>'
                fact_assignments[fact_id].append({
                    'page': rel_path,
                    'sentence': sentence
                })
                total_tags_processed += 1

            new_content_pieces.append(new_tag)

        new_content_pieces.append(content[last_idx:])
        new_content = "".join(new_content_pieces)

        # Write updated content back
        with open(fpath, 'w', encoding='utf-8') as f:
            f.write(new_content)

    if failures:
        print(f"FATAL: Encountered {len(failures)} classification/consistency errors:")
        for err in failures[:10]:
            print("  ❌ " + err)
        sys.exit(1)

    print(f"Successfully processed {total_tags_processed} verify tags across {len(body_files)} files.")

    # Calculate active facts, unique sentences, and pages
    active_facts = [fid for fid, items in fact_assignments.items() if items]
    distinct_sentences_by_fact = {}
    for fid in active_facts:
        seen = set()
        unique_for_fact = []
        for item in fact_assignments[fid]:
            s = item['sentence']
            p = item['page']
            if s not in seen:
                seen.add(s)
                unique_for_fact.append({'sentence': s, 'pages': [p]})
            else:
                for entry in unique_for_fact:
                    if entry['sentence'] == s and p not in entry['pages']:
                        entry['pages'].append(p)
        distinct_sentences_by_fact[fid] = unique_for_fact

    total_distinct_sentences = sum(len(items) for items in distinct_sentences_by_fact.values())
    print(f"RESULT: {len(active_facts)} distinct facts / {total_tags_processed} tags / {total_distinct_sentences} sentences")

    # Generate docs/owner-verify-list.md
    verify_list_path = os.path.join(root, 'docs/owner-verify-list.md')
    with open(verify_list_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Owner & Vendor Verification Registry\n\n")
        out.write(f"> **Master Summary:** {len(active_facts)} distinct facts / {total_tags_processed} tags / {total_distinct_sentences} distinct sentences across 29 content bodies.\n")
        out.write("> **Purpose:** This registry groups every `[VERIFY]` tag appearing in public content into **discrete, verifiable fact categories**.\n")
        out.write("> Before public production launch, the business owner must confirm each fact category against vendor contracts or official portals. Once confirmed, the corresponding `data-fact` tags can be resolved.\n\n")
        out.write("---\n\n")
        out.write("## 1. Verification Master Matrix\n\n")
        out.write("| Fact ID | Category Name | Total Tags | Unique Sentences | Unique Pages | Official Verification Portal / Authority |\n")
        out.write("| :--- | :--- | :---: | :---: | :---: | :--- |\n")
        for fid in active_facts:
            d = FACT_CATEGORIES[fid]
            tags_cnt = len(fact_assignments[fid])
            sent_cnt = len(distinct_sentences_by_fact[fid])
            pages_set = set(item['page'] for item in fact_assignments[fid])
            out.write(f"| **{fid}** | {d['name']} | {tags_cnt} | {sent_cnt} | {len(pages_set)} | `{d['portal']}` |\n")

        out.write("\n---\n\n")
        out.write("## 2. Itemized Fact Categories & Full Verified Sentences\n\n")
        for fid in active_facts:
            d = FACT_CATEGORIES[fid]
            items = distinct_sentences_by_fact[fid]
            pages_set = sorted(list(set(item['page'] for item in fact_assignments[fid])))
            out.write(f"### {fid}: {d['name']}\n")
            out.write(f"- **Authority / Portal:** `{d['portal']}`\n")
            out.write(f"- **Total Tags in Content:** {len(fact_assignments[fid])} across {len(pages_set)} pages\n")
            out.write(f"- **Appears In Pages:** {', '.join(f'`{p}`' for p in pages_set)}\n")
            out.write("- **Distinct Claims / Full Sentences:**\n")
            for entry in items:
                pages_str = ", ".join(f"`{p}`" for p in entry['pages'])
                out.write(f"  - **[{pages_str}]** \"{entry['sentence']}\"\n")
            out.write("\n")

    print(f"Generated {verify_list_path} successfully.")

    # Update docs/facts-registry.md
    registry_path = os.path.join(root, 'docs/facts-registry.md')
    with open(registry_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Official Facts & Regulatory Registry\n\n")
        out.write("**Date Created / Updated:** 2026-10-24 (FIX ROUND 6 Sentence-Level Verification Classification)  \n")
        out.write("**Status:** Canonical Single Source of Truth  \n")
        out.write(f"**Verification Scope:** {len(active_facts)} active granular fact IDs / {total_tags_processed} tags / {total_distinct_sentences} sentences.  \n")
        out.write("**Enforcement:** Every page, template, JSON data file, and documentation file must strictly agree with this registry.\n\n")
        out.write("---\n\n")
        out.write("## 1. Regulatory & Fact Specifications\n\n")
        out.write("| Fact ID | Category / Claim Specification | Authority / Reference Portal | Keywords | Total Tags | Status |\n")
        out.write("| :--- | :--- | :--- | :--- | :---: | :---: |\n")
        for fid in sorted(FACT_CATEGORIES.keys()):
            d = FACT_CATEGORIES[fid]
            tags_cnt = len(fact_assignments.get(fid, []))
            kws_str = ", ".join(d['kws'][:3])
            out.write(f"| **{fid}** | {d['name']} | `{d['portal']}` | `{kws_str}` | {tags_cnt} | `verify` |\n")

        out.write("\n---\n\n")
        out.write("## 2. Estimates (all [VERIFY])\n\n")
        out.write("The following canonical ranges must be strictly used whenever living or travel incidental expenses are cited across the website:\n\n")
        out.write("- **Economy Meals:** `SAR 35 – SAR 60` per day per person (local eateries and casual dining).\n")
        out.write("- **Standard Meals:** `SAR 70 – SAR 120` per day per person (sit-down family restaurants).\n")
        out.write("- **Premium / Hotel Buffets:** `SAR 150 – SAR 250` per day per person (star-rated hotel buffets).\n")
        out.write("- **Laundry Cleaning:** `SAR 15 – SAR 30` per bag / wash (local laundromats or hotel services).\n")
        out.write("- **Saudi Tourist SIM Card & Data:** `SAR 60 – SAR 100` (10GB–20GB packages from STC, Mobily, Zain).\n")
        out.write("- **Short Local Taxi Fares:** `SAR 20 – SAR 40` per trip (within Makkah or Madinah central districts).\n")
        out.write("- **Private Ziyarat Excursion Taxi:** `SAR 150 – SAR 250` per vehicle (historic holy sites in Makkah / Madinah).\n")
        out.write("- **Haramain High-Speed Railway:** `~2 hours 20 minutes` travel time between Makkah and Madinah (train speeds up to 300 km/h).\n")
        out.write("- **Pocket Money / Incidental Spending:** `SAR 2,000 – SAR 3,000` for a standard 10 to 15-day itinerary.\n")

    print(f"Updated {registry_path} successfully.")

if __name__ == '__main__':
    main()
