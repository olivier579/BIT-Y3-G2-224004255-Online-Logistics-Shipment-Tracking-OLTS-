-- OLTS sample data. Run AFTER schema.sql.
-- Demo logins (change them before any real use):
--   admin   : staff@olts.test    / Staff@12345   (username staff_admin, role admin)
--   staff   : operator@olts.test / Staff@12345   (username field_staff, role staff)
--   clients : amani@olts.test    / Client@12345
--             kigali@olts.test   / Client@12345
USE olts_db;

INSERT INTO users (user_id, username, email, password_hash, role) VALUES
(1, 'staff_admin',   'staff@olts.test',    '$2y$12$8/Bs.9BAJVtxcoQbgwrB1O9LhzDEzspm8uho/D9U9Ew7wpuRjRCyW', 'admin'),
(2, 'amani_trading', 'amani@olts.test',    '$2y$12$3853UqGwJm7qg6uiKek46eoNgem.Mx7mCHzl./nDFaCSTjEGTc7IW', 'client'),
(3, 'kigali_foods',  'kigali@olts.test',   '$2y$12$3853UqGwJm7qg6uiKek46eoNgem.Mx7mCHzl./nDFaCSTjEGTc7IW', 'client'),
(4, 'field_staff',   'operator@olts.test', '$2y$12$8/Bs.9BAJVtxcoQbgwrB1O9LhzDEzspm8uho/D9U9Ew7wpuRjRCyW', 'staff');

-- Clients 1 and 2 have logins; client 3 is a walk-in created by staff (no login).
INSERT INTO clients (client_id, user_id, company_name, contact_name, phone, email) VALUES
(1, 2,    'Amani Trading Ltd',  'Grace Uwase',    '+250788100200', 'amani@olts.test'),
(2, 3,    'Kigali Fresh Foods', 'Eric Habimana',  '+250788300400', 'kigali@olts.test'),
(3, NULL, 'Lakeside Crafts',    'Aline Mukamana', '+250788500600', 'info@lakesidecrafts.test');

-- status below always equals the newest row in shipment_updates for that shipment.
INSERT INTO shipments (shipment_id, client_id, tracking_no, origin, destination, status, created_by, created_at) VALUES
(1, 1, 'OLTS-20261105-A1B2C3', 'Kigali',       'Musanze', 'Delivered',       2, '2026-11-05 08:00:00'),
(2, 1, 'OLTS-20261112-D4E5F6', 'Kigali',       'Huye',    'In Transit',      2, '2026-11-12 09:15:00'),
(3, 2, 'OLTS-20261114-G7H8J9', 'Mombasa Port', 'Kigali',  'At Delivery Hub', 3, '2026-11-14 07:30:00'),
(4, 2, 'OLTS-20261118-K2L3M4', 'Kigali',       'Rubavu',  'Pending',         3, '2026-11-18 14:00:00'),
(5, 3, 'OLTS-20261119-N5P6Q7', 'Kigali',       'Rusizi',  'Exception',       1, '2026-11-19 10:00:00');

INSERT INTO shipment_updates (shipment_id, status, location, updated_by, updated_at) VALUES
(1, 'Pending',         'Kigali',                 2, '2026-11-05 08:00:00'),
(1, 'Picked Up',       'Kigali - Kimironko',     1, '2026-11-05 10:30:00'),
(1, 'In Transit',      'Nyabugogo',              1, '2026-11-05 13:00:00'),
(1, 'At Delivery Hub', 'Musanze hub',            1, '2026-11-06 09:00:00'),
(1, 'Delivered',       'Musanze',                1, '2026-11-06 15:20:00'),
(2, 'Pending',         'Kigali',                 2, '2026-11-12 09:15:00'),
(2, 'Picked Up',       'Kigali - Remera',        1, '2026-11-12 11:00:00'),
(2, 'In Transit',      'Muhanga',                1, '2026-11-13 08:45:00'),
(3, 'Pending',         'Mombasa Port',           3, '2026-11-14 07:30:00'),
(3, 'Picked Up',       'Mombasa Port',           1, '2026-11-14 12:00:00'),
(3, 'In Transit',      'Malaba border',          1, '2026-11-17 16:10:00'),
(3, 'At Delivery Hub', 'Kigali hub',             1, '2026-11-20 08:20:00'),
(4, 'Pending',         'Kigali',                 3, '2026-11-18 14:00:00'),
(5, 'Pending',         'Kigali',                 1, '2026-11-19 10:00:00'),
(5, 'Picked Up',       'Kigali - Nyamirambo',    1, '2026-11-19 13:00:00'),
(5, 'Exception',       'Kigali - customs check', 1, '2026-11-20 09:40:00');