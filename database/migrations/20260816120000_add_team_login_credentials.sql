-- Migration: 20260816120000_add_team_login_credentials
-- Purpose: Give each team its own portal login (username + password_hash) and
--          its own GPS coordinates (longitude + latitude) so the Team Portal
--          can authenticate a team directly and broadcast the team's live
--          location onto the `teams` row (avoiding the users FK on the `team`
--          GPS table, since a team session has no users.id).
--          Username uniqueness is enforced in app code among non-deleted teams.
-- Safe: YES
-- Destructive: NO

ALTER TABLE `teams`
    ADD COLUMN `username` VARCHAR(100) NULL AFTER `description`,
    ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `username`,
    ADD COLUMN `longitude` DECIMAL(11,7) NULL AFTER `password_hash`,
    ADD COLUMN `latitude` DECIMAL(10,7) NULL AFTER `longitude`,
    ADD KEY `idx_teams_username` (`username`);
