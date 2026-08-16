-- Migration: 20260815170000_add_branch_id_to_team
-- Purpose: Tag each GPS broadcast in `team` with the broadcasting user's
--          branch (auto-filled from the user/employee record) so the
--          ticket-new "Locate Team" map can show only the team of the
--          selected branch.
-- Safe: YES
-- Destructive: NO

ALTER TABLE `team`
    ADD COLUMN `branch_id` INT UNSIGNED NULL AFTER `user_id`,
    ADD KEY `idx_team_branch_recorded` (`branch_id`, `recorded_at`),
    ADD CONSTRAINT `fk_team_branch`
        FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL;
