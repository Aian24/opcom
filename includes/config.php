<?php
declare(strict_types=1);

/**
 * Detects the application base URL path dynamically (works on /OPCOM, /opcom, or domain root /).
 */
function opcom_detect_base_url(): string
{
    if (PHP_SAPI === 'cli') {
        return '/OPCOM';
    }
    $docRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
    $appRoot = str_replace('\\', '/', dirname(__DIR__));
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $rel = substr($appRoot, strlen($docRoot));
        return $rel === '' ? '' : '/' . trim($rel, '/');
    }
    return '/OPCOM';
}

// Application Constants
define('APP_NAME', 'OPCOM');
define('APP_FULL_TITLE', 'OPCOM | Meeting Productivity Tracker');
define('BASE_URL', opcom_detect_base_url());
define('DEPLOY_SECRET', 'opcom_deploy_2026_aian24');

// Environment-aware Database Configuration (Local XAMPP vs Bluehost)
$httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$hostOnly = explode(':', $httpHost)[0];
$isLocalEnv = (PHP_SAPI === 'cli' && stripos(__DIR__, 'xampp') !== false)
    || in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);

if ($isLocalEnv) {
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', '3306');
    define('DB_NAME', 'opcom_tracker');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // Bluehost Production Database
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'wqxgzpmy_opcom');
    define('DB_USER', 'wqxgzpmy_opcom');
    define('DB_PASS', 'CII$$$R4styL0p3z$$$CII');
}

define('DB_CHARSET', 'utf8mb4');

// Exact Excel Data Validation Lists (Action Tracker Sheet)
define('PRIORITY_OPTIONS', ['Critical', 'High', 'Medium', 'Low']);
define('STATUS_OPTIONS', ['Started', 'In Progress', 'For Follow-up', 'Completed', 'Delayed']);
define('DEADLINE_FLAG_OPTIONS', ['Overdue', 'Due Soon', 'On Track']);

date_default_timezone_set('Asia/Manila');
