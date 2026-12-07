-- ============================================================================
-- HomeCare - Seed Data (Realistic Demo Dataset)
-- All demo user passwords use: HomeCare2026!
-- Password hash generated with PHP password_hash('HomeCare2026!', PASSWORD_DEFAULT)
-- ============================================================================

USE homecare;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE maintenance_plans;
TRUNCATE TABLE reviews;
TRUNCATE TABLE intervention_reports;
TRUNCATE TABLE appointments;
TRUNCATE TABLE requests;
TRUNCATE TABLE technician_services;
TRUNCATE TABLE technicians;
TRUNCATE TABLE services;
TRUNCATE TABLE service_categories;
TRUNCATE TABLE properties;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (19 users: 1 Admin, 8 Customers, 10 Technicians)
-- ----------------------------------------------------------------------------
INSERT INTO users (id, full_name, email, password_hash, phone, role, is_active) VALUES
(1,  'Amira Ben Salem',     'admin@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 71 200 100', 'admin',      1),
(2,  'Nadia Mansour',       'nadia@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 22 410 111', 'customer',   1),
(3,  'Mehdi Trabelsi',      'mehdi@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 55 312 222', 'customer',   1),
(4,  'Salma Gharbi',        'salma@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 98 640 333', 'customer',   1),
(5,  'Houssem Bouazizi',    'houssem@homecare.tn',     '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 24 715 444', 'customer',   1),
(6,  'Ines Khelifi',        'ines@homecare.tn',        '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 50 820 555', 'customer',   1),
(7,  'Tarek Jaziri',        'tarek@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 29 190 666', 'customer',   1),
(8,  'Leila Ayari',         'leila@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 52 930 777', 'customer',   1),
(9,  'Walid Sassi',         'walid@homecare.tn',       '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 21 440 888', 'customer',   0),
(10, 'Ahmed Ben Ali',       'ahmed.tech@homecare.tn',  '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 001', 'technician', 1),
(11, 'Sami Haddad',         'sami.tech@homecare.tn',   '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 002', 'technician', 1),
(12, 'Youssef Dridi',       'youssef.tech@homecare.tn','$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 003', 'technician', 1),
(13, 'Karim Hamdi',         'karim.tech@homecare.tn',  '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 004', 'technician', 1),
(14, 'Bilel Ferchichi',     'bilel.tech@homecare.tn',  '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 005', 'technician', 1),
(15, 'Rami Jebali',         'rami.tech@homecare.tn',   '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 006', 'technician', 1),
(16, 'Nizar Chouchane',     'nizar.tech@homecare.tn',  '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 007', 'technician', 1),
(17, 'Fares Mejri',         'fares.tech@homecare.tn',  '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 008', 'technician', 1),
(18, 'Mounir Belhaj',       'mounir.tech@homecare.tn', '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 009', 'technician', 1),
(19, 'Khalil Chaabane',     'khalil.tech@homecare.tn', '$2y$10$lilJFVEeGlWUrup6D.gB1eoAm5S/YzXr5MGZbTtUfRj7Xu7kJeigC', '+216 20 111 010', 'technician', 1);

-- ----------------------------------------------------------------------------
-- 2. Properties (12 properties)
-- ----------------------------------------------------------------------------
INSERT INTO properties (id, user_id, label, property_type, address, city, notes) VALUES
(1,  2, 'Residence Les Jasmins Apt 4B', 'apartment', '14 Rue de Marseille',            'Tunis',     '4th floor with elevator, intercom code 402B'),
(2,  2, 'Villa Gammarth',               'villa',     '8 Avenue des Orangers',          'La Marsa',  'Garden gate on the left, dog on premises'),
(3,  3, 'Appartement Ennasr II',        'apartment', '22 Avenue Hedi Nouira',           'Ariana',    'Parking available in basement B2'),
(4,  3, 'Bureau Centre Urbain',         'office',    'Imm. Yasmin, Bureau 12',         'Tunis',     'Access only 08:30-17:30 weekdays'),
(5,  4, 'Maison El Menzah 6',           'house',     '5 Rue Ibn Khaldoun',             'Tunis',     'Main water shutoff valve in courtyard'),
(6,  5, 'Villa Sidi Bou Said',          'villa',     '19 Rue Habib Thameur',           'La Marsa',  'Historic facade, careful with exterior paint'),
(7,  6, 'Appartement Khzema',           'apartment', '41 Boulevard 14 Janvier',        'Sousse',    '3rd floor, concierge has spare key'),
(8,  6, 'Studio Corniche',              'apartment', '9 Rue de la Plage',              'Sousse',    'Seasonal rental unit'),
(9,  7, 'Maison Rades Foret',           'house',     '11 Rue des Pins',                'Ben Arous', 'Garage electrical subpanel at entrance'),
(10, 8, 'Appartement Lac 2',            'apartment', '30 Rue du Lac Leman',            'Tunis',     'Central AC unit on rooftop terrace'),
(11, 8, 'Villa Hammamet Nord',          'villa',     '72 Route Touristique',           'Nabeul',    'Pool pump room behind guest house'),
(12, 4, 'Local Commercial Ariana',      'office',    '3 Avenue de l''Independance',     'Ariana',    'Ground floor storefront');

