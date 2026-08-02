-- Migration: 20260801102131_create_nodes_table
-- Purpose: Create nodes table for network topology
-- Safe: YES
-- Destructive: NO

CREATE TABLE nodes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    type VARCHAR(100) NOT NULL DEFAULT '',
    ports INT UNSIGNED NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    coverage_m DECIMAL(10, 2) NULL,
    line_color VARCHAR(9) NOT NULL DEFAULT '#2563eb',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_nodes_parent (parent_id),
    CONSTRAINT fk_nodes_parent FOREIGN KEY (parent_id) REFERENCES nodes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
