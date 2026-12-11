<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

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

    if (!$bootstrapped) {
        $bootstrapped = true;
        $needsSetup = false;
        try {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($count === 0) {
                $needsSetup = true;
            } else {
                // Also ensure new meetings table & action_items.meeting_id exist on upgraded DBs
                $pdo->query('SELECT 1 FROM meetings LIMIT 1');
                $pdo->query('SELECT meeting_id FROM action_items LIMIT 1');
            }
        } catch (PDOException $e) {
            $needsSetup = true;
        }

        if ($needsSetup) {
            // Ensure meeting_id column exists if action_items already existed from an earlier version
            try {
                $pdo->exec('ALTER TABLE action_items ADD COLUMN IF NOT EXISTS meeting_id INT UNSIGNED NULL DEFAULT NULL AFTER action_code');
            } catch (Throwable $ignore) {
            }
            require_once dirname(__DIR__) . '/database/bootstrap.php';
            opcom_bootstrap_database($pdo, false);
        }
    }

    return $pdo;
}
