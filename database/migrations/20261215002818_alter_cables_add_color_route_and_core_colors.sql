-- Migration: 20261215002818_alter_cables_add_color_route_and_core_colors
-- Purpose: Live-map fiber cable lines. Store the cable line color, the drawable
--          route (ordered [lat, lng] bend/move points as JSON) and the optional
--          per-core colors (JSON array of #RRGGBB values, one per fiber core).
--          The core count itself is the existing cables.fiber_count column.
-- Note: The cables table exists in schema.sql-based databases but no earlier
--       migration ever created it, so migration-built databases lack it.
--       Create it (current definition including the new columns) when missing,
--       and add the new columns only when an existing cables table lacks them.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS cables (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    cable_type VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'adss',
    fiber_count INT UNSIGNED NOT NULL DEFAULT 12,
    diameter_mm DECIMAL(6,2) DEFAULT NULL,
    weight_kg_per_m DECIMAL(6,3) DEFAULT NULL,
    line_color VARCHAR(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
    route_json TEXT COLLATE utf8mb4_unicode_ci NULL,
    core_colors_json TEXT COLLATE utf8mb4_unicode_ci NULL,
    from_node_id INT UNSIGNED DEFAULT NULL,
    to_node_id INT UNSIGNED DEFAULT NULL,
    installed_at DATE DEFAULT NULL,
    status VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
    notes TEXT COLLATE utf8mb4_unicode_ci NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT UNSIGNED DEFAULT NULL,
    deleted_by INT UNSIGNED DEFAULT NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cables_code (code),
    KEY idx_cables_from_node (from_node_id),
    KEY idx_cables_to_node (to_node_id),
    KEY idx_cables_status (status),
    KEY idx_cables_deleted (deleted_at),
    CONSTRAINT fk_cables_from_node FOREIGN KEY (from_node_id) REFERENCES nodes (id) ON DELETE SET NULL,
    CONSTRAINT fk_cables_to_node FOREIGN KEY (to_node_id) REFERENCES nodes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @cables_line_color_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cables' AND COLUMN_NAME = 'line_color'
);
SET @cables_line_color_sql = IF(@cables_line_color_exists = 0,
    'ALTER TABLE cables ADD COLUMN line_color VARCHAR(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''#2563eb''',
    'SELECT 1');
PREPARE cables_stmt FROM @cables_line_color_sql;
EXECUTE cables_stmt;
DEALLOCATE PREPARE cables_stmt;

SET @cables_route_json_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cables' AND COLUMN_NAME = 'route_json'
);
SET @cables_route_json_sql = IF(@cables_route_json_exists = 0,
    'ALTER TABLE cables ADD COLUMN route_json TEXT COLLATE utf8mb4_unicode_ci NULL',
    'SELECT 1');
PREPARE cables_stmt FROM @cables_route_json_sql;
EXECUTE cables_stmt;
DEALLOCATE PREPARE cables_stmt;

SET @cables_core_colors_json_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cables' AND COLUMN_NAME = 'core_colors_json'
);
SET @cables_core_colors_json_sql = IF(@cables_core_colors_json_exists = 0,
    'ALTER TABLE cables ADD COLUMN core_colors_json TEXT COLLATE utf8mb4_unicode_ci NULL',
    'SELECT 1');
PREPARE cables_stmt FROM @cables_core_colors_json_sql;
EXECUTE cables_stmt;
DEALLOCATE PREPARE cables_stmt;
