-- Migration: 20260808200000_add_ip_range_to_ip_configurations
-- Purpose: Add optional IP range from/to fields to ip_configurations for the
--          Main > Internal > IP Configuration tab (IP Range From / IP Range To).
-- Safe: YES
-- Destructive: NO

ALTER TABLE ip_configurations
    ADD COLUMN ip_range_from VARCHAR(45) NULL AFTER cidr,
    ADD COLUMN ip_range_to VARCHAR(45) NULL AFTER ip_range_from;