-- ----------------------------------------------------------------------------
-- 3. Service Categories (8 required categories)
-- ----------------------------------------------------------------------------
INSERT INTO service_categories (id, name, slug, description, icon_name) VALUES
(1, 'Plumbing',            'plumbing',            'Leak detection, pipe repairs, faucets, water heaters, and drain clearing.', 'droplet'),
(2, 'Electrical',          'electrical',          'Circuit diagnostics, breaker panels, outlets, lighting, and safety grounding.', 'zap'),
(3, 'Air Conditioning',    'air-conditioning',    'Split & central AC installation, seasonal servicing, gas recharge, and cleaning.', 'wind'),
(4, 'Painting',            'painting',            'Interior and exterior wall painting, moisture treatment, and ceiling finishes.', 'paint'),
(5, 'Carpentry',           'carpentry',           'Door alignment, cabinet repair, custom shelving, locks, and wooden shutters.', 'hammer'),
(6, 'General Maintenance', 'general-maintenance', 'All-around handyman repairs, mounting, sealing, and minor masonry.', 'wrench'),
(7, 'Cleaning',            'cleaning',            'Deep residential cleaning, post-renovation cleanup, and facade washing.', 'sparkles'),
(8, 'Home Inspections',    'home-inspections',    'Comprehensive pre-purchase, seasonal, and dampness/safety home audits.', 'clipboard');

-- ----------------------------------------------------------------------------
-- 4. Services (16 services across the 8 categories)
-- ----------------------------------------------------------------------------
INSERT INTO services (id, category_id, name, description, base_price, estimated_duration_min, is_available) VALUES
(1,  1, 'Emergency Pipe & Leak Repair',     'Locate and seal active water leaks in supply pipes, joints, or under-sink traps.', 85.00,  90,  1),
(2,  1, 'Water Heater Servicing & Install', 'Descaling, thermostat replacement, or new electric/gas water heater installation.', 110.00, 120, 1),
(3,  2, 'Electrical Panel & Breaker Audit', 'Diagnose tripping breakers, replace faulty modules, and balance phase loads.', 95.00,  90,  1),
(4,  2, 'Lighting & Outlet Installation',   'Install LED fixtures, wall switches, grounded sockets, and surge protection.', 70.00,  60,  1),
(5,  3, 'Split AC Cleaning & Gas Check',    'Filter sanitization, evaporator coil wash, drain flush, and refrigerant check.', 90.00,  90,  1),
(6,  3, 'AC Compressor & Cooling Repair',   'Diagnose cooling loss, capacitor/fan replacement, and circuit pressure test.', 140.00, 150, 1),
(7,  4, 'Interior Room Repainting',         'Surface preparation, crack filling, primer, and two coats of washable paint.', 220.00, 240, 1),
(8,  4, 'Damp Wall & Ceiling Treatment',    'Anti-humidity sealing, scraping peeling plaster, and mold-resistant coating.', 160.00, 180, 1),
(9,  5, 'Door, Hinge & Lock Repair',        'Realign sagging wooden doors, replace mortise locks, and adjust frames.', 75.00,  60,  1),
(10, 5, 'Kitchen Cabinet & Shutter Fix',    'Repair cabinet hinges, drawer rails, and rolling/wooden window shutters.', 95.00,  120, 1),
(11, 6, 'Multi-Point Handyman Visit',       'Bundle small fixes: silicone joints, curtain rods, shelves, and minor hardware.', 65.00,  90,  1),
(12, 6, 'Waterproofing & Terrace Sealing',  'Inspect terrace joints and apply elastomeric waterproofing membrane.', 180.00, 180, 1),
(13, 7, 'Full Apartment Deep Cleaning',     'Kitchen degreasing, bathroom descaling, window tracks, and floor care.', 130.00, 180, 1),
(14, 7, 'Post-Repair Technical Cleanup',    'Fine dust removal, paint/plaster residue cleanup, and sanitization.', 150.00, 180, 1),
(15, 8, 'Full Home Technical Inspection',   '60-point check of plumbing, electrical safety, humidity, and structure.', 175.00, 150, 1),
(16, 8, 'Pre-Purchase Property Audit',      'Detailed condition report with repair estimates before buying or renting.', 240.00, 180, 1);

