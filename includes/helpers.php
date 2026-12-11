<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Escapes HTML output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Computes Deadline Flag matching Action Tracker column J formula:
 * - Blank if deadline is empty or status is 'Completed'
 * - 'Overdue' if deadline < today
 * - 'Due Soon' if 0 <= (deadline - today) <= 7 days
 * - 'On Track' otherwise
 */
function compute_deadline_flag(?string $deadline, ?string $status): string
{
    if ($deadline === null || trim($deadline) === '' || $status === 'Completed') {
        return '';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr(trim($deadline), 0, 10));
    if (!$dt) {
        return 'Check date';
    }

    $today = new DateTimeImmutable('today');
    if ($dt < $today) {
        return 'Overdue';
    }

    $diffDays = (int) $today->diff($dt)->format('%r%a');
    if ($diffDays <= 7) {
        return 'Due Soon';
    }

    return 'On Track';
}

/**
 * Computes Progress (%) matching Action Tracker column K formula:
 * - Completed => 100
 * - In Progress / For Follow-up => 50
 * - Started => 0
 * - Delayed or blank => null (0 contribution to weighted sum)
 */
function compute_progress_percent(?string $status): ?int
{
    return match ($status) {
        'Completed' => 100,
        'In Progress', 'For Follow-up' => 50,
        'Started' => 0,
        default => null,
    };
}

/**
 * Enriches an action row with computed deadline_flag, progress_percent, and formatted date.
 */
function enrich_action_row(array $row): array
{
    $flag = compute_deadline_flag($row['deadline'] ?? null, $row['status'] ?? null);
    $progress = compute_progress_percent($row['status'] ?? null);

    $row['deadline_flag'] = $flag;
    $row['progress_percent'] = $progress;
    $row['progress_weight'] = $progress !== null ? ($progress / 100.0) : 0.0;
    return $row;
}

/**
 * Generates the next sequential OP-XXX action code across active and deleted records.
 */
