<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/helpers.php';

$admin = require_admin_api();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

// Export full phpMyAdmin-compatible SQL dump (Schema + Triggers + Live Data)
if ($method === 'GET' && $action === 'export_sql') {
    $filename = DB_NAME . '_phpmyadmin_' . date('Ymd_His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "-- OPCOM Tracker Live phpMyAdmin Export\n";
    echo "-- Database: " . DB_NAME . "\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

    $q = static function ($v) use ($pdo): string {
        if ($v === null) {
            return 'NULL';
        }
        return $pdo->quote((string) $v);
    };

    echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    echo "CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `department` VARCHAR(120) NULL DEFAULT NULL,
    `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    echo "CREATE TABLE IF NOT EXISTS `meeting_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `meeting_title` VARCHAR(150) NOT NULL DEFAULT 'OPCOM | MEETING ACTION DASHBOARD',
    `meeting_subtitle` VARCHAR(255) NOT NULL DEFAULT 'Management minutes, commitments, accountability and results monitoring',
    `meeting_date` DATE NOT NULL,
    `meeting_chair` VARCHAR(100) NOT NULL DEFAULT 'OPCOM',
    `prepared_by` VARCHAR(100) NOT NULL DEFAULT 'JM',
    `next_meeting_date` DATE NULL,
    `executive_notes` TEXT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    echo "CREATE TABLE IF NOT EXISTS `meetings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `meeting_title` VARCHAR(150) NOT NULL DEFAULT 'OPCOM | MEETING ACTION DASHBOARD',
    `meeting_subtitle` VARCHAR(255) NOT NULL DEFAULT 'Management minutes, commitments, accountability and results monitoring',
    `meeting_date` DATE NOT NULL,
    `meeting_time` TIME NULL DEFAULT '09:00:00',
    `location` VARCHAR(150) NULL DEFAULT NULL,
    `meeting_chair` VARCHAR(100) NOT NULL DEFAULT 'OPCOM',
    `prepared_by` VARCHAR(100) NOT NULL DEFAULT 'JM',
    `attendees` TEXT NULL,
    `next_meeting_date` DATE NULL,
    `next_meeting_time` TIME NULL DEFAULT NULL,
    `next_meeting_location` VARCHAR(150) NULL DEFAULT NULL,
    `executive_notes` TEXT NULL,
    `status` ENUM('Scheduled', 'In Progress', 'Completed') NOT NULL DEFAULT 'Scheduled',
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    echo "CREATE TABLE IF NOT EXISTS `action_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_code` VARCHAR(20) NOT NULL,
    `meeting_id` INT UNSIGNED NULL DEFAULT NULL,
    `business_area` VARCHAR(120) NOT NULL,
    `deliverable` TEXT NOT NULL,
    `actions_to_take` TEXT NULL,
    `expected_results` TEXT NULL,
    `accountable_user_id` INT UNSIGNED NULL DEFAULT NULL,
    `accountable_person` VARCHAR(150) NULL,
    `deadline` DATE NULL,
    `priority` ENUM('Critical', 'High', 'Medium', 'Low') NULL DEFAULT NULL,
    `status` ENUM('Started', 'In Progress', 'For Follow-up', 'Completed', 'Delayed') NULL DEFAULT 'Started',
    `created_by` INT UNSIGNED NULL,
    `updated_by` INT UNSIGNED NULL,
    `deleted_by` INT UNSIGNED NULL,
    `deleted_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_action_items_code` (`action_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    echo "CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_item_id` INT UNSIGNED NULL,
    `user_id` INT UNSIGNED NULL,
    `event_type` ENUM('create', 'update', 'soft_delete', 'restore', 'permanent_delete') NOT NULL,
    `details` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    echo "TRUNCATE TABLE `activity_logs`;\nTRUNCATE TABLE `action_items`;\nTRUNCATE TABLE `meetings`;\nTRUNCATE TABLE `meeting_settings`;\nTRUNCATE TABLE `users`;\n\n";

    foreach ($pdo->query('SELECT * FROM users ORDER BY id ASC')->fetchAll() as $u) {
        echo sprintf(
            "INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (%d,%s,%s,%s,%s,%d,%s,%s);\n",
            (int) $u['id'], $q($u['username']), $q($u['full_name']), $q($u['department']), $q($u['role']), (int) $u['is_active'], $q($u['password_hash']), $q($u['created_at'])
        );
    }
    echo "\n";

    foreach ($pdo->query('SELECT * FROM meeting_settings ORDER BY id ASC')->fetchAll() as $ms) {
        echo sprintf(
            "INSERT INTO `meeting_settings` (`id`,`meeting_title`,`meeting_subtitle`,`meeting_date`,`meeting_chair`,`prepared_by`,`next_meeting_date`,`executive_notes`) VALUES (%d,%s,%s,%s,%s,%s,%s,%s);\n",
            (int) $ms['id'], $q($ms['meeting_title']), $q($ms['meeting_subtitle']), $q($ms['meeting_date']), $q($ms['meeting_chair']), $q($ms['prepared_by']), $q($ms['next_meeting_date']), $q($ms['executive_notes'])
        );
    }
    echo "\n";

    foreach ($pdo->query('SELECT * FROM meetings ORDER BY id ASC')->fetchAll() as $m) {
        echo sprintf(
            "INSERT INTO `meetings` (`id`,`meeting_title`,`meeting_subtitle`,`meeting_date`,`meeting_time`,`location`,`meeting_chair`,`prepared_by`,`attendees`,`next_meeting_date`,`next_meeting_time`,`next_meeting_location`,`executive_notes`,`status`,`created_by`) VALUES (%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s);\n",
            (int) $m['id'], $q($m['meeting_title']), $q($m['meeting_subtitle']), $q($m['meeting_date']), $q($m['meeting_time']), $q($m['location']), $q($m['meeting_chair']), $q($m['prepared_by']), $q($m['attendees']), $q($m['next_meeting_date']), $q($m['next_meeting_time']), $q($m['next_meeting_location']), $q($m['executive_notes']), $q($m['status']), $m['created_by'] !== null ? (string) (int) $m['created_by'] : 'NULL'
        );
    }
    echo "\n";

    foreach ($pdo->query('SELECT * FROM action_items ORDER BY id ASC')->fetchAll() as $a) {
        echo sprintf(
            "INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`,`deleted_by`,`deleted_at`,`created_at`) VALUES (%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s);\n",
            (int) $a['id'],
            $q($a['action_code']),
            $a['meeting_id'] !== null ? (string) (int) $a['meeting_id'] : 'NULL',
            $q($a['business_area']),
            $q($a['deliverable']),
            $q($a['actions_to_take']),
            $q($a['expected_results']),
            $a['accountable_user_id'] !== null ? (string) (int) $a['accountable_user_id'] : 'NULL',
            $q($a['accountable_person']),
            $q($a['deadline']),
            $q($a['priority']),
            $q($a['status']),
            $a['created_by'] !== null ? (string) (int) $a['created_by'] : 'NULL',
            $a['updated_by'] !== null ? (string) (int) $a['updated_by'] : 'NULL',
            $a['deleted_by'] !== null ? (string) (int) $a['deleted_by'] : 'NULL',
            $q($a['deleted_at']),
            $q($a['created_at'])
        );
    }

    echo "\nSET FOREIGN_KEY_CHECKS = 1;\n";
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($method === 'GET') {
    if ($action === 'db_stats') {
        $stats = [
            'database' => DB_NAME,
            'users_count' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'active_actions' => (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NULL')->fetchColumn(),
            'deleted_actions' => (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn(),
            'activity_logs' => (int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn(),
            'triggers' => $pdo->query("SHOW TRIGGERS LIKE 'action_items'")->fetchAll(),
        ];
        echo json_encode(['ok' => true, 'stats' => $stats]);
        exit;
    }

    $search = trim((string) ($_GET['search'] ?? ''));
    $role = trim((string) ($_GET['role'] ?? ''));
    $statusFilter = trim((string) ($_GET['is_active'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limitRaw = strtolower(trim((string) ($_GET['limit'] ?? '10')));
    $showAll = ($limitRaw === 'all');
    $limit = $showAll ? 1000 : max(1, min(200, (int) $limitRaw));

    $where = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[] = '(u.username LIKE ? OR u.full_name LIKE ? OR u.department LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }
    if ($role !== '' && in_array($role, ['admin', 'user'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }
    if ($statusFilter === '1' || $statusFilter === '0') {
        $where[] = 'u.is_active = ?';
        $params[] = (int) $statusFilter;
    }

    $sql = 'SELECT u.id, u.username, u.full_name, u.department, u.role, u.is_active, u.created_at,
                   (SELECT COUNT(*) FROM action_items a WHERE a.deleted_at IS NULL AND (a.accountable_user_id = u.id OR a.accountable_person = u.full_name)) AS assigned_count
            FROM users u
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY u.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $total = count($rows);
    $totalPages = $showAll ? 1 : max(1, (int) ceil($total / $limit));
    $page = min($page, $totalPages);
    $offset = $showAll ? 0 : ($page - 1) * $limit;
    $paged = $showAll ? $rows : array_slice($rows, $offset, $limit);

    echo json_encode([
        'ok' => true,
        'users' => $paged,
        'meta' => [
            'total' => $total,
            'page' => $page,
            'limit' => $showAll ? 'all' : $limit,
            'total_pages' => $totalPages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => min($total, $offset + count($paged)),
        ],
    ]);
    exit;
}

if ($method === 'POST') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? $_POST;

    $fullName = trim((string) ($payload['full_name'] ?? ''));
    $username = strtolower(trim((string) ($payload['username'] ?? '')));
    $department = trim((string) ($payload['department'] ?? ''));
    $role = trim((string) ($payload['role'] ?? 'user'));
    $isActive = isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1;
    $password = (string) ($payload['password'] ?? '');

    if ($fullName === '' || $username === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Full Name and Username are required.']);
        exit;
    }
    if (!preg_match('/^[a-z0-9._-]{2,60}$/', $username)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Username may contain lowercase letters, numbers, dots, underscores, or hyphens (2-60 chars).']);
        exit;
    }
    if (!in_array($role, ['admin', 'user'], true)) {
        $role = 'user';
    }
    if (strlen($password) < 4) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Password must be at least 4 characters.']);
        exit;
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $exists->execute([$username]);
    if ($exists->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => "Username '{$username}' already exists."]);
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, full_name, department, role, is_active, password_hash) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $username,
        $fullName,
        $department !== '' ? $department : null,
        $role,
        $isActive,
        password_hash($password, PASSWORD_DEFAULT),
    ]);

    $newId = (int) $pdo->lastInsertId();
    $rowStmt = $pdo->prepare('SELECT id, username, full_name, department, role, is_active, created_at FROM users WHERE id = ?');
    $rowStmt->execute([$newId]);

    http_response_code(201);
    echo json_encode(['ok' => true, 'user' => $rowStmt->fetch(), 'message' => "User '{$fullName}' created in MySQL."]);
    exit;
}

if ($method === 'PUT' || $method === 'PATCH') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $id = (int) ($payload['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing user ID.']);
        exit;
    }

    $existingStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'User not found.']);
        exit;
    }

    $fullName = trim((string) ($payload['full_name'] ?? $existing['full_name']));
    $username = strtolower(trim((string) ($payload['username'] ?? $existing['username'])));
    $department = array_key_exists('department', $payload) ? trim((string) $payload['department']) : (string) ($existing['department'] ?? '');
    $role = trim((string) ($payload['role'] ?? $existing['role']));
    $isActive = array_key_exists('is_active', $payload) ? (int) (bool) $payload['is_active'] : (int) $existing['is_active'];
    $newPass = (string) ($payload['password'] ?? '');

    if ($fullName === '' || $username === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Full Name and Username cannot be empty.']);
        exit;
    }
    if (!in_array($role, ['admin', 'user'], true)) {
        $role = $existing['role'];
    }
    if ($id === (int) $admin['id'] && ($isActive === 0 || $role !== 'admin')) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'You cannot deactivate or demote your own admin session.']);
        exit;
    }

    $dupStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
    $dupStmt->execute([$username, $id]);
    if ($dupStmt->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => "Username '{$username}' is already taken."]);
        exit;
    }

    if ($newPass !== '') {
        if (strlen($newPass) < 4) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'New password must be at least 4 characters.']);
            exit;
        }
        $upd = $pdo->prepare('UPDATE users SET username = ?, full_name = ?, department = ?, role = ?, is_active = ?, password_hash = ? WHERE id = ?');
        $upd->execute([$username, $fullName, $department !== '' ? $department : null, $role, $isActive, password_hash($newPass, PASSWORD_DEFAULT), $id]);
    } else {
        $upd = $pdo->prepare('UPDATE users SET username = ?, full_name = ?, department = ?, role = ?, is_active = ? WHERE id = ?');
        $upd->execute([$username, $fullName, $department !== '' ? $department : null, $role, $isActive, $id]);
    }

    // Keep linked action_items accountable_person display name in sync when user's full_name changes
    if ($fullName !== $existing['full_name']) {
        $syncActions = $pdo->prepare('UPDATE action_items SET accountable_person = ? WHERE accountable_user_id = ?');
        $syncActions->execute([$fullName, $id]);
    }

    $rowStmt = $pdo->prepare('SELECT id, username, full_name, department, role, is_active, created_at FROM users WHERE id = ?');
    $rowStmt->execute([$id]);

    echo json_encode(['ok' => true, 'user' => $rowStmt->fetch(), 'message' => "User '{$fullName}' updated."]);
    exit;
}

if ($method === 'DELETE') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $id = (int) ($_GET['id'] ?? $payload['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing user ID.']);
        exit;
    }
    if ($id === (int) $admin['id']) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'You cannot delete your own logged-in admin account.']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'User not found.']);
        exit;
    }

    echo json_encode(['ok' => true, 'message' => 'User deleted from MySQL.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);

