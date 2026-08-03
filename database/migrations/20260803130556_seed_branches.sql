-- NXR-20260803-130556
-- Seed default branches (branch CRUD module already exists; table was empty).
-- Additive seed data only. See docs/feature/changelog/branches/change_log_2026-08-03_130556.md

INSERT INTO branches (code, name, address, city, status)
VALUES
    ('MAIN', 'Main Office', '123 National Highway', 'Cagayan de Oro City', 'active'),
    ('NORTH', 'North Branch', '456 Mabini St.', 'Malaybalay City', 'active'),
    ('SOUTH', 'South Branch', '789 Rizal Ave.', 'Davao City', 'active');