function generate_next_action_code(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT action_code FROM action_items");
    $maxNum = 0;
    while ($code = $stmt->fetchColumn()) {
        if (preg_match('/OP-(-?\d+)/i', (string) $code, $m)) {
            $num = (int) $m[1];
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
    }
    return sprintf('OP-%03d', $maxNum + 1);
}

/**
 * Validates and normalizes an action item input payload.
 */
function validate_action_payload(array $input, ?PDO $pdo = null, ?array $actingUser = null, bool $isCreate = true): array
{
    $errors = [];

    $businessArea = trim((string) ($input['business_area'] ?? ''));
    $deliverable = trim((string) ($input['deliverable'] ?? ''));
    $actionsToTake = trim((string) ($input['actions_to_take'] ?? ''));
    $expectedResults = trim((string) ($input['expected_results'] ?? ''));
    $accountableUserId = isset($input['accountable_user_id']) && $input['accountable_user_id'] !== ''
        ? (int) $input['accountable_user_id']
        : null;
    $accountablePerson = trim((string) ($input['accountable_person'] ?? ''));
    $deadline = trim((string) ($input['deadline'] ?? ''));
    $priority = trim((string) ($input['priority'] ?? ''));
    $status = trim((string) ($input['status'] ?? ''));
    $meetingId = isset($input['meeting_id']) && $input['meeting_id'] !== '' ? (int) $input['meeting_id'] : null;

    if ($meetingId === null && $isCreate && $pdo instanceof PDO) {
        $latestM = $pdo->query('SELECT id FROM meetings ORDER BY meeting_date DESC, id DESC LIMIT 1')->fetchColumn();
        $meetingId = $latestM ? (int) $latestM : null;
    }

    // Enforce logged-in user attribution for non-admin users on create (and when editing their accountable field)
    if ($actingUser && ($actingUser['role'] ?? 'user') !== 'admin') {
        if ($isCreate || array_key_exists('accountable_user_id', $input) || array_key_exists('accountable_person', $input)) {
            $accountableUserId = (int) $actingUser['id'];
            $accountablePerson = (string) $actingUser['full_name'];
        }
    } elseif ($pdo instanceof PDO) {
        if ($accountableUserId !== null) {
            $uStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = ? LIMIT 1');
            $uStmt->execute([$accountableUserId]);
            $uRow = $uStmt->fetch();
            if ($uRow) {
                $accountableUserId = (int) $uRow['id'];
                $accountablePerson = (string) $uRow['full_name'];
            } else {
                $accountableUserId = null;
            }
        } elseif ($accountablePerson !== '') {
            $uStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE full_name = ? LIMIT 1');
            $uStmt->execute([$accountablePerson]);
            $uRow = $uStmt->fetch();
            if ($uRow) {
                $accountableUserId = (int) $uRow['id'];
                $accountablePerson = (string) $uRow['full_name'];
            }
        }
    }

    if ($businessArea === '') {
        $errors['business_area'] = 'Discussion / Business Area is required.';
    }
    if ($deliverable === '') {
        $errors['deliverable'] = 'Requirements / Deliverables is required.';
    }

    if ($deadline !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $deadline);
        if (!$dt || $dt->format('Y-m-d') !== $deadline) {
            $errors['deadline'] = 'Deadline must be a valid YYYY-MM-DD date.';
        }
    } else {
        $deadline = null;
    }

    if ($priority !== '' && !in_array($priority, PRIORITY_OPTIONS, true)) {
        $errors['priority'] = 'Priority must be one of: ' . implode(', ', PRIORITY_OPTIONS) . '.';
    } elseif ($priority === '') {
        $priority = null;
    }

    if ($status !== '' && !in_array($status, STATUS_OPTIONS, true)) {
        $errors['status'] = 'Status must be one of: ' . implode(', ', STATUS_OPTIONS) . '.';
    } elseif ($status === '') {
        $status = null;
    }

    return [
        'errors' => $errors,
        'data' => [
            'meeting_id' => $meetingId,
            'business_area' => $businessArea,
            'deliverable' => $deliverable,
            'actions_to_take' => $actionsToTake !== '' ? $actionsToTake : null,
            'expected_results' => $expectedResults !== '' ? $expectedResults : null,
            'accountable_user_id' => $accountableUserId,
            'accountable_person' => $accountablePerson !== '' ? $accountablePerson : null,
            'deadline' => $deadline,
            'priority' => $priority,
            'status' => $status,
        ],
    ];
}

/**
 * Records an audit entry in activity_logs.
 */
function log_activity(PDO $pdo, ?int $itemId, ?int $userId, string $eventType, string $details): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (action_item_id, user_id, event_type, details) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$itemId, $userId, $eventType, $details]);
}

/**
 * Fetches distinct suggestion lists (business areas and accountable persons) for form datalists & filters.
 */
function get_action_suggestions(PDO $pdo): array
{
    $areas = $pdo->query(
        "SELECT DISTINCT business_area FROM action_items WHERE deleted_at IS NULL AND business_area <> '' ORDER BY business_area ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    $owners = $pdo->query(
        "SELECT full_name FROM users WHERE is_active = 1 ORDER BY full_name ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    $users = $pdo->query(
        "SELECT id, username, full_name, department, role FROM users WHERE is_active = 1 ORDER BY full_name ASC"
    )->fetchAll();

    $meetings = $pdo->query(
        "SELECT id, meeting_title, meeting_date, meeting_time FROM meetings ORDER BY meeting_date DESC, id DESC"
    )->fetchAll();

    return [
        'business_areas' => $areas,
        'accountable_persons' => $owners,
        'users' => $users,
        'meetings' => $meetings,
    ];
}

/**
 * Builds complete OPCOM Dashboard statistics, meetings list, next meeting resolution, and narrative summaries.
 */
