<?php
declare(strict_types=1);

/**
 * SaveBites - Food Offer Helper Unit Tests
 *
 * Tests existing helper functions from config/food_offers.php.
 * This file does not modify project code or connect to MySQL.
 *
 * Run from the SaveBites project root:
 * C:\xampp\php\php.exe tests\unit\test_offer_helpers.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test file from the command line.\n");
}

$projectRoot = dirname(__DIR__, 2);
$configFile = $projectRoot . DIRECTORY_SEPARATOR . 'config'
    . DIRECTORY_SEPARATOR . 'food_offers.php';

if (!is_file($configFile)) {
    fwrite(STDERR, "[ERROR] Cannot find config/food_offers.php.\n");
    fwrite(STDERR, "Place the tests folder directly inside the SaveBites project root.\n");
    exit(2);
}

require_once $configFile;

$passed = 0;
$failed = 0;

function offerHelperTest(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        if ($test() === true) {
            $passed++;
            echo "[PASS] {$name}" . PHP_EOL;
        } else {
            $failed++;
            echo "[FAIL] {$name}" . PHP_EOL;
        }
    } catch (Throwable $exception) {
        $failed++;
        echo "[ERROR] {$name} - " . $exception->getMessage() . PHP_EOL;
    }
}

$assetPrefix = '../';

// UT-15: Verify the full supported category list and its defined order.
offerHelperTest('UT-15 - All supported food categories are returned in the defined order', function (): bool {
    $expected = [
        'Sandwiches', 'Burgers', 'Pizza', 'Pasta', 'Sushi',
        'Desserts', 'Cakes', 'Bakery', 'Juices', 'Drinks',
        'Salads', 'Main Dishes', 'Snacks',
    ];

    return savebitesAllCategories() === $expected;
});

// UT-16: Verify an external HTTPS image URL is accepted unchanged.
offerHelperTest('UT-16 - Valid HTTPS food image URL is preserved', function () use ($assetPrefix): bool {
    $url = 'https://example.com/images/meal.webp';
    return savebitesFoodImageUrl($url, $assetPrefix) === $url;
});

// UT-17: Verify an existing managed upload path resolves to the public asset URL.
offerHelperTest('UT-17 - Existing managed food upload path is resolved', function () use ($assetPrefix): bool {
    $image = 'uploads/food/9cf3e6e7d8cbea7e3889c1f3618221f3.webp';
    $expected = $assetPrefix . 'assets/' . $image;
    return savebitesFoodImageUrl($image, $assetPrefix) === $expected;
});

// UT-18: Verify an existing built-in food image path is resolved.
offerHelperTest('UT-18 - Existing built-in food image path is resolved', function () use ($assetPrefix): bool {
    $image = 'foods/kfc_chicken_nuggets.jpg';
    $expected = $assetPrefix . 'assets/img/foods/kfc_chicken_nuggets.jpg';
    return savebitesFoodImageUrl($image, $assetPrefix) === $expected;
});

// UT-19: Verify an unsafe JavaScript URL is not returned to the page.
offerHelperTest('UT-19 - JavaScript image URL is rejected and fallback is used', function () use ($assetPrefix): bool {
    $expected = $assetPrefix . 'assets/img/foods/kfc_chicken_nuggets.jpg';
    return savebitesFoodImageUrl('javascript:alert(1)', $assetPrefix) === $expected;
});

// UT-20: Verify an unsupported URL scheme is rejected.
offerHelperTest('UT-20 - Unsupported file URL is rejected and fallback is used', function () use ($assetPrefix): bool {
    $expected = $assetPrefix . 'assets/img/foods/kfc_chicken_nuggets.jpg';
    return savebitesFoodImageUrl('file:///etc/passwd', $assetPrefix) === $expected;
});

echo PHP_EOL;
echo "========== FOOD OFFER HELPER UNIT TEST SUMMARY ==========" . PHP_EOL;
echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total:  " . ($passed + $failed) . PHP_EOL;
echo "=========================================================" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
