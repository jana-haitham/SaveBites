-- SaveBites – Payment migration
-- Run once against savebites_db.
-- Safe to re-run: all statements use IF NOT EXISTS / IF EXISTS guards.

-- 1. Add paymob_intention_id to orders (stores the intention id returned by /v1/intention/)
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `paymob_intention_id` VARCHAR(100) NULL DEFAULT NULL
        COMMENT 'Paymob intention id (id field from POST /v1/intention/ response)'
        AFTER `transaction_reference`;

-- 2. Deduplication table for Paymob webhook events.
--    One row per unique Paymob transaction id; prevents double-processing replays.
CREATE TABLE IF NOT EXISTS `paymob_webhook_log` (
    `id`             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `paymob_txn_id`  VARCHAR(100)     NOT NULL COMMENT 'obj.id from Paymob callback',
    `order_ids`      VARCHAR(500)     NOT NULL COMMENT 'comma-separated SaveBites order ids',
    `payment_status` VARCHAR(20)      NOT NULL,
    `amount_cents`   INT UNSIGNED     NOT NULL,
    `currency`       VARCHAR(10)      NOT NULL,
    `raw_payload`    MEDIUMTEXT       NULL,
    `received_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_paymob_txn_id` (`paymob_txn_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
