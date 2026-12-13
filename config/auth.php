<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function savebitesAuthCsrfToken(): string
{
    if (
        !isset($_SESSION['auth_csrf_token']) ||
        !is_string($_SESSION['auth_csrf_token'])
    ) {
        $_SESSION['auth_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['auth_csrf_token'];
}

function savebitesAuthCsrfIsValid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['auth_csrf_token'])
        && is_string($_SESSION['auth_csrf_token'])
        && hash_equals($_SESSION['auth_csrf_token'], $token);
}

function savebitesRequireRole(string $role): void
{
    if (
        empty($_SESSION['user_id']) ||
        ($_SESSION['role'] ?? '') !== $role
    ) {
        header('Location: ../login.php');
        exit;
    }
}

function savebitesCurrentRole(PDO $pdo): ?string
{
    $userId = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $sessionRole = $_SESSION['role'] ?? null;

    if ($userId === false || !is_string($sessionRole)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.role, r.approval_status, r.is_active
         FROM users u
         LEFT JOIN restaurants r ON r.user_id = u.user_id
         WHERE u.user_id = ?
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!is_array($user) || $user['role'] !== $sessionRole) {
        unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
        return null;
    }

    if (
        $sessionRole === 'restaurant' &&
        ($user['approval_status'] !== 'approved' || (int) $user['is_active'] !== 1)
    ) {
        unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
        return null;
    }

    return in_array($sessionRole, ['customer', 'admin', 'restaurant'], true)
        ? $sessionRole
        : null;
}

function savebitesRequireApprovedRestaurant(PDO $pdo): void
{
    savebitesRequireRole('restaurant');

    $stmt = $pdo->prepare(
        'SELECT approval_status, is_active FROM restaurants WHERE user_id = ? LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $restaurant = $stmt->fetch();

    if (
        !$restaurant ||
        $restaurant['approval_status'] !== 'approved' ||
        (int) $restaurant['is_active'] !== 1
    ) {
        $status = $restaurant['approval_status'] ?? null;
        unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);

        if ($status === 'rejected') {
            $_SESSION['auth_notice'] = 'This restaurant account was rejected and cannot access the restaurant portal.';
        } elseif ($status === 'pending') {
            $_SESSION['auth_notice'] = 'Your restaurant account is waiting for admin approval.';
        } elseif ($status === 'approved') {
            $_SESSION['auth_notice'] = 'This restaurant account is inactive and cannot access the restaurant portal.';
        } else {
            $_SESSION['auth_notice'] = 'The restaurant profile could not be found. Please contact support.';
        }

        header('Location: ../login.php');
        exit;
    }
}
