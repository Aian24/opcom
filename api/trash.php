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
    $search = trim((string) ($_GET['search'] ?? ''));
    $priority = trim((string) ($_GET['priority'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));
    $businessArea = trim((string) ($_GET['business_area'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limitRaw = strtolower(trim((string) ($_GET['limit'] ?? '10')));
    $showAll = ($limitRaw === 'all');
    $limit = $showAll ? 10000 : max(1, min(200, (int) $limitRaw));

    $where = ['a.deleted_at IS NOT NULL'];
    $params = [];

    if ($search !== '') {
        $where[] = '(a.action_code LIKE ? OR a.business_area LIKE ? OR a.deliverable LIKE ? OR a.accountable_person LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($priority !== '') {
        $where[] = 'a.priority = ?';
        $params[] = $priority;
    }
    if ($status !== '') {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }
    if ($businessArea !== '') {
        $where[] = 'a.business_area = ?';
        $params[] = $businessArea;
    }

    $sql = 'SELECT a.*, u.full_name AS deleted_by_name
            FROM action_items a
            LEFT JOIN users u ON u.id = a.deleted_by
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.deleted_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = array_map('enrich_action_row', $stmt->fetchAll());

    $total = count($rows);
    $totalPages = $showAll ? 1 : max(1, (int) ceil($total / $limit));
    $page = min($page, $totalPages);
    $offset = $showAll ? 0 : ($page - 1) * $limit;
    $paged = $showAll ? $rows : array_slice($rows, $offset, $limit);

    $areas = $pdo->query(
        "SELECT DISTINCT business_area FROM action_items WHERE deleted_at IS NOT NULL AND business_area <> '' ORDER BY business_area ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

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
            'trash_count' => $total,
        ],
        'business_areas' => $areas,
    ]);
    exit;
}

if ($method === 'POST') {
    require_csrf_api();
    $payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $action = $_GET['action'] ?? ($payload['action'] ?? '');

    $ids = [];
    if (!empty($payload['ids']) && is_array($payload['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $payload['ids']), static fn($v) => $v > 0));
    } elseif (!empty($payload['id'])) {
        $ids = [(int) $payload['id']];
    } elseif (!empty($_GET['id'])) {
        $ids = [(int) $_GET['id']];
    }

    if (empty($ids)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'No items selected.']);
        exit;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    if ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE action_items SET deleted_at = NULL, deleted_by = NULL, updated_by = ? WHERE id IN ({$placeholders}) AND deleted_at IS NOT NULL");
        $stmt->execute(array_merge([$user['id']], $ids));
        $count = $stmt->rowCount();

        foreach ($ids as $id) {
            log_activity($pdo, $id, $user['id'], 'restore', 'Restored action item from Deleted Archive');
        }

        $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();
        echo json_encode([
            'ok' => true,
            'restored' => $count,
            'trash_count' => $trashCount,
            'message' => $count === 1 ? 'Action item restored to Action Tracker.' : "{$count} action items restored.",
        ]);
        exit;
    }

    if ($action === 'permanent_delete') {
        $stmt = $pdo->prepare("DELETE FROM action_items WHERE id IN ({$placeholders}) AND deleted_at IS NOT NULL");
        $stmt->execute($ids);
        $count = $stmt->rowCount();

        foreach ($ids as $id) {
            log_activity($pdo, $id, $user['id'], 'permanent_delete', 'Permanently deleted action item');
        }

        $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();
        echo json_encode([
            'ok' => true,
            'deleted' => $count,
            'trash_count' => $trashCount,
            'message' => $count === 1 ? 'Action item permanently deleted.' : "{$count} action items permanently deleted.",
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid trash action.']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);

