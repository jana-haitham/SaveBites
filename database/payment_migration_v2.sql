-- SaveBites – Payment migration v2
-- Run once against savebites_db.
-- All statements are safe to re-run (IF NOT EXISTS / IF EXISTS guards).

-- 1. Add paymob_txn_id column to orders.
--    Stores the Paymob transaction id from the webhook callback.
--    Kept separate from transaction_reference (the SB-... lookup key)
--    so the return page can always find the order by its SB-... reference.
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `paymob_txn_id` VARCHAR(100) NULL DEFAULT NULL
        COMMENT 'Paymob transaction id from webhook obj.id'
        AFTER `paymob_intention_id`;

-- 2. Index on transaction_reference — used by webhook and payment_return.php.
--    Without this every webhook call is a full table scan.
ALTER TABLE `orders`
    ADD INDEX IF NOT EXISTS `idx_orders_txn_ref` (`transaction_reference`);

-- 3. Index on paymob_intention_id — used by webhook fallback lookup.
ALTER TABLE `orders`
    ADD INDEX IF NOT EXISTS `idx_orders_intention_id` (`paymob_intention_id`);

-- 4. Ensure paymob_webhook_log already exists (migration v1 created it;
--    this is a no-op if it does).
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
