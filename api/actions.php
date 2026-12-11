<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_auth_api();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $pdo->prepare('SELECT * FROM action_items WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Action item not found.']);
            exit;
        }
        echo json_encode(['ok' => true, 'item' => enrich_action_row($row)]);
        exit;
    }

    $search = trim((string) ($_GET['search'] ?? ''));
    $priority = trim((string) ($_GET['priority'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));
    $deadlineFlag = trim((string) ($_GET['deadline_flag'] ?? ''));
    $businessArea = trim((string) ($_GET['business_area'] ?? ''));
    $sort = trim((string) ($_GET['sort'] ?? 'id'));
    $dir = strtolower(trim((string) ($_GET['dir'] ?? 'asc'))) === 'desc' ? 'desc' : 'asc';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limitRaw = strtolower(trim((string) ($_GET['limit'] ?? '10')));
    $showAll = ($limitRaw === 'all');
    $limit = $showAll ? 10000 : max(1, min(200, (int) $limitRaw));

    $where = ['deleted_at IS NULL'];
    $params = [];

    if ($search !== '') {
        $where[] = '(action_code LIKE ? OR business_area LIKE ? OR deliverable LIKE ? OR actions_to_take LIKE ? OR expected_results LIKE ? OR accountable_person LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    if ($priority !== '') {
        if ($priority === '__unassigned__') {
            $where[] = '(priority IS NULL OR priority = "")';
        } else {
            $where[] = 'priority = ?';
            $params[] = $priority;
        }
    }

    if ($status !== '') {
        if ($status === '__unassigned__') {
            $where[] = '(status IS NULL OR status = "")';
        } else {
            $where[] = 'status = ?';
            $params[] = $status;
        }
    }

    if ($businessArea !== '') {
        $where[] = 'business_area = ?';
        $params[] = $businessArea;
    }

    $sql = 'SELECT * FROM action_items WHERE ' . implode(' AND ', $where) . ' ORDER BY id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Enrich with computed Excel Deadline Flag and Progress (%)
    $enriched = [];
    foreach ($rows as $r) {
        $item = enrich_action_row($r);
        if ($deadlineFlag !== '' && strcasecmp($item['deadline_flag'], $deadlineFlag) !== 0) {
            continue;
        }
        $enriched[] = $item;
    }

    // Sort dynamically (including computed deadline_flag & progress_percent)
    $priorityOrder = ['Critical' => 1, 'High' => 2, 'Medium' => 3, 'Low' => 4, '' => 9];
    $statusOrder = ['Started' => 1, 'In Progress' => 2, 'For Follow-up' => 3, 'Delayed' => 4, 'Completed' => 5, '' => 9];
    $allowedSorts = ['id', 'action_code', 'business_area', 'deliverable', 'accountable_person', 'deadline', 'priority', 'status', 'deadline_flag', 'progress_percent'];
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'id';
    }

    usort($enriched, static function (array $a, array $b) use ($sort, $dir, $priorityOrder, $statusOrder): int {
        $cmp = 0;
        if ($sort === 'id') {
            $cmp = ((int) $a['id']) <=> ((int) $b['id']);
        } elseif ($sort === 'priority') {
            $cmp = ($priorityOrder[$a['priority'] ?? ''] ?? 9) <=> ($priorityOrder[$b['priority'] ?? ''] ?? 9);
        } elseif ($sort === 'status') {
            $cmp = ($statusOrder[$a['status'] ?? ''] ?? 9) <=> ($statusOrder[$b['status'] ?? ''] ?? 9);
        } elseif ($sort === 'progress_percent') {
            $cmp = ((int) ($a['progress_percent'] ?? -1)) <=> ((int) ($b['progress_percent'] ?? -1));
        } elseif ($sort === 'deadline') {
            $da = $a['deadline'] ?? '9999-12-31';
            $db = $b['deadline'] ?? '9999-12-31';
            $cmp = strcmp($da, $db);
        } else {
            $cmp = strcasecmp((string) ($a[$sort] ?? ''), (string) ($b[$sort] ?? ''));
        }
        return $dir === 'desc' ? -$cmp : $cmp;
    });

    $total = count($enriched);
    $totalPages = $showAll ? 1 : max(1, (int) ceil($total / $limit));
    $page = min($page, $totalPages);
    $offset = $showAll ? 0 : ($page - 1) * $limit;
    $paged = $showAll ? $enriched : array_slice($enriched, $offset, $limit);

    $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();

    echo json_encode([
        'ok' => true,
        'items' => $paged,
        'meta' => [
            'total' => $total,
            'page' => $page,
            'limit' => $showAll ? 'all' : $limit,
            'total_pages' => $totalPages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => min($total, $offset + count($paged)),
            'trash_count' => $trashCount,
        ],
        'suggestions' => get_action_suggestions($pdo),
    ]);
    exit;
}

