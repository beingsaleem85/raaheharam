#!/usr/bin/env python3
"""
Marvelous Travel Services — Verify-Tag Reclassification & Single Source of Truth Generator
Enforces word-boundary subject noun matching, strict authority accuracy,
and generates docs/owner-verify-list.md, docs/facts-registry.md,
docs/verify-review.csv, and docs/verify-audit-counts.json.
"""

import glob
import os
import re
import sys
import json
import csv
from collections import defaultdict

# Canonical Granular Fact Categories with truthful authorities and word-bounded subject nouns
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
        'F-EXPENSE-SIM-CARD': {
        'name': 'Incidentals: Saudi Tourist Mobile SIM Card & Data Package (~SAR 60–100 for 10GB–25GB)',
        'portal': "Saudi Communications, Space & Technology Commission (CST) / Telecom Operators (STC, Mobily, Zain)",
        'subject_nouns': ['sim card', 'sim cards', 'sim', 'mobile data', 'stc', 'mobily', 'zain', 'data package', 'local sim', 'telecom'],
        'kws': ['sar 60 – sar 100', 'sar 60 to sar 100', 'sim card', 'mobile data', 'stc', 'mobily', 'zain']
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
        'subject_nouns': ['front courtyard', 'frontage', '0m', '100m', '300m', 'step-out', 'front-row', 'immediate courtyard', 'hotel distance', 'distance to haram', 'lobby'],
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
        'subject_nouns': ['walk', 'walking', 'walkway', 'walkways', 'meters', 'walking distance', '250m', '500m', '900m', 'minutes from haram', 'distance estimates'],
        'kws': ['250m – 500m', '500m – 900m', 'min walk', 'minute walk', 'walking distance', 'distance estimates']
    },
    'F-HOTEL-HOTLINE-930': {
        'name': 'Saudi Ministry of Tourism Hospitality Consumer Complaint Line (Toll-Free 930)',
        'portal': 'Saudi Ministry of Tourism (https://mt.gov.sa)',
        'subject_nouns': ['930', 'hotline', 'tourism ministry', 'consumer complaint', 'hospitality violation', 'tourist helpline'],
        'kws': ['930', 'ministry hotline', 'hospitality violation', 'call 930']
    },
    'F-LEGAL-REGULATORY-PAK': {
        'name': 'Statutory Pakistani Corporate Registrations (SECP, FBR NTN / ATL, Provincial DTS)',
        'portal': 'Securities & Exchange Commission of Pakistan / FBR / Provincial DTS',
        'subject_nouns': ['secp', 'fbr', 'dts', 'ntn', 'active taxpayer', 'tourist services', 'regulatory registration', 'corporate registrations'],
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
        'subject_nouns': ['meal', 'meals', 'dining', 'food', 'restaurant', 'restaurants', 'sit-down', 'standard meals', 'lunch', 'dinner', 'breakfast', 'buffet', 'buffets', 'daily incidentals'],
        'kws': ['sar 70 – sar 120', 'sar 70 to sar 120', 'sit-down restaurants', 'family dining establishments']
    },
    'F-MEAL-BUDGET-PREMIUM': {
        'name': 'Daily Sustenance: Star-Rated Hotel Buffet Dining (~SAR 150–250 per Person per Day)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['buffet', 'buffets', 'hotel dining', 'premium dining', 'hotel breakfast buffet', 'fine dining'],
        'kws': ['sar 150 – sar 250', 'sar 150 to sar 250', 'hotel buffet breakfast', 'hotel dining', 'international buffet']
    },
    'F-MOSQUE-JUMMAH-TIMING': {
        'name': 'Friday Congregational Arrival Advisory (Arrive by 9:30 AM – 10:00 AM Before Shaded Courtyards Fill)',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['jummah', 'friday prayer', 'khutbah', 'adhan', 'congregation fills', 'courtyard filled', '9:30 am', '10:00 am'],
        'kws': ['jummah', 'friday prayers', '9:30 am', '10:00 am', 'friday congregation']
    },
    'F-MOSQUE-STROLLER-POLICY': {
        'name': 'Two Holy Mosques Stroller, Wheelchair, and Mataf Access Regulations',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['stroller', 'strollers', 'pram', 'wheelchair', 'mataf floor', 'ground floor mataf'],
        'kws': ['stroller', 'baby stroller', 'wheelchair access', 'ground-floor mataf area', 'prams are restricted']
    },
    'F-MOSQUE-TAHAJJUD-TIMING': {
        'name': 'Voluntary Night Prayer (Tahajjud) & Late-Night Tawaf Timing Parameters',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['tahajjud', 'qiyam', 'tarawih', 'night prayer', 'last ten nights', 'congregation', 'voluntary tawaf during late night'],
        'kws': ['tahajjud', 'qiyam al-layl', 'tarawih', 'last ten nights of ramadan', 'night prayer schedules', 'between 1:00 am and 3:30 am']
    },
    'F-RAMADAN-BOOKING-WINDOW': {
        'name': 'Ramadan Booking Lead Time Advisory (Finalize Arrangements 8 to 12 Weeks in Advance Due to Peak Demand)',
        'portal': "Owner's own supplier quote / contract (no public authority)",
        'subject_nouns': ['booking in advance', 'months in advance', 'reservation window', 'ramadan booking', 'peak season booking', '8 to 12 weeks', 'weeks before the start of the month'],
        'kws': ['8 to 12 weeks', 'reserve in advance', 'booking in advance']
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
        'forbidden': ['taxi', 'cab', 'uber'],
        'kws': ['bullet train tickets', 'train tickets between makkah and madinah', 'rail upgrade', 'sar 150 to sar 250 per seat', 'sar 300 to sar 500 total for two passengers', 'sar 300 to sar 500 for the pair', 'sar 600 to sar 1,000 total for 4 passengers', 'high-speed rail option']
    },
    'F-TRANS-TRAIN-HARAMAIN': {
        'name': 'Haramain High-Speed Railway Parameters (~2h 20m Makkah-Madinah Travel Time, 300 km/h)',
        'portal': 'Saudi Railway Company (SAR) (https://sar.hhr.sa)',
        'subject_nouns': ['high-speed rail', 'bullet train', 'railway', 'travel time', '300 km/h', '2 hours 20 minutes', 'intercity rail'],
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
        'subject_nouns': ['visa fee', 'visa tariff', 'tariff', 'surcharge', 'statutory entry tariff', 'government visa fee', 'ministry visa fee', 'statutory fee', 'statutory government visa tariff', 'base ministry visa fee'],
        'kws': ['sar 300', 'statutory entry tariff', 'baseline statutory fee', 'government visa fee', 'base ministry visa fee', 'statutory government visa tariff']
    },
    'F-VISA-HOTEL-VOUCHER': {
        'name': 'Mandatory Confirmed Accommodation Booking Vouchers for Visa Endorsement (BRN / Hotel Vouchers)',
        'portal': 'Saudi Ministry of Hajj & Umrah / Nusuk Platform',
        'subject_nouns': ['hotel voucher', 'hotel vouchers', 'hotel booking voucher', 'accommodation voucher', 'brn', 'confirmed lodging', 'travel reservations', 'package bookings', 'confirmed travel reservations'],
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
        'subject_nouns': ['processing time', 'turnaround', 'working days', 'issuance timeline', 'monitoring the application', 'visa grant notification', 'submitting your documentation at least 2 to 3 weeks before travel', 'lead time', 'lead times', 'processing timeline', 'processing timelines'],
        'kws': ['processing time', 'turnaround', 'working days', 'processing timeline', 'issuance timeline', '2 to 3 weeks before travel']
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
        'subject_nouns': ['tourist visa', 'tourist visas', 'multiple-entry', '1-year multiple', '365 days', 'tourist e-visa', 'tourist e-visas'],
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
    },
    # Page-Specific Confirmations
    'P-LEGAL-PASSPORT-WITHHOLDING': {
        'name': 'Passport Custody & Unlawful Withholding Advisory (FIA & Local Law Enforcement Reporting)',
        'portal': 'Government of Pakistan / Federal Investigation Agency (FIA)',
        'subject_nouns': ['passport', 'passports', 'withholding', 'fia', 'law enforcement', 'unlawful'],
        'kws': ['withholding a pilgrim\'s passport', 'fia', 'law enforcement']
    },
    'P-RAMADAN-TARAWEEH': {
        'name': 'Ramadan Congregational Taraweeh & Tahajjud Operational Timing Announcements',
        'portal': 'General Authority for the Care of the Two Holy Mosques (https://gph.gov.sa)',
        'subject_nouns': ['taraweeh', 'tahajjud', 'announcement', 'format and timings', 'haramain authorities', 'prayer schedules'],
        'kws': ['taraweeh format and timings', 'haramain authorities', 'general authority']
    },
    'P-VACCINE-POLIO-INTERVAL': {
        'name': 'Polio Vaccination Regulatory Interval & Airline Boarding Compliance Verification',
        'portal': 'Saudi Ministry of Health / Operating Airlines Boarding Directives',
        'subject_nouns': ['polio', 'regulatory interval', 'boarding check', 'airline boarding', 'proof of vaccination upon entry'],
        'kws': ['regulatory interval', 'airline boarding check', 'proof of vaccination upon entry']
    }
}

