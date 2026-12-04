<?php
declare(strict_types=1);

/**
 * Seeds users (including all Accountable Persons/Departments from Action Tracker),
 * meeting_settings, and the 32 Action Tracker items directly from
 * "OPCOM Meeting Productivity Tracker ao Dec 1 2026.xlsx".
 */

require_once __DIR__ . '/../includes/db.php';

$xlsxPath = dirname(__DIR__) . '/OPCOM Meeting Productivity Tracker ao Dec 1 2026.xlsx';
if (!file_exists($xlsxPath)) {
    fwrite(STDERR, "Workbook not found: {$xlsxPath}\n");
    exit(1);
}

function excel_serial_to_date($value): ?string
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

function read_xlsx_sheet_cells(ZipArchive $zip, string $sheetPath, array $sharedStrings): array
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

function make_username(string $fullName): string
{
    $slug = strtolower(trim($fullName));
    $slug = preg_replace('/[^a-z0-9]+/', '.', $slug);
    $slug = trim((string) $slug, '.');
    return substr($slug !== '' ? $slug : 'user', 0, 50);
}

$zip = new ZipArchive();
if ($zip->open($xlsxPath) !== true) {
    fwrite(STDERR, "Failed to open workbook.\n");
    exit(1);
}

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

$wbXml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
$relsXml = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
$relTargets = [];
foreach ($relsXml->Relationship as $rel) {
    $relTargets[(string) $rel['Id']] = 'xl/' . ltrim((string) $rel['Target'], '/');
}

$sheetPaths = [];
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

$dashRows = isset($sheetPaths['OPCOM Dashboard'])
    ? read_xlsx_sheet_cells($zip, $sheetPaths['OPCOM Dashboard'], $sharedStrings)
    : [];
$trackerRows = isset($sheetPaths['Action Tracker'])
    ? read_xlsx_sheet_cells($zip, $sheetPaths['Action Tracker'], $sharedStrings)
    : [];
$zip->close();

$pdo = get_db();
$fresh = in_array('--fresh', $argv ?? [], true);

if ($fresh) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('TRUNCATE TABLE activity_logs');
    $pdo->exec('TRUNCATE TABLE action_items');
    $pdo->exec('TRUNCATE TABLE meeting_settings');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

// 1. Seed Core Admin & Coordinator Users
$seedUsers = [
    ['admin', 'OPCOM Administrator', 'Executive / OPCOM', 'admin', 'opcom@admin'],
    ['jm', 'JM (OPCOM Coordinator)', 'Executive / OPCOM', 'user', 'opcom@user'],
];

// Discover all unique Accountable Persons from the Excel Action Tracker sheet and register them as users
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
    $uname = make_username($ownerName);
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
$meetingDate = excel_serial_to_date($dashRows[5]['A'] ?? null) ?? '2026-12-01';
$meetingChair = trim((string) ($dashRows[5]['C'] ?? 'OPCOM')) ?: 'OPCOM';
$preparedBy = trim((string) ($dashRows[5]['E'] ?? 'JM')) ?: 'JM';
$nextMeetingRaw = excel_serial_to_date($dashRows[5]['G'] ?? null);
$nextMeeting = ($nextMeetingRaw && $nextMeetingRaw >= $meetingDate) ? $nextMeetingRaw : null;

$existingSettings = (int) $pdo->query('SELECT COUNT(*) FROM meeting_settings')->fetchColumn();
if ($existingSettings === 0) {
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

// 3. Seed or Link Action Tracker Rows
$existingItems = (int) $pdo->query('SELECT COUNT(*) FROM action_items')->fetchColumn();
$inserted = 0;

if ($existingItems === 0) {
    $insertStmt = $pdo->prepare(
        'INSERT INTO action_items
         (action_code, business_area, deliverable, actions_to_take, expected_results, accountable_user_id, accountable_person, deadline, priority, status, created_by, updated_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
        $deadline = excel_serial_to_date($cols['G'] ?? null);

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
    // Link existing rows to their registered accountable_user_id if not yet linked
    $upd = $pdo->prepare('UPDATE action_items SET accountable_user_id = ? WHERE accountable_person = ? AND accountable_user_id IS NULL');
    foreach ($userMap as $fname => $uid) {
        $upd->execute([$uid, $fname]);
    }
}

echo "Seed complete. Registered Users=" . count($userMap) . ", Action Items inserted={$inserted}.\n";
