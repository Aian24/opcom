<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_auth_api();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/**
 * Normalizes a meeting row (decodes attendees JSON and adds formatted fields).
 */
function format_meeting_row(array $row): array
{
    $attendees = [];
    if (!empty($row['attendees'])) {
        $decoded = json_decode((string) $row['attendees'], true);
        if (is_array($decoded)) {
            $attendees = array_values(array_filter(array_map('trim', $decoded), static fn($v) => $v !== ''));
        }
    }
    $row['id'] = (int) $row['id'];
    $row['attendees'] = $attendees;
    $row['meeting_time'] = !empty($row['meeting_time']) ? substr((string) $row['meeting_time'], 0, 5) : '';
    $row['next_meeting_time'] = !empty($row['next_meeting_time']) ? substr((string) $row['next_meeting_time'], 0, 5) : '';
    return $row;
}

/**
 * Finds or creates a scheduled Next Meeting row when requested.
 */
function maybe_create_next_meeting(PDO $pdo, array $parent, int $userId): ?int
{
    $nextDate = $parent['next_meeting_date'] ?? null;
    if (empty($nextDate)) {
        return null;
    }

    $chk = $pdo->prepare('SELECT id FROM meetings WHERE meeting_date = ? LIMIT 1');
    $chk->execute([$nextDate]);
    $existingId = $chk->fetchColumn();
    if ($existingId) {
        return (int) $existingId;
    }

    $nextTime = !empty($parent['next_meeting_time']) ? $parent['next_meeting_time'] : ($parent['meeting_time'] ?: '09:00:00');
    $nextLoc = !empty($parent['next_meeting_location']) ? $parent['next_meeting_location'] : ($parent['location'] ?: null);

    $ins = $pdo->prepare(
        'INSERT INTO meetings
         (meeting_title, meeting_subtitle, meeting_date, meeting_time, location, meeting_chair, prepared_by, attendees, executive_notes, status, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $parent['meeting_title'],
        $parent['meeting_subtitle'],
        $nextDate,
        $nextTime,
        $nextLoc,
        $parent['meeting_chair'],
        $parent['prepared_by'],
        json_encode($parent['attendees'] ?? []),
        'Follow-up meeting scheduled from ' . $parent['meeting_date'],
        'Scheduled',
        $userId,
    ]);

    return (int) $pdo->lastInsertId();
}

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare(
            'SELECT m.*, (SELECT COUNT(*) FROM action_items a WHERE a.deleted_at IS NULL AND a.meeting_id = m.id) AS action_count
             FROM meetings m WHERE m.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $_GET['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Meeting not found.']);
            exit;
        }
        echo json_encode(['ok' => true, 'meeting' => format_meeting_row($row)]);
        exit;
    }

    $rows = $pdo->query(
        'SELECT m.*, (SELECT COUNT(*) FROM action_items a WHERE a.deleted_at IS NULL AND a.meeting_id = m.id) AS action_count
         FROM meetings m ORDER BY m.meeting_date DESC, m.meeting_time DESC, m.id DESC'
    )->fetchAll();

    echo json_encode([
        'ok' => true,
        'meetings' => array_map('format_meeting_row', $rows),
    ]);
    exit;
}

