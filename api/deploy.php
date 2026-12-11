<?php
declare(strict_types=1);

/**
 * GitHub Auto-Pull Webhook & Bluehost Deployment Helper.
 *
 * Supports:
 * 1. GitHub Push Webhook (X-Hub-Signature-256 verified against DEPLOY_SECRET)
 * 2. Admin-authenticated manual pull (?action=pull) and status check (?action=status)
 * 3. Lowercase /opcom -> /OPCOM Apache redirect / symlink setup (?action=fix_lowercase)
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json; charset=utf-8');

$appDir = dirname(__DIR__);
$parentDir = dirname($appDir);

/**
 * Ensures lowercase /opcom requests resolve to /OPCOM on Linux Apache hosts.
 */
function ensure_lowercase_opcom_alias(string $appDir, string $parentDir): array
{
    $folderName = basename($appDir);
    if ($folderName !== 'OPCOM') {
        return ['ok' => true, 'method' => 'not_needed', 'message' => "Folder is '{$folderName}'."];
    }

    // 1. Try adding a safe RewriteRule at the top of parent .htaccess (redirecting /opcom -> /OPCOM)
    $htaccessPath = $parentDir . DIRECTORY_SEPARATOR . '.htaccess';
    $marker = '# OPCOM lowercase URL redirect';
    $ruleBlock = implode("\n", [
        $marker,
        '<IfModule mod_rewrite.c>',
        'RewriteEngine On',
        'RewriteRule ^opcom(/.*)?$ /OPCOM$1 [R=301,L]',
        '</IfModule>',
        '# END OPCOM lowercase URL redirect',
    ]) . "\n";

    $existing = file_exists($htaccessPath) ? (string) file_get_contents($htaccessPath) : '';
    if (strpos($existing, $marker) === false) {
        if ((!file_exists($htaccessPath) && is_writable($parentDir)) || (file_exists($htaccessPath) && is_writable($htaccessPath))) {
            if ($existing !== '') {
                @file_put_contents($htaccessPath . '.opcom.bak', $existing);
            }
            $ok = @file_put_contents($htaccessPath, $ruleBlock . "\n" . $existing) !== false;
            if ($ok) {
                return ['ok' => true, 'method' => 'htaccess', 'message' => 'Added /opcom -> /OPCOM redirect in parent .htaccess.'];
            }
        }
    } else {
        return ['ok' => true, 'method' => 'htaccess_exists', 'message' => 'Lowercase /opcom -> /OPCOM rule already active in parent .htaccess.'];
    }

    // 2. Fallback on Linux: try creating symlink ../opcom -> OPCOM
    if (PHP_OS_FAMILY !== 'Windows') {
        $symPath = $parentDir . '/opcom';
        if (!file_exists($symPath) && function_exists('symlink')) {
            if (@symlink('OPCOM', $symPath)) {
                return ['ok' => true, 'method' => 'symlink', 'message' => 'Created lowercase symlink opcom -> OPCOM.'];
            }
        } elseif (is_link($symPath)) {
            return ['ok' => true, 'method' => 'symlink_exists', 'message' => 'Lowercase symlink opcom -> OPCOM already exists.'];
        }
    }

    return [
        'ok' => false,
        'method' => 'manual',
        'message' => 'Parent directory is not writable by PHP. Add the RewriteRule to ' . $htaccessPath . ' manually.',
    ];
}

/**
 * Executes git pull/reset safely when exec() and git are available.
 */
