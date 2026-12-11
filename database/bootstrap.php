<?php
declare(strict_types=1);

/**
 * Reusable Database Schema + Trigger + Excel Seeder Bootstrapper.
 * Works identically on local XAMPP (opcom_tracker) and Bluehost shared MySQL (wqxgzpmy_opcom).
 * Does NOT execute CREATE DATABASE or USE statements so it succeeds under cPanel MySQL permissions.
 */

if (!function_exists('opcom_excel_serial_to_date')) {
    function opcom_excel_serial_to_date($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $serial = (float) $value;
            if ($serial <= 0) {
                return null;
            }
            $unix = (int) round(($serial - 25569) * 86400);
            return gmdate('Y-m-d', $unix);
        }
        $ts = strtotime((string) $value);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }
}

if (!function_exists('opcom_read_xlsx_sheet_cells')) {
    function opcom_read_xlsx_sheet_cells(ZipArchive $zip, string $sheetPath, array $sharedStrings): array
    {
        $xmlStr = $zip->getFromName($sheetPath);
        if ($xmlStr === false) {
            return [];
        }
        $xml = simplexml_load_string($xmlStr);
        if (!$xml) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowIdx = (int) $rowNode['r'];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
                $col = $m[1] ?? '';
                $type = (string) $cell['t'];
                $val = null;

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) $cell->is->t;
                } elseif (isset($cell->v)) {
                    $val = (string) $cell->v;
                }
                $rows[$rowIdx][$col] = $val;
            }
        }
        return $rows;
    }
}

if (!function_exists('opcom_make_username')) {
    function opcom_make_username(string $fullName): string
    {
        $slug = strtolower(trim($fullName));
        $slug = preg_replace('/[^a-z0-9]+/', '.', $slug);
        $slug = trim((string) $slug, '.');
        return substr($slug !== '' ? $slug : 'user', 0, 50);
    }
}

/**
 * Ensures tables, optional triggers, default users, meeting_settings, and Excel rows exist.
 */
