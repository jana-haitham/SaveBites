<?php
/**
 * SaveBites – Paymob Transaction Webhook (notification_url).
 *
 * Paymob sends a POST with a JSON body to this endpoint after every
 * transaction attempt. The HMAC signature arrives as the query parameter
 * ?hmac=... appended to this URL — it is NOT inside the JSON body.
 *
 * This endpoint is machine-to-machine only (no session, no HTML output).
 * It returns HTTP 200 for all valid requests (including duplicates) so
 * Paymob stops retrying. It returns 4xx only for genuinely bad requests.
 *
 * Dashboard setup (Paymob → Settings → Payment Integrations → your integration):
 *   Transaction Processed Callback:
 *     https://footwear-lark-stony.ngrok-free.dev/SaveBites/public/customer/payment_webhook.php
 *
 * IMPORTANT: transaction_reference (the SB-... reference) is NEVER overwritten
 * here. The Paymob transaction id is stored in the separate paymob_txn_id column.
 * This keeps payment_return.php able to find orders by their SB-... reference.
 */

header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/paymob_service.php';

// ── Only accept POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// ── Read and decode the JSON body ─────────────────────────────────────────────
$rawBody = (string) file_get_contents('php://input');
if ($rawBody === '') {
    http_response_code(400);
    exit('Empty body');
}

$payload = json_decode($rawBody, true);
if (!is_array($payload) || !isset($payload['obj']) || !is_array($payload['obj'])) {
    http_response_code(400);
    exit('Bad JSON structure');
}

$obj = $payload['obj'];

// ── HMAC verification ─────────────────────────────────────────────────────────
// The hmac query-parameter is appended to notification_url by Paymob.
$receivedHmac = (string) ($_GET['hmac'] ?? '');

if ($receivedHmac === '') {
    http_response_code(400);
    exit('Missing HMAC');
}

if (!savebitesVerifyPaymobHmac($obj, $receivedHmac)) {
    http_response_code(403);
    error_log('SaveBites webhook: HMAC mismatch from IP ' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
    exit('Forbidden');
}

// ── Extract transaction fields ────────────────────────────────────────────────
$paymobTxnId   = (string) ($obj['id']            ?? '');
$paymobOrderId = (string) ($obj['order']['id']   ?? '');
$amountCents   = (int)    ($obj['amount_cents']   ?? 0);
$currency      = (string) ($obj['currency']       ?? '');
$success       = filter_var($obj['success']   ?? false, FILTER_VALIDATE_BOOLEAN);
$pending       = filter_var($obj['pending']   ?? false, FILTER_VALIDATE_BOOLEAN);
$isVoided      = filter_var($obj['is_voided']  ?? false, FILTER_VALIDATE_BOOLEAN);
$isRefunded    = filter_var($obj['is_refunded'] ?? false, FILTER_VALIDATE_BOOLEAN);

// merchant_order_id is our SB-... special_reference echoed back by Paymob
$merchantOrderId = (string) ($obj['order']['merchant_order_id'] ?? '');

if ($paymobTxnId === '') {
    http_response_code(400);
    exit('Missing transaction id');
}

// ── Idempotency guard ─────────────────────────────────────────────────────────
// If we've already processed this exact Paymob transaction id, return 200
// immediately so Paymob stops retrying.
$dupCheck = $pdo->prepare(
    'SELECT id FROM paymob_webhook_log WHERE paymob_txn_id = ? LIMIT 1'
);
$dupCheck->execute([$paymobTxnId]);
if ($dupCheck->fetch() !== false) {
    http_response_code(200);
    exit('OK (duplicate)');
}

// ── Find our orders ───────────────────────────────────────────────────────────
// Primary lookup: match the SB-... reference in transaction_reference.
// Fallback: match by paymob_intention_id if the reference is missing.
$orderRows = [];

if ($merchantOrderId !== '' && preg_match('/^SB-[\d\-]+$/', $merchantOrderId)) {
    $stmt = $pdo->prepare(
        "SELECT order_id, user_id, total_amount, payment_status, payment_method
         FROM orders
         WHERE transaction_reference = ?
         LIMIT 50"
    );
    $stmt->execute([$merchantOrderId]);
    $orderRows = $stmt->fetchAll();
}

if ($orderRows === [] && $paymobOrderId !== '') {
    $stmt2 = $pdo->prepare(
        "SELECT order_id, user_id, total_amount, payment_status, payment_method
         FROM orders
         WHERE paymob_intention_id = ?
         LIMIT 50"
    );
    $stmt2->execute([$paymobOrderId]);
    $orderRows = $stmt2->fetchAll();
}

if ($orderRows === []) {
    // Unknown — log and acknowledge so Paymob stops retrying
    error_log("SaveBites webhook: no orders for txn=$paymobTxnId merchant_ref=$merchantOrderId paymob_order=$paymobOrderId");
    $pdo->prepare(
        'INSERT IGNORE INTO paymob_webhook_log
            (paymob_txn_id, order_ids, payment_status, amount_cents, currency, raw_payload)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$paymobTxnId, '', 'unknown', $amountCents, $currency, $rawBody]);
    http_response_code(200);
    exit('OK (order not found)');
}

