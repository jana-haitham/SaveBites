<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this test file from the command line.\n");
    exit(2);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$root = dirname(__DIR__);
require_once $root . '/config/auth.php';
require_once $root . '/config/customer_cart.php';
require_once $root . '/config/food_offers.php';

class SaveBitesTestStatement extends PDOStatement
{
    public function __construct(private mixed $value) {}
    public function fetchColumn(int $column = 0): mixed { return $this->value; }
}
class SaveBitesTestPDO extends PDO
{
    public function __construct(private string $databaseNow) {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return new SaveBitesTestStatement($this->databaseNow);
    }
}

$passed = 0;
$failed = 0;
function test(string $id, string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $ok = $fn() === true;
        if ($ok) { $passed++; echo "[PASS] $id - $name\n"; }
        else { $failed++; echo "[FAIL] $id - $name\n"; }
    } catch (Throwable $e) {
        $failed++; echo "[FAIL] $id - $name: " . $e->getMessage() . "\n";
    }
}
function goodOffer(array $overrides = []): array
{
    return array_merge([
        'food_name' => 'Test Sandwich',
        'description' => 'A test offer description.',
        'original_price' => '100.00',
        'discounted_price' => '75.5',
        'quantity' => '3',
        'expiry_time' => '2099-12-31T23:59',
    ], $overrides);
}
function rejectedOffer(array $input): bool
{
    try { savebitesValidateOfferInput($input, new SaveBitesTestPDO('2026-01-01 00:00:00')); return false; }
    catch (InvalidArgumentException) { return true; }
}

// Authentication CSRF helper tests.
$_SESSION = [];
test('UT-01', 'Authentication CSRF token is generated', function (): bool {
    $token = savebitesAuthCsrfToken();
    return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
});
test('UT-02', 'Correct authentication CSRF token is accepted', function (): bool {
    return savebitesAuthCsrfIsValid(savebitesAuthCsrfToken());
});
test('UT-03', 'Incorrect authentication CSRF token is rejected', function (): bool {
    savebitesAuthCsrfToken(); return savebitesAuthCsrfIsValid('wrong-token') === false;
});
test('UT-04', 'Non-string authentication CSRF input is rejected', function (): bool {
    savebitesAuthCsrfToken(); return savebitesAuthCsrfIsValid(['bad']) === false;
});

// Customer cart helper tests.
test('UT-05', 'Valid cart items are normalized and preserved', function (): bool {
    $_SESSION = ['savebites_customer_cart' => ['12' => '2', '7' => 4]];
    return savebitesCustomerCart() === [12 => 2, 7 => 4];
});
test('UT-06', 'Invalid food IDs and quantities are removed', function (): bool {
    $_SESSION = ['savebites_customer_cart' => [12 => 2, 0 => 3, 'bad' => 4, 5 => 0, 6 => -1, 8 => '1.5']];
    return savebitesCustomerCart() === [12 => 2];
});
test('UT-07', 'Non-array cart session becomes an empty cart', function (): bool {
    $_SESSION = ['savebites_customer_cart' => 'invalid']; return savebitesCustomerCart() === [];
});
test('UT-08', 'Cart is limited to 50 valid items', function (): bool {
    $cart = []; for ($i=1; $i<=51; $i++) $cart[$i] = 1;
    $_SESSION = ['savebites_customer_cart' => $cart]; $actual = savebitesCustomerCart();
    return count($actual) === 50 && isset($actual[1], $actual[50]) && !isset($actual[51]);
});
test('UT-09', 'Correct cart CSRF token is accepted', function (): bool {
    $_SESSION = []; $token = savebitesCartCsrfToken(); return savebitesCartCsrfIsValid($token);
});
test('UT-10', 'Incorrect cart CSRF token is rejected', function (): bool {
    savebitesCartCsrfToken(); return savebitesCartCsrfIsValid('bad-token') === false;
});

// Food-offer helper tests.
test('UT-11', 'Correct food-offer CSRF token is accepted', function (): bool {
    $_SESSION = []; $token = savebitesOfferCsrfToken(); return savebitesOfferCsrfIsValid($token);
});
test('UT-12', 'Incorrect food-offer CSRF token is rejected', function (): bool {
    savebitesOfferCsrfToken(); return savebitesOfferCsrfIsValid('bad-token') === false;
});
test('UT-13', 'Supported food categories are returned', function (): bool {
    $all = savebitesAllCategories(); return count($all) === 13 && in_array('Pizza', $all, true) && in_array('Desserts', $all, true);
});
test('UT-14', 'Valid food-offer input is accepted and normalized', function (): bool {
    $r = savebitesValidateOfferInput(goodOffer(), new SaveBitesTestPDO('2026-01-01 00:00:00'));
    return $r['food_name'] === 'Test Sandwich' && $r['original_price'] === '100.00' && $r['discounted_price'] === '75.50' && $r['quantity'] === 3 && $r['expiry_time'] === '2099-12-31 23:59:00';
});
test('UT-15', 'Empty food name is rejected', fn(): bool => rejectedOffer(goodOffer(['food_name'=>'  '])));
test('UT-16', 'Empty description is rejected', fn(): bool => rejectedOffer(goodOffer(['description'=>''])));
test('UT-17', 'Zero original price is rejected', fn(): bool => rejectedOffer(goodOffer(['original_price'=>'0'])));
test('UT-18', 'Discounted price equal to or above original is rejected', fn(): bool => rejectedOffer(goodOffer(['discounted_price'=>'100.00'])) && rejectedOffer(goodOffer(['discounted_price'=>'120.00'])));
test('UT-19', 'Zero or fractional quantity is rejected', fn(): bool => rejectedOffer(goodOffer(['quantity'=>'0'])) && rejectedOffer(goodOffer(['quantity'=>'1.5'])));
test('UT-20', 'Invalid or past expiry date is rejected', fn(): bool => rejectedOffer(goodOffer(['expiry_time'=>'not-a-date'])) && rejectedOffer(goodOffer(['expiry_time'=>'2020-01-01T10:00'])));
test('UT-21', 'HTTPS image URL is accepted', function (): bool { $u='https://example.com/food.png'; return savebitesFoodImageUrl($u, '../') === $u; });
test('UT-22', 'Unsafe JavaScript image URL falls back to default image', function (): bool { return savebitesFoodImageUrl('javascript:alert(1)', '../') === '../assets/img/foods/kfc_chicken_nuggets.jpg'; });

echo "\n=== UNIT TEST SUMMARY ===\nPassed: $passed\nFailed: $failed\nTotal: ".($passed+$failed)."\n";
exit($failed === 0 ? 0 : 1);