-- ----------------------------------------------------------------------------
-- 5. Technicians (10 technicians across cities and specialties)
-- ----------------------------------------------------------------------------
INSERT INTO technicians (id, user_id, specialty, bio, primary_city, service_cities, availability_status, available_days, available_periods, max_daily_jobs) VALUES
(1,  10, 'Master Plumber',            '12 years experience in residential leak detection and water heating systems.', 'Tunis',     'Tunis,Ariana,La Marsa,Ben Arous', 'available',   'Mon,Tue,Wed,Thu,Fri,Sat', 'both',      4),
(2,  11, 'Certified Electrician',     'Licensed low-voltage & residential panel specialist.',                           'Tunis',     'Tunis,Ariana,La Marsa',           'available',   'Mon,Tue,Wed,Thu,Fri',     'both',      4),
(3,  12, 'Senior Plumbing Specialist',  'Specialist in sanitary networks and water heaters; currently on medical leave.','Tunis',     'Tunis,Ben Arous',                 'unavailable', 'Mon,Tue,Wed,Thu,Fri',     'morning',   3),
(4,  13, 'Plumbing & Handyman Tech',  'Reliable residential plumber covering southern suburbs and Greater Tunis.',     'Ben Arous', 'Ben Arous,Tunis,Nabeul',          'available',   'Mon,Tue,Wed,Thu,Fri,Sat', 'both',      4),
(5,  14, 'HVAC & AC Engineer',        'Split, multi-split, and central AC maintenance and diagnostics.',              'La Marsa',  'La Marsa,Tunis,Ariana',           'available',   'Mon,Tue,Wed,Thu,Fri,Sat', 'both',      4),
(6,  15, 'Interior Painter & Plaster', 'Clean interior finishes, dampness remediation, and decorative coatings.',     'Ariana',    'Ariana,Tunis,La Marsa',           'busy',        'Tue,Wed,Thu,Fri,Sat',     'afternoon', 3),
(7,  16, 'Master Carpenter',          'Custom woodwork, doors, shutters, and lock mechanisms.',                       'Tunis',     'Tunis,Ariana,Ben Arous',          'available',   'Mon,Tue,Wed,Thu,Fri',     'both',      4),
(8,  17, 'Home Inspector & General',  'Technical diagnostics, thermal moisture checks, and general repairs.',         'Tunis',     'Tunis,Ariana,La Marsa,Sousse',    'available',   'Mon,Tue,Wed,Thu,Fri,Sat', 'both',      3),
(9,  18, 'Deep Cleaning Lead',        'Eco-friendly deep cleaning and post-renovation team supervisor.',              'Sousse',    'Sousse,Nabeul,Tunis',             'available',   'Mon,Tue,Wed,Thu,Fri,Sat', 'morning',   4),
(10, 19, 'HVAC & Electrical Tech',    'Dual-certified AC maintenance and domestic electrical troubleshooting.',       'Sousse',    'Sousse,Nabeul,Ben Arous',         'available',   'Mon,Tue,Wed,Thu,Fri',     'both',      4);

