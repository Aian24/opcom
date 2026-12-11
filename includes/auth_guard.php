<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Initializes secure PHP session settings.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (BASE_URL !== '' ? BASE_URL : '') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Returns the authenticated user array or null.
 */
function current_user(): ?array
{
    init_session();
    return $_SESSION['user'] ?? null;
}

/**
 * Guards HTML pages inside /pages/. Redirects to root index.php if not logged in.
 */
function require_auth_page(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    return $user;
}

/**
 * Guards Admin-only HTML pages inside /pages/.
 */
function require_admin_page(): array
{
    $user = require_auth_page();
    if (($user['role'] ?? '') !== 'admin') {
        header('Location: ' . BASE_URL . '/pages/dashboard.php');
        exit;
    }
    return $user;
}

/**
 * Guards JSON API endpoints inside /api/. Returns 401 JSON if not logged in.
 */
function require_auth_api(): array
{
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Unauthorized. Please sign in again.']);
        exit;
    }
    return $user;
}

/**
 * Guards Admin-only JSON API endpoints. Returns 403 JSON if not admin.
 */
function require_admin_api(): array
{
    $user = require_auth_api();
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Forbidden. Administrator access required.']);
        exit;
    }
    return $user;
}

/**
 * Generates or retrieves the per-session CSRF token.
 */
function csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates a CSRF token from request header or payload.
 */
function verify_csrf_token(?string $token): bool
{
    init_session();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Enforces CSRF validation on API state-changing requests.
 */
function require_csrf_api(): void
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($headerToken)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh the page.']);
        exit;
    }
}
