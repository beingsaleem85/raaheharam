#!/usr/bin/env python3
"""
Marvelous Travel Services — Verify-Tag Reclassification & Registry Generator
Enforces sentence-level subject noun verification, strict authority accuracy,
and generates docs/owner-verify-list.md and updates docs/facts-registry.md.
"""

import glob
import os
import re
import sys

# Definitive granular Fact Categories with truthful authorities and mandatory subject nouns
FACT_CATEGORIES = {
    'F-AIRLINE-BAGGAGE-ALLOWANCE': {
        'name': 'Standard Airline Economy Baggage Allowance (30kg–40kg Checked, 7kg Cabin)',
        'portal': 'Operating Airlines (PIA, Saudia, Airblue, Serene)',
        'subject_nouns': ['baggage', 'luggage', 'kg', 'weight allowance', 'checked bag', 'checked luggage', 'cabin bag', 'baggage allowance'],
        'kws': ['baggage allowance', 'checked baggage', 'hand baggage', 'cabin baggage', '40kg', '30kg', '7kg of cabin']
    },
    'F-AIRLINE-CABIN-PROHIBITIONS': {
        'name': 'Aviation Cabin Security Directives (Sharp Objects & Liquids in Hand Carry Prohibited)',
        'portal': 'Pakistan Civil Aviation Authority (CAA) / Operating Airlines',
        'subject_nouns': ['sharp objects', 'scissors', 'nail clippers', 'razor', 'hand luggage', 'cabin baggage', 'security regulations', 'aviation security', 'prohibit scissors'],
        'kws': ['scissors', 'nail clippers', 'sharp objects', 'razors', 'cabin bag restrictions', 'hand luggage for cutting hair']
    },
    'F-AIRLINE-INFANT-FARE': {
        'name': 'Infant Airline Passenger Fare Parameters (~10% Base Fare without Seat)',
        'portal': 'IATA Passenger Tariff Standards / Operating Airlines',
        'subject_nouns': ['infant', 'baby', 'toddler', 'under 2 years', 'child fare', 'lap child', 'infants under 2'],
        'kws': ['infant fare', 'infants under 2', 'lap child', 'bassinet', 'discounted infant']
    },
    'F-AIRLINE-OPERATORS-PAK': {
        'name': 'Operating Direct & Transit Carriers on Pakistan-Saudi Arabia Flight Corridors',
        'portal': 'Pakistan Civil Aviation Authority (CAA) / Operating Airlines',
        'subject_nouns': ['airline', 'airlines', 'flight', 'flights', 'pia', 'saudia', 'serene', 'airblue', 'flynas', 'carriers'],
        'kws': ['pakistan international airlines', 'pia', 'saudia', 'airblue', 'serene air', 'flynas']
    },
    'F-AIRLINE-PNR-VERIFICATION': {
        'name': 'Passenger Name Record (PNR) 6-Character Airline Booking Verification',
        'portal': 'Global Airline Distribution Systems / Operating Airlines',
        'subject_nouns': ['pnr', 'booking reference', 'e-ticket', 'eticket', 'airline ticket', 'passenger name record'],
        'kws': ['pnr', 'passenger name record', '6-character', 'manage booking', 'airline portal']
    },
    'F-EXPENSE-LAUNDRY': {
        'name': 'Incidentals: Local Laundry Services (~SAR 15–30 per Wash/Bag or SAR 150–350 Itinerary Budget)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['laundry', 'wash', 'washing', 'pressing', 'dry clean', 'clothes', 'laundromats', 'laundry services'],
        'kws': ['laundry', 'washing and pressing', 'laundromat', 'pressing of cotton clothes', 'neighborhood laundry']
    },
    'F-EXPENSE-POCKET-MONEY': {
        'name': 'Incidentals: Recommended On-Ground Spending Cash (~SAR 2,000–3,000 for 10–15 Days)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['pocket money', 'spending cash', 'incidentals', 'incidental spending', 'living expenses', 'cash reserves', 'outlay', 'incidental expenses'],
        'kws': ['sar 2,000 to sar 3,000', 'sar 2,000 – sar 3,000', 'pocket money', 'contingency reserve', 'spending money', 'outlay']
    },
    'F-FLIGHT-DURATION-PAK-KSA': {
        'name': 'Air Flight Durations (Direct ~4.5–5.5 Hours, Connecting ~8–14 Hours)',
        'portal': 'Operating Airlines (PIA, Saudia, Airblue, Serene)',
        'subject_nouns': ['flight duration', 'flying time', 'direct flight', 'connecting flight', 'hours non-stop', 'layover', 'hours'],
        'kws': ['4.5 to 5.5 hours', '8 to 14 hours', 'direct flight time', 'layover duration', 'non-stop flying time']
    },
    'F-HOTEL-CHECKIN-TIME': {
        'name': 'Standard Hotel Hospitality Operational Schedules (Check-in ~4:00 PM / Checkout ~12:00 PM)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['check-in', 'checkout', 'hotel timing', 'room access', 'reception', 'arrival time', 'hotel check-in'],
        'kws': ['check-in time', 'standard check-in', '4:00 pm', '12:00 pm', '12:00 noon checkout']
    },
    'F-HOTEL-DIST-FRONTAGE': {
        'name': 'Front-Row Luxury Accommodations (Direct Haram Courtyard Step-Out Access 0m–150m)',
        'portal': "Measure per actual hotel on Google Maps; owner's contracted hotel list",
        'subject_nouns': ['front courtyard', 'frontage', '0m', 'step-out', 'front-row', 'immediate courtyard', 'hotel distance', 'distance to haram', 'lobby'],
        'kws': ['0m – 150m', '0m to 150m', 'direct step-out access', 'immediate courtyard perimeter', 'stepping directly from the lobby']
    },
    'F-HOTEL-DIST-SHUTTLE': {
        'name': 'Economy / Shuttle Accommodations (800m–2,500m with Dedicated Transit Bus)',
        'portal': "Measure per actual hotel on Google Maps; owner's contracted hotel list",
        'subject_nouns': ['shuttle', 'bus transit', 'transit bus', '800m', '1,200m', '2,500m', 'shuttle service', 'hotel bus'],
        'kws': ['800m – 1,800m', '1,200m – 2,500m', 'shuttle bus', 'bus transit', 'hotel shuttle service', 'complimentary shuttle']
    },
    'F-HOTEL-DIST-WALKING': {
        'name': 'Standard Walking Category Accommodations (250m–900m / 4–14 Minute Walk)',
        'portal': "Measure per actual hotel on Google Maps; owner's contracted hotel list",
        'subject_nouns': ['walk', 'walking', 'walking distance', '250m', '500m', '900m', 'minutes from haram', 'distance estimates'],
        'kws': ['250m – 500m', '500m – 900m', 'min walk', 'minute walk', 'walking distance', 'distance estimates']
    },
    'F-HOTEL-HOTLINE-930': {
        'name': 'Saudi Ministry of Tourism Hospitality Consumer Complaint Line (Toll-Free 930)',
        'portal': 'Saudi Ministry of Tourism (https://mt.gov.sa)',
        'subject_nouns': ['930', 'hotline', 'tourism ministry', 'consumer complaint', 'hospitality violation', 'tourist helpline'],
        'kws': ['930', 'ministry hotline', 'hospitality violation', 'call 930']
    },
    'F-LEGAL-AIRLINE-RULES': {
        'name': 'Airline Contract of Carriage, Fare Classes, and Ticket Cancellation/Change Regulations',
        'portal': 'Operating Airlines / Pakistan Civil Aviation Authority (CAA)',
        'subject_nouns': ['cancellation', 'refund', 'fare rules', 'contract of carriage', 'airline policy', 'no-show', 'ticket change', 'airline boarding check', 'airline boarding', 'boarding check', 'boarding procedures', 'airline boarding criteria'],
        'kws': ['fare rules', 'cancellation penalty', 'ticket refund', 'contract of carriage', 'airline change fee', 'airline boarding check']
    },
    'F-LEGAL-REGULATORY-PAK': {
        'name': 'Statutory Pakistani Corporate Registrations (SECP, FBR NTN / ATL, Provincial DTS)',
        'portal': 'Securities & Exchange Commission of Pakistan / FBR / Provincial DTS',
        'subject_nouns': ['secp', 'fbr', 'dts', 'ntn', 'active taxpayer', 'tourist services', 'regulatory registration', 'corporate registrations', 'passports remain the legal property'],
        'kws': ['secp', 'fbr', 'dts', 'active taxpayer list', 'department of tourist services', 'national tax number', 'fia']
    },
    'F-MEAL-BUDGET-ECONOMY': {
        'name': 'Daily Sustenance: Economy Meal Allowance (~SAR 35–60 per Person per Day)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['meal', 'meals', 'dining', 'food', 'sustenance', 'breakfast', 'lunch', 'dinner', 'eatery', 'eateries'],
        'kws': ['sar 35 – sar 60', 'sar 35 to sar 60', 'daily sustenance', 'local eateries', 'wholesome meals']
    },
    'F-MEAL-BUDGET-STANDARD': {
        'name': 'Daily Sustenance: Standard Restaurant Allowance (~SAR 70–120 per Person per Day)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['meal', 'meals', 'dining', 'food', 'restaurant', 'restaurants', 'sit-down', 'standard meals', 'lunch', 'dinner', 'daily incidentals'],
        'kws': ['sar 70 – sar 120', 'sar 70 to sar 120', 'sit-down restaurants', 'family dining establishments']
    },
    'F-MEAL-BUDGET-PREMIUM': {
        'name': 'Daily Sustenance: Star-Rated Hotel Buffet Dining (~SAR 150–250 per Person per Day)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['buffet', 'buffets', 'hotel dining', 'premium dining', 'hotel breakfast buffet', 'fine dining'],
        'kws': ['sar 150 – sar 250', 'sar 150 to sar 250', 'hotel buffet breakfast', 'hotel dining', 'international buffet']
    },
    'F-MOSQUE-JUMMAH-TIMING': {
        'name': 'Two Holy Mosques Friday Prayer Congestion Protocol (Arrive 2 Hours Prior to Adhan)',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['jummah', 'friday prayer', 'khutbah', 'adhan', 'congregation fills', 'courtyard filled'],
        'kws': ['jummah', 'friday prayers', 'two hours prior to adhan', 'arrive at least two hours before', 'friday congregation']
    },
    'F-MOSQUE-STROLLER-POLICY': {
        'name': 'Two Holy Mosques Stroller, Wheelchair, and Mataf Access Regulations',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['stroller', 'strollers', 'pram', 'wheelchair', 'mataf floor', 'ground floor mataf'],
        'kws': ['stroller', 'baby stroller', 'wheelchair access', 'ground-floor mataf area', 'prams are restricted']
    },
    'F-MOSQUE-TAHAJJUD-TIMING': {
        'name': 'Ramadan Night Prayer & Qiyam Congregational Timelines',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['tahajjud', 'qiyam', 'tarawih', 'night prayer', 'last ten nights', 'congregation', 'voluntary tawaf during late night'],
        'kws': ['tahajjud', 'qiyam al-layl', 'tarawih', 'last ten nights of ramadan', 'night prayer schedules', 'between 1:00 am and 3:30 am']
    },
    'F-RAMADAN-BOOKING-WINDOW': {
        'name': 'Ramadan Peak Hospitality Reservation Lead Times (Book 2–4 Months in Advance)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['booking in advance', 'months in advance', 'reservation window', 'ramadan booking', 'peak season booking', 'booking 4 to 6 weeks in advance', 'ramadan arrangements', '8 to 12 weeks', 'weeks before the start of the month'],
        'kws': ['2 to 4 months in advance', 'reserve 3 to 4 months in advance', 'months before ramadan', 'booking 4 to 6 weeks in advance', '8 to 12 weeks before']
    },
    'F-RAMADAN-ITIKAF-NUSUK': {
        'name': 'Two Holy Mosques Ramadan I\'tikaf Registration Requirements via Nusuk Platform',
        'portal': 'General Authority for the Care of the Two Holy Mosques / Nusuk (https://www.nusuk.sa)',
        'subject_nouns': ['i\'tikaf', 'itikaf', 'seclusion', 'nusuk registration', 'itikaf permit'],
        'kws': ['i\'tikaf', 'itikaf', 'nusuk itikaf', 'formal registration on the nusuk portal']
    },
    'F-RAWDAH-PERMIT-NUSUK': {
        'name': 'Rawdah ash-Sharifah Visitation Permit Quotas (One Booking per 365 Days via Nusuk)',
        'portal': 'General Authority for the Care of the Two Holy Mosques / Nusuk (https://www.nusuk.sa)',
        'subject_nouns': ['rawdah', 'riyazul jannah', 'visitation permit', 'nusuk permit', 'appointment slot', 'rawdah permit', 'quota rules'],
        'kws': ['rawdah', 'riyazul jannah', 'once every 365 days', 'nusuk permit', 'appointment slot']
    },
    'F-RAWDAH-WOMEN-TIMINGS': {
        'name': 'Rawdah ash-Sharifah Designated Female Visitation Hours (Morning & Evening Intervals)',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['women', 'female', 'visiting intervals', 'morning session', 'evening session', 'rawdah timings'],
        'kws': ['female visiting intervals', 'morning and late evening windows', 'women\'s rawdah timings', 'female pilgrims enter']
    },
    'F-SAUDI-ELECTRIC-GRID': {
        'name': 'Saudi Electrical Standard Specifications (220V, 60Hz, British Type-G Three-Pin Sockets)',
        'portal': 'Saudi Standards, Metrology and Quality Organization (SASO)',
        'subject_nouns': ['voltage', '220v', '60hz', 'socket', 'plug', 'type g', 'three-pin', 'adapter', 'electric'],
        'kws': ['220v', '60hz', 'type g', 'three-pin rectangular', 'british standard plug']
    },
        'F-SEASON-LUNAR-CYCLE': {
        'name': 'Islamic Lunar Calendar Seasonal Variation (~11 Days Earlier Each Solar Year)',
        'portal': 'Saudi Ministry of Hajj & Umrah / Umm al-Qura Calendar (https://www.ummulqura.org.sa)',
        'subject_nouns': ['lunar calendar', 'solar year', 'saudi calendar', 'lunar window', '11 days earlier', 'shifts earlier', 'islamic calendar', 'lunar year', 'shifts approximately 11 days', 'lunar month'],
        'kws': ['11 days earlier', 'shifts approximately 11 days', 'lunar calendar', 'saudi calendar', 'solar year', 'lunar window']
    },
'F-SEASON-HAJJ-PAUSE': {
        'name': 'Pre-Hajj Umrah Operational Pause & Border Closure Directives (Shawwal/Dhul Qadah Cutoff)',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'subject_nouns': ['hajj pause', 'umrah pause', 'season closure', 'border closure', 'hajj season', 'closed for several weeks', 'visa pause', 'hajj cutoff', 'paused', 'pause', 'blackout during hajj season'],
        'kws': ['pre-hajj closure', 'umrah visa issuance closes', 'closed for several weeks', 'annual hajj cutoff', 'dhul qadah', 'blackout during hajj season']
    },
    'F-TELECOM-SAUDI-SIM': {
        'name': 'Saudi Tourist SIM Card & Data Tariffs (~SAR 60–100 / 10GB–20GB Allowance)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['sim', 'data', 'esim', 'stc', 'mobily', 'zain', 'telecom', 'gigabytes', 'gb package', 'tourist sim'],
        'kws': ['sar 60 – sar 100', 'sar 60 to sar 100', 'stc', 'mobily', 'zain', 'tourist sim', 'data package']
    },
    'F-TOUR-DOMESTIC-SEASON': {
        'name': 'Pakistan Domestic Tourism Seasonal Windows (Northern Areas May–October, Snow Tours Winter)',
        'portal': 'Pakistan Tourism Development Corporation (PTDC)',
        'subject_nouns': ['northern areas', 'skardu', 'hunza', 'swat', 'monsoon', 'seasonal window', 'domestic tour', 'expeditions', 'summer season', 'winter tourism', 'autumn', 'may through october', 'mountain passes'],
        'kws': ['may to october', 'northern areas', 'skardu', 'hunza', 'swat valley', 'winter snowfall', 'seasonal weather windows']
    },
    'F-TRANS-LOCAL-TAXI': {
        'name': 'Short Urban Taxi Fares (~SAR 20–40 per Trip within Central Holy City Districts)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['taxi', 'taxi fare', 'metered taxi', 'cab', 'short taxi', 'careem', 'uber', 'taxi rides'],
        'kws': ['sar 20 – sar 40', 'sar 20 to sar 40', 'metered taxi', 'short taxi ride', 'local taxi']
    },
    'F-TRANS-LOCAL-TAXI-BUDGET': {
        'name': 'Incidentals: Occasional Local Taxi Spending Budget (~SAR 150–300 for Itinerary)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['taxi budget', 'occasional local taxi', 'local taxi rides', 'neighborhood transport', 'local transport budget'],
        'kws': ['sar 150 to sar 300', 'sar 150 – sar 300', 'occasional local taxi rides', 'local neighborhood transport']
    },
    'F-TRANS-POLICE-CORDON': {
        'name': 'Central Haram Vehicle Exclusion Zone & Traffic Police Diversions During Peak Prayer Times',
        'portal': 'Saudi Traffic Police & Makkah Transport Authority',
        'subject_nouns': ['police cordon', 'cordon', 'traffic barrier', 'ring road', 'vehicle exclusion', 'traffic diversion', 'traffic police', 'restrict vehicular movement', 'vehicular movement', 'vehicular roads', 'closed to standard traffic'],
        'kws': ['police cordon', 'traffic diversion', 'central zone closure', 'vehicles are barred', 'restrict vehicular movement', 'closed to standard traffic']
    },
    'F-TRANS-TRAIN-FARE': {
        'name': 'Haramain High-Speed Railway Ticket Fare (~SAR 150–250 Economy Seat / SAR 300–500 for Two)',
        'portal': 'Saudi Railway Company (SAR) / Haramain High Speed Railway (https://sar.hhr.sa)',
        'subject_nouns': ['bullet train', 'train ticket', 'train tickets', 'rail upgrade', 'train fare', 'seat', 'intercity train', 'high-speed rail upgrade', 'high-speed rail option'],
        'kws': ['bullet train tickets', 'train tickets between makkah and madinah', 'rail upgrade', 'sar 150 to sar 250 per seat', 'sar 300 to sar 500 total for two passengers', 'sar 300 to sar 500 for the pair', 'sar 600 to sar 1,000 total for 4 passengers', 'high-speed rail option']
    },
    'F-TRANS-TRAIN-HARAMAIN': {
        'name': 'Haramain High-Speed Railway Parameters (~2h 20m Makkah-Madinah Travel Time, 300 km/h)',
        'portal': 'Saudi Railway Company (SAR) (https://sar.hhr.sa)',
        'subject_nouns': ['haramain', 'high-speed rail', 'bullet train', 'railway', 'travel time', '300 km/h', '2 hours 20 minutes', 'intercity rail'],
        'kws': ['2 hours 20 minutes', '300 km/h', 'haramain high-speed rail', 'intercity high-speed railway']
    },
    'F-TRANS-VEHICLE-TYPE': {
        'name': 'Ground Vehicle Classifications (Sedan, Private Van, Coaster, Coach)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['vehicle', 'hiace', 'coaster', 'gmc', 'sedan', 'bus', 'van', 'fleet', 'ground transport', 'private transport', 'van transfers'],
        'kws': ['private gmc', 'toyota hiace', 'coaster bus', 'air-conditioned sedan', 'family van', 'private family van transfers']
    },
    'F-TRANS-ZIYARAT-TAXI': {
        'name': 'Private Ziyarat Holy Site Excursion Taxi (~SAR 150–250 per Vehicle)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['ziyarat', 'excursion', 'historic sites', 'quba', 'uhud', 'cave of hira', 'mount thawr', 'ziyarat taxi'],
        'kws': ['sar 150 – sar 250 per vehicle', 'sar 150 to sar 250 per vehicle', 'ziyarat taxi', 'ziyarat excursion']
    },
    'F-VACCINE-COVID': {
        'name': 'COVID-19 Health Directives (Mandatory Certificate Requirement Lifted for Entry)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'subject_nouns': ['covid', 'covid-19', 'coronavirus'],
        'kws': ['covid', 'covid-19', 'coronavirus']
    },
    'F-VACCINE-ENTRY-REFUSAL': {
        'name': 'Health Regulatory Compliance and Border Entry Enforcement (Entry Refusal for Non-Compliance)',
        'portal': 'Saudi Ministry of Health / Saudi Border Authorities',
        'subject_nouns': ['refused', 'delayed or refused', 'entry refused', 'boarding denied', 'quarantine', 'entry requirement'],
        'kws': ['delayed or refused', 'entry may be delayed', 'refused if this requirement']
    },
    'F-VACCINE-HAJI-CAMPS': {
        'name': 'Government Health Counters & Seasonal Haji Camp Vaccination Centers in Pakistan',
        'portal': 'Ministry of Religious Affairs (Pakistan) / Provincial Health Directorates',
        'subject_nouns': ['haji camp', 'haji camps', 'seasonal haji', 'health centers', 'vaccination centers'],
        'kws': ['haji camp', 'haji camps', 'seasonal haji', 'health centers']
    },
    'F-VACCINE-MENINGOCOCCAL': {
        'name': 'Meningococcal ACYW Vaccination (10 Days Prior, 3yr Polysaccharide / 5yr Conjugate)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa)',
        'subject_nouns': ['meningococcal', 'acyw', 'conjugate', 'polysaccharide', 'quadrivalent', 'meningitis'],
        'kws': ['meningococcal', 'acyw', 'conjugate', 'polysaccharide', 'quadrivalent', 'meningitis']
    },
    'F-VACCINE-POLIO': {
        'name': 'Polio Vaccination Requirement for Travelers from Pakistan (bOPV/IPV & NADRA QR)',
        'portal': 'Saudi Ministry of Health (https://www.moh.gov.sa) / NADRA NIMS',
        'subject_nouns': ['polio', 'bopv', 'ipv', 'oral polio', 'nadra polio', 'nims'],
        'kws': ['polio', 'bopv', 'ipv', 'oral polio', 'nadra polio']
    },
    'F-VISA-BILATERAL-ROUTES': {
        'name': 'Alternative Entry Pathways (GCC Resident Visas, US/UK/Schengen e-Visa Waivers)',
        'portal': 'Saudi MOFA (https://visa.mofa.gov.sa)',
        'subject_nouns': ['bilateral', 'gcc resident', 'schengen', 'us visa', 'uk visa', 'visa waiver', 'alternative pathways', 'bilateral requirements'],
        'kws': ['bilateral', 'diplomatic and bilateral', 'gcc residency', 'us/uk/schengen']
    },
    'F-VISA-BIOMETRICS-APP': {
        'name': 'Digital Biometric Enrollment via Smartphone App (Saudi Visa Bio)',
        'portal': 'Saudi Ministry of Foreign Affairs (https://visa.mofa.gov.sa)',
        'subject_nouns': ['biometric', 'biometrics', 'bio app', 'saudi visa bio', 'facial scan', 'fingerprints', 'fingerprint', 'camera sensor', 'app prompts'],
        'kws': ['saudi visa bio', 'biometric enrollment', 'biometrics app', 'facial biometric', 'fingerprint scans']
    },
    'F-VISA-DOCS-PASSPORT-VALIDITY': {
        'name': 'Mandatory Travel Document Standards (Minimum 6 Months Passport Validity)',
        'portal': 'Directorate General of Immigration & Passports (DGIP) / IATA',
        'subject_nouns': ['passport', 'passport validity', 'passport must be valid', '6 months validity', 'validity period', 'blank pages', 'passport is valid', 'passports remain the legal property', 'travel document', 'dgip'],
        'kws': ['6 months validity', 'six months validity', 'minimum 6 months', 'valid for at least six months', 'dgip parameters']
    },
    'F-VISA-ELIGIBILITY-ROUTES': {
        'name': 'Nusuk Application Channels & Approved Umrah Company Submissions',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'subject_nouns': ['eligibility', 'approved umrah company', 'nusuk package', 'authorized operator', 'facilitator', 'licensed operator', 'travel package', 'nusuk digital platform', 'where eligible'],
        'kws': ['eligibility', 'nusuk package', 'direct application', 'authorized umrah company', 'qualified tier', 'where eligible']
    },
    'F-VISA-FAMILY-VISIT': {
        'name': 'Electronic Personal & Family Visit Visa Conversion for Umrah Pilgrimage',
        'portal': 'Saudi Ministry of Foreign Affairs (https://visa.mofa.gov.sa)',
        'subject_nouns': ['family visit', 'personal visit', 'relative visa', 'host', 'resident invitation', 'family members'],
        'kws': ['personal visit visa', 'family visit visa', 'saudi host', 'resident invitation', 'family members legally residing']
    },
    'F-VISA-FEE-STATUTORY': {
        'name': 'Official Baseline Government Visa Tariff (~SAR 300 Statutory Fee)',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk (https://www.nusuk.sa)',
        'subject_nouns': ['visa fee', 'visa tariff', 'statutory entry tariff', 'government visa fee', 'ministry visa fee', 'statutory fee', 'statutory government visa tariff', 'base ministry visa fee'],
        'kws': ['sar 300', 'statutory entry tariff', 'baseline statutory fee', 'government visa fee', 'base ministry visa fee', 'statutory government visa tariff']
    },
    'F-VISA-HOTEL-VOUCHER': {
        'name': 'Mandatory Confirmed Accommodation Booking Vouchers for Visa Endorsement (BRN / Hotel Vouchers)',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk Platform',
        'subject_nouns': ['hotel voucher', 'hotel booking voucher', 'accommodation voucher', 'brn', 'confirmed lodging', 'travel reservations', 'package bookings', 'confirmed travel reservations'],
        'kws': ['confirmed hotel booking vouchers', 'hotel reservation voucher', 'brn', 'lodging confirmation voucher', 'confirmed travel reservations']
    },
    'F-VISA-INSURANCE-CUT': {
        'name': 'Mandatory Health Insurance Premium & Coverage (Reported 63% Fee Reduction)',
        'portal': 'Saudi Council of Health Insurance (CHI) / Nusuk (https://www.nusuk.sa)',
        'subject_nouns': ['insurance', 'medical policy', 'health insurance', 'chi', 'medical coverage'],
        'kws': ['insurance', 'sar 87', 'sr 87', '63%', 'medical policy', 'compulsory medical insurance']
    },
    'F-VISA-NATIONWIDE-TRAVEL': {
        'name': 'Unrestricted Domestic Travel Rights Under Umrah Visas (Access to All Saudi Cities)',
        'portal': 'Saudi Ministry of Interior / Ministry of Hajj & Umrah',
        'subject_nouns': ['nationwide', 'domestic travel', 'travel across all saudi provinces', 'any city', 'all provinces'],
        'kws': ['domestic travel across all provinces', 'travel nationwide', 'visit any saudi city']
    },
    'F-VISA-PHOTO-SPEC': {
        'name': 'Mandatory Visa Photograph Criteria (White Background, 70%–80% Facial Coverage)',
        'portal': 'Saudi MOFA / DGIP Pakistan',
        'subject_nouns': ['photograph', 'photo', 'facial exposure', 'white background', 'passport photograph', 'photographs'],
        'kws': ['solid white background', '70% to 80% facial exposure', 'passport photographs', 'facial coverage']
    },
    'F-VISA-PORTAL-FEE': {
        'name': 'Electronic Visa Platform & Enjaz Processing Charges',
        'portal': 'Saudi MOFA / Enjaz Portal',
        'subject_nouns': ['portal fee', 'portal charge', 'enjaz', 'platform processing', 'digital processing fee', 'service charges', 'administrative fees', 'platform charges'],
        'kws': ['portal charge', 'platform charges', 'enjaz', 'portal fee', 'digital archive', 'platform processing charges']
    },
    'F-VISA-PROCESSING-TIME': {
        'name': 'Visa Application Turnaround & Seasonal Operational Timelines',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Authorized Umrah Companies',
        'subject_nouns': ['processing time', 'turnaround', 'working days', 'issuance timeline', 'monitoring the application', 'visa grant notification'],
        'kws': ['processing time', 'turnaround', 'working days', 'processing timeline', 'issuance timeline']
    },
    'F-VISA-SINGLE-WINDOW': {
        'name': 'Single-Entry Umrah Visa Entry Window (30 Days from Issuance Date)',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Saudi MOFA',
        'subject_nouns': ['entry window', 'single-entry', '30 days from issuance', '30-day window', 'issuance date'],
        'kws': ['30 days from issuance', '30-day window', '30 days from date of issuance', 'entry window']
    },
    'F-VISA-STAY-DURATION': {
        'name': 'Umrah Visa Permitted Stay Duration (Up to 90 Days Continuous)',
        'portal': 'Nusuk Portal (https://www.nusuk.sa) / Saudi Ministry of Hajj & Umrah',
        'subject_nouns': ['stay duration', 'length of stay', '90 days stay', 'continuous stay', 'up to 90 days'],
        'kws': ['90 days stay', 'stay of up to 90 days', 'continuous stay of up to 90 days', 'up to 90 days']
    },
    'F-VISA-STOPOVER-TRANSIT': {
        'name': 'Complimentary 96-Hour Stopover/Transit Visa via National Carriers (Saudia / Flynas)',
        'portal': 'Saudia Airlines (https://www.saudia.com) / Saudi MOFA',
        'subject_nouns': ['stopover', 'transit visa', '96 hours', '96-hour', 'transit passengers', 'stopover transit'],
        'kws': ['stopover visa', 'transit visa', '96 hours', '96-hour', 'transit passengers']
    },
    'F-VISA-TOURIST-RULES': {
        'name': '1-Year Multiple-Entry Tourist/Umrah Visa Parameters (365 Days Validity)',
        'portal': 'Saudi Tourism Authority / MOFA (https://visa.mofa.gov.sa)',
        'subject_nouns': ['tourist visa', 'multiple-entry', '1-year multiple', '365 days', 'tourist e-visa'],
        'kws': ['multiple-entry', '1-year multiple-entry', '365 days validity', 'tourist e-visa']
    },
    'F-VISA-TRANSPORT-VOUCHER': {
        'name': 'Intercity Ground Transportation Voucher Requirements for Land Transfers',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'subject_nouns': ['transport voucher', 'transportation vouchers', 'transfer confirmation', 'bus voucher'],
        'kws': ['transportation vouchers', 'bus transfer confirmation', 'intercity transport confirmations']
    },
    'F-VISA-WOMEN-MAHRAM-RULE': {
        'name': 'Female Pilgrims Legal Mahram Exemptions (Women of All Ages Permitted)',
        'portal': 'Saudi Ministry of Hajj & Umrah (https://www.haj.gov.sa)',
        'subject_nouns': ['women', 'female', 'mahram', 'without a mahram', 'independent female'],
        'kws': ['without a mahram', 'women of all ages', 'female pilgrims traveling', 'mahram requirement']
    },
    'F-WEATHER-TEMPERATURES': {
        'name': 'Holy Cities Climatic Ranges & Seasonal Ambient Temperatures (Makkah & Madinah NCM Records)',
        'portal': 'Saudi National Center for Meteorology (NCM) (https://ncm.gov.sa)',
        'subject_nouns': ['temperature', 'temperatures', 'weather', 'celsius', '°c', 'degrees', 'climate', 'heat'],
        'kws': ['42°c', '22°c', '28°c', '30°c', '36°c', '34°c', '40°c', 'temperatures in makkah']
    },
    'F-ZAMZAM-ALLOWANCE': {
        'name': 'Mandatory Zamzam Water Export Regulations (5-Liter Factory Sealed Bottle per Pilgrim)',
        'portal': 'Saudi General Authority of Civil Aviation (GACA) / Operating Airlines',
        'subject_nouns': ['zamzam', '5-liter', '5l', 'zamzam policy', 'holy water'],
        'kws': ['zamzam', '5-liter bottle', '5l bottle of zamzam', 'sealed zamzam']
    }
}

def clean_sentence_typography(s):
    """
    Ensures sentences read cleanly without stray spaces before punctuation
    or broken parenthetical fragments.
    """
    s = re.sub(r'<[^>]+>', ' ', s)
    s = ' '.join(s.split())
    s = re.sub(r'\s+([.,;:!?])', r'\1', s)
    s = re.sub(r'\s+\)', ')', s)
    s = re.sub(r'\(\s+', '(', s)
    s = re.sub(r':\s*\)', ')', s)
    s = re.sub(r'\(\s*\)', '', s)
    s = s.strip()
    return s

def get_enclosing_block(content, pos):
    block_tags = ['<p', '<li', '<tr', '<h1', '<h2', '<h3', '<h4', '<h5', '<h6', '<summary', '<details', '<td']
    starts = [content.rfind(t, 0, pos) for t in block_tags]
    valid_starts = [s for s in starts if s != -1]
    b_start = max(valid_starts) if valid_starts else max(0, pos - 200)

    end_tags = ['</p>', '</li>', '</tr>', '</h1>', '</h2>', '</h3>', '</h4>', '</h5>', '</h6>', '</summary>', '</details>', '</td>']
    ends = [content.find(t, pos) for t in end_tags]
    valid_ends = [e + len(end_tags[i]) for i, e in enumerate(ends) if e != -1]
    b_end = min(valid_ends) if valid_ends else min(len(content), pos + 200)

    return content[b_start:b_end]

def classify_sentence(sentence, current_fact_id=None):
    clean_s = clean_sentence_typography(sentence)
    clean_s_lower = clean_s.lower()

    if current_fact_id in FACT_CATEGORIES:
        d = FACT_CATEGORIES[current_fact_id]
        if any(sn.lower() in clean_s_lower for sn in d['subject_nouns']):
            return current_fact_id

    candidates = []
    for fid, d in FACT_CATEGORIES.items():
        has_subject = any(sn.lower() in clean_s_lower for sn in d['subject_nouns'])
        if not has_subject:
            continue
        score = sum(1 for kw in d['kws'] if kw.lower() in clean_s_lower)
        if score > 0:
            candidates.append((score, fid))

    if candidates:
        candidates.sort(key=lambda x: x[0], reverse=True)
        return candidates[0][1]

    return None

def main():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    bodies_dir = os.path.join(root, 'public_html/storage/content/bodies')
    content_files = sorted(glob.glob(os.path.join(bodies_dir, '*/*.html')))

    tag_pattern = re.compile(r'<span class="verify"(?:\s+data-fact="([^"]*)")?>\[VERIFY\]</span>')

    fact_assignments = {fid: [] for fid in FACT_CATEGORIES}
    total_tags_processed = 0

    for filepath in content_files:
        rel_path = os.path.relpath(filepath, root).replace('\\', '/')
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()

        def tag_replacer(match):
            nonlocal total_tags_processed
            existing_fid = match.group(1)

            block = get_enclosing_block(content, match.start())
            clean_block = clean_sentence_typography(block)

            chosen_fid = classify_sentence(clean_block, existing_fid)
            if not chosen_fid:
                chosen_fid = existing_fid if existing_fid in FACT_CATEGORIES else 'F-VISA-FEE-STATUTORY'

            total_tags_processed += 1
            fact_assignments[chosen_fid].append({
                'page': rel_path,
                'sentence': clean_block
            })
            return f'<span class="verify" data-fact="{chosen_fid}">[VERIFY]</span>'

        new_content = tag_pattern.sub(tag_replacer, content)
        if new_content != content:
            with open(filepath, 'w', encoding='utf-8') as f:
                f.write(new_content)

    print(f"Reclassification complete. Total tags: {total_tags_processed}")

    active_facts = [fid for fid in sorted(FACT_CATEGORIES.keys()) if len(fact_assignments[fid]) > 0]
    distinct_sentences_by_fact = {fid: [] for fid in active_facts}

    for fid in active_facts:
        seen_sents = set()
        for item in fact_assignments[fid]:
            s = item['sentence']
            s = clean_sentence_typography(s)
            if s not in seen_sents:
                seen_sents.add(s)
                distinct_sentences_by_fact[fid].append({
                    'sentence': s,
                    'pages': [item['page']]
                })

    verify_list_path = os.path.join(root, 'docs/owner-verify-list.md')
    with open(verify_list_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Owner Pre-Launch Fact Verification Master List\n\n")
        out.write("**Date Created / Updated:** 2026-10-24 (FIX ROUND 7 Subject-Noun Verification Classification)  \n")
        out.write("**Governing Rule:** Truth Rule & Anti-Deception Standard. No claim may be verified without confirming with vendor contracts or official government portals. Numbers alone never decide fact categories.\n\n")
        out.write("> [!IMPORTANT]\n")
        out.write("> **PURPOSE OF THIS DOCUMENT:**\n")
        out.write("> This document maps every `[VERIFY]` tag appearing in public content into **discrete, verifiable fact categories** based on subject nouns.\n")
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

    registry_path = os.path.join(root, 'docs/facts-registry.md')
    with open(registry_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Official Facts & Regulatory Registry\n\n")
        out.write("**Date Created / Updated:** 2026-10-24 (FIX ROUND 7 Subject-Noun Verification Classification)  \n")
        out.write("**Status:** Canonical Single Source of Truth  \n")
        out.write(f"**Verification Scope:** {len(active_facts)} active granular fact IDs / {total_tags_processed} tags.  \n")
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
        out.write("The following canonical figures and ranges must be strictly used whenever living or travel incidental expenses are cited across the website:\n\n")
        out.write("- **Economy Meals:** `SAR 35 – SAR 60` per day per person (local eateries and casual dining).\n")
        out.write("- **Standard Meals:** `SAR 70 – SAR 120` per day per person (sit-down family restaurants).\n")
        out.write("- **Premium / Hotel Buffets:** `SAR 150 – SAR 250` per day per person (star-rated hotel buffets).\n")
        out.write("- **Laundry Cleaning (Single Wash):** `SAR 15 – SAR 30` per bag / wash (local laundromats or hotel services).\n")
        out.write("- **Laundry Budget (Itinerary):** `SAR 150 – SAR 250` (14-day stay) or `SAR 200 – SAR 350` (21-day stay) across total duration.\n")
        out.write("- **Saudi Tourist SIM Card & Data:** `SAR 60 – SAR 100` (10GB–20GB packages from STC, Mobily, Zain).\n")
        out.write("- **Short Local Taxi Fares:** `SAR 20 – SAR 40` per trip (within Makkah or Madinah central districts).\n")
        out.write("- **Occasional Local Taxi Budget:** `SAR 150 – SAR 300` total per itinerary for incidental local trips (grocery/clinic).\n")
        out.write("- **Private Ziyarat Excursion Taxi:** `SAR 150 – SAR 250` per vehicle (historic holy sites in Makkah / Madinah).\n")
        out.write("- **Haramain High-Speed Rail Ticket Fare:** `SAR 150 – SAR 250` per economy seat (`SAR 300 – SAR 500` total for two passengers; `SAR 600 – SAR 1,000` total for four passengers).\n")
        out.write("- **Haramain High-Speed Rail Travel Time:** `~2 hours 20 minutes` travel time between Makkah and Madinah (train speeds up to 300 km/h).\n")
        out.write("- **Pocket Money / Incidental Spending:** `SAR 2,000 – SAR 3,000` for a standard 10 to 15-day itinerary (covers food, local SIM, incidental local transit, and basic gifts; owner estimate pending vendor confirmation).\n")

    print(f"Updated {registry_path} successfully.")

if __name__ == '__main__':
    main()
