-- Migration: 20260804140100_seed_demo_radacct_logouts
-- Purpose: Seed demo RADIUS accounting rows so the subscriber profile "Last Logoff" and its
--          Logout Date & Time list are populated during development.
-- Safe: YES
-- Destructive: NO

INSERT INTO radacct (acctsessionid, acctuniqueid, username, nasipaddress, nasportid, acctstarttime, acctstoptime, acctsessiontime, acctterminatecause, framedipaddress, calledstationid, callingstationid)
VALUES
('demo0001', 'demo0000000000000000000000000001', 'pauljamesmcartajena', '192.168.1.1', '0', '2026-08-01 08:12:00', '2026-08-01 20:45:00', 45180, 'User-Request', '10.0.1.18', '00-00-00-00-00-00', '00-11-22-33-44-01'),
('demo0002', 'demo0000000000000000000000000002', 'pauljamesmcartajena', '192.168.1.1', '0', '2026-08-02 07:50:00', '2026-08-02 22:03:00', 51180, 'User-Request', '10.0.1.18', '00-00-00-00-00-00', '00-11-22-33-44-01'),
('demo0003', 'demo0000000000000000000000000003', 'pauljamesmcartajena', '192.168.1.1', '0', '2026-08-03 08:05:00', '2026-08-03 23:30:00', 55500, 'Lost-Carrier', '10.0.1.18', '00-00-00-00-00-00', '00-11-22-33-44-01'),
('demo0004', 'demo0000000000000000000000000004', 'pauljamesmcartajena', '192.168.1.1', '0', '2026-08-04 07:30:00', '2026-08-04 18:22:00', 39120, 'User-Request', '10.0.1.18', '00-00-00-00-00-00', '00-11-22-33-44-01'),
('demo0005', 'demo0000000000000000000000000005', 'khristiancamarillo', '192.168.1.1', '0', '2026-08-02 09:00:00', '2026-08-02 19:00:00', 36000, 'User-Request', '10.0.1.65', '00-00-00-00-00-00', '00-11-22-33-44-02'),
('demo0006', 'demo0000000000000000000000000006', 'khristiancamarillo', '192.168.1.1', '0', '2026-08-03 08:30:00', '2026-08-03 21:15:00', 45900, 'User-Request', '10.0.1.65', '00-00-00-00-00-00', '00-11-22-33-44-02'),
('demo0007', 'demo0000000000000000000000000007', 'mariajeanparedes', '192.168.1.1', '0', '2026-08-03 10:00:00', '2026-08-03 18:40:00', 31200, 'Lost-Carrier', '10.0.1.70', '00-00-00-00-00-00', '00-11-22-33-44-03'),
('demo0008', 'demo0000000000000000000000000008', 'mariajeanparedes', '192.168.1.1', '0', '2026-08-04 09:10:00', '2026-08-04 17:55:00', 31500, 'User-Request', '10.0.1.70', '00-00-00-00-00-00', '00-11-22-33-44-03');
