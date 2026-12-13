<?php
/**
 * SaveBites – Paymob payment configuration
 * Integration: Unified Checkout / Intention API
 * Environment: TEST MODE
 *
 * ═══════════════════════════════════════════════════════════
 *  HOW TO FILL IN YOUR CREDENTIALS (5 minutes)
 * ═══════════════════════════════════════════════════════════
 *
 * 1. Log in at https://accept.paymob.com
 *
 * 2. Dashboard → Settings → API Keys
 *    Copy SECRET KEY (starts with sk_)  → PAYMOB_SECRET_KEY below
 *    Copy PUBLIC KEY (starts with pk_)  → PAYMOB_PUBLIC_KEY below
 *
 * 3. Dashboard → Settings → Payment Integrations
 *    Create or open an "Online Card" integration (Test mode)
 *    Copy the Integration ID integer    → PAYMOB_INTEGRATION_ID_CARD below
 *    Open the integration → Security → HMAC Secret
 *    Copy it                            → PAYMOB_HMAC_SECRET below
 *
 * 4. Start ngrok:  ngrok http 80
 *    Copy the HTTPS forwarding URL (e.g. https://abc123.ngrok.io)
 *    Paste it (no trailing slash)       → PAYMOB_CALLBACK_BASE below
 *
 * 5. In Paymob dashboard, set both callback URLs:
 *    Transaction Processed Callback:
 *      https://<your-ngrok>/SaveBites/public/customer/payment_webhook.php
 *    Redirection URL:
 *      https://<your-ngrok>/SaveBites/public/customer/payment_return.php
 *
 * TEST CARDS (no real money):
 *   Mastercard  5123456789012346  Exp 01/39  CVV 123
 *   Visa        4111111111111111  Exp 01/39  CVV 123
 *   OTP on 3-D Secure page: 123456
 * ═══════════════════════════════════════════════════════════
 */

// ── Credentials — replace placeholders with your actual test values ──────────

define('PAYMOB_SECRET_KEY',          'YOUR_SECRET_KEY_HERE');   // sk_test_...
define('PAYMOB_PUBLIC_KEY',          'YOUR_PUBLIC_KEY_HERE');   // pk_test_...
define('PAYMOB_INTEGRATION_ID_CARD', 0);                        // integer, e.g. 123456
define('PAYMOB_HMAC_SECRET',         'YOUR_HMAC_SECRET_HERE');

// ── Site and API settings ─────────────────────────────────────────────────────

define('PAYMOB_CURRENCY', 'EGP');
define('PAYMOB_BASE_URL', 'https://accept.paymob.com');
define('PAYMOB_TEST_MODE', true);

// ── ngrok HTTPS URL — no trailing slash ──────────────────────────────────────
// Replace with the URL ngrok gives you each session, e.g.:
//   https://footwear-lark-stony.ngrok-free.dev
define('PAYMOB_CALLBACK_BASE', 'https://footwear-lark-stony.ngrok-free.dev');

// ── Derived callback URLs (do not edit these) ─────────────────────────────────
define('PAYMOB_WEBHOOK_URL', PAYMOB_CALLBACK_BASE . '/SaveBites/public/customer/payment_webhook.php');
define('PAYMOB_RETURN_URL',  PAYMOB_CALLBACK_BASE . '/SaveBites/public/customer/payment_return.php');

// ─────────────────────────────────────────────────────────────────────────────

/**
 * Returns true when all four required credentials have been filled in.
 * While this returns false the checkout shows online payment as unavailable.
 */
function savebitesPaymentConfigured(): bool
{
    return PAYMOB_SECRET_KEY          !== 'YOUR_SECRET_KEY_HERE'
        && PAYMOB_PUBLIC_KEY          !== 'YOUR_PUBLIC_KEY_HERE'
        && PAYMOB_INTEGRATION_ID_CARD  >  0
        && PAYMOB_HMAC_SECRET         !== 'YOUR_HMAC_SECRET_HERE';
}
