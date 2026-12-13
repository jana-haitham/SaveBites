<?php
/**
 * SaveBites – Paymob Intention API service layer.
 *
 * Uses the current Paymob Intention API (POST /v1/intention/).
 * Authorization: Token {secret_key} — the secret never reaches the browser.
 * Unified Checkout redirect — no iframe, no legacy 3-step flow.
 */

require_once __DIR__ . '/payment.php';

// ─────────────────────────────────────────────────────────────────────────────
// Intention creation
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Create a Paymob payment intention and return the Unified Checkout URL.
 *
 * The returned URL contains only the PUBLIC key — the secret key never
 * appears in HTML, JavaScript, or any browser-visible response.
 *
 * @param int    $amountCents  Total in EGP piasters (100.00 EGP = 10000)
 * @param int[]  $orderIds     SaveBites order IDs covered by this payment
 * @param string $firstName
 * @param string $lastName
 * @param string $email
 * @param string $phone
 * @param PDO    $pdo
 * @param string $errorOut     Populated on failure
 * @return string|null         Redirect URL, or null on failure
 */
function savebitesCreatePaymobIntention(
    int    $amountCents,
    array  $orderIds,
    string $firstName,
    string $lastName,
    string $email,
    string $phone,
    PDO    $pdo,
    string &$errorOut = ''
): ?string {

    if (!savebitesPaymentConfigured()) {
        $errorOut = 'Online payment credentials are not fully configured.';
        return null;
    }

    if ($amountCents < 1) {
        $errorOut = 'Invalid payment amount.';
        return null;
    }

    // ── Build special_reference ───────────────────────────────────────────
    // Must be unique per intention and ≤ 100 characters.
    // Format: SB-{orderId1}-{orderId2}-...-{timestamp}
    // For large carts we hash the order ID list to keep it short.
    $idsStr = implode('-', array_map('intval', $orderIds));
    $rawRef = 'SB-' . $idsStr . '-' . time();
    if (strlen($rawRef) > 100) {
        // Hash the order IDs to fit: SB-{sha256_8chars}-{timestamp}
        $rawRef = 'SB-' . substr(hash('sha256', $idsStr), 0, 8) . '-' . time();
    }
    $specialRef = $rawRef;

    // ── Sanitise billing data ─────────────────────────────────────────────
    $nameParts  = explode(' ', trim(trim($firstName) . ' ' . trim($lastName)), 2);
    $fName      = trim($nameParts[0]) ?: 'Customer';
    $lName      = trim($nameParts[1] ?? '') ?: '.';

    $phoneClean = trim($phone);
    if ($phoneClean === '' || strlen($phoneClean) < 7) {
        $phoneClean = '+201000000000';
    }

    $emailClean = filter_var(trim($email), FILTER_VALIDATE_EMAIL)
        ? trim($email)
        : 'guest@savebites.com';

    // ── POST to Paymob Intention API ──────────────────────────────────────
    $body = [
        'amount'          => $amountCents,
        'currency'        => PAYMOB_CURRENCY,
        'payment_methods' => [(int) PAYMOB_INTEGRATION_ID_CARD],
        'items'           => [
            [
                'name'        => 'SaveBites Order',
                'amount'      => $amountCents,
                'description' => 'Food rescue order(s): #' . implode(', #', array_map('intval', $orderIds)),
                'quantity'    => 1,
            ],
        ],
        'billing_data' => [
            'first_name'      => $fName,
            'last_name'       => $lName,
            'email'           => $emailClean,
            'phone_number'    => $phoneClean,
            'apartment'       => 'NA',
            'floor'           => 'NA',
            'street'          => 'NA',
            'building'        => 'NA',
            'shipping_method' => 'NA',
            'postal_code'     => 'NA',
            'city'            => 'Cairo',
            'country'         => 'EGY',
            'state'           => 'Cairo',
        ],
        'customer' => [
            'first_name' => $fName,
            'last_name'  => $lName,
            'email'      => $emailClean,
        ],
        'special_reference' => $specialRef,
        'notification_url'  => PAYMOB_WEBHOOK_URL,
        'redirection_url'   => PAYMOB_RETURN_URL,
    ];

    $response = savebitesPaymobPost(
        PAYMOB_BASE_URL . '/v1/intention/',
        $body,
        PAYMOB_SECRET_KEY
    );

    if (isset($response['_error'])) {
        $errorOut = 'Could not connect to payment gateway: ' . $response['_error'];
        error_log('SaveBites Paymob intention network error: ' . $response['_error']);
        return null;
    }

    $intentionId  = (string) ($response['id']            ?? '');
    $clientSecret = (string) ($response['client_secret'] ?? '');

    if ($intentionId === '' || $clientSecret === '') {
        $detail   = isset($response['detail']) ? $response['detail'] : json_encode($response);
        $errorOut = 'Payment gateway returned an unexpected response. Please try again.';
        error_log('SaveBites Paymob intention bad response: ' . $detail);
        return null;
    }

    // ── Persist intention id and special_reference on our order rows ──────
    // We store BOTH:
    //   paymob_intention_id     = Paymob's intention id  (for fallback lookup in webhook)
    //   transaction_reference   = our SB-... reference    (for order lookup in webhook/return)
    // The webhook will later store the Paymob transaction id in a separate column,
    // so the SB-... reference is never overwritten.
    if (!empty($orderIds)) {
        $ph   = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET paymob_intention_id   = ?,
                 transaction_reference = ?
             WHERE order_id IN ($ph)"
        );
        $stmt->execute(array_merge([$intentionId, $specialRef], array_map('intval', $orderIds)));
    }

    // Only PUBLIC key in the URL — the secret key is never sent to the browser
    return PAYMOB_BASE_URL
        . '/unifiedcheckout/?publicKey=' . urlencode(PAYMOB_PUBLIC_KEY)
        . '&clientSecret=' . urlencode($clientSecret);
}

