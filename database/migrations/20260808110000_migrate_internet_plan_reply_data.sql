-- Migration: 20260808110000_migrate_internet_plan_reply_data
-- Purpose: Backfill internet_plan_reply from internet_plans.radreply_attributes, then drop the old TEXT column.
-- Safe: NO
-- Destructive: YES (ALTER TABLE ... DROP COLUMN radreply_attributes)
-- Notes: Explicitly approved by the project owner. Existing "Attribute op value" lines are parsed and inserted
--        as rows; blank lines and lines starting with '#' are skipped. The old column is removed afterwards.

INSERT INTO internet_plan_reply (internet_plan_id, attribute_name, op, value)
WITH RECURSIVE ln AS (
    SELECT id AS plan_id, radreply_attributes AS rest
    FROM internet_plans
    WHERE radreply_attributes IS NOT NULL AND TRIM(radreply_attributes) <> ''
    UNION ALL
    SELECT plan_id, SUBSTRING(rest, LOCATE('\n', rest) + 1)
    FROM ln
    WHERE LOCATE('\n', rest) > 0
),
plines AS (
    SELECT plan_id, TRIM(SUBSTRING_INDEX(rest, '\n', 1)) AS raw_line
    FROM ln
),
valid AS (
    SELECT plan_id, raw_line
    FROM plines
    WHERE raw_line <> '' AND raw_line NOT LIKE '#%'
      AND raw_line REGEXP '^[^[:space:]]+[[:space:]]+(:=|==|\+=|=)[[:space:]]+.+$'
)
SELECT plan_id,
       LEFT(REGEXP_SUBSTR(raw_line, '^[^[:space:]]+'), 100) AS attribute_name,
       CASE
           WHEN raw_line REGEXP '^[^[:space:]]+[[:space:]]+:=' THEN ':='
           WHEN raw_line REGEXP '^[^[:space:]]+[[:space:]]+==' THEN '=='
           WHEN raw_line REGEXP '^[^[:space:]]+[[:space:]]+\+=' THEN '+='
           WHEN raw_line REGEXP '^[^[:space:]]+[[:space:]]+=' THEN '='
           ELSE '='
       END AS op,
       LEFT(REGEXP_REPLACE(raw_line, '^[^[:space:]]+[[:space:]]+(:=|==|\+=|=)[[:space:]]+', ''), 255) AS value
FROM valid;

ALTER TABLE internet_plans DROP COLUMN radreply_attributes;
