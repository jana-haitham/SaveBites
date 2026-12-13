<?php
declare(strict_types=1);

/**
 * SaveBites - Food Offer Validation Unit Tests
 *
 * This file tests the existing function:
 * savebitesValidateOfferInput() from config/food_offers.php
 *
 * Run from the SaveBites project root:
 * C:\\xampp\\php\\php.exe tests\\unit\\test_food_offer_validation.php
 *
 * No live database connection is required. A small PDO test double provides
 * a fixed database time for the expiry-date checks.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test file from the command line.\n");
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

$projectRoot = dirname(__DIR__, 2);
$foodOffersFile = $projectRoot . DIRECTORY_SEPARATOR . 'config'
    . DIRECTORY_SEPARATOR . 'food_offers.php';

if (!is_file($foodOffersFile)) {
    fwrite(STDERR, "[ERROR] config/food_offers.php was not found.\n");
    fwrite(STDERR, "Place the tests folder directly inside your SaveBites project folder.\n");
    exit(2);
}

require_once $foodOffersFile;

// Test double: returns a controlled database time without connecting to MySQL.
class FoodOfferTestStatement extends PDOStatement
{
    private $value;

    public function __construct($value)
    {
        $this->value = $value;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->value;
    }
}

class FoodOfferTestPDO extends PDO
{
    private $databaseNow;

    public function __construct(string $databaseNow)
    {
        $this->databaseNow = $databaseNow;
    }

    public function query(
        string $query,
        ?int $fetchMode = null,
        mixed ...$fetchModeArgs
    ): PDOStatement|false {
        return new FoodOfferTestStatement($this->databaseNow);
    }
}

$passed = 0;
$failed = 0;

function runFoodOfferTest(string $testId, string $description, callable $test): void
{
    global $passed, $failed;

    try {
        if ($test() === true) {
            $passed++;
            echo "[PASS] {$testId} - {$description}" . PHP_EOL;
        } else {
            $failed++;
            echo "[FAIL] {$testId} - {$description}" . PHP_EOL;
        }
    } catch (Throwable $exception) {
        $failed++;
        echo "[ERROR] {$testId} - {$description}: "
            . $exception->getMessage() . PHP_EOL;
    }
}

function validFoodOfferInput(array $overrides = []): array
{
    return array_merge([
        'food_name' => 'Test Sandwich',
        'description' => 'A sample food offer used only for unit testing.',
        'original_price' => '100.00',
        'discounted_price' => '75.50',
        'quantity' => '3',
        'expiry_time' => '2099-12-31T23:59',
    ], $overrides);
}

function foodOfferShouldBeRejected(array $input, string $databaseNow = '2026-01-01 00:00:00'): bool
{
    try {
        savebitesValidateOfferInput($input, new FoodOfferTestPDO($databaseNow));
        return false;
    } catch (InvalidArgumentException $exception) {
        return true;
    }
}

// UT-07: A valid offer is accepted and its values are normalized.
runFoodOfferTest('UT-07', 'Valid food offer is accepted', function (): bool {
    $actual = savebitesValidateOfferInput(
        validFoodOfferInput(),
        new FoodOfferTestPDO('2026-01-01 00:00:00')
    );

    return $actual['food_name'] === 'Test Sandwich'
        && $actual['original_price'] === '100.00'
        && $actual['discounted_price'] === '75.50'
        && $actual['quantity'] === 3
        && $actual['expiry_time'] === '2099-12-31 23:59:00';
});

// UT-08: The function rejects a missing food name.
runFoodOfferTest('UT-08', 'Empty food name is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['food_name' => '   ']));
});

// UT-09: The discounted price must be lower than the original price.
runFoodOfferTest('UT-09', 'Discounted price equal to original price is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['discounted_price' => '100.00']));
});

// UT-10: The discounted price cannot be greater than the original price.
runFoodOfferTest('UT-10', 'Discounted price greater than original price is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['discounted_price' => '120.00']));
});

// UT-11: Quantity must be a positive whole number.
runFoodOfferTest('UT-11', 'Zero quantity is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['quantity' => '0']));
});

// UT-12: Fractional quantities are not allowed.
runFoodOfferTest('UT-12', 'Fractional quantity is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['quantity' => '1.5']));
});

// UT-13: Expiry must use the expected date/time format.
runFoodOfferTest('UT-13', 'Invalid expiry date format is rejected', function (): bool {
    return foodOfferShouldBeRejected(validFoodOfferInput(['expiry_time' => 'not-a-date']));
});

// UT-14: An offer cannot expire at or before the current database time.
runFoodOfferTest('UT-14', 'Past expiry date is rejected', function (): bool {
    return foodOfferShouldBeRejected(
        validFoodOfferInput(['expiry_time' => '2020-01-01T10:00']),
        '2026-01-01 00:00:00'
    );
});

echo PHP_EOL;
echo "========== FOOD OFFER UNIT TEST SUMMARY ==========" . PHP_EOL;
echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total:  " . ($passed + $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);
