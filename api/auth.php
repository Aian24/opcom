<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json; charset=utf-8');
init_session();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($action === 'me' && $method === 'GET') {
    $user = current_user();
    echo json_encode(['ok' => (bool) $user, 'user' => $user]);
    exit;
}

if ($action === 'logout' && $method === 'POST') {
    require_csrf_api();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'login' && $method === 'POST') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? $_POST;
    $username = trim((string) ($payload['username'] ?? ''));
    $password = (string) ($payload['password'] ?? '');

    if ($username === '' || $password === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please enter both username and password.']);
        exit;
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, full_name, department, role, is_active, password_hash FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Invalid username or password.']);
        exit;
    }

    if ((int) $user['is_active'] !== 1) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your account is deactivated. Please contact an administrator.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'department' => $user['department'] ?? '',
        'role' => $user['role'],
    ];

    echo json_encode([
        'ok' => true,
        'user' => $_SESSION['user'],
        'redirect' => BASE_URL . '/pages/dashboard.php',
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Invalid auth request.']);
