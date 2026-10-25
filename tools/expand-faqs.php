<?php
require_once __DIR__ . '/tool-bootstrap.php';
$contentFile = __DIR__ . '/../public_html/storage/content/site-content.json';
$data = json_decode(file_get_contents($contentFile), true);

$faqs = [
    // 1. Umrah Visa & Regulatory
    [
        'category' => 'Visa & Regulations',
        'q' => 'What documents are required to apply for an Umrah visa from Pakistan?',
        'a' => 'You need an original Pakistani passport with at least 6 months validity, a valid CNIC/NICOP, a passport-sized photograph with white background, and biometric verification completed through the official Saudi Visa Bio mobile application.'
    ],
    [
        'category' => 'Visa & Regulations',
        'q' => 'How long is the Saudi electronic Umrah visa valid?',
        'a' => 'The electronic Umrah visa is typically valid for 90 days from the date of issuance, permitting stay and travel across all regions and cities within Saudi Arabia.'
    ],
    [
        'category' => 'Visa & Regulations',
        'q' => 'Can Pakistani citizens apply for an Umrah visa on arrival?',
        'a' => 'Visa on arrival is only available to Pakistani passport holders who hold a valid, used tourist or business visa from the US, UK, or Schengen area, or who possess valid permanent residency in a GCC country.'
    ],
    [
        'category' => 'Visa & Regulations',
        'q' => 'What is the penalty for overstaying an Umrah visa?',
        'a' => 'Overstaying beyond the authorized visa period incurs severe financial penalties, formal deportation, and multi-year or permanent entry bans imposed by Saudi immigration authorities.'
    ],
    [
        'category' => 'Visa & Regulations',
        'q' => 'Is medical insurance included with the Umrah visa?',
        'a' => 'Yes, mandatory comprehensive medical health insurance covering emergency healthcare inside Saudi Arabia is automatically included with every issued Umrah visa.'
    ],

    // 2. Packages & Durations
    [
        'category' => 'Packages & Durations',
        'q' => 'What package tiers does {{site_name}} offer?',
        'a' => 'We offer Economy (with 24/7 complimentary shuttle), 3-Star Family (450–800m walking distance), 4-Star Comfort (200–450m), and 5-Star VIP Luxury (Clock Tower and front-row courtyard properties).'
    ],
    [
        'category' => 'Packages & Durations',
        'q' => 'What are the most popular package durations from Pakistan?',
        'a' => 'Our 15-day package (8 nights Makkah, 7 nights Madinah) is the nationwide favorite. We also offer 7-day express packages, 10-day balanced itineraries, and 21-day extended spiritual retreats.'
    ],
    [
        'category' => 'Packages & Durations',
        'q' => 'Can we customize our Umrah itinerary and travel dates?',
        'a' => 'Yes, all packages can be fully tailored according to your preferred travel dates, airline choice, private vehicle requirements, and room sharing preferences.'
    ],
    [
        'category' => 'Packages & Durations',
        'q' => 'Does {{site_name}} arrange departure flights from my nearest Pakistani airport?',
        'a' => 'Yes, we coordinate scheduled roundtrip flights with reputable commercial airlines operating from major international airports across Pakistan.'
    ],

    // 3. Hotels & Accommodation
    [
        'category' => 'Hotels & Accommodation',
        'q' => 'How far are the economy hotels from Masjid al-Haram?',
        'a' => 'Economy hotels are situated approximately 800 to 1,500 meters from the mosque courtyards, supported by continuous 24/7 dedicated shuttle bus transit.'
    ],
    [
        'category' => 'Hotels & Accommodation',
        'q' => 'What types of room occupancies are available?',
        'a' => 'We provide Quad sharing (4 persons), Triple sharing (3 persons), Double/Twin sharing (2 persons), and private suites. All rooms feature private en-suite bathrooms and air conditioning.'
    ],
    [
        'category' => 'Hotels & Accommodation',
        'q' => 'Can we request a Kaaba-facing room in Makkah?',
        'a' => 'Yes, Panoramic Kaaba View and Haram View rooms are available in our 5-Star VIP Clock Tower and Jabal Omar packages upon request.'
    ],
    [
        'category' => 'Hotels & Accommodation',
        'q' => 'Do hotels provide wheelchair assistance for elderly pilgrims?',
        'a' => 'Most 4-star and 5-star hotels offer wheelchair-accessible rooms and entrance ramps. Dedicated wheelchair pushers inside the Haram courtyards can also be coordinated upon arrival.'
    ],

    // 4. Women & Family Pilgrims
    [
        'category' => 'Women & Families',
        'q' => 'Can a woman travel for Umrah without a male guardian (Mahram)?',
        'a' => 'Under current Saudi Ministry regulations, women of all ages are legally permitted to perform Umrah without a Mahram, provided they travel with a licensed, organized group or tour.'
    ],
    [
        'category' => 'Women & Families',
        'q' => 'How do female pilgrims book an appointment for the Rawdah Sharif in Madinah?',
        'a' => 'Women book specific visiting time slots for the Rawdah Sharif through the official Nusuk application once their visa is approved. Visiting hours are allocated for ladies morning and evening.'
    ],
    [
        'category' => 'Women & Families',
        'q' => 'What are the clothing requirements for women in Ihram?',
        'a' => 'Women wear standard modest loose-fitting Islamic attire (Abaya and Hijab) covering the entire body. The face and hands must remain uncovered; wearing a stitched face-veil (niqab) or gloves in Ihram is prohibited.'
    ],
    [
        'category' => 'Women & Families',
        'q' => 'Are baby cribs and connecting rooms available for families with infants?',
        'a' => 'Yes, connecting family rooms and infant cots can be reserved in advance across our 3-star, 4-star, and 5-star hotel partners.'
    ],

    // 5. Payment, Booking & Lucky Draw
    [
        'category' => 'Booking & Payment',
        'q' => 'What payment methods does {{site_name}} accept?',
        'a' => 'We accept direct bank transfers, pay orders, and company cross-checks deposited into our official corporate bank account. We never ask for cash transfers to personal accounts.'
    ],
    [
        'category' => 'Booking & Payment',
        'q' => 'How does the Umrah Package Lucky Draw promotion work?',
        'a' => 'Participants register online by providing their legal contact details and uploading an entry fee deposit proof of Rs. 500. A unique tracking code is generated immediately upon submission.'
    ],
    [
        'category' => 'Booking & Payment',
        'q' => 'How far in advance should we book our Umrah package?',
        'a' => 'We recommend booking 4 to 8 weeks in advance during regular months, and 8 to 12 weeks ahead for Ramadan or peak seasonal school vacation periods.'
    ],
    [
        'category' => 'Booking & Payment',
        'q' => 'What happens if our flight is delayed or rescheduled?',
        'a' => 'Our ground logistics coordinators in Jeddah and Madinah monitor live flight arrivals and automatically adjust hotel check-ins and vehicle pick-ups to match your actual landing time.'
    ]
];

$data['pages']['faqs']['faq_list'] = $faqs;
file_put_contents($contentFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "Successfully updated FAQ repository with " . count($faqs) . " categorized FAQs.\n";
