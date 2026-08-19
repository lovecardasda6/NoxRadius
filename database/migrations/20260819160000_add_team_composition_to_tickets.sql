-- Add team_composition column to tickets (JSON array of personnel)
ALTER TABLE tickets
    ADD COLUMN team_composition JSON NULL AFTER close_notes;
