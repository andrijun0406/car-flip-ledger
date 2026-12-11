<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$uploadedAvatarPath = null;
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $user = requireUser();
    $db = getDb();

    if ($method === 'GET') {
        $stmt = $db->prepare('SELECT username, display_name, avatar_path, bank_name, bank_account_number, bank_account_holder FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $profile = $stmt->fetch();
        if (!$profile) {
            jsonResponse(['error' => 'User not found.'], 404);
        }
        jsonResponse(['profile' => $profile]);
    }

    if ($method !== 'POST') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    requireCsrf();

    $isMultipart = str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    $data = $isMultipart ? $_POST : requestData();
    $action = $data['_action'] ?? '';

    if ($action === 'save_profile' && $isMultipart) {
        $bankName = textValue($data['bank_name'] ?? '', 'Bank name', 100);
        $bankAccountNumber = textValue($data['bank_account_number'] ?? '', 'Bank account number', 100);
        $bankAccountHolder = textValue($data['bank_account_holder'] ?? '', 'Bank account holder', 120);
        $uploadedAvatarPath = saveAvatarUpload($_FILES['avatar'] ?? null);

        if ($uploadedAvatarPath !== null) {
            $stmt = $db->prepare('UPDATE users SET bank_name = ?, bank_account_number = ?, bank_account_holder = ?, avatar_path = ? WHERE id = ?');
            $stmt->execute([$bankName, $bankAccountNumber, $bankAccountHolder, $uploadedAvatarPath, $user['id']]);
        } else {
            $stmt = $db->prepare('UPDATE users SET bank_name = ?, bank_account_number = ?, bank_account_holder = ? WHERE id = ?');
            $stmt->execute([$bankName, $bankAccountNumber, $bankAccountHolder, $user['id']]);
        }

        $stmt = $db->prepare('SELECT username, display_name, avatar_path, bank_name, bank_account_number, bank_account_holder FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $profile = $stmt->fetch();
        $uploadedAvatarPath = null;
        jsonResponse(['ok' => true, 'profile' => $profile]);
    }

    if ($action === 'change_password' && !$isMultipart) {
        $currentPassword = $data['current_password'] ?? null;
        $newPassword = $data['new_password'] ?? null;
        $confirmPassword = $data['confirm_password'] ?? null;
        if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)) {
            jsonResponse(['error' => 'Password fields must be text.'], 422);
        }
        if (mb_strlen($newPassword, 'UTF-8') < 8 || mb_strlen($newPassword, 'UTF-8') > 255) {
            jsonResponse(['error' => 'New password must be between 8 and 255 characters.'], 422);
        }
        if ($newPassword !== $confirmPassword) {
            jsonResponse(['error' => 'New password confirmation does not match.'], 422);
        }

        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $passwordHash = $stmt->fetchColumn();
        if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
            jsonResponse(['error' => 'Current password is incorrect.'], 422);
        }
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($newHash)) {
            throw new RuntimeException('Password hashing failed.');
        }
        $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$newHash, $user['id']]);
        jsonResponse(['ok' => true]);
    }

    jsonResponse(['error' => 'Unknown action.'], 422);
} catch (Throwable $error) {
    if (is_string($uploadedAvatarPath)) {
        $avatarFile = dirname(__DIR__) . '/' . $uploadedAvatarPath;
        if (is_file($avatarFile)) {
            unlink($avatarFile);
        }
    }
    apiFailure($error);
}
