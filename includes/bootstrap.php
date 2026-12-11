<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('car_flip_ledger');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $forwardedProto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
    $secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secureCookie,
        'samesite' => 'Lax',
    ]);
    session_start();
}
header('Cache-Control: no-store');

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireUser(): array
{
    $user = currentUser();
    if (!$user) {
        jsonResponse(['error' => 'Authentication required.'], 401);
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireUser();
    if ($user['role'] !== 'admin') {
        jsonResponse(['error' => 'Administrator access required.'], 403);
    }
    return $user;
}

function isAdminUser(array $user): bool
{
    return ($user['role'] ?? '') === 'admin';
}

function requireDealerPartner(): array
{
    $user = requireUser();
    if (!in_array($user['role'] ?? '', ['admin', 'partner'], true)) {
        jsonResponse(['error' => 'Dealer-partner access is required.'], 403);
    }
    return $user;
}

function requireTransactionAccess(array $user, string $transactionType): void
{
    if (isAdminUser($user)) {
        return;
    }
    if (($user['role'] ?? '') !== 'partner' || !in_array($transactionType, ['car_purchase', 'car_expense', 'car_sale'], true)) {
        jsonResponse(['error' => 'This transaction is not available to dealer-partners.'], 403);
    }
}

function requireCsrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        jsonResponse(['error' => 'Invalid or missing CSRF token.'], 419);
    }
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requestData(): array
{
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
        jsonResponse(['error' => 'Request body must be valid JSON.'], 400);
    }
    return $decoded;
}

function positiveAmount(mixed $value): int
{
    if (!(is_int($value) || (is_string($value) && ctype_digit($value))) || (int)$value < 1) {
        jsonResponse(['error' => 'Amount must be a positive whole number of Rupiah.'], 422);
    }
    return (int)$value;
}

function vehicleYearValue(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!(is_int($value) || (is_string($value) && ctype_digit($value)))) {
        jsonResponse(['error' => 'Vehicle year must be a whole number from 1 to 65535.'], 422);
    }
    $year = (int)$value;
    if ($year < 1 || $year > 65535) {
        jsonResponse(['error' => 'Vehicle year must be a whole number from 1 to 65535.'], 422);
    }
    return $year;
}

function textValue(mixed $value, string $field, int $maxLength, bool $required = false): string
{
    if (!is_string($value)) {
        jsonResponse(['error' => "{$field} must be text."], 422);
    }
    $value = trim($value);
    if ($required && $value === '') {
        jsonResponse(['error' => "{$field} is required."], 422);
    }
    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        jsonResponse(['error' => "{$field} must be {$maxLength} characters or fewer."], 422);
    }
    return $value;
}

function saveImageUpload(?array $file, string $relativeDirectory): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!isset($file['error'], $file['tmp_name'], $file['size'])
        || $file['error'] !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'])) {
        jsonResponse(['error' => 'The image upload could not be read.'], 422);
    }
    $actualSize = filesize($file['tmp_name']);
    if (!is_int($actualSize) || $actualSize < 1 || $actualSize > 5 * 1024 * 1024
        || (int)$file['size'] < 1 || (int)$file['size'] > 5 * 1024 * 1024) {
        jsonResponse(['error' => 'Images must be no larger than 5 MB.'], 422);
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($file['tmp_name']);
    $image = @getimagesize($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mime) || !isset($extensions[$mime]) || !$image || ($image['mime'] ?? '') !== $mime) {
        jsonResponse(['error' => 'Choose a valid JPEG, PNG, or WebP image.'], 422);
    }

    if (!in_array($relativeDirectory, ['uploads/vehicles', 'uploads/avatars'], true)) {
        throw new LogicException('Invalid image upload directory.');
    }
    $directory = dirname(__DIR__) . '/' . $relativeDirectory;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        jsonResponse(['error' => 'The image directory is unavailable.'], 500);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        jsonResponse(['error' => 'The image could not be saved.'], 500);
    }
    return $relativeDirectory . '/' . $filename;
}

function saveVehiclePhotoUpload(?array $file): ?string
{
    return saveImageUpload($file, 'uploads/vehicles');
}

function saveAvatarUpload(?array $file): ?string
{
    return saveImageUpload($file, 'uploads/avatars');
}

function validDate(mixed $value, string $field): string
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        jsonResponse(['error' => "A valid {$field} is required (YYYY-MM-DD)."], 422);
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        jsonResponse(['error' => "A valid {$field} is required (YYYY-MM-DD)."], 422);
    }
    return $value;
}

function apiFailure(Throwable $error): void
{
    error_log((string)$error);
    jsonResponse(['error' => 'The request could not be completed. Please try again.'], 500);
}
