<?php

function savebitesCustomerCart(): array
{
    $rawCart = $_SESSION['savebites_customer_cart'] ?? [];
    $cart = [];

    if (is_array($rawCart)) {
        foreach ($rawCart as $foodId => $quantity) {
            $validFoodId = filter_var(
                (string) $foodId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $validQuantity = filter_var(
                $quantity,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
            );

            if ($validFoodId !== false && $validQuantity !== false) {
                $cart[(int) $validFoodId] = (int) $validQuantity;
                if (count($cart) >= 50) {
                    break;
                }
            }
        }
    }

    $_SESSION['savebites_customer_cart'] = $cart;
    return $cart;
}

function savebitesCartCsrfToken(): string
{
    if (
        !isset($_SESSION['savebites_cart_csrf']) ||
        !is_string($_SESSION['savebites_cart_csrf'])
    ) {
        $_SESSION['savebites_cart_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['savebites_cart_csrf'];
}

function savebitesCartCsrfIsValid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['savebites_cart_csrf'])
        && is_string($_SESSION['savebites_cart_csrf'])
        && hash_equals($_SESSION['savebites_cart_csrf'], $token);
}
