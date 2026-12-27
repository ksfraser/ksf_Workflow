-- =============================================================================
-- ksf_workflow — Workflow Engine schema
-- =============================================================================
-- Tables for workflow definitions, legs (transitions), and leg actions.
-- These are standalone tables (no FA table prefix) because this library is
-- framework-agnostic. FA modules that consume it prefix their own tables
-- with 0_ as usual.
-- =============================================================================

-- -----------------------------------------------------------
-- 1. Workflow definitions
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `workflow_definitions` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(64) NOT NULL COMMENT 'e.g. ticket, quote, lead, customer',
    `initial_state` VARCHAR(64) NOT NULL DEFAULT 'new',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_name_entity` (`name`, `entity_type`),
    KEY `idx_entity_type` (`entity_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 2. Workflow legs (from_state → to_state + condition + active)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `workflow_legs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `definition_id` INT(11) NOT NULL,
    `from_state` VARCHAR(64) NOT NULL,
    `to_state` VARCHAR(64) NOT NULL,
    `condition` JSON DEFAULT NULL COMMENT 'condition JSON; null = always match',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_definition` (`definition_id`),
    KEY `idx_from_to` (`from_state`, `to_state`),
    CONSTRAINT `fk_legs_definition`
        FOREIGN KEY (`definition_id`) REFERENCES `workflow_definitions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 3. Workflow leg actions (leg_id → action + sort_order)
-- Multiple actions per leg, executed in sort_order.
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `workflow_leg_actions` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `leg_id` INT(11) NOT NULL,
    `name` VARCHAR(100) NOT NULL DEFAULT '',
    `action_type` VARCHAR(64) NOT NULL COMMENT 'update_field, set_field, calculate, create_record, trigger_event, send_email, assign_to, add_note, webhook, http_request, condition, load_record, load_related, chain',
    `action_config` JSON DEFAULT NULL COMMENT 'action-specific configuration',
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_leg` (`leg_id`),
    KEY `idx_leg_order` (`leg_id`, `sort_order`),
    CONSTRAINT `fk_leg_actions_leg`
        FOREIGN KEY (`leg_id`) REFERENCES `workflow_legs` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
