<?php
declare(strict_types=1);

/**
 * SaveBites - Marketplace / Database Integration Tests
 *
 * Run from the SaveBites project root:
 * C:\\xampp\\php\\php.exe tests\\integration\\test_marketplace_integration.php
 *
 * SAFETY: This file performs SELECT queries only. It does not INSERT, UPDATE,
 * DELETE, create tables, or modify website files/data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the command line.\n");
}

$projectRoot = dirname(__DIR__, 2);
$databaseConfig = $projectRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
$offersConfig = $projectRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'food_offers.php';

if (!is_file($databaseConfig) || !is_file($offersConfig)) {
    fwrite(STDERR, "[ERROR] Could not find config/database.php or config/food_offers.php.\n");
    fwrite(STDERR, "Place the tests folder directly inside the main SaveBites project folder.\n");
    exit(2);
}

try {
    require_once $databaseConfig;
    require_once $offersConfig;
} catch (Throwable $exception) {
    fwrite(STDERR, "[ERROR] Could not load the database/configuration: " . $exception->getMessage() . "\n");
    exit(2);
}

$passed = 0;
$failed = 0;
$notRun = 0;
$availableOffers = [];

function runIntegrationTest(string $testId, string $name, callable $test): void
{
    global $passed, $failed, $notRun;

    try {
        $result = $test();
        if ($result === 'NOT_RUN') {
            $notRun++;
            echo "[NOT RUN] {$testId} - {$name}\n";
        } elseif ($result === true) {
            $passed++;
            echo "[PASS] {$testId} - {$name}\n";
        } else {
            $failed++;
            echo "[FAIL] {$testId} - {$name}\n";
        }
    } catch (Throwable $exception) {
        $failed++;
        echo "[FAIL] {$testId} - {$name} - " . $exception->getMessage() . "\n";
    }
}

// IT-01: The marketplace helper retrieves correctly-shaped offer records from MySQL.
runIntegrationTest('IT-01', 'Marketplace retrieves available offers from MySQL', function () use (&$availableOffers, $pdo): bool {
    $availableOffers = savebitesAvailableFoodOffers($pdo);
    if (!is_array($availableOffers)) {
        return false;
    }

    $requiredFields = [
        'food_id', 'restaurant_id', 'food_name', 'category', 'description',
        'original_price', 'discounted_price', 'quantity', 'expiry_time',
        'restaurant_name', 'restaurant_address', 'pickup_instructions',
    ];

    foreach ($availableOffers as $offer) {
        if (!is_array($offer)) {
            return false;
        }
        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $offer)) {
                return false;
            }
        }
        if ((int) $offer['food_id'] < 1 || (int) $offer['restaurant_id'] < 1 || trim((string) $offer['food_name']) === '') {
            return false;
        }
    }

    return true;
});

// IT-02: The count helper and the marketplace retrieval query agree on the current total.
runIntegrationTest('IT-02', 'Marketplace offer count matches retrieved offer records', function () use (&$availableOffers, $pdo): bool {
    $countFromDatabase = savebitesAvailableFoodOfferCount($pdo);
    return $countFromDatabase === count($availableOffers);
});

// IT-03: Search is integrated with the database query using a real offer already in the database.
runIntegrationTest('IT-03', 'Customer marketplace search finds an existing food offer', function () use (&$availableOffers, $pdo): bool {
    if ($availableOffers === []) {
        return 'NOT_RUN';
    }

    $sampleOffer = $availableOffers[0];
    $searchResults = savebitesAvailableFoodOffers($pdo, (string) $sampleOffer['food_name']);
    if (!is_array($searchResults)) {
        return false;
    }

    foreach ($searchResults as $result) {
        if ((int) $result['food_id'] === (int) $sampleOffer['food_id']) {
            return true;
        }
    }

    return false;
});

// IT-04: Category filtering is integrated with the live database and supported category list.
runIntegrationTest('IT-04', 'Customer marketplace category filter returns matching offers', function () use (&$availableOffers, $pdo): bool {
    $supportedCategories = savebitesAllCategories();
    $sampleOffer = null;

    foreach ($availableOffers as $offer) {
        if (in_array((string) $offer['category'], $supportedCategories, true)) {
            $sampleOffer = $offer;
            break;
        }
    }

    if ($sampleOffer === null) {
        return 'NOT_RUN';
    }

    $category = (string) $sampleOffer['category'];
    $categoryResults = savebitesAvailableFoodOffers($pdo, null, null, null, $category);
    if (!is_array($categoryResults) || $categoryResults === []) {
        return false;
    }

    foreach ($categoryResults as $result) {
        if ((string) $result['category'] !== $category) {
            return false;
        }
    }

    return true;
});

echo "\n========== MARKETPLACE INTEGRATION TEST SUMMARY ==========\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo "Not Run: {$notRun}\n";
echo "Total:  " . ($passed + $failed + $notRun) . "\n";
if ($failed > 0) {
    echo "Result: FAIL - review the failed integration tests.\n";
    exit(1);
}
if ($notRun > 0) {
    echo "Result: INCOMPLETE - some tests need existing available offers in the database.\n";
    exit(0);
}
echo "Result: PASS - all integration tests passed.\n";
exit(0);
