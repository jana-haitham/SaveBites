<?php
/**
 * SaveBites - Unit Tests for Cart CSRF Validation
 *
 * This file tests the ORIGINAL function:
 * savebitesCartCsrfIsValid() from config/customer_cart.php
 *
 * It does not edit project files or connect to MySQL.
 * Run from the SaveBites project root:
 * C:\\xampp\\php\\php.exe tests\\unit\\test_cart_csrf.php
 */

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$projectRoot = dirname(__DIR__, 2);
$cartFile = $projectRoot . DIRECTORY_SEPARATOR . 'config'
    . DIRECTORY_SEPARATOR . 'customer_cart.php';

if (!file_exists($cartFile)) {
    fwrite(STDERR, "ERROR: config/customer_cart.php was not found.\n");
    fwrite(STDERR, "Put the tests folder directly inside the SaveBites project folder.\n");
    exit(2);
}

require_once $cartFile;

$passed = 0;
$failed = 0;

/** Compare the expected boolean result with the actual function result. */
function runCartCsrfTest(
    string $testId,
    string $description,
    bool $expected,
    bool $actual
): void {
    global $passed, $failed;

    if ($actual === $expected) {
        $passed++;
        echo "[PASS] {$testId} - {$description}\n";
    } else {
        $failed++;
        echo "[FAIL] {$testId} - {$description}\n";
        echo '       Expected: ' . var_export($expected, true) . "\n";
        echo '       Actual:   ' . var_export($actual, true) . "\n";
    }
}

// UT-03: The function should accept the exact token stored in the session.
$_SESSION = [];
$validToken = savebitesCartCsrfToken();
$actualUT03 = savebitesCartCsrfIsValid($validToken);

runCartCsrfTest(
    'UT-03',
    'Valid cart CSRF token is accepted',
    true,
    $actualUT03
);

// UT-04: The function should reject a token different from the session token.
$_SESSION = [];
savebitesCartCsrfToken();
$actualUT04 = savebitesCartCsrfIsValid('incorrect-token');

runCartCsrfTest(
    'UT-04',
    'Incorrect cart CSRF token is rejected',
    false,
    $actualUT04
);

// UT-05: The function should reject a token when the session has no CSRF token.
$_SESSION = [];
$actualUT05 = savebitesCartCsrfIsValid('any-token');

runCartCsrfTest(
    'UT-05',
    'Token is rejected when session token is missing',
    false,
    $actualUT05
);

// UT-06: The function should reject non-string input safely.
$_SESSION = [];
savebitesCartCsrfToken();
$actualUT06 = savebitesCartCsrfIsValid(['not', 'a', 'string']);

runCartCsrfTest(
    'UT-06',
    'Non-string CSRF input is rejected',
    false,
    $actualUT06
);

// Show the result summary for the four tests executed above.
echo "\n========== CART CSRF UNIT TEST SUMMARY ==========\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo 'Total:  ' . ($passed + $failed) . "\n";

exit($failed === 0 ? 0 : 1);