-- ----------------------------------------------------------------------------
-- 6. Technician Services (Skill matrix: primary vs secondary)
-- ----------------------------------------------------------------------------
INSERT INTO technician_services (technician_id, service_id, skill_level) VALUES
(1, 1, 'primary'),   (1, 2, 'primary'),   (1, 11, 'secondary'),
(2, 3, 'primary'),   (2, 4, 'primary'),   (2, 15, 'secondary'),
(3, 1, 'primary'),   (3, 2, 'primary'),
(4, 1, 'primary'),   (4, 2, 'secondary'), (4, 11, 'primary'),   (4, 12, 'secondary'),
(5, 5, 'primary'),   (5, 6, 'primary'),
(6, 7, 'primary'),   (6, 8, 'primary'),   (6, 12, 'secondary'),
(7, 9, 'primary'),   (7, 10, 'primary'),  (7, 11, 'secondary'),
(8, 15, 'primary'),  (8, 16, 'primary'),  (8, 11, 'primary'),   (8, 12, 'primary'),
(9, 13, 'primary'),  (9, 14, 'primary'),
(10, 5, 'primary'),  (10, 6, 'secondary'),(10, 3, 'secondary'), (10, 4, 'primary');

-- ----------------------------------------------------------------------------
-- 7. Maintenance Requests (15 realistic requests across statuses & months)
-- ----------------------------------------------------------------------------
INSERT INTO requests (id, reference_code, customer_id, property_id, service_id, assigned_technician_id, description, additional_notes, priority, preferred_date, preferred_period, status, estimated_cost, final_cost, admin_notes, created_at) VALUES
(1,  'HC-2026-0001', 2,  1,  1,  1,    'Continuous water dripping beneath the kitchen sink trap.',             'Water shuts off cleanly under sink.',  'high',   '2026-07-14', 'morning',   'completed',    95.00,  110.00, 'Approved standard plumbing dispatch.',    '2026-07-12 09:15:00'),
(2,  'HC-2026-0002', 3,  3,  5,  5,    'Living room split AC blowing warm air and leaking condensation.',       'Unit is 3 years old, mounted high.',   'normal', '2026-08-19', 'afternoon', 'completed',    95.00,  105.00, 'Seasonal service + drain unclog.',        '2026-08-17 14:20:00'),
(3,  'HC-2026-0003', 4,  5,  3,  2,    'Main breaker trips whenever oven and washing machine run together.',   'Panel located in hallway.',            'urgent', '2026-09-10', 'morning',   'completed',    120.00, 145.00, 'Urgent safety priority approved.',        '2026-09-09 08:30:00'),
(4,  'HC-2026-0004', 5,  6,  8,  6,    'Damp stains and bubbling paint on north bedroom ceiling.',             'Rainwater infiltration suspected.',    'normal', '2026-10-08', 'afternoon', 'completed',    175.00, 190.00, 'Assigned specialist painter.',            '2026-10-05 11:00:00'),
(5,  'HC-2026-0005', 6,  7,  13, 9,    'Full deep cleaning before new long-term tenants move in.',              'Apartment is unfurnished.',            'normal', '2026-10-24', 'morning',   'completed',    135.00, 135.00, 'Confirmed with Sousse team.',             '2026-10-21 16:40:00'),
(6,  'HC-2026-0006', 8,  10, 15, 8,    'Annual 60-point technical inspection prior to winter season.',         'Include rooftop AC drainage check.',   'low',    '2026-11-15', 'morning',   'completed',    175.00, 175.00, 'Inspection report delivered.',            '2026-11-12 10:10:00'),
(7,  'HC-2026-0007', 2,  2,  9,  7,    'Garden wooden entry door swells and deadbolt fails to lock.',          'Need sturdy outdoor-rated lock.',      'high',   '2026-12-08', 'morning',   'in_progress',  90.00,  NULL,   'Technician currently on site.',           '2026-11-28 09:45:00'),
(8,  'HC-2026-0008', 3,  4,  4,  2,    'Install 4 LED ceiling panels and 2 grounded desk outlets.',          'Office hours access only.',            'normal', '2026-12-09', 'morning',   'confirmed',    130.00, NULL,   'Customer confirmed morning slot.',        '2026-12-01 13:20:00'),
(9,  'HC-2026-0009', 7,  9,  2,  4,    'Water heater takes over 2 hours to warm up and makes popping noise.',  '80L vertical tank in utility room.',   'normal', '2026-12-10', 'afternoon', 'assigned',     125.00, NULL,   'Waiting for technician confirmation.',    '2026-12-02 15:05:00'),
(10, 'HC-2026-0010', 8,  11, 5,  10,   'Pre-winter servicing for two split AC units in guest villa.',          'Caretaker will open the villa.',        'low',    '2026-12-11', 'morning',   'confirmed',    160.00, NULL,   'Dual units quoted.',                      '2026-12-03 10:50:00'),
(11, 'HC-2026-0011', 2,  1,  1,  NULL, 'Bathroom mixer tap leaks continuously when closed.',                 'Morning preferred before work.',       'high',   '2026-12-12', 'morning',   'pending',      NULL,   NULL,   NULL,                                      '2026-12-05 17:30:00'),
(12, 'HC-2026-0012', 4,  12, 3,  NULL, 'Shopfront sign lighting flickers and smells slightly warm.',          'Urgent electrical check needed.',      'urgent', '2026-12-10', 'morning',   'under_review', 110.00, NULL,   'Quotation prepared; ready for matching.', '2026-12-06 08:40:00'),
(13, 'HC-2026-0013', 5,  6,  11, NULL, 'Mount two heavy mirrors, fix balcony latch, re-seal shower edge.',   'Wall anchors needed for stone wall.',  'normal', '2026-12-14', 'afternoon', 'pending',      NULL,   NULL,   NULL,                                      '2026-12-06 19:15:00'),
(14, 'HC-2026-0014', 6,  8,  14, NULL, 'Post-renovation cleanup needed after kitchen tiling.',               'Dust on built-in cupboards.',          'normal', '2026-12-15', 'morning',   'rejected',     NULL,   NULL,   'Duplicate request submitted by mistake.', '2026-11-20 12:00:00'),
(15, 'HC-2026-0015', 7,  9,  7,  NULL, 'Repaint hallway and living room walls.',                             'Cancelled by customer.',               'low',    '2026-12-18', 'afternoon', 'cancelled',    NULL,   NULL,   'Customer postponed until spring.',        '2026-11-25 16:00:00');

