<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Checks if a column exists in the active database (compatible with MySQL 5.7, 8.0, and MariaDB).
 */
function opcom_column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Returns a shared PDO instance and auto-bootstraps/migrates tables & seeds on fresh or upgraded databases.
 */
function get_db(): PDO
{
    static $pdo = null;
    static $bootstrapped = false;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Enforce Philippine Time (UTC+8) on MySQL session regardless of Bluehost server timezone
    try {
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (Throwable $ignore) {
    }

    if (!$bootstrapped) {
        $bootstrapped = true;
        $needsSetup = false;
        try {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($count === 0) {
                $needsSetup = true;
            } else {
                $pdo->query('SELECT 1 FROM meetings LIMIT 1');
                if (!opcom_column_exists($pdo, 'action_items', 'meeting_id')) {
                    $needsSetup = true;
                }
            }
        } catch (PDOException $e) {
            $needsSetup = true;
        }

        if ($needsSetup) {
            // Safely upgrade existing tables before running bootstrapper (MySQL 5.7/8.0 compatible)
            try {
                if (opcom_column_exists($pdo, 'action_items', 'action_code') && !opcom_column_exists($pdo, 'action_items', 'meeting_id')) {
                    $pdo->exec('ALTER TABLE `action_items` ADD COLUMN `meeting_id` INT UNSIGNED NULL DEFAULT NULL AFTER `action_code`');
                }
                if (opcom_column_exists($pdo, 'action_items', 'expected_results') && !opcom_column_exists($pdo, 'action_items', 'accountable_user_id')) {
                    $pdo->exec('ALTER TABLE `action_items` ADD COLUMN `accountable_user_id` INT UNSIGNED NULL DEFAULT NULL AFTER `expected_results`');
                }
                if (opcom_column_exists($pdo, 'users', 'full_name') && !opcom_column_exists($pdo, 'users', 'department')) {
                    $pdo->exec('ALTER TABLE `users` ADD COLUMN `department` VARCHAR(120) NULL DEFAULT NULL AFTER `full_name`');
                }
                if (opcom_column_exists($pdo, 'users', 'role') && !opcom_column_exists($pdo, 'users', 'is_active')) {
                    $pdo->exec('ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`');
                }
            } catch (Throwable $ignore) {
            }

            require_once dirname(__DIR__) . '/database/bootstrap.php';
            opcom_bootstrap_database($pdo, false);
        }
    }

    return $pdo;
}
