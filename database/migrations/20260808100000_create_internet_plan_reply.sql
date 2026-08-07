-- Migration: 20260808100000_create_internet_plan_reply
-- Purpose: Create internet_plan_reply table (one-to-many RADIUS reply attributes per internet plan)
-- Safe: YES
-- Destructive: NO
-- Notes: Child rows under internet_plans. Each row is pushed to radreply for subscribers on the plan.

CREATE TABLE internet_plan_reply (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    internet_plan_id INT UNSIGNED NOT NULL,
    attribute_name VARCHAR(100) NOT NULL,
    op VARCHAR(5) NOT NULL DEFAULT '=',
    value VARCHAR(255) NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_internet_plan_reply_plan (internet_plan_id),
    CONSTRAINT fk_internet_plan_reply_plan FOREIGN KEY (internet_plan_id) REFERENCES internet_plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
