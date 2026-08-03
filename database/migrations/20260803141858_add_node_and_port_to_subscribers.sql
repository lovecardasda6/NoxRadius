-- 20260803141858_add_node_and_port_to_subscribers.sql
-- Add node (NAP/Access Point) and port number to subscribers, selectable when changing expiration date.

ALTER TABLE subscribers
    ADD COLUMN node_id INT UNSIGNED NULL DEFAULT NULL AFTER plan_id,
    ADD COLUMN port_number VARCHAR(50) NULL DEFAULT NULL AFTER node_id,
    ADD KEY idx_subscribers_node (node_id);