function opcom_bootstrap_database(PDO $pdo, bool $fresh = false): array
{
    $ddlStatements = [
        "CREATE TABLE IF NOT EXISTS `users` (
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
            UNIQUE KEY `uk_users_username` (`username`),
            KEY `idx_users_role` (`role`),
            KEY `idx_users_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `meeting_settings` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `meetings` (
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
            PRIMARY KEY (`id`),
            KEY `idx_meetings_date` (`meeting_date`),
            CONSTRAINT `fk_meetings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `action_items` (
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
            UNIQUE KEY `uk_action_items_code` (`action_code`),
            KEY `idx_action_items_deleted_at` (`deleted_at`),
            KEY `idx_action_items_status` (`status`),
            KEY `idx_action_items_priority` (`priority`),
            KEY `idx_action_items_deadline` (`deadline`),
            KEY `idx_action_items_business_area` (`business_area`),
            KEY `idx_action_items_accountable_user` (`accountable_user_id`),
            KEY `idx_action_items_meeting` (`meeting_id`),
            CONSTRAINT `fk_action_meeting` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_action_accountable_user` FOREIGN KEY (`accountable_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_action_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_action_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_action_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `activity_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `action_item_id` INT UNSIGNED NULL,
            `user_id` INT UNSIGNED NULL,
            `event_type` ENUM('create', 'update', 'soft_delete', 'restore', 'permanent_delete') NOT NULL,
            `details` TEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_activity_item` (`action_item_id`),
            KEY `idx_activity_user` (`user_id`),
            CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($ddlStatements as $ddl) {
        $pdo->exec($ddl);
    }

    // Attempt to install MySQL Triggers (gracefully skipped if shared hosting restricts TRIGGER privilege)
    $triggersInstalled = false;
    try {
        $pdo->exec("DROP TRIGGER IF EXISTS `trg_action_items_before_insert`");
        $pdo->exec("DROP TRIGGER IF EXISTS `trg_action_items_before_update`");
        $pdo->exec("
            CREATE TRIGGER `trg_action_items_before_insert`
            BEFORE INSERT ON `action_items`
            FOR EACH ROW
            BEGIN
                DECLARE v_next_num INT DEFAULT 1;
                DECLARE v_user_name VARCHAR(150);

                IF NEW.action_code IS NULL OR TRIM(NEW.action_code) = '' THEN
                    SELECT COALESCE(MAX(CAST(SUBSTRING(action_code, 4) AS UNSIGNED)), 0) + 1
                      INTO v_next_num
                      FROM action_items
                     WHERE action_code REGEXP '^OP-[0-9]+$';
                    SET NEW.action_code = CONCAT('OP-', LPAD(v_next_num, 3, '0'));
                END IF;

                IF NEW.accountable_user_id IS NOT NULL AND (NEW.accountable_person IS NULL OR TRIM(NEW.accountable_person) = '') THEN
                    SELECT full_name INTO v_user_name FROM users WHERE id = NEW.accountable_user_id LIMIT 1;
                    IF v_user_name IS NOT NULL THEN
                        SET NEW.accountable_person = v_user_name;
                    END IF;
                END IF;
            END
        ");
        $pdo->exec("
            CREATE TRIGGER `trg_action_items_before_update`
            BEFORE UPDATE ON `action_items`
            FOR EACH ROW
            BEGIN
                DECLARE v_user_name VARCHAR(150);

                IF NEW.accountable_user_id IS NOT NULL AND (NEW.accountable_user_id <> OLD.accountable_user_id OR NEW.accountable_person IS NULL OR TRIM(NEW.accountable_person) = '') THEN
                    SELECT full_name INTO v_user_name FROM users WHERE id = NEW.accountable_user_id LIMIT 1;
                    IF v_user_name IS NOT NULL THEN
                        SET NEW.accountable_person = v_user_name;
                    END IF;
                END IF;
            END
        ");
        $triggersInstalled = true;
    } catch (Throwable $e) {
        $triggersInstalled = false;
    }

    if ($fresh) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('TRUNCATE TABLE activity_logs');
        $pdo->exec('TRUNCATE TABLE action_items');
        $pdo->exec('TRUNCATE TABLE meetings');
        $pdo->exec('TRUNCATE TABLE meeting_settings');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    // Parse Excel Workbook if present
    $xlsxPath = dirname(__DIR__) . '/OPCOM Meeting Productivity Tracker ao Dec 1 2026.xlsx';
    $dashRows = [];
    $trackerRows = [];

    if (file_exists($xlsxPath) && class_exists('ZipArchive') && function_exists('simplexml_load_string')) {
        $zip = new ZipArchive();
        if ($zip->open($xlsxPath) === true) {
            $sharedStrings = [];
            $ssXmlStr = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXmlStr !== false) {
                $ssXml = simplexml_load_string($ssXmlStr);
                if ($ssXml) {
                    foreach ($ssXml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            $wbXml = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
            $relsXml = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
            $relTargets = [];
            if ($relsXml) {
                foreach ($relsXml->Relationship as $rel) {
                    $relTargets[(string) $rel['Id']] = 'xl/' . ltrim((string) $rel['Target'], '/');
                }
            }

            $sheetPaths = [];
            if ($wbXml) {
                $namespaces = $wbXml->getNamespaces(true);
                $rNs = $namespaces['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                foreach ($wbXml->sheets->sheet as $sheet) {
                    $name = (string) $sheet['name'];
                    $attrs = $sheet->attributes($rNs);
                    $rid = (string) $attrs['id'];
                    if (isset($relTargets[$rid])) {
                        $sheetPaths[$name] = $relTargets[$rid];
                    }
                }
            }

            if (isset($sheetPaths['OPCOM Dashboard'])) {
                $dashRows = opcom_read_xlsx_sheet_cells($zip, $sheetPaths['OPCOM Dashboard'], $sharedStrings);
            }
            if (isset($sheetPaths['Action Tracker'])) {
                $trackerRows = opcom_read_xlsx_sheet_cells($zip, $sheetPaths['Action Tracker'], $sharedStrings);
            }
            $zip->close();
        }
    }

    // 1. Seed Users
    $seedUsers = [
        ['admin', 'OPCOM Administrator', 'Executive / OPCOM', 'admin', 'opcom@admin'],
        ['aian', 'Aian', 'Executive / OPCOM', 'user', 'opcom@user'],
    ];

    $excelOwners = [];
    ksort($trackerRows);
    foreach ($trackerRows as $rowIdx => $cols) {
        if ($rowIdx < 4) {
            continue;
        }
        $area = trim((string) ($cols['B'] ?? ''));
        $owner = trim((string) ($cols['F'] ?? ''));
        if ($owner !== '' && !isset($excelOwners[$owner])) {
            $excelOwners[$owner] = $area;
        }
    }

    foreach ($excelOwners as $ownerName => $dept) {
        $uname = opcom_make_username($ownerName);
        $seedUsers[] = [$uname, $ownerName, $dept !== '' ? $dept : null, 'user', 'opcom@user'];
    }

    $userStmt = $pdo->prepare(
        'INSERT INTO users (username, full_name, department, role, is_active, password_hash)
         VALUES (?, ?, ?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), department = COALESCE(department, VALUES(department))'
    );

    foreach ($seedUsers as [$uname, $fname, $dept, $role, $plain]) {
        $userStmt->execute([$uname, $fname, $dept, $role, password_hash($plain, PASSWORD_DEFAULT)]);
    }

    $userMap = [];
    foreach ($pdo->query('SELECT id, full_name FROM users')->fetchAll() as $u) {
        $userMap[$u['full_name']] = (int) $u['id'];
    }
    $adminId = (int) $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();

    // 2. Seed Meeting Settings
    $meetingDate = opcom_excel_serial_to_date($dashRows[5]['A'] ?? null) ?? '2026-12-01';
    $meetingChair = trim((string) ($dashRows[5]['C'] ?? 'OPCOM')) ?: 'OPCOM';
    $preparedBy = trim((string) ($dashRows[5]['E'] ?? 'JM')) ?: 'JM';
    $nextMeetingRaw = opcom_excel_serial_to_date($dashRows[5]['G'] ?? null);
    $nextMeeting = ($nextMeetingRaw && $nextMeetingRaw >= $meetingDate) ? $nextMeetingRaw : null;

    if ((int) $pdo->query('SELECT COUNT(*) FROM meeting_settings')->fetchColumn() === 0) {
        $setStmt = $pdo->prepare(
            'INSERT INTO meeting_settings (meeting_title, meeting_subtitle, meeting_date, meeting_chair, prepared_by, next_meeting_date, executive_notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $setStmt->execute([
            trim((string) ($dashRows[1]['A'] ?? 'OPCOM | MEETING ACTION DASHBOARD')),
            trim((string) ($dashRows[2]['A'] ?? 'Management minutes, commitments, accountability and results monitoring')),
            $meetingDate,
            $meetingChair,
            $preparedBy,
            $nextMeeting,
            trim((string) ($dashRows[27]['A'] ?? '')),
        ]);
    }

    // Seed initial OPCOM meeting into meetings table if empty
    if ((int) $pdo->query('SELECT COUNT(*) FROM meetings')->fetchColumn() === 0) {
        $ms = $pdo->query('SELECT * FROM meeting_settings ORDER BY id ASC LIMIT 1')->fetch();
        $defaultAttendees = array_values(array_unique(array_filter(array_keys($userMap), static fn($n) => $n !== 'OPCOM Administrator')));
        $mStmt = $pdo->prepare(
            'INSERT INTO meetings (meeting_title, meeting_subtitle, meeting_date, meeting_time, location, meeting_chair, prepared_by, attendees, next_meeting_date, executive_notes, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $mStmt->execute([
            $ms['meeting_title'] ?? 'OPCOM | MEETING ACTION DASHBOARD',
            $ms['meeting_subtitle'] ?? 'Management minutes, commitments, accountability and results monitoring',
            $ms['meeting_date'] ?? $meetingDate,
            '09:00:00',
            'Head Office Conference Room',
            $ms['meeting_chair'] ?? $meetingChair,
            $ms['prepared_by'] ?? $preparedBy,
            json_encode($defaultAttendees),
            $ms['next_meeting_date'] ?? $nextMeeting,
            $ms['executive_notes'] ?? '',
            'In Progress',
            $adminId,
        ]);
    }
    $defaultMeetingId = (int) $pdo->query('SELECT id FROM meetings ORDER BY id ASC LIMIT 1')->fetchColumn();

    // 3. Seed Action Tracker Items
    $inserted = 0;
    if ((int) $pdo->query('SELECT COUNT(*) FROM action_items')->fetchColumn() === 0 && !empty($trackerRows)) {
        $insertStmt = $pdo->prepare(
            'INSERT INTO action_items
             (action_code, meeting_id, business_area, deliverable, actions_to_take, expected_results, accountable_user_id, accountable_person, deadline, priority, status, created_by, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $seq = 1;
        foreach ($trackerRows as $rowIdx => $cols) {
            if ($rowIdx < 4) {
                continue;
            }
            $businessArea = trim((string) ($cols['B'] ?? ''));
            $deliverable = trim((string) ($cols['C'] ?? ''));
            if ($businessArea === '' && $deliverable === '') {
                continue;
            }

            $actionCode = sprintf('OP-%03d', $seq++);
            $actionsToTake = trim((string) ($cols['D'] ?? '')) ?: null;
            $expectedResults = trim((string) ($cols['E'] ?? '')) ?: null;
            $accountablePerson = trim((string) ($cols['F'] ?? '')) ?: null;
            $accountableUserId = $accountablePerson && isset($userMap[$accountablePerson]) ? $userMap[$accountablePerson] : null;
            $deadline = opcom_excel_serial_to_date($cols['G'] ?? null);

            $priority = trim((string) ($cols['H'] ?? ''));
            if (!in_array($priority, PRIORITY_OPTIONS, true)) {
                $priority = null;
            }

            $status = trim((string) ($cols['I'] ?? ''));
            if ($status === 'Not Started') {
                $status = 'Started';
            }
            if (!in_array($status, STATUS_OPTIONS, true)) {
                $status = null;
            }

            $insertStmt->execute([
                $actionCode,
                $defaultMeetingId > 0 ? $defaultMeetingId : null,
                $businessArea,
                $deliverable,
                $actionsToTake,
                $expectedResults,
                $accountableUserId,
                $accountablePerson,
                $deadline,
                $priority,
                $status,
                $adminId,
                $adminId,
            ]);
            $inserted++;
        }
    } else {
        $upd = $pdo->prepare('UPDATE action_items SET accountable_user_id = ? WHERE accountable_person = ? AND accountable_user_id IS NULL');
        foreach ($userMap as $fname => $uid) {
            $upd->execute([$uid, $fname]);
        }
        try {
            if ($defaultMeetingId > 0) {
                $pdo->prepare('UPDATE action_items SET meeting_id = ? WHERE meeting_id IS NULL')->execute([$defaultMeetingId]);
            }
        } catch (Throwable $ignore) {
        }
    }

    return [
        'users_total' => count($userMap),
        'actions_inserted' => $inserted,
        'meeting_date' => $meetingDate,
        'triggers_installed' => $triggersInstalled,
    ];
}

