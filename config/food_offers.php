<?php

function savebitesOfferCsrfToken(): string
{
    if (
        !isset($_SESSION['food_offer_csrf']) ||
        !is_string($_SESSION['food_offer_csrf'])
    ) {
        $_SESSION['food_offer_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['food_offer_csrf'];
}

function savebitesOfferCsrfIsValid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['food_offer_csrf'])
        && is_string($_SESSION['food_offer_csrf'])
        && hash_equals($_SESSION['food_offer_csrf'], $token);
}

function savebitesApprovedRestaurant(PDO $pdo): ?array
{
    $stmt = $pdo->prepare(
        "SELECT restaurant_id, restaurant_name
         FROM restaurants
         WHERE user_id = ? AND approval_status = 'approved' AND is_active = 1
         LIMIT 1"
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $restaurant = $stmt->fetch();

    return is_array($restaurant) ? $restaurant : null;
}

/** Canonical list of all supported categories, in display order. */
function savebitesAllCategories(): array
{
    return [
        'Sandwiches',
        'Burgers',
        'Pizza',
        'Pasta',
        'Sushi',
        'Desserts',
        'Cakes',
        'Bakery',
        'Juices',
        'Drinks',
        'Salads',
        'Main Dishes',
        'Snacks',
    ];
}
function savebitesAvailableFoodOffers(
    PDO $pdo,
    ?string $search = null,
    ?int $limit = null,
    ?int $foodId = null,
    ?string $category = null
): array {
    $conditions = [
        "f.status = 'available'",
        'f.quantity > 0',
        'f.expiry_time > NOW()',
        'f.deleted_at IS NULL',
        "r.approval_status = 'approved'",
        'r.is_active = 1',
    ];
    $parameters = [];
    if ($search !== null && trim($search) !== '') {
        $search = trim($search);
        $length = function_exists('mb_strlen') ? mb_strlen($search, 'UTF-8') : strlen($search);
        if ($length > 150) {
            $search = function_exists('mb_substr')
                ? mb_substr($search, 0, 150, 'UTF-8')
                : substr($search, 0, 150);
        }
        $conditions[] = '(f.food_name LIKE ? OR r.restaurant_name LIKE ?)';
        $parameters[] = '%' . $search . '%';
        $parameters[] = '%' . $search . '%';
    }
    if ($category !== null && $category !== '' && in_array($category, savebitesAllCategories(), true)) {
        $conditions[] = 'f.category = ?';
        $parameters[] = $category;
    }
    if ($foodId !== null) {
        $conditions[] = 'f.food_id = ?';
        $parameters[] = $foodId;
    }
    $limitSql = '';
    if ($limit !== null) {
        $limitSql = ' LIMIT ' . max(1, min($limit, 100));
    }
    $stmt = $pdo->prepare(
        'SELECT f.food_id, f.restaurant_id, f.food_name, f.category, f.description,
                f.original_price, f.discounted_price, f.quantity, f.expiry_time,
                f.image, r.restaurant_name, r.address AS restaurant_address,
                r.pickup_instructions
         FROM food_items f
         INNER JOIN restaurants r ON r.restaurant_id = f.restaurant_id
         WHERE ' . implode(' AND ', $conditions) . '
         ORDER BY f.created_at DESC, f.food_id DESC' . $limitSql
    );
    $stmt->execute($parameters);
    return $stmt->fetchAll();
}
function savebitesAvailableFoodOfferCount(PDO $pdo): int
{
    $count = $pdo->query(
        "SELECT COUNT(*)
         FROM food_items f
         INNER JOIN restaurants r ON r.restaurant_id = f.restaurant_id
         WHERE f.status = 'available'
           AND f.quantity > 0
           AND f.expiry_time > NOW()
           AND f.deleted_at IS NULL
           AND r.approval_status = 'approved'
           AND r.is_active = 1"
    )->fetchColumn();

    return (int) $count;
}

function savebitesValidateOfferInput(array $input, PDO $pdo): array
{
    $read = static function (string $key) use ($input): string {
        $value = $input[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    };

    $name = $read('food_name');
    $description = $read('description');
    $originalRaw = $read('original_price');
    $discountedRaw = $read('discounted_price');
    $quantityRaw = $read('quantity');
    $expiryRaw = $read('expiry_time');

    $nameLength = function_exists('mb_strlen')
        ? mb_strlen($name, 'UTF-8')
        : strlen($name);
    if ($name === '' || $nameLength > 150) {
        throw new InvalidArgumentException('Food name is required and must be 150 characters or fewer.');
    }

    if ($description === '' || strlen($description) > 60000) {
        throw new InvalidArgumentException('Food description is required and must be 60,000 bytes or fewer.');
    }

    $toCents = static function (string $value): ?int {
        if (!preg_match('/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/', $value)) {
            return null;
        }

        $parts = explode('.', $value, 2);
        $whole = (int) $parts[0];
        $fraction = isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0;

        return $whole * 100 + $fraction;
    };

    $originalCents = $toCents($originalRaw);
    $discountedCents = $toCents($discountedRaw);
    if ($originalCents === null || $originalCents <= 0) {
        throw new InvalidArgumentException('Original price must be greater than zero and have at most two decimal places.');
    }

    if (
        $discountedCents === null ||
        $discountedCents <= 0 ||
        $discountedCents >= $originalCents
    ) {
        throw new InvalidArgumentException('Discounted price must be greater than zero and lower than the original price.');
    }

    if (!preg_match('/\A[0-9]+\z/', $quantityRaw)) {
        throw new InvalidArgumentException('Quantity must be a positive whole number.');
    }
    $quantity = filter_var(
        $quantityRaw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
    );
    if ($quantity === false) {
        throw new InvalidArgumentException('Quantity must be a positive whole number.');
    }

    $expiry = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $expiryRaw,
        new DateTimeZone('UTC')
    );
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        !$expiry ||
        ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
        $expiry->format('Y-m-d\TH:i') !== $expiryRaw
    ) {
        throw new InvalidArgumentException('Enter a valid offer expiry date and time.');
    }

    $expiryForDatabase = str_replace('T', ' ', $expiryRaw) . ':00';
    $databaseNow = $pdo->query(
        "SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')"
    )->fetchColumn();
    if (!is_string($databaseNow) || $expiryForDatabase <= $databaseNow) {
        throw new InvalidArgumentException('Offer expiry date and time must be in the future.');
    }

    return [
        'food_name' => $name,
        'description' => $description,
        'original_price' => sprintf('%d.%02d', intdiv($originalCents, 100), $originalCents % 100),
        'discounted_price' => sprintf('%d.%02d', intdiv($discountedCents, 100), $discountedCents % 100),
        'quantity' => $quantity,
        'expiry_time' => $expiryForDatabase,
    ];
}