function run_git_pull(string $appDir): array
{
    if (!function_exists('exec')) {
        return ['ok' => false, 'error' => 'PHP exec() is disabled on this host. Use GitHub Actions FTP deploy or cPanel Cron instead.'];
    }

    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    if (in_array('exec', $disabled, true)) {
        return ['ok' => false, 'error' => 'PHP exec() is in disable_functions. Use GitHub Actions FTP deploy or cPanel Cron instead.'];
    }

    if (!is_dir($appDir . DIRECTORY_SEPARATOR . '.git')) {
        return ['ok' => false, 'error' => 'This folder is not a git clone (.git missing). Clone the repo on Bluehost or use GitHub Actions FTP deploy.'];
    }

    $cmd = 'cd ' . escapeshellarg($appDir) . ' && git fetch origin main 2>&1 && git reset --hard origin/main 2>&1';
    $output = [];
    $exitCode = 0;
    @exec($cmd, $output, $exitCode);

    return [
        'ok' => ($exitCode === 0),
        'exit_code' => $exitCode,
        'output' => implode("\n", $output),
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';
$rawBody = (string) file_get_contents('php://input');

// 1. GitHub Webhook POST (authenticated via X-Hub-Signature-256 or X-Deploy-Key)
$ghSig = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$deployKeyHeader = $_SERVER['HTTP_X_DEPLOY_KEY'] ?? ($_GET['key'] ?? '');

if ($method === 'POST' && ($ghSig !== '' || $deployKeyHeader !== '')) {
    $authorized = false;
    if ($ghSig !== '') {
        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, DEPLOY_SECRET);
        $authorized = hash_equals($expected, $ghSig);
    } elseif ($deployKeyHeader !== '') {
        $authorized = hash_equals(DEPLOY_SECRET, $deployKeyHeader);
    }

    if (!$authorized) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid deploy signature or key.']);
        exit;
    }

    $payload = json_decode($rawBody, true);
    $ref = $payload['ref'] ?? 'refs/heads/main';
    if ($ref !== 'refs/heads/main') {
        echo json_encode(['ok' => true, 'skipped' => true, 'message' => "Ignored push to {$ref} (watching refs/heads/main)."]);
        exit;
    }

    $pullRes = run_git_pull($appDir);
    $aliasRes = ensure_lowercase_opcom_alias($appDir, $parentDir);

    http_response_code($pullRes['ok'] ? 200 : 500);
    echo json_encode([
        'ok' => $pullRes['ok'],
        'pull' => $pullRes,
        'lowercase_alias' => $aliasRes,
        'timestamp' => date('c'),
    ]);
    exit;
}

// 2. Admin-authenticated endpoints (status, manual pull, fix_lowercase)
$admin = require_admin_api();

if ($method === 'GET' && $action === 'status') {
    $execEnabled = function_exists('exec') && !in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true);
    $isGit = is_dir($appDir . DIRECTORY_SEPARATOR . '.git');
    $commit = null;
    if ($execEnabled && $isGit) {
        $out = [];
        @exec('cd ' . escapeshellarg($appDir) . ' && git log -1 --oneline 2>&1', $out);
        $commit = $out[0] ?? null;
    }
    $htaccessPath = $parentDir . DIRECTORY_SEPARATOR . '.htaccess';
    $hasRedirect = file_exists($htaccessPath) && strpos((string) file_get_contents($htaccessPath), '# OPCOM lowercase URL redirect') !== false;
    $hasSymlink = is_link($parentDir . DIRECTORY_SEPARATOR . 'opcom');

    echo json_encode([
        'ok' => true,
        'app_dir' => $appDir,
        'parent_dir' => $parentDir,
        'exec_enabled' => $execEnabled,
        'is_git_repo' => $isGit,
        'current_commit' => $commit,
        'lowercase_ready' => ($hasRedirect || $hasSymlink),
    ]);
    exit;
}

if ($method === 'POST') {
    require_csrf_api();
    if ($action === 'pull') {
        $res = run_git_pull($appDir);
        http_response_code($res['ok'] ? 200 : 500);
        echo json_encode($res);
        exit;
    }
    if ($action === 'fix_lowercase') {
        $res = ensure_lowercase_opcom_alias($appDir, $parentDir);
        echo json_encode($res);
        exit;
    }
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Invalid deploy request.']);

