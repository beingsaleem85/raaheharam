# Complete dictionary of Fact Categories (granular, non-overlapping, verifiable)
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
