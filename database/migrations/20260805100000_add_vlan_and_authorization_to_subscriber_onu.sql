-- Migration: 20260805100000_add_vlan_and_authorization_to_subscriber_onu
-- Purpose: Store the provisioned VLAN ID and authorization timestamp/user when an ONU is
--          authorized and tagged to a subscriber from the Waiting Auth page.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscriber_onu
    ADD COLUMN vlan INT UNSIGNED NULL DEFAULT NULL AFTER ont_serial,
    ADD COLUMN authorized_at DATETIME NULL DEFAULT NULL AFTER vlan,
    ADD COLUMN authorized_by INT NULL DEFAULT NULL AFTER authorized_at,
    ADD KEY idx_sub_onu_authorized (authorized_at);
