-- Migration: 20260808220000_seed_demo_radpostauth
-- Purpose: Seed demo RADIUS authentication rows (Access-Accept / Access-Reject) for the
--          last ~10 days so the dashboard "Authentication Sessions per Day" chart is
--          populated during development. Dates are relative to NOW() so the 14-day window
--          stays filled. Passwords are masked ('********') and never selected by the UI.
-- Safe: YES
-- Destructive: NO

INSERT INTO radpostauth (username, pass, reply, authdate, class)
VALUES
-- 10 days ago (3 accepts)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 10 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 10 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 10 DAY), 'pppoe'),
-- 9 days ago (4 accepts, 1 reject)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 9 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 9 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 9 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 9 DAY), 'pppoe'),
('demo-wrongpass', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 9 DAY), 'pppoe'),
-- 8 days ago (4 accepts)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 8 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 8 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 8 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 8 DAY), 'pppoe'),
-- 7 days ago (5 accepts, 1 reject)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
('lydiamaligaya', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
('demo-expired', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 7 DAY), 'pppoe'),
-- 6 days ago (4 accepts)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 6 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 6 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 6 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 6 DAY), 'pppoe'),
-- 5 days ago (6 accepts, 2 rejects)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('lydiamaligaya', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('renatomorales', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('demo-wrongpass', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
('demo-locked', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 5 DAY), 'pppoe'),
-- 4 days ago (5 accepts, 1 reject)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
('renatomorales', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
('demo-expired', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 4 DAY), 'pppoe'),
-- 3 days ago PEAK (9 accepts, 2 rejects)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('lydiamaligaya', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('renatomorales', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('carlosrondero', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('annasoriano', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('brianosorio', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('demo-wrongpass', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
('demo-locked', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 3 DAY), 'pppoe'),
-- 2 days ago (6 accepts)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
('lydiamaligaya', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
('annasoriano', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pppoe'),
-- 1 day ago (5 accepts, 1 reject)
('pauljamesmcartajena', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
('josefpadilla', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
('renatomorales', '********', 'Access-Accept', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
('demo-locked', '********', 'Access-Reject', DATE_SUB(NOW(), INTERVAL 1 DAY), 'pppoe'),
-- today (3 accepts)
('pauljamesmcartajena', '********', 'Access-Accept', NOW(), 'pppoe'),
('khristiancamarillo', '********', 'Access-Accept', NOW(), 'pppoe'),
('mariajeanparedes', '********', 'Access-Accept', NOW(), 'pppoe');
