<?php

declare(strict_types=1);

/*
 * ---------------------------------------------------------------------------
 *  Taifa Auto Works business content: edit this file to change what the website says.
 * ---------------------------------------------------------------------------
 *  Phone, email and address below are PLACEHOLDERS: replace them with the real
 *  business details before going live. The reviews are SAMPLE content: swap them
 *  for genuine customer reviews (with permission) before launch.
 */

return [
    'business' => [
        'name' => 'Taifa Auto Works',
        'short_name' => 'Taifa Auto Works',
        'tagline' => 'Honest car repair & maintenance in Accra',
        'phone' => '+233 20 000 0000',          // placeholder
        'phone_href' => '+233200000000',        // digits only, used in tel: links
        'whatsapp' => '233200000000',           // digits only, used in wa.me links
        'email' => 'hello@taifaautoworks.example',     // placeholder
        'address' => [
            'street' => 'Taifa Main Road',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'country' => 'Ghana',
            'country_code' => 'GH',
        ],
        // Used for the OpenStreetMap embed and structured data (Taifa, Accra).
        'geo' => ['lat' => 5.6566, 'lng' => -0.2479],
        'founded' => 2010,
        'socials' => [
            'Facebook' => 'https://www.facebook.com/',
            'Instagram' => 'https://www.instagram.com/',
            'X' => 'https://x.com/',
        ],
    ],

    /*
     * Opening hours by ISO weekday (1 = Monday … 7 = Sunday). null = closed.
     * Weekdays 9:00–17:00. Saturday is a half day (9:00–13:00), as is usual for Accra workshops;
     * set 6 => ['09:00', '17:00'] for a full Saturday or 6 => null to close on Saturdays.
     * Booking slots are generated every `slot_minutes`, with the last slot starting
     * `last_slot_before_close` minutes before closing (so a car booked in the last slot is
     * finished before the workshop closes): weekdays 9:00–15:00, Saturdays 9:00–11:00.
     */
    'hours' => [
        1 => ['09:00', '17:00'],
        2 => ['09:00', '17:00'],
        3 => ['09:00', '17:00'],
        4 => ['09:00', '17:00'],
        5 => ['09:00', '17:00'],
        6 => ['09:00', '13:00'],
        7 => null,
    ],
    'slot_minutes' => 60,
    'last_slot_before_close' => 120,

    /*
     * Ghana's statutory public holidays (Public Holidays Act, 2001 (Act 601), as amended by the
     * Public Holidays and Commemorative Days (Amendment) Act, 2025). The workshop is closed on
     * these days and they are calculated automatically every year (see HolidayCalendar).
     * Commemorative days (e.g. 25 May African Union Day, 4 August Founders' Day) are NOT days
     * off, so they are not listed.
     *
     * Eid al-Fitr, Eid al-Adha, holidays the Government declares or moves, and your own closures
     * are managed in Admin → Calendar, because their dates are announced each year.
     */
    'holidays' => [
        'fixed' => [
            '01-01' => "New Year's Day",
            '01-07' => 'Constitution Day',
            '03-06' => 'Independence Day',
            '05-01' => 'May Day (Workers’ Day)',
            '07-01' => 'Republic Day',
            '09-21' => 'Founders’ Day (Kwame Nkrumah Memorial Day)',
            '12-25' => 'Christmas Day',
            '12-26' => 'Boxing Day',
        ],
        // Days relative to Easter Sunday.
        'easter' => ['Good Friday' => -2, 'Easter Monday' => 1],
        'first_friday_of_december' => 'Farmers’ Day',
        // A fixed holiday on a Saturday or Sunday is also observed on the following Monday.
        'weekend_to_monday' => true,
    ],

    /*
     * Legal and data-protection details. Shown in the footer, privacy notice and terms.
     * PLACEHOLDERS: fill these in before launch.
     *  - Electronic Transactions Act, 2008 (Act 772): an online supplier must show its full
     *    name, legal status, address and registration number.
     *  - Data Protection Act, 2012 (Act 843) s.27 & s.46–56: register with the Data Protection
     *    Commission before processing personal data, and renew every two years (s.50).
     */
    'legal' => [
        'entity' => 'Taifa Auto Works',                      // exact registered business name (set it once registered)
        'legal_status' => 'company limited by shares',       // e.g. sole proprietorship, partnership
        'registration_number' => '',                         // Office of the Registrar of Companies number
        'tin' => '',                                         // Ghana Revenue Authority TIN (optional)
        'dpc_registration' => '',                            // Data Protection Commission registration number
        'dpc_registration_expires' => '',                    // YYYY-MM-DD; admin is reminded 60 days before
        'privacy_email' => 'privacy@taifaautoworks.example',        // where people send data requests (placeholder)
        'security_email' => 'security@taifaautoworks.example',      // where people report vulnerabilities (placeholder)
        'data_protection_supervisor' => '',                  // name of your Data Protection Supervisor (s.58), if appointed
        'privacy_notice_updated' => '2026-12-12',
        'terms_updated' => '2026-12-12',
    ],

    /*
     * How long personal data is kept (Act 843 s.24). Expired data is deleted, or personal details
     * are removed from records that must be kept, automatically once a day (and by
     * `php bin/retention.php`). The privacy notice shows these periods. 0 = keep (rule disabled).
     */
    'retention' => [
        // Completed jobs are business records: Revenue Administration Act, 2016 (Act 915) s.27
        // requires records to be kept for at least six years.
        'completed_bookings_years' => 6,
        'other_bookings_months' => 12,      // cancelled bookings and no-shows, after the booking date
        'messages_months' => 24,            // contact-form messages
        'unconfirmed_subscribers_days' => 30,
        'inactive_accounts_years' => 3,     // customer accounts with no sign-in and no bookings
        'time_entries_years' => 6,          // staff clock-in records (payroll records)
        'audit_log_months' => 24,
        'privacy_requests_years' => 3,      // evidence that requests were handled
        'log_days' => 30,                   // application log files in storage/logs
    ],

    'admin' => [
        // Completed and cancelled bookings drop off the Bookings page after this many days.
        // They stay in the database (see retention above) and are found by searching or filtering.
        'closed_bookings_visible_days' => 1,
        // An admin can only erase a customer account with no sign-in or booking for this many
        // years. Customers can always delete their own account in Account settings. Keep it below
        // inactive_accounts_years, or the daily clean-up deletes the account first.
        'erase_after_inactive_years' => 2,
    ],

    /*
     * Services offered. `slug` is stored with each booking, so do not rename slugs that
     * already have bookings; change `name` instead.
     *
     * `duration` is the text customers see; `max_minutes` is the longest usual time. A job that
     * takes longer (opening hours only) is late: the technician, or the admin if nobody is
     * assigned, must give a reason and the customer may question it. Keep the two in step.
     * null = no usual time, so the job is never counted as late.
     *
     * `keywords` are words customers use for this kind of problem. If a description has another
     * service's words and none of the chosen service's, the booking is stopped. "brak*" matches
     * brake, brakes and braking. `accepts_any_problem` marks the "not sure" option.
     */
    'services' => [
        [
            'slug' => 'full-service',
            'name' => 'Full Maintenance Service',
            'icon' => 'clipboard',
            'image' => 'lift',
            'duration' => '2–3 hours',
            'max_minutes' => 180,
            'keywords' => ['service', 'servicing', 'maintenance', 'routine*', 'check up', 'checkup', 'general check*', 'tune up', 'oil change*', 'filter*', 'fluid*'],
            'summary' => 'Manufacturer-schedule service that keeps your warranty valid and your car reliable.',
            'includes' => ['Engine oil & filter', 'Air & cabin filters', 'Brake, steering & suspension check', 'Fluid top-ups', '50-point inspection report'],
            'featured' => true,
        ],
        [
            'slug' => 'diagnostics',
            'name' => 'Computer Diagnostics',
            'icon' => 'activity',
            'image' => 'service-diagnostics',
            'duration' => '45–60 min',
            'max_minutes' => 60,
            'keywords' => ['diagnos*', 'scan*', 'obd*', 'fault code*', 'error code*', 'check engine', 'check engine light', 'warning light*', 'dashboard light*', 'not sure', 'dont know'],
            'accepts_any_problem' => true,
            'summary' => 'Check-engine light on? We scan every module and explain the fault in plain language.',
            'includes' => ['OBD-II scan of all modules', 'Live sensor data review', 'Fault explanation & written quote', 'Code clearing after repair'],
            'featured' => true,
        ],
        [
            'slug' => 'oil-change',
            'name' => 'Oil & Filter Change',
            'icon' => 'droplet',
            'image' => 'service-oil',
            'duration' => '30–45 min',
            'max_minutes' => 45,
            'keywords' => ['oil', 'oil change*', 'oil filter*', 'lubric*'],
            'summary' => 'The right grade of oil for your engine, a new filter and a quick safety check.',
            'includes' => ['Correct-spec engine oil', 'New oil filter', 'Fluid level top-ups', 'Tyre pressure check'],
            'featured' => true,
        ],
        [
            'slug' => 'brakes',
            'name' => 'Brake Repair',
            'icon' => 'disc',
            'image' => 'service-brakes',
            'duration' => '1–3 hours',
            'max_minutes' => 180,
            'keywords' => ['brak*', 'abs', 'brake pad*', 'brake disc*', 'stopping distance'],
            'summary' => 'Squealing, grinding or a soft pedal? We inspect, measure and fix your brakes properly.',
            'includes' => ['Pad & disc inspection', 'Pad / disc / shoe replacement', 'Brake fluid flush', 'ABS warning diagnosis'],
            'featured' => true,
        ],
        [
            'slug' => 'tyres',
            'name' => 'Tyres & Wheel Alignment',
            'icon' => 'tyre',
            'image' => 'service-tyres',
            'duration' => '45–90 min',
            'max_minutes' => 90,
            'keywords' => ['tyre*', 'tire', 'tires', 'puncture*', 'flat tyre*', 'flat tire*', 'wheel*', 'alignment', 'align*', 'balancing', 'pulls', 'pulling', 'rim', 'rims', 'vibrat*', 'vulcani*'],
            'summary' => 'Fitting, balancing and alignment so your car tracks straight and tyres last longer.',
            'includes' => ['Tyre fitting & balancing', 'Four-wheel alignment', 'Puncture repair', 'Rotation & pressure check'],
            'featured' => true,
        ],
        [
            'slug' => 'engine',
            'name' => 'Engine Repair & Tune-up',
            'icon' => 'cog',
            'image' => 'service-engine',
            'duration' => 'Quoted after inspection',
            'max_minutes' => null,
            'keywords' => ['engine*', 'overheat*', 'misfir*', 'smok*', 'spark plug*', 'timing belt*', 'timing chain*', 'gasket*', 'tune up', 'loses power', 'loss of power', 'no power', 'stall*', 'jerk*', 'gear*', 'gearbox*', 'transmission*', 'clutch*', 'exhaust*', 'wont start', 'not starting', 'doesnt start', 'hard to start'],
            'summary' => 'From spark plugs and timing belts to major engine work, done by experienced technicians.',
            'includes' => ['Spark plugs & ignition', 'Timing belt / chain', 'Gaskets & leaks', 'Engine mounts'],
            'featured' => false,
        ],
        [
            'slug' => 'suspension',
            'name' => 'Suspension & Steering',
            'icon' => 'arrows',
            'image' => 'service-suspension',
            'duration' => '2–4 hours',
            'max_minutes' => 240,
            'keywords' => ['suspension*', 'steering*', 'shock', 'shocks', 'shock absorber*', 'strut*', 'bushing*', 'ball joint*', 'tie rod*', 'pothole*', 'bounc*', 'knock*', 'pulls', 'pulling', 'vibrat*', 'wander*', 'bumpy'],
            'summary' => 'Knocks over potholes or a wandering steering wheel? We restore ride and handling.',
            'includes' => ['Shock absorbers & struts', 'Bushings & ball joints', 'Tie-rod ends', 'Power-steering service'],
            'featured' => false,
        ],
        [
            'slug' => 'electrical',
            'name' => 'Battery & Electrical',
            'icon' => 'zap',
            'image' => 'service-electrical',
            'duration' => '30–90 min',
            'max_minutes' => 90,
            'keywords' => ['batter*', 'electric*', 'alternator*', 'starter*', 'headlight*', 'head light*', 'brake light*', 'indicator*', 'bulb*', 'wiring', 'fuse', 'fuses', 'horn', 'wiper*', 'central lock*', 'power window*', 'windows', 'wont start', 'not starting', 'doesnt start', 'hard to start', 'jump start*', 'dim light*', 'radio'],
            'summary' => 'Hard starts, dim lights or dead battery: we test and fix the whole charging system.',
            'includes' => ['Battery test & replacement', 'Alternator & starter', 'Lights & wiring faults', 'Central locking & windows'],
            'featured' => true,
        ],
        [
            'slug' => 'air-conditioning',
            'name' => 'Air-Con & Cooling',
            'icon' => 'snowflake',
            'image' => 'service-ac',
            'duration' => '1–2 hours',
            'max_minutes' => 120,
            'keywords' => ['ac', 'aircon*', 'air con*', 'air condition*', 'cooling', 'coolant*', 'radiator*', 'thermostat*', 'water pump*', 'overheat*', 're gas*', 'regas*', 'warm air', 'hot air', 'not cold', 'not cooling'],
            'summary' => 'Stay cool in Accra traffic. A/C re-gas, leak tests and cooling-system repairs.',
            'includes' => ['A/C performance test', 'Re-gas & leak detection', 'Radiator & thermostat', 'Water pump & hoses'],
            'featured' => false,
        ],
        [
            'slug' => 'inspection',
            'name' => 'Pre-purchase & Roadworthy Check',
            'icon' => 'shield',
            'image' => 'service-inspection',
            'duration' => '60–90 min',
            'max_minutes' => 90,
            'keywords' => ['inspect*', 'roadworth*', 'road worth*', 'dvla', 'pre purchase', 'before buying', 'before i buy', 'buy a car', 'buying a car', 'buy this car', 'buying this car', 'used car', 'second hand'],
            'summary' => 'Buying a used car or due for DVLA roadworthy? Get a full report before you commit.',
            'includes' => ['100-point inspection', 'Accident & rust check', 'Road test', 'Written report with photos'],
            'featured' => false,
        ],
    ],

    /*
     * Maintenance planner: recommended intervals for a typical petrol car in hot, dusty
     * conditions. Always defer to the vehicle's owner's manual.
     */
    'maintenance' => [
        ['item' => 'Engine oil & filter', 'km' => 7500, 'months' => 6, 'service' => 'oil-change'],
        ['item' => 'Tyre rotation & pressure check', 'km' => 10000, 'months' => 6, 'service' => 'tyres'],
        ['item' => 'Brake pads & discs inspection', 'km' => 10000, 'months' => 12, 'service' => 'brakes'],
        ['item' => 'Air filter (sooner in Harmattan dust)', 'km' => 15000, 'months' => 12, 'service' => 'full-service'],
        ['item' => 'Cabin / A/C filter', 'km' => 15000, 'months' => 12, 'service' => 'air-conditioning'],
        ['item' => 'Battery health test', 'km' => 20000, 'months' => 12, 'service' => 'electrical'],
        ['item' => 'Wheel alignment', 'km' => 20000, 'months' => 12, 'service' => 'tyres'],
        ['item' => 'Brake fluid replacement', 'km' => 40000, 'months' => 24, 'service' => 'brakes'],
        ['item' => 'Coolant flush', 'km' => 40000, 'months' => 24, 'service' => 'air-conditioning'],
        ['item' => 'Spark plugs (standard)', 'km' => 40000, 'months' => 36, 'service' => 'engine'],
        ['item' => 'Transmission fluid', 'km' => 60000, 'months' => 48, 'service' => 'full-service'],
        ['item' => 'Timing belt (if fitted)', 'km' => 90000, 'months' => 60, 'service' => 'engine'],
    ],

    'stats' => [
        ['value' => '15+', 'label' => 'Years in business'],
        ['value' => '12', 'label' => 'Certified technicians'],
        ['value' => '9,000+', 'label' => 'Cars serviced'],
        ['value' => '12 mo', 'label' => 'Warranty on parts & labour'],
    ],

    'team' => [
        ['name' => 'Kwame Asante', 'role' => 'Workshop Manager', 'image' => 'team-1', 'bio' => '20 years on European and Japanese makes.'],
        ['name' => 'Yaw Boateng', 'role' => 'Master Technician', 'image' => 'team-2', 'bio' => 'Engine and transmission specialist.'],
        ['name' => 'Daniel Owusu', 'role' => 'Tyre & Alignment Lead', 'image' => 'team-3', 'bio' => 'Keeps every car tracking straight.'],
        ['name' => 'Abena Mensah', 'role' => 'Service Advisor', 'image' => 'team-4', 'bio' => 'Your first call for quotes and updates.'],
    ],

    // SAMPLE reviews: replace with genuine customer reviews before launch.
    'reviews' => [
        ['name' => 'Kofi A.', 'car' => 'Toyota Corolla', 'image' => 'review-1', 'rating' => 5, 'text' => 'Booked online, got a WhatsApp update when the car was ready, and the price matched the quote. Exactly what you want from a garage.'],
        ['name' => 'Ama S.', 'car' => 'Hyundai Elantra', 'image' => 'review-2', 'rating' => 5, 'text' => 'They found the A/C leak that two other shops missed. Clear explanation, no upselling.'],
        ['name' => 'Mr. Darko', 'car' => 'Nissan X-Trail', 'image' => 'review-3', 'rating' => 5, 'text' => 'I have serviced my cars here for years. Honest people and the work is always done right.'],
        ['name' => 'Eric T.', 'car' => 'Honda CR-V', 'image' => 'review-4', 'rating' => 4, 'text' => 'Pre-purchase inspection saved me from buying a car with hidden accident damage. Worth every cedi.'],
    ],

    'faqs' => [
        ['q' => 'Do I need an appointment?', 'a' => 'Walk-ins are welcome, but booking online guarantees your slot and usually means a shorter wait.'],
        ['q' => 'Will you call me before doing extra work?', 'a' => 'Always. We never carry out work beyond your booking without your approval of a written quote.'],
        ['q' => 'Do you use genuine parts?', 'a' => 'We fit genuine or OEM-equivalent parts and will tell you which before we start. All parts and labour carry a 12-month warranty.'],
        ['q' => 'How long will my car take?', 'a' => 'Most services are same-day. Each service shows a typical time; we will confirm a ready time when you drop off.'],
        ['q' => 'How do I pay?', 'a' => 'Mobile Money, card or cash when you collect your car.'],
        ['q' => 'Can I change or cancel my booking?', 'a' => 'Yes. Cancel from your account, or call / WhatsApp us and we will help you cancel it and book a new time.'],
    ],
];