// ─────────────────────────────────────────────────────────────────────────────
// HMAC verification  (Type 1 – Transaction HMAC)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Verify the Paymob HMAC-SHA512 signature on a POST webhook callback.
 *
 * The hmac value arrives as the query-parameter ?hmac=… appended to the
 * notification_url — it is NOT inside the JSON body.
 *
 * Fields are taken from $obj (= $payload['obj']) in the exact 20-field order
 * documented by Paymob. Booleans are stringified as lowercase "true"/"false".
 *
 * @param array  $obj          $payload['obj'] decoded from the POST body JSON
 * @param string $receivedHmac The '?hmac=' query-parameter value
 * @return bool
 */
function savebitesVerifyPaymobHmac(array $obj, string $receivedHmac): bool
{
    // Exact 20-field order per Paymob documentation (Type 1 – Transaction HMAC)
    $rawFields = [
        $obj['amount_cents']            ?? '',
        $obj['created_at']              ?? '',
        $obj['currency']                ?? '',
        $obj['error_occured']           ?? '',
        $obj['has_parent_transaction']  ?? '',
        $obj['id']                      ?? '',
        $obj['integration_id']          ?? '',
        $obj['is_3d_secure']            ?? '',
        $obj['is_auth']                 ?? '',
        $obj['is_capture']              ?? '',
        $obj['is_refunded']             ?? '',
        $obj['is_standalone_payment']   ?? '',
        $obj['is_voided']               ?? '',
        $obj['order']['id']             ?? '',
        $obj['owner']                   ?? '',
        $obj['pending']                 ?? '',
        $obj['source_data']['pan']      ?? '',
        $obj['source_data']['sub_type'] ?? '',
        $obj['source_data']['type']     ?? '',
        $obj['success']                 ?? '',
    ];

    // Booleans → lowercase "true" / "false"; everything else → string
    $parts = array_map(static function ($v): string {
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        return (string) $v;
    }, $rawFields);

    $computed = hash_hmac('sha512', implode('', $parts), PAYMOB_HMAC_SECRET);

    // timing-safe, case-insensitive comparison
    return hash_equals($computed, strtolower((string) $receivedHmac));
}

// ─────────────────────────────────────────────────────────────────────────────
// HTTP POST helper
// ─────────────────────────────────────────────────────────────────────────────

/**
 * POST a JSON body to a Paymob endpoint using the Intention API auth header.
 *
 * Returns the decoded JSON array, or ['_error' => '...'] on network failure.
 * Non-2xx HTTP responses are logged but still returned to the caller.
 */
function savebitesPaymobPost(string $url, array $body, string $secretKey): array
{
    if (!function_exists('curl_init')) {
        return ['_error' => 'PHP cURL extension is not available'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Token ' . $secretKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $raw      = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['_error' => 'cURL error: ' . $curlErr];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['_error' => "HTTP $httpCode non-JSON response: " . substr((string) $raw, 0, 300)];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        error_log("SaveBites Paymob HTTP $httpCode from $url: " . substr((string) $raw, 0, 500));
    }

    return $decoded;
}