// ── Determine new payment status ──────────────────────────────────────────────
if ($success && !$isVoided && !$isRefunded) {
    $newStatus = 'paid';
} elseif ($isRefunded) {
    $newStatus = 'refunded';
} elseif ($pending) {
    $newStatus = 'pending';
} else {
    $newStatus = 'failed';
}

// ── Validate currency ─────────────────────────────────────────────────────────
if (strtoupper($currency) !== strtoupper(PAYMOB_CURRENCY)) {
    error_log("SaveBites webhook: currency mismatch expected=" . PAYMOB_CURRENCY . " got=$currency txn=$paymobTxnId");
    $pdo->prepare(
        'INSERT IGNORE INTO paymob_webhook_log
            (paymob_txn_id, order_ids, payment_status, amount_cents, currency, raw_payload)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        $paymobTxnId,
        implode(',', array_column($orderRows, 'order_id')),
        'currency_mismatch',
        $amountCents,
        $currency,
        $rawBody,
    ]);
    http_response_code(422);
    exit('Currency mismatch');
}

// ── Validate amount (only when marking paid) ──────────────────────────────────
if ($newStatus === 'paid') {
    $expectedCents = (int) round(
        array_sum(array_map(fn($r) => (float) $r['total_amount'], $orderRows)) * 100
    );
    if (abs($amountCents - $expectedCents) > 1) {
        error_log("SaveBites webhook: amount mismatch txn=$paymobTxnId expected=$expectedCents got=$amountCents");
        $pdo->prepare(
            'INSERT IGNORE INTO paymob_webhook_log
                (paymob_txn_id, order_ids, payment_status, amount_cents, currency, raw_payload)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $paymobTxnId,
            implode(',', array_column($orderRows, 'order_id')),
            'amount_mismatch',
            $amountCents,
            $currency,
            $rawBody,
        ]);
        http_response_code(422);
        exit('Amount mismatch');
    }
}

// ── Atomically update order status and log the webhook ───────────────────────
// CRITICAL: We update paymob_txn_id only. transaction_reference (SB-...) is
// NEVER overwritten — payment_return.php must still find orders by that ref.
$orderIds     = array_column($orderRows, 'order_id');
$placeholders = implode(',', array_fill(0, count($orderIds), '?'));

$pdo->beginTransaction();
try {
    if ($newStatus === 'paid') {
        $pdo->prepare(
            "UPDATE orders
             SET payment_status = 'paid',
                 paymob_txn_id  = ?,
                 paid_at        = NOW()
             WHERE order_id IN ($placeholders)
               AND payment_status != 'paid'"
        )->execute(array_merge([$paymobTxnId], $orderIds));

    } elseif ($newStatus === 'refunded') {
        $pdo->prepare(
            "UPDATE orders
             SET payment_status = 'refunded',
                 paymob_txn_id  = ?
             WHERE order_id IN ($placeholders)"
        )->execute(array_merge([$paymobTxnId], $orderIds));

    } elseif ($newStatus === 'failed') {
        $pdo->prepare(
            "UPDATE orders
             SET payment_status = 'failed',
                 paymob_txn_id  = ?
             WHERE order_id IN ($placeholders)
               AND payment_status = 'pending'"
        )->execute(array_merge([$paymobTxnId], $orderIds));

    }
    // For 'pending' we do nothing to orders — just log the webhook below.

    // Write the deduplication log entry
    $pdo->prepare(
        'INSERT IGNORE INTO paymob_webhook_log
            (paymob_txn_id, order_ids, payment_status, amount_cents, currency, raw_payload)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        $paymobTxnId,
        implode(',', $orderIds),
        $newStatus,
        $amountCents,
        $currency,
        $rawBody,
    ]);

    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('SaveBites webhook DB error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database error');
}

http_response_code(200);
exit('OK');