if ($method === 'POST') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? $_POST;

    // Support POST override for update/delete if client prefers POST
    $subAction = $_GET['action'] ?? ($payload['_action'] ?? 'create');

    if ($subAction === 'create') {
        $validated = validate_action_payload($payload, $pdo, $user, true);
        if (!empty($validated['errors'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Please check the highlighted fields.', 'errors' => $validated['errors']]);
            exit;
        }

        $d = $validated['data'];
        $actionCode = generate_next_action_code($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO action_items
             (action_code, meeting_id, business_area, deliverable, actions_to_take, expected_results, accountable_user_id, accountable_person, deadline, priority, status, created_by, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $actionCode,
            $d['meeting_id'],
            $d['business_area'],
            $d['deliverable'],
            $d['actions_to_take'],
            $d['expected_results'],
            $d['accountable_user_id'],
            $d['accountable_person'],
            $d['deadline'],
            $d['priority'],
            $d['status'],
            $user['id'],
            $user['id'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        log_activity($pdo, $newId, $user['id'], 'create', "Created {$actionCode}: {$d['deliverable']}");

        $rowStmt = $pdo->prepare('SELECT * FROM action_items WHERE id = ?');
        $rowStmt->execute([$newId]);
        $created = enrich_action_row($rowStmt->fetch());

        http_response_code(201);
        echo json_encode(['ok' => true, 'item' => $created, 'message' => "Action {$actionCode} created successfully."]);
        exit;
    }

    if ($subAction === 'update') {
        $payloadId = (int) ($payload['id'] ?? $_GET['id'] ?? 0);
        $method = 'PUT';
        $_SERVER['__ACTION_ID'] = $payloadId;
        // Fall through to PUT handler below
    } elseif ($subAction === 'delete') {
        $payloadId = (int) ($payload['id'] ?? $_GET['id'] ?? 0);
        $method = 'DELETE';
        $_SERVER['__ACTION_ID'] = $payloadId;
    }
}

if ($method === 'PUT' || $method === 'PATCH') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $id = (int) ($_SERVER['__ACTION_ID'] ?? $payload['id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing action ID.']);
        exit;
    }

    $existingStmt = $pdo->prepare('SELECT * FROM action_items WHERE id = ? AND deleted_at IS NULL LIMIT 1');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Action item not found or already deleted.']);
        exit;
    }

    // Allow partial quick-status updates OR full form updates
    $merged = array_merge($existing, $payload);
    $isQuickStatusOnly = !array_key_exists('accountable_user_id', $payload) && !array_key_exists('accountable_person', $payload);
    $validated = validate_action_payload($merged, $pdo, $isQuickStatusOnly ? null : $user, false);
    if (!empty($validated['errors'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Validation failed.', 'errors' => $validated['errors']]);
        exit;
    }

    $d = $validated['data'];
    $stmt = $pdo->prepare(
        'UPDATE action_items
         SET meeting_id = ?, business_area = ?, deliverable = ?, actions_to_take = ?, expected_results = ?,
             accountable_user_id = ?, accountable_person = ?, deadline = ?, priority = ?, status = ?, updated_by = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $d['meeting_id'],
        $d['business_area'],
        $d['deliverable'],
        $d['actions_to_take'],
        $d['expected_results'],
        $d['accountable_user_id'],
        $d['accountable_person'],
        $d['deadline'],
        $d['priority'],
        $d['status'],
        $user['id'],
        $id,
    ]);

    log_activity($pdo, $id, $user['id'], 'update', "Updated {$existing['action_code']}");

    $rowStmt = $pdo->prepare('SELECT * FROM action_items WHERE id = ?');
    $rowStmt->execute([$id]);
    $updated = enrich_action_row($rowStmt->fetch());

    echo json_encode(['ok' => true, 'item' => $updated, 'message' => "Action {$existing['action_code']} updated."]);
    exit;
}

if ($method === 'DELETE') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $id = (int) ($_SERVER['__ACTION_ID'] ?? $_GET['id'] ?? $payload['id'] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing action ID.']);
        exit;
    }

    $existingStmt = $pdo->prepare('SELECT id, action_code, deliverable FROM action_items WHERE id = ? AND deleted_at IS NULL LIMIT 1');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Action item not found.']);
        exit;
    }

    $stmt = $pdo->prepare('UPDATE action_items SET deleted_at = NOW(), deleted_by = ? WHERE id = ?');
    $stmt->execute([$user['id'], $id]);

    log_activity($pdo, $id, $user['id'], 'soft_delete', "Moved {$existing['action_code']} to Deleted Archive");
    $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();

    echo json_encode([
        'ok' => true,
        'id' => $id,
        'action_code' => $existing['action_code'],
        'trash_count' => $trashCount,
        'message' => "{$existing['action_code']} moved to Deleted & Restore.",
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);

