-- =====================================================================
--  SHART — Social Prediction Platform · MySQL Schema (MySQL 8.x / MariaDB)
--  Mirrors the frontend localStorage data model (js/app.js).
--  Virtual Shart Coins only · No real money · Frontend-prototype ready.
-- ---------------------------------------------------------------------
--  Import:
--     mysql -u root -p < db/schema.sql
--  Or from the mysql prompt:
--     source db/schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `shart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `shart`;

-- Reset (reverse dependency order) so the file is re-runnable.
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS `v_user_balances`;
DROP TABLE IF EXISTS `matchup_bets`;
DROP TABLE IF EXISTS `matchup_options`;
DROP TABLE IF EXISTS `matchups`;
DROP TABLE IF EXISTS `shart_payouts`;
DROP TABLE IF EXISTS `predictions`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `shart_options`;
DROP TABLE IF EXISTS `sharts`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  USERS  (localStorage key: "shart_users")
--  Frontend stored a plaintext password; the PHP backend should use
--  password_hash()/password_verify() (bcrypt). Column is `password_hash`.
-- =====================================================================
CREATE TABLE `users` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`       VARCHAR(32)  NOT NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `role`           ENUM('user','admin') NOT NULL DEFAULT 'user',  -- root admin creates matchups
  `last_daily`     DATE         DEFAULT NULL,      -- daily bonus claimed on (YYYY-MM-DD)
  `last_invite`    DATE         DEFAULT NULL,      -- invite reward claimed on (YYYY-MM-DD)
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SHARTS  (localStorage key: "shart_data")
--  Lifecycle: DRAFT → OPEN → FULL → LOCKED → SETTLED  (or → CANCELLED)
--  NOTE: the winning-option FK is added after `shart_options` exists
--  (see ALTER below) to break the sharts <-> shart_options cycle.
-- =====================================================================
CREATE TABLE `sharts` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`             VARCHAR(6)   NOT NULL,          -- e.g. X7K92P
  `name`             VARCHAR(60)  NOT NULL,
  `question`         VARCHAR(160) NOT NULL,
  `entry_coins`      INT UNSIGNED NOT NULL,
  `max_players`      INT UNSIGNED NOT NULL,
  `deadline`         DATETIME     DEFAULT NULL,
  `location`         VARCHAR(120) DEFAULT NULL,
  `verification`     ENUM('automatic','host','community','evidence','multiple')
                     NOT NULL DEFAULT 'automatic',
  `status`           ENUM('DRAFT','OPEN','FULL','LOCKED','SETTLED','CANCELLED')
                     NOT NULL DEFAULT 'OPEN',
  `host_id`          INT UNSIGNED NOT NULL,           -- creator
  `result_option_id` INT UNSIGNED DEFAULT NULL,       -- winning option (set at settle)
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `settled_at`       TIMESTAMP    NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sharts_code` (`code`),
  KEY `idx_sharts_host`   (`host_id`),
  KEY `idx_sharts_status` (`status`),
  CONSTRAINT `fk_sharts_host` FOREIGN KEY (`host_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  SHART_OPTIONS  (the options[] array on each shart, 2–5 options)
--  `position` preserves the frontend array index (0-based).
-- =====================================================================
CREATE TABLE `shart_options` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shart_id`  INT UNSIGNED NOT NULL,
  `position`  TINYINT UNSIGNED NOT NULL,
  `label`     VARCHAR(60)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_option_position` (`shart_id`, `position`),
  UNIQUE KEY `uq_option_label`    (`shart_id`, `label`),
  CONSTRAINT `fk_options_shart` FOREIGN KEY (`shart_id`) REFERENCES `sharts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Now that `shart_options` exists, wire up the winning-option FK.
ALTER TABLE `sharts`
  ADD CONSTRAINT `fk_sharts_result`
  FOREIGN KEY (`result_option_id`) REFERENCES `shart_options` (`id`) ON DELETE SET NULL;

-- =====================================================================
--  TRANSACTIONS  (localStorage key: "shart_transactions")  — coin ledger
--  `amount` is SIGNED: positive = credit, negative = debit.
--  A user's balance is the SUM(amount) across their rows (see view below).
-- =====================================================================
CREATE TABLE `transactions` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    NOT NULL,
  `type`        ENUM(
                  'WELCOME_BONUS',
                  'SHART_ENTRY',
                  'SHART_WIN',
                  'SHART_REFUND',
                  'REFERRAL_REWARD',
                  'SOCIAL_SHARE_REWARD',
                  'DAILY_BONUS',
                  'MATCHUP_STAKE',
                  'MATCHUP_WIN',
                  'MATCHUP_REFUND'
                ) NOT NULL,
  `label`       VARCHAR(160)    NOT NULL,
  `amount`      INT             NOT NULL,           -- signed
  `shart_id`    INT UNSIGNED    DEFAULT NULL,       -- set for SHART_ENTRY / SHART_WIN / SHART_REFUND
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tx_user_time` (`user_id`, `created_at`),
  KEY `idx_tx_type`      (`type`),
  CONSTRAINT `fk_tx_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_tx_shart` FOREIGN KEY (`shart_id`) REFERENCES `sharts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  PREDICTIONS  (the predictions{option:[users]} map, normalised)
--  One pick per user per shart — switching a pick updates the row.
--  Player count  = COUNT(*) WHERE shart_id = ?.
--  Pool          = sharts.entry_coins * player_count.
-- =====================================================================
CREATE TABLE `predictions` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shart_id`   INT UNSIGNED    NOT NULL,
  `user_id`    INT UNSIGNED    NOT NULL,
  `option_id`  INT UNSIGNED    NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pred_user_shart` (`shart_id`, `user_id`),   -- one pick per user per shart
  KEY `idx_pred_shart`  (`shart_id`),
  KEY `idx_pred_user`   (`user_id`),
  KEY `idx_pred_option` (`option_id`),
  CONSTRAINT `fk_pred_shart`  FOREIGN KEY (`shart_id`)  REFERENCES `sharts` (`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_pred_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)        ON DELETE CASCADE,
  CONSTRAINT `fk_pred_option` FOREIGN KEY (`option_id`) REFERENCES `shart_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SHART_PAYOUTS  (the winners[] + payouts{} maps at settlement)
--  Integer payout per winner; the remainder is distributed 1 coin at a
--  time to the first winners so the total always equals the pool.
-- =====================================================================
CREATE TABLE `shart_payouts` (
  `id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shart_id`  INT UNSIGNED    NOT NULL,
  `user_id`   INT UNSIGNED    NOT NULL,
  `amount`    INT UNSIGNED    NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payout_user_shart` (`shart_id`, `user_id`),
  KEY `idx_payout_shart` (`shart_id`),
  CONSTRAINT `fk_payout_shart` FOREIGN KEY (`shart_id`) REFERENCES `sharts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payout_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SESSIONS  (optional — server-side session store for the PHP backend;
--  replaces the transient "shart_currentUser" localStorage entry)
-- =====================================================================
CREATE TABLE `sessions` (
  `id`         VARCHAR(64)  NOT NULL,               -- session token / id
  `user_id`    INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP    NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user` (`user_id`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  MATCHUPS  (admin-created fixed-odds bets, e.g. sports tournaments)
--  Created by a root admin (users.role='admin'). Users stake on either
--  side at odds fixed by the admin. Payout = stake * odds (rounded down).
--  Lifecycle: OPEN → LOCKED → SETTLED  (or → CANCELLED → refunded)
-- =====================================================================
CREATE TABLE `matchups` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`           VARCHAR(6)   NOT NULL,          -- e.g. M4TCH1
  `title`          VARCHAR(80)  NOT NULL,          -- e.g. "India vs Australia"
  `category`       VARCHAR(40)  NOT NULL DEFAULT 'Sports',  -- free-form tag/sport
  `note`           VARCHAR(160) DEFAULT NULL,      -- optional blurb
  `status`         ENUM('OPEN','LOCKED','SETTLED','CANCELLED') NOT NULL DEFAULT 'OPEN',
  `stake_min`      INT UNSIGNED NOT NULL DEFAULT 25,
  `deadline`       DATETIME     DEFAULT NULL,
  `created_by`     INT UNSIGNED NOT NULL,          -- admin user id
  `admin_only`     TINYINT(1)   NOT NULL DEFAULT 0,-- 1 = hidden from regular users (admin panel only)
  `result_side`    TINYINT      DEFAULT NULL,      -- winning side index (0-based), set at settle
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `settled_at`     TIMESTAMP    NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matchups_code` (`code`),
  KEY `idx_matchups_status` (`status`),
  CONSTRAINT `fk_matchups_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  MATCHUP_OPTIONS  (the two sides of a matchup, each with fixed odds)
--  `side` is 0-based (0 = home/first, 1 = away/second). Exactly 2 sides.
--  `odds` is a decimal multiplier, e.g. 1.85 → stake 100 pays 185.
-- =====================================================================
CREATE TABLE `matchup_options` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `matchup_id` INT UNSIGNED NOT NULL,
  `side`       TINYINT UNSIGNED NOT NULL,          -- 0 or 1
  `label`      VARCHAR(60)  NOT NULL,
  `odds`       DECIMAL(6,3) NOT NULL,              -- e.g. 1.850
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_moption_side` (`matchup_id`, `side`),
  CONSTRAINT `fk_moption_matchup` FOREIGN KEY (`matchup_id`) REFERENCES `matchups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  MATCHUP_BETS  (one stake per user per matchup; re-staking updates the row)
--  `payout` = FLOOR(stake * odds) is written at settlement; null until settled.
-- =====================================================================
CREATE TABLE `matchup_bets` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `matchup_id` INT UNSIGNED    NOT NULL,
  `user_id`    INT UNSIGNED    NOT NULL,
  `side`       TINYINT UNSIGNED NOT NULL,          -- side the user backed
  `stake`      INT UNSIGNED    NOT NULL,
  `payout`     INT UNSIGNED    DEFAULT NULL,       -- set when settled
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mbet_user_matchup` (`matchup_id`, `user_id`),  -- one bet per user per matchup
  KEY `idx_mbet_matchup` (`matchup_id`),
  KEY `idx_mbet_user`    (`user_id`),
  CONSTRAINT `fk_mbet_matchup` FOREIGN KEY (`matchup_id`) REFERENCES `matchups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mbet_user`    FOREIGN KEY (`user_id`)    REFERENCES `users` (`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  VIEW: per-user coin balance (SUM of signed ledger amounts)
--  Replicates getBalance() from js/app.js, per user.
-- =====================================================================
CREATE VIEW `v_user_balances` AS
SELECT
  u.`id`                              AS `user_id`,
  u.`username`,
  COALESCE(SUM(t.`amount`), 0)        AS `balance`
FROM `users` u
LEFT JOIN `transactions` t ON t.`user_id` = u.`id`
GROUP BY u.`id`, u.`username`;


-- =====================================================================
--  SEED DATA — matches seedDemo() in js/app.js (demo shart X7K92P).
--  Demo login:  username "player01"  ·  password "demo123"
--  The 6 non-host players are seeded NPCs so the demo pool (700) works.
-- =====================================================================
START TRANSACTION;

-- Users. player01's hash = password_hash("demo123", PASSWORD_BCRYPT).
-- NPC rows get an unusable hash so nobody can log in as them.
-- admin's hash = password_hash("admin123", PASSWORD_BCRYPT); role='admin'.
INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `created_at`) VALUES
  (1, 'player01',  '$2y$12$d7goLiIJj48JYLgl/MRl6O7EjmvQl7ii.e3l1q66YLsmrcXLLQrr.', 'user',  NOW() - INTERVAL 2 DAY),
  (2, 'rocky_fan', '!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (3, 'neon_trex', '!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (4, 'zulu_war',  '!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (5, 'mango_loco','!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (6, 'tiki_taka', '!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (7, 'kaboom99',  '!no-login', 'user', NOW() - INTERVAL 2 DAY),
  (8, 'admin',     '$2y$12$1Cl0dWXytJn1SXoaWZ9kh.ThsI1Qpm3/qowQnzjbme/PrMeSv6jcu', 'admin', NOW() - INTERVAL 5 DAY);

-- Demo shart.
INSERT INTO `sharts`
  (`id`, `code`, `name`, `question`, `entry_coins`, `max_players`,
   `deadline`, `location`, `verification`, `status`, `host_id`, `created_at`)
VALUES
  (1, 'X7K92P', 'India vs Australia', 'Who will win?', 100, 10,
   NULL, 'Sydney Cricket Ground', 'automatic', 'OPEN', 1, NOW() - INTERVAL 1 DAY);

-- Options (positions preserved: 0 = India, 1 = Australia).
INSERT INTO `shart_options` (`shart_id`, `position`, `label`) VALUES
  (1, 0, 'India 🇮🇳'),
  (1, 1, 'Australia 🇦🇺');

-- Predictions: India ← player01, rocky_fan, neon_trex | Australia ← zulu_war, mango_loco, tiki_taka, kaboom99.
INSERT INTO `predictions` (`shart_id`, `user_id`, `option_id`)
SELECT 1, u.`id`, o.`id`
FROM `users` u
JOIN `shart_options` o ON o.`shart_id` = 1
WHERE (u.`username` IN ('player01','rocky_fan','neon_trex') AND o.`position` = 0)
   OR (u.`username` IN ('zulu_war','mango_loco','tiki_taka','kaboom99') AND o.`position` = 1);

-- Coin ledger: every player got a +500 welcome bonus ...
INSERT INTO `transactions` (`user_id`, `type`, `label`, `amount`, `shart_id`)
SELECT `id`, 'WELCOME_BONUS', 'Welcome Bonus (+500)', 500, NULL FROM `users`;

-- ... and paid 100 to enter the shart.
INSERT INTO `transactions` (`user_id`, `type`, `label`, `amount`, `shart_id`)
SELECT p.`user_id`, 'SHART_ENTRY', 'Shart Entry (X7K92P)', -100, 1
FROM `predictions` p
WHERE p.`shart_id` = 1;

-- ---------------------------------------------------------------------
--  Admin-created fixed-odds matchups (created by user id 8 = 'admin').
--  Two demo matchups: an OPEN one users can still bet on, and a SETTLED
--  one that shows a completed result + payouts.
-- ---------------------------------------------------------------------
INSERT INTO `matchups`
  (`id`, `code`, `title`, `category`, `note`, `status`, `stake_min`, `deadline`, `created_by`, `created_at`)
VALUES
  (1, 'M4TCH1', 'India vs Australia', '🏏 Cricket',
   'T20 · Wankhede Stadium', 'OPEN', 25, NOW() + INTERVAL 2 DAY, 8, NOW() - INTERVAL 1 HOUR),
  (2, 'M4TCH2', 'Real Madrid vs Barcelona', '⚽ Football',
   'El Clásico · La Liga', 'SETTLED', 25, NOW() - INTERVAL 1 DAY, 8, NOW() - INTERVAL 3 DAY);

-- Fixed odds per side (side 0 = first team, side 1 = second team).
INSERT INTO `matchup_options` (`matchup_id`, `side`, `label`, `odds`) VALUES
  (1, 0, 'India 🇮🇳',      1.850),
  (1, 1, 'Australia 🇦🇺',  2.050),
  (2, 0, 'Real Madrid',    1.600),
  (2, 1, 'Barcelona',      2.400);

-- Settled matchup #2: Barcelona (side 1) won. Record the bets + payouts.
INSERT INTO `matchup_bets` (`matchup_id`, `user_id`, `side`, `stake`, `payout`) VALUES
  (2, 1, 1, 100, 240),   -- player01 backed Barcelona 100 → wins 240
  (2, 4, 0, 150, NULL),  -- zulu_war backed Real Madrid 150 → loses
  (2, 6, 1,  50, 120);   -- tiki_taka backed Barcelona 50 → wins 120

-- Mark the settled matchup's winning side + settle time.
UPDATE `matchups` SET `result_side` = 1, `settled_at` = NOW() - INTERVAL 20 HOUR WHERE `id` = 2;

-- Ledger for the settled matchup: stakes debited, wins credited.
INSERT INTO `transactions` (`user_id`, `type`, `label`, `amount`)
SELECT `user_id`, 'MATCHUP_STAKE', 'Matchup Stake (M4TCH2)', -`stake` FROM `matchup_bets` WHERE `matchup_id` = 2;

INSERT INTO `transactions` (`user_id`, `type`, `label`, `amount`)
SELECT `user_id`, 'MATCHUP_WIN', 'Matchup Win (M4TCH2)', `payout` FROM `matchup_bets` WHERE `matchup_id` = 2 AND `payout` IS NOT NULL;

COMMIT;

-- =====================================================================
--  SANITY CHECKS
-- =====================================================================
SELECT 'users' AS tbl, COUNT(*) AS rows_n FROM `users`
UNION ALL SELECT 'sharts',        COUNT(*) FROM `sharts`
UNION ALL SELECT 'shart_options', COUNT(*) FROM `shart_options`
UNION ALL SELECT 'predictions',   COUNT(*) FROM `predictions`
UNION ALL SELECT 'matchups',      COUNT(*) FROM `matchups`
UNION ALL SELECT 'matchup_options', COUNT(*) FROM `matchup_options`
UNION ALL SELECT 'matchup_bets',  COUNT(*) FROM `matchup_bets`
UNION ALL SELECT 'transactions',  COUNT(*) FROM `transactions`;

-- Expected: X7K92P → 7 players, 700 pool; each player balance 400.
SELECT
  s.`code`,
  (SELECT COUNT(*) FROM `predictions` p WHERE p.`shart_id` = s.`id`) AS players,
  s.`entry_coins` * (SELECT COUNT(*) FROM `predictions` p WHERE p.`shart_id` = s.`id`) AS pool,
  (SELECT GROUP_CONCAT(u.`username` ORDER BY u.`username`)
     FROM `predictions` p
     JOIN `users` u ON u.`id` = p.`user_id`
     JOIN `shart_options` o ON o.`id` = p.`option_id`
    WHERE p.`shart_id` = s.`id` AND o.`position` = 0) AS picked_option0
FROM `sharts` s;

SELECT `username`, `balance` FROM `v_user_balances` ORDER BY `username`;

