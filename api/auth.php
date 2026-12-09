<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        jsonResponse(['user' => currentUser(), 'csrf_token' => csrfToken()]);
    }

    if ($method !== 'POST') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    requireCsrf();
    $data = requestData();
    $action = $data['action'] ?? 'login';

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        jsonResponse(['ok' => true]);
    }

    if ($action !== 'login') {
        jsonResponse(['error' => 'Unknown action.'], 422);
    }
    $username = textValue($data['username'] ?? '', 'Username', 50, true);
    if (!is_string($data['password'] ?? null)) {
        jsonResponse(['error' => 'Password must be text.'], 422);
    }
    $password = $data['password'];
    if ($password === '') {
        jsonResponse(['error' => 'Enter your username and password.'], 422);
    }
    if (mb_strlen($password, 'UTF-8') > 255) {
        jsonResponse(['error' => 'Password must be 255 characters or fewer.'], 422);
    }

    $stmt = getDb()->prepare('SELECT id, username, password_hash, role, display_name FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Incorrect username or password.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'display_name' => $user['display_name'],
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    jsonResponse(['user' => $_SESSION['user'], 'csrf_token' => $_SESSION['csrf_token']]);
} catch (Throwable $error) {
    apiFailure($error);
}
