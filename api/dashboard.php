<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
require_auth_api();

$pdo = get_db();
$meetingId = isset($_GET['meeting_id']) && $_GET['meeting_id'] !== '' ? (int) $_GET['meeting_id'] : null;
$scope = ($_GET['scope'] ?? 'all') === 'meeting' ? 'meeting' : 'all';
$summary = build_dashboard_summary($pdo, $meetingId, $scope);

echo json_encode([
    'ok' => true,
    'dashboard' => $summary,
]);

