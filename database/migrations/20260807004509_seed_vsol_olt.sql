-- Migration: 20260807004509_seed_vsol_olt
-- Purpose: Register the deployed VSOL V1600GS-F OLT device so its ONUs can be
--          centralized in NoxRadius. Access is via telnet (port 23); SSH and
--          SNMP are disabled on the device, so telnet credentials are stored in
--          the ssh_username / ssh_password columns (the only login pair columns
--          available on olt_devices today).
-- Safe: YES
-- Destructive: NO

INSERT INTO olt_devices (
    node_id,
    model,
    management_ip,
    management_port,
    snmp_version,
    snmp_community,
    ssh_username,
    ssh_password,
    pon_port_count,
    onu_max,
    poller_enabled,
    note
) VALUES (
    NULL,
    'VSOL V1600GS-F',
    '10.99.0.254',
    23,
    '2c',
    NULL,
    'paul',
    'Cartajena12!',
    1,
    64,
    1,
    'VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username/password = telnet login.'
);