-- ----------------------------------------------------------------------------
-- 8. Appointments (10 appointments)
-- ----------------------------------------------------------------------------
INSERT INTO appointments (id, request_id, technician_id, scheduled_date, time_period, start_time, end_time, status, customer_confirmed, notes) VALUES
(1,  1,  1,  '2026-07-14', 'morning',   '08:30:00', '10:00:00', 'completed',            1, 'Completed on schedule.'),
(2,  2,  5,  '2026-08-19', 'afternoon', '13:30:00', '15:00:00', 'completed',            1, 'AC drain flushed and tested.'),
(3,  3,  2,  '2026-09-10', 'morning',   '08:30:00', '10:30:00', 'completed',            1, 'Replaced 32A differential breaker.'),
(4,  4,  6,  '2026-10-08', 'afternoon', '13:30:00', '16:30:00', 'completed',            1, 'Anti-damp coat applied.'),
(5,  5,  9,  '2026-10-24', 'morning',   '08:30:00', '11:30:00', 'completed',            1, 'Full handover clean completed.'),
(6,  6,  8,  '2026-11-15', 'morning',   '09:00:00', '11:30:00', 'completed',            1, '60-point inspection checklist signed.'),
(7,  7,  7,  '2026-12-08', 'morning',   '08:30:00', '10:30:00', 'confirmed',            1, 'New cylinder lock brought by technician.'),
(8,  8,  2,  '2026-12-09', 'morning',   '09:00:00', '11:00:00', 'confirmed',            1, 'Access badge waiting at reception.'),
(9,  9,  4,  '2026-12-10', 'afternoon', '13:30:00', '15:30:00', 'proposed',             0, 'Proposed afternoon slot awaiting confirmation.'),
(10, 10, 10, '2026-12-11', 'morning',   '08:30:00', '11:00:00', 'confirmed',            1, 'Confirmed for both split units.');