function savebitesStoreFoodImage(array $upload): ?string
{
    $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!is_int($error) && (!is_string($error) || !ctype_digit($error))) {
        throw new InvalidArgumentException('The uploaded image was invalid.');
    }

    $error = (int) $error;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The image upload failed. Please choose another image.');
    }

    $temporaryPath = $upload['tmp_name'] ?? null;
    $fileSize = $upload['size'] ?? null;
    if (
        !is_string($temporaryPath) ||
        !is_uploaded_file($temporaryPath) ||
        !is_int($fileSize) ||
        $fileSize < 1 ||
        $fileSize > 5 * 1024 * 1024
    ) {
        throw new InvalidArgumentException('Food images must be valid JPEG, PNG, or WebP files up to 5 MB.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $detectedType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $imageInfo = getimagesize($temporaryPath);
    if (
        !is_string($detectedType) ||
        !isset($allowedTypes[$detectedType]) ||
        !is_array($imageInfo) ||
        ($imageInfo['mime'] ?? null) !== $detectedType
    ) {
        throw new InvalidArgumentException('Food images must be valid JPEG, PNG, or WebP files.');
    }

    $directory = __DIR__ . '/../public/assets/uploads/food';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The food image directory could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$detectedType];
    if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The food image could not be stored.');
    }

    return 'uploads/food/' . $filename;
}

function savebitesFoodImageUrl(?string $image, string $assetPrefix): string
{
    if (is_string($image) && filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return $image;
        }
    }

    if (
        is_string($image) &&
        preg_match('#\Auploads/food/[a-f0-9]{32}\.(?:jpg|png|webp)\z#i', $image)
    ) {
        $uploadedImagePath = __DIR__ . '/../public/assets/' . $image;
        if (is_file($uploadedImagePath)) {
            return $assetPrefix . 'assets/' . $image;
        }
    }

    if (
        is_string($image) &&
        preg_match('#\A(?:(?:assets/)?(?:images|img)/)?foods/([a-z0-9_-]+\.jpg)\z#i', $image, $matches)
    ) {
        $filename = $matches[1];
        $foodImagePath = __DIR__ . '/../public/assets/img/foods/' . $filename;
        if (is_file($foodImagePath)) {
            return $assetPrefix . 'assets/img/foods/' . $filename;
        }
    }

    return $assetPrefix . 'assets/img/foods/kfc_chicken_nuggets.jpg';
}

function savebitesDeleteManagedFoodImage(?string $image): void
{
    if (
        !is_string($image) ||
        !preg_match('#\Auploads/food/[a-f0-9]{32}\.(?:jpg|png|webp)\z#i', $image)
    ) {
        return;
    }

    $path = __DIR__ . '/../public/assets/' . $image;
    if (is_file($path) && !unlink($path)) {
        error_log('SaveBites could not remove replaced food image: ' . basename($path));
    }
}
