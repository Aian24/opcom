<?php
declare(strict_types=1);

/**
 * CLI / Manual Seeder wrapper using database/bootstrap.php.
 * Run: php database/seed_excel.php [--fresh]
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$fresh = in_array('--fresh', $argv ?? [], true);
$result = opcom_bootstrap_database($pdo, $fresh);

echo sprintf(
    "Seed complete on DB=%s. Registered Users=%d, Action Items inserted=%d, Triggers=%s.\n",
    DB_NAME,
    $result['users_total'],
    $result['actions_inserted'],
    $result['triggers_installed'] ? 'installed' : 'skipped'
);
