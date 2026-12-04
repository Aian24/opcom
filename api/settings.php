<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
require_auth_api();
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $settings = $pdo->query('SELECT * FROM meeting_settings ORDER BY id ASC LIMIT 1')->fetch();
    echo json_encode(['ok' => true, 'settings' => $settings]);
    exit;
}

if ($method === 'POST' || $method === 'PUT') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];

    $meetingDate = trim((string) ($payload['meeting_date'] ?? ''));
    $meetingChair = trim((string) ($payload['meeting_chair'] ?? ''));
    $preparedBy = trim((string) ($payload['prepared_by'] ?? ''));
    $nextMeetingDate = trim((string) ($payload['next_meeting_date'] ?? ''));
    $executiveNotes = trim((string) ($payload['executive_notes'] ?? ''));

    if ($meetingDate === '' || !DateTimeImmutable::createFromFormat('Y-m-d', $meetingDate)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Valid Meeting Date (YYYY-MM-DD) is required.']);
        exit;
    }

    $nextVal = null;
    if ($nextMeetingDate !== '') {
        if (!DateTimeImmutable::createFromFormat('Y-m-d', $nextMeetingDate)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Next Meeting Date must be a valid YYYY-MM-DD date.']);
            exit;
        }
        $nextVal = $nextMeetingDate;
    }

    $existingId = $pdo->query('SELECT id FROM meeting_settings ORDER BY id ASC LIMIT 1')->fetchColumn();
    if ($existingId) {
        $stmt = $pdo->prepare(
            'UPDATE meeting_settings SET meeting_date = ?, meeting_chair = ?, prepared_by = ?, next_meeting_date = ?, executive_notes = ? WHERE id = ?'
        );
        $stmt->execute([
            $meetingDate,
            $meetingChair !== '' ? $meetingChair : 'OPCOM',
            $preparedBy !== '' ? $preparedBy : 'JM',
            $nextVal,
            $executiveNotes,
            $existingId,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO meeting_settings (meeting_date, meeting_chair, prepared_by, next_meeting_date, executive_notes) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $meetingDate,
            $meetingChair !== '' ? $meetingChair : 'OPCOM',
            $preparedBy !== '' ? $preparedBy : 'JM',
            $nextVal,
            $executiveNotes,
        ]);
    }

    $updated = $pdo->query('SELECT * FROM meeting_settings ORDER BY id ASC LIMIT 1')->fetch();
    echo json_encode(['ok' => true, 'settings' => $updated]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);

