<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns a shared PDO instance and auto-bootstraps tables/seeds on a fresh database (e.g. Bluehost).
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
            }
        } catch (PDOException $e) {
            $needsSetup = true;
        }

        if ($needsSetup) {
            require_once dirname(__DIR__) . '/database/bootstrap.php';
            opcom_bootstrap_database($pdo, false);
        }
    }

    return $pdo;
}