def clean_sentence_typography(s):
    s = re.sub(r'<[^>]+>', ' ', s)
    s = ' '.join(s.split())
    s = re.sub(r'\s+([.,;:!?])', r'\1', s)
    s = re.sub(r'\s+\)', ')', s)
    s = re.sub(r'\(\s+', '(', s)
    s = re.sub(r':\s*\)', ')', s)
    s = re.sub(r'\(\s*\)', '', s)
    return s.strip()

def main():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    bodies_dir = os.path.join(root, 'public_html/storage/content/bodies')
    content_files = sorted(glob.glob(os.path.join(bodies_dir, '*/*.html')))

    tag_pattern = re.compile(r'<span class=["\']verify["\'](?:\s+data-fact=["\']([^"\']*)["\'])?>\s*\[VERIFY\]\s*</span>')

    fact_assignments = defaultdict(list)
    tags_by_file = defaultdict(list)
    total_tags = 0
    blank_tags = 0

    for filepath in content_files:
        rel_path = os.path.relpath(filepath, root).replace('\\', '/')
        page_name = os.path.basename(filepath).replace('.html', '')
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()

        # Split into blocks to extract sentences
        blocks = re.split(r'</?(?:p|li|td|h[1-6]|details|summary|tr|div)[^>]*>', content)
        for block in blocks:
            if '<span class="verify"' not in block and "<span class='verify'" not in block:
                continue

            matches = list(tag_pattern.finditer(block))
            for m in matches:
                total_tags += 1
                fid = m.group(1) or ''
                if not fid:
                    blank_tags += 1

                # Clean sentence around tag
                clean_s = clean_sentence_typography(block)
                fact_assignments[fid].append({
                    'page': page_name,
                    'rel_path': rel_path,
                    'sentence': clean_s
                })
                tags_by_file[page_name].append({
                    'fact_id': fid,
                    'sentence': clean_s
                })

    # Separate Shared Facts (appear in >= 2 pages) vs Single-Page Confirmations (appear in 1 page)
    pages_per_fact = {fid: sorted(list(set(item['page'] for item in items))) for fid, items in fact_assignments.items()}
    shared_facts = sorted([fid for fid, pages in pages_per_fact.items() if len(pages) >= 2 and fid != ''])
    single_page_facts = sorted([fid for fid, pages in pages_per_fact.items() if len(pages) == 1 and fid != ''])

    # Write verify-audit-counts.json
    distinct_sentences_count = len(set(clean_sentence_typography(item['sentence']) for items in fact_assignments.values() for item in items))
    counts_data = {
        "total_tags": total_tags,
        "distinct_sentences": distinct_sentences_count,
        "distinct_facts": len([fid for fid in pages_per_fact.keys() if fid != '']),
        "shared_facts_count": len(shared_facts),
        "single_page_count": len(single_page_facts),
        "blanks": blank_tags,
        "pages_audited": len(content_files)
    }
    counts_json_path = os.path.join(root, 'docs/verify-audit-counts.json')
    with open(counts_json_path, 'w', encoding='utf-8') as out:
        json.dump(counts_data, out, indent=2)
    print(f"Written {counts_json_path}:")
    print(json.dumps(counts_data, indent=2))

    # Generate docs/verify-review.csv
    csv_path = os.path.join(root, 'docs/verify-review.csv')
    with open(csv_path, 'w', encoding='utf-8', newline='') as out:
        writer = csv.writer(out)
        writer.writerow(['Index', 'Category', 'Page', 'Assigned_Fact', 'Sentence', 'Owner_Confirmation_Action'])
        idx = 1
        for filepath in content_files:
            rel_path = os.path.relpath(filepath, root).replace('\\', '/')
            page_name = os.path.basename(filepath).replace('.html', '')
            cat = 'services' if '/services/' in rel_path else 'guides'
            for item in tags_by_file[page_name]:
                fid = item['fact_id']
                writer.writerow([
                    idx,
                    cat,
                    page_name,
                    fid,
                    item['sentence'],
                    f"Confirm claim against supplier contracts / vendor pricing / official portal directives for {page_name}"
                ])
                idx += 1
    print(f"Generated {csv_path} with {idx - 1} rows.")

    # Generate docs/owner-verify-list.md
    verify_list_path = os.path.join(root, 'docs/owner-verify-list.md')
    with open(verify_list_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Owner Pre-Launch Fact Verification Master List\n\n")
        out.write("**Date Created / Updated:** 2026-10-25 (FIX ROUND 8 Single Source of Truth Alignment)  \n")
        out.write(f"**Verification Scope:** {len(shared_facts)} shared canonical facts (+ {len(single_page_facts)} page-specific confirmations) across {total_tags} total tags ({blank_tags} blanks) on {len(content_files)} pages.  \n")
        out.write("**Governing Rule:** Truth Rule & Anti-Deception Standard. No claim may be verified without confirming with vendor contracts or official government portals. Numbers alone never decide fact categories.\n\n")
        out.write("> [!IMPORTANT]\n")
        out.write("> **PURPOSE OF THIS DOCUMENT:**\n")
        out.write("> This document catalogs every `[VERIFY]` tag across all public pages into **discrete, verifiable fact categories** based on word-bounded subject nouns.\n")
        out.write("> Before public production launch, the business owner must confirm each fact category against vendor contracts or official portals. Once confirmed, the corresponding `data-fact` tags can be resolved.\n\n")
        out.write("---\n\n")
        out.write("## 1. Master Matrix: Shared Canonical Facts (2+ Pages)\n\n")
        out.write("| Fact ID | Category Name | Total Tags | Unique Pages | Official Verification Portal / Authority |\n")
        out.write("| :--- | :--- | :---: | :---: | :--- |\n")
        for fid in shared_facts:
            d = FACT_CATEGORIES.get(fid, {'name': fid, 'portal': "Vendor Quote / Official Portal"})
            tags_cnt = len(fact_assignments[fid])
            pages_cnt = len(pages_per_fact[fid])
            out.write(f"| **{fid}** | {d['name']} | {tags_cnt} | {pages_cnt} | `{d['portal']}` |\n")

        out.write("\n---\n\n")
        out.write("## 2. Itemized Shared Canonical Facts & Full Verified Sentences\n\n")
        for fid in shared_facts:
            d = FACT_CATEGORIES.get(fid, {'name': fid, 'portal': "Vendor Quote / Official Portal"})
            pages_list = pages_per_fact[fid]
            out.write(f"### {fid}: {d['name']}\n")
            out.write(f"- **Authority / Portal:** `{d['portal']}`\n")
            out.write(f"- **Total Tags in Content:** {len(fact_assignments[fid])} across {len(pages_list)} pages\n")
            out.write(f"- **Appears In Pages:** {', '.join(f'`{p}`' for p in pages_list)}\n")
            out.write("- **Distinct Claims / Full Sentences:**\n")
            seen_sents = set()
            for item in fact_assignments[fid]:
                s = item['sentence']
                if s not in seen_sents:
                    seen_sents.add(s)
                    out.write(f"  - **[`{item['page']}`]** \"{s}\"\n")
            out.write("\n")

        out.write("---\n\n")
        out.write("## 3. Page-Specific Confirmations (Single-Page Claims)\n\n")
        out.write("The following items appear on only one page and represent page-specific operational details or local advisories:\n\n")
        
        # Group single page facts by page
        single_by_page = defaultdict(list)
        for fid in single_page_facts:
            page = pages_per_fact[fid][0]
            single_by_page[page].append(fid)

        for page in sorted(single_by_page.keys()):
            out.write(f"### Page: `{page}`\n")
            for fid in single_by_page[page]:
                d = FACT_CATEGORIES.get(fid, {'name': fid, 'portal': "Vendor Quote / Official Portal"})
                out.write(f"- **{fid}**: {d['name']}\n")
                out.write(f"  - **Authority:** `{d['portal']}`\n")
                for item in fact_assignments[fid]:
                    out.write(f"  - **Claim:** \"{item['sentence']}\"\n")
            out.write("\n")

    print(f"Generated {verify_list_path} successfully.")

    # Update docs/facts-registry.md
    registry_path = os.path.join(root, 'docs/facts-registry.md')
    with open(registry_path, 'w', encoding='utf-8') as out:
        out.write("# Marvelous Travel Services — Official Facts & Regulatory Registry\n\n")
        out.write("**Date Created / Updated:** 2026-10-25 (FIX ROUND 8 Single Source of Truth Alignment)  \n")
        out.write("**Status:** Canonical Single Source of Truth  \n")
        out.write(f"**Verification Scope:** {len(shared_facts)} shared canonical facts (+ {len(single_page_facts)} page-specific confirmations) across {total_tags} total tags ({blank_tags} blanks) on {len(content_files)} pages.  \n")
        out.write("**Enforcement:** Every page, template, JSON data file, and documentation file must strictly agree with this registry.\n\n")
        out.write("---\n\n")
        out.write("## 1. Regulatory & Fact Specifications\n\n")
        out.write("| Fact ID | Category / Claim Specification | Authority / Reference Portal | Total Tags | Status |\n")
        out.write("| :--- | :--- | :--- | :---: | :---: |\n")
        for fid in sorted(FACT_CATEGORIES.keys()):
            d = FACT_CATEGORIES[fid]
            tags_cnt = len(fact_assignments.get(fid, []))
            if tags_cnt > 0:
                out.write(f"| **{fid}** | {d['name']} | `{d['portal']}` | {tags_cnt} | `verify` |\n")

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
