<?php
/**
 * Legacy callback redirect — no longer used.
 *
 * This file previously handled the old 3-step Paymob flow.
 * The integration now uses:
 *   payment_webhook.php  — server-to-server POST webhook (notification_url)
 *   payment_return.php   — browser redirect after Paymob checkout (redirection_url)
 *
 * This stub redirects any stale bookmarks or cached links to the profile orders page.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Location: profile.php#orders');
exit;
