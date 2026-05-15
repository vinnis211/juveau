-- =============================================================================
-- PR1a: Game Core Foundation — Juveau on WoWonder 4.3.4
-- Migration: 001_game_core.sql
-- Created: 2026-04-18
-- =============================================================================

SET NAMES utf8mb4;
SET foreign_key_checks = 0;

-- ---------------------------------------------------------------------------
-- jv_game_seasons
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jv_game_seasons` (
    `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(190)     NOT NULL,
    `status`     ENUM('draft','active','ended') NOT NULL DEFAULT 'draft',
    `starts_at`  DATETIME         NULL DEFAULT NULL,
    `ends_at`    DATETIME         NULL DEFAULT NULL,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_dates`  (`starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- jv_game_challenges
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jv_game_challenges` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `season_id`   INT UNSIGNED  NOT NULL,
    `type`        VARCHAR(50)   NOT NULL,
    `title`       VARCHAR(190)  NOT NULL,
    `description` TEXT          NULL DEFAULT NULL,
    `points`      INT           NOT NULL DEFAULT 0,
    `config_json` TEXT          NULL DEFAULT NULL,
    `is_active`   TINYINT(1)    NOT NULL DEFAULT 1,
    `starts_at`   DATETIME      NULL DEFAULT NULL,
    `ends_at`     DATETIME      NULL DEFAULT NULL,
    `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_season`        (`season_id`),
    INDEX `idx_season_active` (`season_id`, `is_active`),
    INDEX `idx_type`          (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- jv_game_events
-- UNIQUE KEY on (season_id, event_key) is the idempotency anchor — do not remove.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jv_game_events` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `season_id`    INT UNSIGNED    NOT NULL,
    `user_id`      INT UNSIGNED    NOT NULL,
    `team_id`      INT UNSIGNED    NULL DEFAULT NULL,
    `event_type`   VARCHAR(50)     NOT NULL,
    `event_key`    VARCHAR(190)    NOT NULL,
    `payload_json` TEXT            NULL DEFAULT NULL,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY  `uq_season_event_key`           (`season_id`, `event_key`),
    INDEX       `idx_season_user_created`        (`season_id`, `user_id`,    `created_at`),
    INDEX       `idx_season_team_created`        (`season_id`, `team_id`,    `created_at`),
    INDEX       `idx_season_event_type_created`  (`season_id`, `event_type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- jv_points_ledger
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jv_points_ledger` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `season_id`       INT UNSIGNED    NOT NULL,
    `user_id`         INT UNSIGNED    NOT NULL,
    `team_id`         INT UNSIGNED    NULL DEFAULT NULL,
    `source_type`     VARCHAR(30)     NOT NULL,
    `source_ref`      VARCHAR(190)    NULL DEFAULT NULL,
    `source_event_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `points_delta`    INT             NOT NULL,
    `reason`          VARCHAR(255)    NOT NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_season_user`       (`season_id`, `user_id`),
    INDEX `idx_season_team`       (`season_id`, `team_id`),
    INDEX `idx_source_event`      (`source_event_id`),
    INDEX `idx_source_type_ref`   (`source_type`, `source_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;

-- =============================================================================
-- ROLLBACK (drop in reverse dependency order)
-- =============================================================================
-- DROP TABLE IF EXISTS `jv_points_ledger`;
-- DROP TABLE IF EXISTS `jv_game_events`;
-- DROP TABLE IF EXISTS `jv_game_challenges`;
-- DROP TABLE IF EXISTS `jv_game_seasons`;