function build_dashboard_summary(PDO $pdo, ?int $meetingId = null, string $scope = 'all'): array
{
    $meetingRows = $pdo->query(
        'SELECT m.*, (SELECT COUNT(*) FROM action_items a WHERE a.deleted_at IS NULL AND a.meeting_id = m.id) AS action_count
         FROM meetings m ORDER BY m.meeting_date DESC, m.meeting_time DESC, m.id DESC'
    )->fetchAll();

    $meetings = [];
    foreach ($meetingRows as $m) {
        $att = [];
        if (!empty($m['attendees'])) {
            $dec = json_decode((string) $m['attendees'], true);
            if (is_array($dec)) {
                $att = array_values(array_filter(array_map('trim', $dec), static fn($v) => $v !== ''));
            }
        }
        $m['id'] = (int) $m['id'];
        $m['action_count'] = (int) ($m['action_count'] ?? 0);
        $m['attendees'] = $att;
        $m['meeting_time'] = !empty($m['meeting_time']) ? substr((string) $m['meeting_time'], 0, 5) : '';
        $m['next_meeting_time'] = !empty($m['next_meeting_time']) ? substr((string) $m['next_meeting_time'], 0, 5) : '';
        $meetings[] = $m;
    }

    $activeMeeting = null;
    if ($meetingId !== null) {
        foreach ($meetings as $m) {
            if ($m['id'] === $meetingId) {
                $activeMeeting = $m;
                break;
            }
        }
    }
    if (!$activeMeeting && !empty($meetings)) {
        // Default to most recent meeting on or before today, otherwise earliest upcoming
        $todayStr = date('Y-m-d');
        foreach ($meetings as $m) {
            if ($m['meeting_date'] <= $todayStr) {
                $activeMeeting = $m;
                break;
            }
        }
        if (!$activeMeeting) {
            $activeMeeting = $meetings[count($meetings) - 1];
        }
    }
    if (!$activeMeeting) {
        $activeMeeting = [
            'id' => 0,
            'meeting_title' => 'OPCOM | MEETING ACTION DASHBOARD',
            'meeting_subtitle' => 'Management minutes, commitments, accountability and results monitoring',
            'meeting_date' => date('Y-m-d'),
            'meeting_time' => '09:00',
            'location' => 'Head Office Conference Room',
            'meeting_chair' => 'OPCOM',
            'prepared_by' => 'JM',
            'attendees' => [],
            'next_meeting_date' => null,
            'next_meeting_time' => '',
            'next_meeting_location' => null,
            'executive_notes' => '',
            'status' => 'Scheduled',
            'action_count' => 0,
        ];
    }

    // Resolve Previous & Next Meeting chronologically (including tie-breaker by id)
    $prevMeetingRecord = null;
    $nextMeetingRecord = null;
    $ascMeetings = $meetings;
    usort($ascMeetings, static function (array $a, array $b): int {
        $ka = $a['meeting_date'] . ' ' . ($a['meeting_time'] ?: '00:00');
        $kb = $b['meeting_date'] . ' ' . ($b['meeting_time'] ?: '00:00');
        $cmp = strcmp($ka, $kb);
        return $cmp !== 0 ? $cmp : ($a['id'] <=> $b['id']);
    });
    foreach ($ascMeetings as $idx => $m) {
        if ($m['id'] === $activeMeeting['id']) {
            if ($idx > 0) {
                $prevMeetingRecord = $ascMeetings[$idx - 1];
            }
            if ($idx < count($ascMeetings) - 1) {
                $nextMeetingRecord = $ascMeetings[$idx + 1];
            }
            break;
        }
    }

    $meetingActionStats = ['total' => 0, 'completed' => 0, 'in_progress' => 0, 'overdue' => 0];
    if ($activeMeeting['id'] > 0) {
        $mStmt = $pdo->prepare('SELECT * FROM action_items WHERE deleted_at IS NULL AND meeting_id = ? ORDER BY id ASC');
        $mStmt->execute([$activeMeeting['id']]);
        foreach ($mStmt->fetchAll() as $mr) {
            $em = enrich_action_row($mr);
            $meetingActionStats['total']++;
            if ($em['status'] === 'Completed') {
                $meetingActionStats['completed']++;
            } elseif ($em['status'] === 'In Progress') {
                $meetingActionStats['in_progress']++;
            }
            if ($em['deadline_flag'] === 'Overdue') {
                $meetingActionStats['overdue']++;
            }
        }
    }

    if ($scope === 'meeting' && $activeMeeting['id'] > 0) {
        $stmt = $pdo->prepare('SELECT * FROM action_items WHERE deleted_at IS NULL AND meeting_id = ? ORDER BY id ASC');
        $stmt->execute([$activeMeeting['id']]);
        $rows = $stmt->fetchAll();
    } else {
        $rows = $pdo->query('SELECT * FROM action_items WHERE deleted_at IS NULL ORDER BY id ASC')->fetchAll();
    }

    $statusCounts = [
        'Started' => 0,
        'In Progress' => 0,
        'For Follow-up' => 0,
        'Completed' => 0,
        'Delayed' => 0,
    ];
    $priorityCounts = [
        'Critical' => 0,
        'High' => 0,
        'Medium' => 0,
        'Low' => 0,
    ];
    $flagCounts = [
        'Overdue' => 0,
        'Due Soon' => 0,
        'On Track' => 0,
    ];

    $areaMap = [];
    $ownerMap = [];
    $weightedSum = 0.0;
    $unassignedPriority = 0;
    $unassignedStatus = 0;
    $criticalSoonItems = [];

    foreach ($rows as $row) {
        $enriched = enrich_action_row($row);
        $status = $enriched['status'] ?? '';
        $priority = $enriched['priority'] ?? '';
        $flag = $enriched['deadline_flag'];

        if ($status !== '' && isset($statusCounts[$status])) {
            $statusCounts[$status]++;
        } else {
            $unassignedStatus++;
        }

        if ($priority !== '' && isset($priorityCounts[$priority])) {
            $priorityCounts[$priority]++;
        } else {
            $unassignedPriority++;
        }

        if ($flag !== '' && isset($flagCounts[$flag])) {
            $flagCounts[$flag]++;
        }

        $weightedSum += $enriched['progress_weight'];

        $area = $enriched['business_area'] ?: 'Unassigned';
        $areaMap[$area] = ($areaMap[$area] ?? 0) + 1;

        $owner = $enriched['accountable_person'] ?: 'Unassigned';
        $ownerMap[$owner] = ($ownerMap[$owner] ?? 0) + 1;

        if ($priority === 'Critical' && $status !== 'Completed') {
            $criticalSoonItems[] = $enriched;
        }
    }

    arsort($areaMap);
    arsort($ownerMap);

    $total = count($rows);
    $completed = $statusCounts['Completed'];
    $inProgress = $statusCounts['In Progress'];
    $started = $statusCounts['Started'];
    $forFollowUp = $statusCounts['For Follow-up'];
    $delayed = $statusCounts['Delayed'];
    $overdue = $flagCounts['Overdue'];
    $dueSoon = $flagCounts['Due Soon'];
    $onTrack = $flagCounts['On Track'];

    $completedPct = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
    $weightedPct = $total > 0 ? (int) round(($weightedSum / $total) * 100) : 0;

    $prioritizedTotal = array_sum($priorityCounts);
    $critHighPct = $prioritizedTotal > 0
        ? (int) round((($priorityCounts['Critical'] + $priorityCounts['High']) / $prioritizedTotal) * 100)
        : 0;

    // Dynamic Narrative Summaries (aligned with OPCOM Dashboard rows 23-28)
    $overallNarrative = $total > 0
        ? sprintf(
            "At the OPCOM meeting, %d action%s tracked: %d completed (%d%%), %d in progress, %d started, and %d overdue. Weighted progress across the tracker is %d%% (with in-progress and follow-up items weighted at 50%%).",
            $total,
            $total === 1 ? ' is' : 's are',
            $completed,
            $completedPct,
            $inProgress,
            $started,
            $overdue,
            $weightedPct
        )
        : 'No active action items are currently recorded in the tracker.';

    $priorityNarrative = sprintf(
        'The list holds %d Critical, %d High, %d Medium, and %d Low actions. %d%% of prioritized actions are Critical or High.%s',
        $priorityCounts['Critical'],
        $priorityCounts['High'],
        $priorityCounts['Medium'],
        $priorityCounts['Low'],
        $critHighPct,
        $unassignedPriority > 0 ? sprintf(' %d action(s) currently have no priority assigned.', $unassignedPriority) : ''
    );

    $deadlineNarrative = sprintf(
        '%d action%s currently overdue, %d action%s fall due within 7 days (Due Soon), and %d action%s on track.',
        $overdue,
        $overdue === 1 ? ' is' : 's are',
        $dueSoon,
        $dueSoon === 1 ? '' : 's',
        $onTrack,
        $onTrack === 1 ? ' is' : 's are'
    );

    $topArea = array_key_first($areaMap);
    $topAreaCount = $topArea ? $areaMap[$topArea] : 0;
    $topAreaPct = ($total > 0 && $topAreaCount > 0) ? (int) round(($topAreaCount / $total) * 100) : 0;
    $concentrationNarrative = $topArea
        ? sprintf(
            '%s carries the largest workload with %d of %d active actions (%d%% of total commitments).',
            $topArea,
            $topAreaCount,
            $total,
            $topAreaPct
        )
        : 'Workload distribution will appear once actions are logged.';

    $deletedCount = (int) $pdo->query('SELECT COUNT(*) FROM action_items WHERE deleted_at IS NOT NULL')->fetchColumn();

    return [
        'settings' => $activeMeeting,
        'active_meeting' => $activeMeeting,
        'prev_meeting' => $prevMeetingRecord,
        'next_meeting' => $nextMeetingRecord,
        'meeting_action_stats' => $meetingActionStats,
        'meetings' => $meetings,
        'scope' => $scope,
        'kpis' => [
            'total_actions' => $total,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'overdue' => $overdue,
            'started' => $started,
            'for_follow_up' => $forFollowUp,
            'delayed' => $delayed,
            'due_soon' => $dueSoon,
            'on_track' => $onTrack,
            'deleted_count' => $deletedCount,
            'completed_pct' => $completedPct,
            'weighted_progress_pct' => $weightedPct,
        ],
        'status_summary' => $statusCounts,
        'priority_summary' => $priorityCounts,
        'unassigned_priority' => $unassignedPriority,
        'unassigned_status' => $unassignedStatus,
        'by_business_area' => $areaMap,
        'by_owner' => array_slice($ownerMap, 0, 8, true),
        'narratives' => [
            [
                'key' => 'overall',
                'title' => 'Overall Status',
                'badge' => $weightedPct . '% Weighted Progress',
                'tone' => 'blue',
                'text' => $overallNarrative,
            ],
            [
                'key' => 'priority',
                'title' => 'Priority Mix',
                'badge' => $critHighPct . '% Critical / High',
                'tone' => 'indigo',
                'text' => $priorityNarrative,
            ],
            [
                'key' => 'deadline',
                'title' => 'Deadline Pressure',
                'badge' => $overdue . ' Overdue · ' . $dueSoon . ' Due Soon',
                'tone' => $overdue > 0 ? 'red' : 'amber',
                'text' => $deadlineNarrative,
            ],
            [
                'key' => 'concentration',
                'title' => 'Department Concentration',
                'badge' => $topArea ? ($topArea . ' (' . $topAreaCount . ')') : 'Overview',
                'tone' => 'slate',
                'text' => $concentrationNarrative,
            ],
        ],
        'critical_focus' => array_slice($criticalSoonItems, 0, 5),
        'calendar_items' => array_values(array_map(static fn(array $r): array => enrich_action_row($r), $rows)),
    ];
}

