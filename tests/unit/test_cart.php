<?php
/**
 * SaveBites - First Unit Tests for Customer Cart
 *
 * These tests call the ORIGINAL function from config/customer_cart.php.
 * They do not edit the original project files or connect to the database.
 *
 * Run from the SaveBites project root:
 * C:\xampp\php\php.exe tests\unit\test_cart.php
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

/** Compare actual and expected outputs and print the test result. */
function runCartTest(
    string $testId,
    string $description,
    array $expected,
    array $actual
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

// UT-01: A cart containing valid food IDs and positive integer quantities.
// Expected: all valid items remain in the cart.
$_SESSION['savebites_customer_cart'] = [
    12 => 2,
    7 => 4,
];

$expectedUT01 = [
    12 => 2,
    7 => 4,
];
$actualUT01 = savebitesCustomerCart();

runCartTest(
    'UT-01',
    'Valid cart items are preserved',
    $expectedUT01,
    $actualUT01
);

// UT-02: A cart containing invalid food IDs and invalid quantities.
// Expected: invalid items are removed and valid items remain.
$_SESSION['savebites_customer_cart'] = [
    12 => 2,          // Valid item
    5 => 0,           // Invalid: quantity must be at least 1
    'bad-id' => 3,    // Invalid: food ID must be a positive integer
    7 => 4,           // Valid item
    9 => -1,          // Invalid: negative quantity
];

$expectedUT02 = [
    12 => 2,
    7 => 4,
];
$actualUT02 = savebitesCustomerCart();

runCartTest(
    'UT-02',
    'Invalid cart items are removed',
    $expectedUT02,
    $actualUT02
);

// Print a summary of the tests that were actually executed.
echo "\n========== CART UNIT TEST SUMMARY ==========\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo 'Total:  ' . ($passed + $failed) . "\n";

exit($failed === 0 ? 0 : 1);
C:\xampp\php\php.exe tests\integration\test_marketplace_integration.php