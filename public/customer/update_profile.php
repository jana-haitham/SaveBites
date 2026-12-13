<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

savebitesRequireRole('customer');

/* ── CSRF check ── */
if (!savebitesAuthCsrfIsValid($_POST['csrf_token'] ?? null)) {
    $_SESSION['profile_notice'] = [
        'type'    => 'error',
        'message' => 'Invalid or expired security token. Please try again.',
    ];
    header('Location: profile.php');
    exit;
}

/* ── Only accept POST ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

/* ── Validate inputs. Email is intentionally not accepted here. ── */
$fullNameInput = $_POST['full_name'] ?? '';
$phoneInput    = $_POST['phone'] ?? '';
$fullName = is_string($fullNameInput) ? trim($fullNameInput) : '';
$phone    = is_string($phoneInput) ? trim($phoneInput) : '';
$fullName = preg_replace('/\s+/u', ' ', str_replace("\0", '', $fullName)) ?? '';
$phone    = str_replace("\0", '', $phone);

$nameLength  = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
$phoneLength = function_exists('mb_strlen') ? mb_strlen($phone, 'UTF-8') : strlen($phone);

$fail = static function (string $message) use ($fullName, $phone): void {
    $_SESSION['profile_form'] = [
        'full_name' => $fullName,
        'phone'     => $phone,
    ];
    $_SESSION['profile_edit_open'] = true;
    $_SESSION['profile_notice'] = [
        'type'    => 'error',
        'message' => $message,
    ];
    header('Location: profile.php#personal');
    exit;
};

if ($fullName === '') {
    $fail('Full name is required.');
}

if ($nameLength > 100) {
    $fail('Full name must be 100 characters or fewer.');
}

if (!preg_match('/\p{L}/u', $fullName)) {
    $fail('Full name must include at least one letter.');
}

if ($phone === '') {
    $fail('Phone number is required.');
}

if (
    $phoneLength < 7 ||
    $phoneLength > 20 ||
    !preg_match('/\A[0-9+().\-\s]+\z/', $phone)
) {
    $fail('Enter a valid phone number using 7 to 20 digits or phone punctuation.');
}

/* ── Persist name and phone only. The email address is left unchanged. ── */
try {
    $exists = $pdo->prepare(
        "SELECT user_id
         FROM users
         WHERE user_id = ? AND role = 'customer'
         LIMIT 1"
    );
    $exists->execute([(int) $_SESSION['user_id']]);
    if (!$exists->fetch()) {
        $fail('Your customer account could not be found. Please sign in again.');
    }

    $stmt = $pdo->prepare(
        "UPDATE users
         SET full_name = ?, phone = ?
         WHERE user_id = ? AND role = 'customer'"
    );
    $stmt->execute([
        $fullName,
        $phone,
        (int) $_SESSION['user_id'],
    ]);

    unset($_SESSION['profile_form'], $_SESSION['profile_edit_open']);
    $_SESSION['full_name'] = $fullName;
    $_SESSION['profile_notice'] = [
        'type'    => 'success',
        'message' => 'Your profile has been updated successfully.',
    ];
} catch (PDOException $e) {
    error_log('SaveBites profile update failed: ' . $e->getMessage());
    $_SESSION['profile_form'] = [
        'full_name' => $fullName,
        'phone'     => $phone,
    ];
    $_SESSION['profile_edit_open'] = true;
    $_SESSION['profile_notice'] = [
        'type'    => 'error',
        'message' => 'An error occurred while saving your profile. Please try again.',
    ];
}

header('Location: profile.php#personal');
exit;