if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? $_POST;

    $id = (int) ($payload['id'] ?? $_GET['id'] ?? 0);
    $isEdit = ($method === 'PUT' || $method === 'PATCH' || $id > 0);

    $title = trim((string) ($payload['meeting_title'] ?? 'OPCOM | MEETING ACTION DASHBOARD'));
    $subtitle = trim((string) ($payload['meeting_subtitle'] ?? 'Management minutes, commitments, accountability and results monitoring'));
    $meetingDate = trim((string) ($payload['meeting_date'] ?? ''));
    $meetingTime = trim((string) ($payload['meeting_time'] ?? ''));
    $location = trim((string) ($payload['location'] ?? ''));
    $chair = trim((string) ($payload['meeting_chair'] ?? 'OPCOM'));
    $preparedBy = trim((string) ($payload['prepared_by'] ?? ($user['full_name'] ?? 'JM')));
    $nextDate = trim((string) ($payload['next_meeting_date'] ?? ''));
    $nextTime = trim((string) ($payload['next_meeting_time'] ?? ''));
    $nextLocation = trim((string) ($payload['next_meeting_location'] ?? ''));
    $notes = trim((string) ($payload['executive_notes'] ?? ''));
    $status = trim((string) ($payload['status'] ?? 'Scheduled'));
    $scheduleNext = !empty($payload['schedule_next_meeting']);

    if ($title === '') {
        $title = 'OPCOM | MEETING ACTION DASHBOARD';
    }
    if ($meetingDate !== '' && !DateTimeImmutable::createFromFormat('Y-m-d', $meetingDate)) {
        $ts = strtotime($meetingDate);
        if ($ts !== false) {
            $meetingDate = date('Y-m-d', $ts);
        }
    }
    if ($meetingDate === '' || !DateTimeImmutable::createFromFormat('Y-m-d', $meetingDate)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Valid Meeting Date (YYYY-MM-DD) is required.']);
        exit;
    }

    $timeVal = null;
    if ($meetingTime !== '') {
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $meetingTime)) {
            $timeVal = strlen($meetingTime) === 5 ? $meetingTime . ':00' : $meetingTime;
        } else {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid Meeting Time format.']);
            exit;
        }
    }

    $nextDateVal = null;
    if ($nextDate !== '') {
        if (!DateTimeImmutable::createFromFormat('Y-m-d', $nextDate)) {
            $tsNext = strtotime($nextDate);
            if ($tsNext !== false) {
                $nextDate = date('Y-m-d', $tsNext);
            }
        }
        if (!DateTimeImmutable::createFromFormat('Y-m-d', $nextDate)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Next Meeting Date must be YYYY-MM-DD.']);
            exit;
        }
        $nextDateVal = $nextDate;
    }

    $nextTimeVal = null;
    if ($nextTime !== '' && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $nextTime)) {
        $nextTimeVal = strlen($nextTime) === 5 ? $nextTime . ':00' : $nextTime;
    }

    if (!in_array($status, ['Scheduled', 'In Progress', 'Completed'], true)) {
        $status = 'Scheduled';
    }

    // Parse attendees (array of names or comma-separated)
    $attendeesRaw = $payload['attendees'] ?? [];
    if (is_string($attendeesRaw)) {
        $attendeesRaw = array_map('trim', explode(',', $attendeesRaw));
    }
    $attendees = is_array($attendeesRaw)
        ? array_values(array_unique(array_filter(array_map('trim', $attendeesRaw), static fn($v) => $v !== '')))
        : [];

    if ($isEdit && $id > 0) {
        $chk = $pdo->prepare('SELECT id FROM meetings WHERE id = ? LIMIT 1');
        $chk->execute([$id]);
        if (!$chk->fetchColumn()) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Meeting not found.']);
            exit;
        }

        $upd = $pdo->prepare(
            'UPDATE meetings
             SET meeting_title = ?, meeting_subtitle = ?, meeting_date = ?, meeting_time = ?, location = ?,
                 meeting_chair = ?, prepared_by = ?, attendees = ?, next_meeting_date = ?, next_meeting_time = ?,
                 next_meeting_location = ?, executive_notes = ?, status = ?
             WHERE id = ?'
        );
        $upd->execute([
            $title,
            $subtitle,
            $meetingDate,
            $timeVal,
            $location !== '' ? $location : null,
            $chair !== '' ? $chair : 'OPCOM',
            $preparedBy !== '' ? $preparedBy : 'JM',
            json_encode($attendees),
            $nextDateVal,
            $nextTimeVal,
            $nextLocation !== '' ? $nextLocation : null,
            $notes !== '' ? $notes : null,
            $status,
            $id,
        ]);
        $targetId = $id;
        $msg = 'Meeting updated successfully.';
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO meetings
             (meeting_title, meeting_subtitle, meeting_date, meeting_time, location, meeting_chair, prepared_by, attendees, next_meeting_date, next_meeting_time, next_meeting_location, executive_notes, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $title,
            $subtitle,
            $meetingDate,
            $timeVal,
            $location !== '' ? $location : null,
            $chair !== '' ? $chair : 'OPCOM',
            $preparedBy !== '' ? $preparedBy : 'JM',
            json_encode($attendees),
            $nextDateVal,
            $nextTimeVal,
            $nextLocation !== '' ? $nextLocation : null,
            $notes !== '' ? $notes : null,
            $status,
            $user['id'],
        ]);
        $targetId = (int) $pdo->lastInsertId();
        $msg = 'New meeting created successfully.';
    }

    $nextCreatedId = null;
    if ($scheduleNext && $nextDateVal !== null) {
        $nextCreatedId = maybe_create_next_meeting($pdo, [
            'meeting_title' => $title,
            'meeting_subtitle' => $subtitle,
            'meeting_date' => $meetingDate,
            'meeting_time' => $timeVal,
            'location' => $location !== '' ? $location : null,
            'meeting_chair' => $chair !== '' ? $chair : 'OPCOM',
            'prepared_by' => $preparedBy !== '' ? $preparedBy : 'JM',
            'attendees' => $attendees,
            'next_meeting_date' => $nextDateVal,
            'next_meeting_time' => $nextTimeVal,
            'next_meeting_location' => $nextLocation !== '' ? $nextLocation : null,
        ], (int) $user['id']);
    }

    $rowStmt = $pdo->prepare(
        'SELECT m.*, (SELECT COUNT(*) FROM action_items a WHERE a.deleted_at IS NULL AND a.meeting_id = m.id) AS action_count
         FROM meetings m WHERE m.id = ?'
    );
    $rowStmt->execute([$targetId]);
    $meeting = format_meeting_row($rowStmt->fetch());

    http_response_code($isEdit ? 200 : 201);
    echo json_encode([
        'ok' => true,
        'meeting' => $meeting,
        'next_created_id' => $nextCreatedId,
        'message' => $msg,
    ]);
    exit;
}

if ($method === 'DELETE') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $id = (int) ($_GET['id'] ?? $payload['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing meeting ID.']);
        exit;
    }

    $total = (int) $pdo->query('SELECT COUNT(*) FROM meetings')->fetchColumn();
    if ($total <= 1) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'At least one meeting must remain in the tracker.']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM meetings WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Meeting not found.']);
        exit;
    }

    echo json_encode(['ok' => true, 'message' => 'Meeting removed from schedule.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);