-- ----------------------------------------------------------------------------
-- 9. Intervention Reports (6 reports for completed requests)
-- ----------------------------------------------------------------------------
INSERT INTO intervention_reports (id, request_id, technician_id, work_performed, materials_used, final_cost, completion_date, observations) VALUES
(1, 1, 1, 'Dismantled corroded PVC trap, cleaned drain elbow, installed new reinforced siphon and tested under full flow.', '40mm PVC siphon kit, PTFE tape, rubber seals', 110.00, '2026-07-14', 'Recommend replacing flexible supply hose within 12 months.'),
(2, 2, 5, 'Cleared blocked condensate drain line, deep-washed indoor evaporator coil, checked R410A pressure (normal).', 'Coil cleaner foam, condensate flush', 105.00, '2026-08-19', 'Outdoor unit clear of debris; filter should be rinsed monthly.'),
(3, 3, 2, 'Identified overheating 20A circuit breaker feeding kitchen appliances; rebalanced load and installed new 32A differential.', '32A Type-A differential breaker, 6mm2 copper bridge', 145.00, '2026-09-10', 'Earthing resistance tested within safe threshold.'),
(4, 4, 6, 'Scraped blistered plaster, treated surface with fungicidal wash, applied two coats of breathable anti-damp primer & paint.', 'Anti-fungal primer, 2.5L damp-seal paint, putty', 190.00, '2026-10-08', 'Roof flashing above north wall should be checked before heavy rain.'),
(5, 5, 9, 'Deep cleaned kitchen cabinetry, oven hood, bathroom tiles, window tracks, and sanitized all floors.', 'Neutral stone cleaner, descaler, microfiber cloths', 135.00, '2026-10-24', 'Property ready for tenant handover.'),
(6, 6, 8, 'Completed 60-point plumbing, electrical, HVAC, and dampness audit across all rooms and rooftop terrace.', 'Digital moisture meter, socket tester, thermal probe', 175.00, '2026-11-15', 'Overall excellent condition; minor silicone refresh advised on terrace.');

-- ----------------------------------------------------------------------------
-- 10. Customer Reviews (5 reviews on completed requests)
-- ----------------------------------------------------------------------------
INSERT INTO reviews (id, request_id, customer_id, technician_id, rating, comment) VALUES
(1, 1, 2, 1, 5, 'Ahmed arrived right on time, fixed the leak cleanly, and explained everything clearly.'),
(2, 2, 3, 5, 5, 'Very thorough AC cleaning. No more dripping and cooling is noticeably stronger.'),
(3, 3, 4, 2, 5, 'Fast emergency response and very reassuring safety check on our electrical panel.'),
(4, 4, 5, 6, 4, 'Great wall finish and clean workspace; arrived 15 minutes late due to traffic.'),
(5, 6, 8, 8, 5, 'Detailed inspection report helped us plan preventive maintenance with confidence.');

-- ----------------------------------------------------------------------------
-- 11. Preventive Maintenance Plans (10 plans: upcoming, overdue, active)
-- ----------------------------------------------------------------------------
INSERT INTO maintenance_plans (id, customer_id, property_id, service_id, title, interval_months, last_done_date, next_due_date, status, notes) VALUES
(1,  2, 1,  5,  'Semi-Annual Living Room AC Service',     6,  '2026-06-15', '2026-12-15', 'active',    'Before peak winter heating mode.'),
(2,  2, 2,  15, 'Annual Villa Technical Inspection',     12, '2025-11-20', '2026-11-20', 'active',    'Overdue check for roof & garden plumbing.'),
(3,  3, 3,  2,  'Water Heater Descaling',                12, '2026-01-10', '2027-01-10', 'active',    'Hard water zone requires yearly anode check.'),
(4,  3, 4,  3,  'Office Electrical Safety Audit',        12, '2025-12-01', '2026-12-01', 'active',    'Overdue annual compliance check.'),
(5,  4, 5,  1,  'Annual Plumbing & Valve Check',         12, '2026-07-01', '2027-07-01', 'active',    'Check main courtyard shutoff valve.'),
(6,  5, 6,  12, 'Pre-Winter Terrace Waterproofing',      12, '2025-10-15', '2026-10-15', 'active',    'Overdue sealing inspection.'),
(7,  6, 7,  13, 'Seasonal Deep Clean',                   6,  '2026-10-24', '2027-04-24', 'active',    'Between rental seasons.'),
(8,  7, 9,  5,  'Split AC Filter & Gas Check',           6,  '2026-06-20', '2026-12-20', 'active',    'Upcoming this month.'),
(9,  8, 10, 15, 'Annual Lac 2 Apartment Inspection',     12, '2026-11-15', '2027-11-15', 'active',    'Completed last month; next due Nov 2027.'),
(10, 8, 11, 7,  'Coastal Villa Exterior Touch-up',       24, '2025-05-01', '2027-05-01', 'paused',    'Paused until spring renovation ends.');
