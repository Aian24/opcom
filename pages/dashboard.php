<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
$pdo = get_db();

$meetingId = isset($_GET['meeting_id']) && $_GET['meeting_id'] !== '' ? (int) $_GET['meeting_id'] : null;
$scope = ($_GET['scope'] ?? 'all') === 'meeting' ? 'meeting' : 'all';

$summary = build_dashboard_summary($pdo, $meetingId, $scope);
$activeMeeting = $summary['active_meeting'];
$prevMeeting = $summary['prev_meeting'];
$nextMeeting = $summary['next_meeting'];
$meetingActionStats = $summary['meeting_action_stats'];
$allMeetings = $summary['meetings'];
$kpis = $summary['kpis'];
$suggestions = get_action_suggestions($pdo);

$adminNames = [];
foreach ($suggestions['users'] as $u) {
    if (($u['role'] ?? 'user') === 'admin' || strcasecmp(trim((string) $u['full_name']), 'OPCOM Administrator') === 0) {
        $adminNames[] = strtolower(trim((string) $u['full_name']));
    }
}
$visibleAttendees = array_values(array_filter($activeMeeting['attendees'] ?? [], static function ($att) use ($adminNames): bool {
    return !in_array(strtolower(trim((string) $att)), $adminNames, true);
}));

$formatTime12 = static function (?string $t): string {
    if (!$t) {
        return '';
    }
    $dt = DateTimeImmutable::createFromFormat('H:i', substr($t, 0, 5));
    return $dt ? $dt->format('g:i A') : $t;
};

render_header('OPCOM Dashboard', 'dashboard', $user, true);
?>

<!-- Executive OPCOM Meeting Dashboard Card -->
<section class="rounded-2xl border border-slate-200 shadow-sm bg-white mb-6 animate-fade-up overflow-hidden">
  <!-- 1. Compact Single-Row Navy Header & Controls -->
  <div class="px-4 py-3 sm:px-6 sm:py-3.5 text-white" style="background-color: #0B2545;">
    <?php
      $statusColors = [
          'Completed' => '#059669',
          'In Progress' => '#2563EB',
          'Scheduled' => '#1D4ED8',
      ];
      $statusBg = $statusColors[$activeMeeting['status'] ?? 'Scheduled'] ?? '#1D4ED8';
    ?>
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-2.5 min-w-0">
      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
          <h1 class="text-base sm:text-xl font-extrabold tracking-tight text-white leading-tight truncate"><?= e($activeMeeting['meeting_title']) ?></h1>
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0" style="background-color: <?= e($statusBg) ?>;">
            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
            <span><?= e($activeMeeting['status'] ?? 'Scheduled') ?></span>
          </span>
        </div>
        <p class="text-xs text-blue-200 mt-0.5 truncate"><?= e($activeMeeting['meeting_subtitle']) ?></p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0 max-w-full">
        <!-- Unified Prev / Meeting Picker / Next Control -->
        <div class="inline-flex items-center rounded-xl overflow-hidden max-w-full min-w-0 flex-1 sm:flex-initial sm:max-w-[260px]" style="background-color: #13315C; border: 1px solid #2563EB;">
          <?php if ($prevMeeting): ?>
            <a href="?meeting_id=<?= (int) $prevMeeting['id'] ?>&scope=<?= e($scope) ?>" title="Previous Meeting: <?= e(date('M d, Y', strtotime($prevMeeting['meeting_date']))) ?>"
               class="inline-flex items-center justify-center px-2 py-1.5 text-blue-100 hover:bg-blue-700 hover:text-white transition border-r border-white/15 shrink-0">
              <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
            </a>
          <?php else: ?>
            <span class="inline-flex items-center justify-center px-2 py-1.5 text-blue-300/30 border-r border-white/10 shrink-0 cursor-not-allowed">
              <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
            </span>
          <?php endif; ?>

          <div class="flex items-center gap-1.5 px-2 py-1 flex-1 min-w-0">
            <i data-lucide="calendar-range" class="w-3.5 h-3.5 text-blue-300 shrink-0"></i>
            <select id="meeting-switcher" aria-label="Switch Meeting" class="bg-transparent text-xs font-bold text-white focus:outline-none cursor-pointer w-full min-w-0 truncate">
              <?php foreach ($allMeetings as $m): ?>
              <option value="<?= (int) $m['id'] ?>" class="text-slate-900 bg-white" <?= (int) $m['id'] === (int) $activeMeeting['id'] ? 'selected' : '' ?>>
                <?= e(date('M d, Y', strtotime($m['meeting_date']))) ?><?= $m['meeting_time'] ? ' · ' . e($formatTime12($m['meeting_time'])) : '' ?> — <?= e($m['meeting_title']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($nextMeeting): ?>
            <a href="?meeting_id=<?= (int) $nextMeeting['id'] ?>&scope=<?= e($scope) ?>" title="Next Meeting: <?= e(date('M d, Y', strtotime($nextMeeting['meeting_date']))) ?>"
               class="inline-flex items-center justify-center px-2 py-1.5 text-blue-100 hover:bg-blue-700 hover:text-white transition border-l border-white/15 shrink-0">
              <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php else: ?>
            <span class="inline-flex items-center justify-center px-2 py-1.5 text-blue-300/30 border-l border-white/10 shrink-0 cursor-not-allowed">
              <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </span>
          <?php endif; ?>
        </div>

        <!-- Scope Switcher -->
        <div class="inline-flex rounded-xl p-0.5 shrink-0" style="background-color: #13315C; border: 1px solid #1E40AF;">
          <a href="?meeting_id=<?= (int) $activeMeeting['id'] ?>&scope=all"
             class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition <?= $scope === 'all' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:text-white' ?>">
            All Actions
          </a>
          <a href="?meeting_id=<?= (int) $activeMeeting['id'] ?>&scope=meeting"
             class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition <?= $scope === 'meeting' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:text-white' ?>">
            This Meeting (<?= (int) ($activeMeeting['action_count'] ?? 0) ?>)
          </a>
        </div>

        <button id="add-meeting-btn" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-900 bg-white hover:bg-blue-50 transition shrink-0">
          <i data-lucide="calendar-plus" class="w-3.5 h-3.5 text-blue-700"></i>
          <span>Add Meeting</span>
        </button>
      </div>
    </div>
  </div>

  <!-- 2. Flat Divider-Based Meeting Metadata Strip (Zero Nested Box Clutter) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 border-b border-slate-200 bg-slate-50/70">
    <div class="px-5 py-3.5 flex items-center gap-3">
      <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
        <i data-lucide="clock" class="w-4 h-4"></i>
      </span>
      <div class="min-w-0">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Date &amp; Time</div>
        <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate">
          <?= e($activeMeeting['meeting_date'] ? date('M d, Y', strtotime($activeMeeting['meeting_date'])) : '—') ?>
          <?= $activeMeeting['meeting_time'] ? ' · ' . e($formatTime12($activeMeeting['meeting_time'])) : '' ?>
        </div>
      </div>
    </div>

    <div class="px-5 py-3.5 flex items-center gap-3">
      <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
        <i data-lucide="map-pin" class="w-4 h-4"></i>
      </span>
      <div class="min-w-0">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Location / Venue</div>
        <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate"><?= e($activeMeeting['location'] ?: 'Location not set') ?></div>
      </div>
    </div>

    <div class="px-5 py-3.5 flex items-center gap-3">
      <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
        <i data-lucide="user-check" class="w-4 h-4"></i>
      </span>
      <div class="min-w-0">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Chair &amp; Prepared By</div>
        <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate"><?= e($activeMeeting['meeting_chair']) ?> · Prep: <?= e($activeMeeting['prepared_by']) ?></div>
      </div>
    </div>

    <div class="px-5 py-3.5 flex items-center justify-between gap-2.5 bg-blue-50/70">
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-blue-700 text-white flex items-center justify-center shrink-0">
          <i data-lucide="calendar-arrow-up" class="w-4 h-4"></i>
        </span>
        <div class="min-w-0">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700">Next Meeting</div>
          <?php if ($nextMeeting): ?>
            <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate">
              <?= e(date('M d, Y', strtotime($nextMeeting['meeting_date']))) ?>
              <?= $nextMeeting['meeting_time'] ? ' · ' . e($formatTime12($nextMeeting['meeting_time'])) : '' ?>
            </div>
          <?php elseif (!empty($activeMeeting['next_meeting_date'])): ?>
            <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate">
              <?= e(date('M d, Y', strtotime($activeMeeting['next_meeting_date']))) ?>
              <?= !empty($activeMeeting['next_meeting_time']) ? ' · ' . e($formatTime12($activeMeeting['next_meeting_time'])) : '' ?>
            </div>
          <?php else: ?>
            <div class="text-xs sm:text-sm font-bold text-slate-500 mt-0.5">Not scheduled</div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($nextMeeting): ?>
        <a href="?meeting_id=<?= (int) $nextMeeting['id'] ?>&scope=<?= e($scope) ?>"
           class="btn-primary px-2.5 py-1.5 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 shrink-0">
          <span>Open</span><i data-lucide="arrow-right" class="w-3 h-3"></i>
        </a>
      <?php else: ?>
        <button type="button" id="schedule-next-btn"
                class="btn-primary px-2.5 py-1.5 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 shrink-0">
          <i data-lucide="plus" class="w-3 h-3"></i>
          <span><?= !empty($activeMeeting['next_meeting_date']) ? 'Create' : 'Schedule' ?></span>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- 3. Clean Two-Column Executive Workspace: Minutes & Notes | Attendees -->
  <div class="grid grid-cols-1 lg:grid-cols-12 bg-white">
    <!-- Left (7 cols): Minutes & Focus Notes -->
    <div class="lg:col-span-7 p-4 sm:p-5 flex flex-col">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5 shrink-0">
        <div class="flex items-center gap-2">
          <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
          </span>
          <h2 class="text-sm font-extrabold text-slate-900">Meeting Minutes &amp; Focus Notes</h2>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" id="quick-edit-notes-btn" class="text-xs font-bold text-slate-600 hover:text-blue-700 px-2.5 py-1 rounded-lg hover:bg-blue-50 transition inline-flex items-center gap-1.5">
            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
            <span>Edit Notes</span>
          </button>
          <a href="<?= e(BASE_URL) ?>/pages/submit-action.php?meeting_id=<?= (int) $activeMeeting['id'] ?>" class="btn-primary px-3 py-1 rounded-lg text-xs font-bold inline-flex items-center gap-1">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Add Action</span>
          </a>
        </div>
      </div>

      <?php if (!empty(trim((string) ($activeMeeting['executive_notes'] ?? '')))): ?>
        <div class="flex-1 p-3.5 sm:p-4 rounded-xl bg-slate-50 border border-slate-200 border-l-4 border-l-blue-700 text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line"><?= e(trim((string) $activeMeeting['executive_notes'])) ?></div>
      <?php else: ?>
        <div class="flex-1 p-3.5 sm:p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 flex items-center justify-between gap-3">
          <span>No minutes or focus notes recorded for this session yet.</span>
          <button type="button" id="empty-add-notes-btn" class="text-blue-700 font-bold hover:underline shrink-0">+ Add Notes</button>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right (5 cols): Attendees Pills Grid (Regular Users Only) -->
    <div class="lg:col-span-5 p-4 sm:p-5 border-t lg:border-t-0 lg:border-l border-slate-200 bg-slate-50/40 flex flex-col">
      <div class="flex items-center justify-between gap-2 mb-2.5 shrink-0">
        <div class="flex items-center gap-2">
          <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
            <i data-lucide="users" class="w-3.5 h-3.5"></i>
          </span>
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Who Is In This Meeting</h2>
            <p class="text-[11px] text-slate-500">Participants &amp; accountability roster</p>
          </div>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-blue-700 text-white"><?= count($visibleAttendees) ?></span>
      </div>

      <?php if (empty($visibleAttendees)): ?>
        <div class="flex-1 p-3.5 rounded-xl bg-white border border-dashed border-slate-300 text-xs text-slate-500 flex items-center justify-between gap-2">
          <span>No attendees selected yet.</span>
          <button type="button" id="edit-meeting-btn" class="text-blue-700 font-bold hover:underline shrink-0">+ Select</button>
        </div>
      <?php else: ?>
        <div class="flex flex-wrap content-start gap-1.5 max-h-44 overflow-y-auto pr-1">
          <?php foreach ($visibleAttendees as $att):
            $attInit = strtoupper(substr(trim($att), 0, 2));
            $isMe = strcasecmp(trim($att), trim($user['full_name'] ?? '')) === 0;
          ?>
          <span class="inline-flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full border transition hover:border-blue-400 <?= $isMe ? 'border-blue-600 bg-blue-50' : 'border-slate-200 bg-white' ?>">
            <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-extrabold text-white shrink-0" style="background-color: <?= $isMe ? '#1D4ED8' : '#0B2545' ?>;">
              <?= e($attInit) ?>
            </span>
            <span class="text-xs font-bold text-slate-800 whitespace-nowrap"><?= e($att) ?><?= $isMe ? ' (You)' : '' ?></span>
          </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 8 Interactive KPI Tiles -->
<section class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-blue-700 animate-fade-up stagger-1">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Actions</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-blue-100 text-blue-700"><i data-lucide="layers" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-slate-900 kpi-counter" data-target="<?= (int) $kpis['total_actions'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-blue-700">Weighted Progress: <?= (int) $kpis['weighted_progress_pct'] ?>%</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?status=Completed" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-emerald-600 animate-fade-up stagger-2">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Completed</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-emerald-100 text-emerald-700"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-emerald-700 kpi-counter" data-target="<?= (int) $kpis['completed'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500"><?= (int) $kpis['completed_pct'] ?>% completion rate</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?status=In%20Progress" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-blue-500 animate-fade-up stagger-3">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">In Progress</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-blue-100 text-blue-600"><i data-lucide="loader" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-700 kpi-counter" data-target="<?= (int) $kpis['in_progress'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500">Weighted at 50%</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?deadline_flag=Overdue" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-red-600 animate-fade-up stagger-4">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Overdue</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-red-100 text-red-700"><i data-lucide="alert-octagon" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-red-600 kpi-counter" data-target="<?= (int) $kpis['overdue'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-red-600">Needs immediate action</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?status=Started" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-slate-500 animate-fade-up stagger-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Started</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-slate-200 text-slate-700"><i data-lucide="play-circle" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-slate-800 kpi-counter" data-target="<?= (int) $kpis['started'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500">Action initiated</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?status=For%20Follow-up" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-amber-500 animate-fade-up stagger-6">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">For Follow-up</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-amber-100 text-amber-700"><i data-lucide="bell-ring" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-amber-700 kpi-counter" data-target="<?= (int) $kpis['for_follow_up'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500">Awaiting review</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?status=Delayed" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-orange-500 animate-fade-up stagger-7">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Delayed</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-orange-100 text-orange-700"><i data-lucide="pause-circle" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-orange-700 kpi-counter" data-target="<?= (int) $kpis['delayed'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500">Slipped schedule</div>
  </a>

  <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?deadline_flag=Due%20Soon" class="opcom-card opcom-card-interactive p-5 border-l-4 border-l-cyan-600 animate-fade-up stagger-8">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Due Soon</span>
      <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-cyan-100 text-cyan-800"><i data-lucide="clock" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-cyan-800 kpi-counter" data-target="<?= (int) $kpis['due_soon'] ?>">0</div>
    <div class="mt-1.5 text-xs font-semibold text-slate-500">Within 7 days</div>
  </a>
</section>

<!-- Interactive Meetings & Deadline Calendar -->
<section class="opcom-card p-6 mb-6 animate-fade-up">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
      <div class="flex items-center gap-2">
        <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
          <i data-lucide="calendar-days" class="w-4 h-4"></i>
        </span>
        <h2 class="text-lg font-extrabold text-slate-900">Meetings &amp; Deadline Calendar</h2>
      </div>
      <p class="text-xs text-slate-500 mt-0.5">Click any date to view scheduled OPCOM meetings and action deadlines.</p>
    </div>
    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
      <button id="cal-prev" type="button" class="btn-secondary p-2 rounded-xl" title="Previous Month"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
      <button id="cal-today" type="button" class="btn-secondary px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-bold">Today</button>
      <div id="cal-month-label" class="px-3 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold text-white min-w-[125px] sm:min-w-[140px] text-center" style="background-color: #0B2545;"></div>
      <button id="cal-next" type="button" class="btn-secondary p-2 rounded-xl" title="Next Month"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
    </div>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-8">
      <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-extrabold uppercase tracking-wider text-blue-800 mb-2">
        <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
      </div>
      <div id="cal-grid" class="grid grid-cols-7 gap-1.5"></div>
      <div class="flex flex-wrap items-center gap-4 mt-4 pt-3 border-t border-slate-100 text-xs font-semibold text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#0B2545]"></span>OPCOM Meeting</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>Overdue</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Due Soon</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>On Track</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Completed</span>
      </div>
    </div>

    <div class="xl:col-span-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-col">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200 shrink-0">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selected Date</div>
          <div id="cal-selected-title" class="text-sm font-extrabold text-slate-900 mt-0.5">Select a date</div>
        </div>
        <span id="cal-selected-count" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">0</span>
      </div>
      <div class="mt-3 flex-1 min-h-[240px] xl:min-h-0 xl:relative">
        <div id="cal-day-list" class="space-y-2.5 max-h-80 xl:max-h-none xl:absolute xl:inset-0 overflow-y-auto pr-1"></div>
      </div>
    </div>
  </div>
</section>

<!-- Scheduled Meetings Directory Strip -->
<section class="opcom-card p-6 mb-6 animate-fade-up">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
      <h3 class="text-base font-extrabold text-slate-900">OPCOM Meetings Schedule (<?= count($allMeetings) ?>)</h3>
      <p class="text-xs text-slate-500">Click any meeting to view its details, attendees, and next meeting schedule.</p>
    </div>
    <button id="add-meeting-btn-2" type="button" class="btn-primary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
      <i data-lucide="plus" class="w-3.5 h-3.5"></i>
      <span>Add Meeting</span>
    </button>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
    <?php foreach ($allMeetings as $m):
      $isCur = (int) $m['id'] === (int) $activeMeeting['id'];
      $stBadge = $m['status'] === 'Completed' ? 'bg-emerald-100 text-emerald-800'
        : ($m['status'] === 'In Progress' ? 'bg-blue-100 text-blue-800' : 'bg-slate-200 text-slate-700');
    ?>
    <div class="p-4 rounded-2xl border transition <?= $isCur ? 'border-blue-700 bg-blue-50/70' : 'border-slate-200 bg-white hover:border-blue-400' ?>">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold <?= $stBadge ?>"><?= e($m['status']) ?></span>
            <?php if ($isCur): ?><span class="text-[10px] font-extrabold text-blue-700 uppercase">Viewing</span><?php endif; ?>
          </div>
          <a href="?meeting_id=<?= (int) $m['id'] ?>&scope=<?= e($scope) ?>" class="block text-sm font-extrabold text-slate-900 hover:text-blue-700 mt-1.5 truncate">
            <?= e($m['meeting_title']) ?>
          </a>
        </div>
        <button type="button" data-edit-meeting-id="<?= (int) $m['id'] ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-700 hover:bg-blue-100 transition shrink-0" title="Edit Meeting">
          <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
        </button>
      </div>
      <div class="mt-2.5 space-y-1 text-xs text-slate-600">
        <div class="flex items-center gap-1.5">
          <i data-lucide="calendar" class="w-3.5 h-3.5 text-blue-700 shrink-0"></i>
          <span class="font-semibold"><?= e(date('M d, Y', strtotime($m['meeting_date']))) ?><?= $m['meeting_time'] ? ' · ' . e($formatTime12($m['meeting_time'])) : '' ?></span>
        </div>
        <div class="flex items-center gap-1.5">
          <i data-lucide="map-pin" class="w-3.5 h-3.5 text-blue-700 shrink-0"></i>
          <span class="truncate"><?= e($m['location'] ?: 'Location TBD') ?></span>
        </div>
        <div class="flex items-center justify-between pt-2 mt-2 border-t border-slate-100 text-[11px]">
          <span class="font-semibold text-slate-500"><?= count($m['attendees']) ?> attendees</span>
          <span class="font-bold text-blue-700"><?= (int) $m['action_count'] ?> actions</span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Interactive Charts & Breakdown Tables -->
<section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
  <div class="opcom-card p-6 animate-fade-up">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Action Status Summary</h3>
        <p class="text-xs text-slate-500">Click chart type to toggle vertical vs. horizontal</p>
      </div>
      <div class="inline-flex rounded-xl border border-slate-200 p-0.5 bg-slate-50">
        <button type="button" data-chart-dir="x" class="chart-toggle seg-pill active !py-1 !px-2.5 !text-xs !border-0">Vertical</button>
        <button type="button" data-chart-dir="y" class="chart-toggle seg-pill !py-1 !px-2.5 !text-xs !border-0">Horizontal</button>
      </div>
    </div>
    <div class="h-56 mb-5"><canvas id="statusChart"></canvas></div>
    <div class="overflow-hidden rounded-xl border border-slate-200">
      <table class="w-full text-sm opcom-table">
        <thead><tr><th class="text-left px-4 py-2.5">Status</th><th class="text-right px-4 py-2.5">Count</th><th class="text-right px-4 py-2.5">Share</th></tr></thead>
        <tbody>
          <?php foreach ($summary['status_summary'] as $stLabel => $stCount):
            $pct = $kpis['total_actions'] > 0 ? round(($stCount / $kpis['total_actions']) * 100) : 0;
          ?>
          <tr class="cursor-pointer" onclick="window.location.href='<?= e(BASE_URL) ?>/pages/action-tracker.php?status=<?= urlencode($stLabel) ?>'">
            <td class="px-4 py-2.5 font-semibold text-slate-800"><?= e($stLabel) ?></td>
            <td class="px-4 py-2.5 text-right font-bold text-slate-900"><?= (int) $stCount ?></td>
            <td class="px-4 py-2.5 text-right text-slate-500"><?= (int) $pct ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="opcom-card p-6 animate-fade-up">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Priority Mix</h3>
        <p class="text-xs text-slate-500">Urgency distribution across active commitments</p>
      </div>
      <?php if ($summary['unassigned_priority'] > 0): ?>
      <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?priority=__unassigned__" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700">
        <?= (int) $summary['unassigned_priority'] ?> Unassigned
      </a>
      <?php endif; ?>
    </div>
    <div class="h-56 mb-5"><canvas id="priorityChart"></canvas></div>
    <div class="overflow-hidden rounded-xl border border-slate-200">
      <table class="w-full text-sm opcom-table">
        <thead><tr><th class="text-left px-4 py-2.5">Priority</th><th class="text-right px-4 py-2.5">Count</th><th class="text-right px-4 py-2.5">Share</th></tr></thead>
        <tbody>
          <?php foreach ($summary['priority_summary'] as $prLabel => $prCount):
            $pct = $kpis['total_actions'] > 0 ? round(($prCount / $kpis['total_actions']) * 100) : 0;
          ?>
          <tr class="cursor-pointer" onclick="window.location.href='<?= e(BASE_URL) ?>/pages/action-tracker.php?priority=<?= urlencode($prLabel) ?>'">
            <td class="px-4 py-2.5 font-semibold text-slate-800"><?= e($prLabel) ?></td>
            <td class="px-4 py-2.5 text-right font-bold text-slate-900"><?= (int) $prCount ?></td>
            <td class="px-4 py-2.5 text-right text-slate-500"><?= (int) $pct ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- Narrative Summary & Business Area Workload -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-7 opcom-card p-6 animate-fade-up">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Narrative Summary</h3>
        <p class="text-xs text-slate-500">Live executive insights computed from Action Tracker</p>
      </div>
      <span class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg">
        <i data-lucide="bar-chart-2" class="w-3.5 h-3.5"></i><span>Live</span>
      </span>
    </div>
    <div class="space-y-3.5">
      <?php
      $toneColors = [
          'blue' => 'border-l-blue-600 bg-blue-50/70',
          'indigo' => 'border-l-blue-800 bg-slate-50',
          'red' => 'border-l-red-600 bg-red-50/70',
          'amber' => 'border-l-amber-500 bg-amber-50/70',
          'slate' => 'border-l-slate-600 bg-slate-50',
      ];
      foreach ($summary['narratives'] as $n):
          $cardCls = $toneColors[$n['tone']] ?? 'border-l-blue-600 bg-slate-50';
      ?>
      <div class="p-4 rounded-xl border border-slate-200 border-l-4 <?= $cardCls ?>">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
          <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800"><?= e($n['title']) ?></span>
          <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-white border border-slate-200 text-slate-700"><?= e($n['badge']) ?></span>
        </div>
        <p class="text-sm text-slate-700 leading-relaxed"><?= e($n['text']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="lg:col-span-5 opcom-card p-6 animate-fade-up">
    <h3 class="text-base font-extrabold text-slate-900 mb-1">Actions by Business Area</h3>
    <p class="text-xs text-slate-500 mb-4">Click any area to filter the Action Tracker</p>
    <div class="space-y-3">
      <?php foreach ($summary['by_business_area'] as $area => $cnt):
        $pct = $kpis['total_actions'] > 0 ? round(($cnt / $kpis['total_actions']) * 100) : 0;
      ?>
      <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php?business_area=<?= urlencode($area) ?>" class="block group">
        <div class="flex items-center justify-between text-xs font-semibold mb-1">
          <span class="text-slate-800 group-hover:text-blue-700 transition"><?= e($area) ?></span>
          <span class="text-slate-600"><?= (int) $cnt ?> (<?= (int) $pct ?>%)</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill" style="width: <?= (int) $pct ?>%; background-color: #1D4ED8;"></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Slide-Over Create / Edit Meeting Drawer -->
<div id="meeting-modal" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/50">
  <div class="bg-white shadow-2xl w-full max-w-xl h-full flex flex-col animate-drawer-in overflow-hidden border-l border-slate-200">
    <div class="px-6 py-5 text-white flex items-center justify-between shrink-0" style="background-color: #0B2545;">
      <div>
        <h3 id="meeting-drawer-title" class="text-base font-extrabold">Add OPCOM Meeting</h3>
        <p class="text-[11px] text-blue-200">Configure date, time, location, attendees, and notes</p>
      </div>
      <button type="button" id="close-meeting-modal" class="text-blue-200 hover:text-white p-1.5 rounded-lg hover:bg-white/10">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <form id="meeting-form" class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
      <input type="hidden" name="id" id="mf-id" value="" />

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Meeting Title <span class="text-red-600">*</span></label>
        <input type="text" name="meeting_title" id="mf-title" required placeholder="e.g. OPCOM Weekly Executive Review" class="opcom-input" />
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Subtitle / Agenda Focus</label>
        <input type="text" name="meeting_subtitle" id="mf-subtitle" placeholder="Management minutes, commitments, accountability..." class="opcom-input" />
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Meeting Date <span class="text-red-600">*</span></label>
          <input type="text" name="meeting_date" id="mf-date" required class="opcom-input opcom-datepicker" placeholder="Select date..." />
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Meeting Time</label>
          <input type="time" name="meeting_time" id="mf-time" class="opcom-input" />
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Status</label>
          <select name="status" id="mf-status" class="opcom-select">
            <option value="Scheduled">Scheduled</option>
            <option value="In Progress">In Progress</option>
            <option value="Completed">Completed</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Where (Location / Meeting Link)</label>
        <input type="text" name="location" id="mf-location" placeholder="e.g. Head Office Conference Room / Microsoft Teams" class="opcom-input" />
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Meeting Chair</label>
          <input type="text" name="meeting_chair" id="mf-chair" required class="opcom-input" />
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Prepared By</label>
          <input type="text" name="prepared_by" id="mf-prep" required class="opcom-input" />
        </div>
      </div>

      <!-- Who is in this meeting (Registered Users Multi-Select + Custom Guests) -->
      <div>
        <div class="flex items-center justify-between mb-1.5">
          <label class="block text-xs font-extrabold uppercase text-slate-600">Who is in this meeting (Attendees)</label>
          <div class="flex items-center gap-2 text-[11px] font-bold">
            <button type="button" id="att-select-all" class="text-blue-700 hover:underline">Select All</button>
            <button type="button" id="att-clear" class="text-slate-500 hover:underline">Clear</button>
          </div>
        </div>
        <div id="mf-attendees-box" class="max-h-44 overflow-y-auto p-3 pb-3.5 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap gap-2">
          <?php foreach ($suggestions['users'] as $u):
            if (($u['role'] ?? 'user') === 'admin' || strcasecmp(trim((string) $u['full_name']), 'OPCOM Administrator') === 0) {
                continue;
            }
          ?>
          <label class="att-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 cursor-pointer hover:border-blue-500 transition max-w-full">
            <input type="checkbox" class="att-check rounded border-slate-300 text-blue-700 shrink-0" value="<?= e($u['full_name']) ?>" />
            <span class="truncate"><?= e($u['full_name']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-2 mt-2">
          <input type="text" id="mf-custom-attendee" placeholder="Add guest attendee name..." class="opcom-input !py-1.5 text-xs" />
          <button type="button" id="mf-add-guest-btn" class="btn-secondary px-3 py-1.5 rounded-xl text-xs font-bold shrink-0">Add</button>
        </div>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1">Meeting Focus / Minutes Notes</label>
        <textarea name="executive_notes" id="mf-notes" rows="2" class="opcom-textarea" placeholder="Key management focus..."></textarea>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-slate-200">
        <button type="button" id="delete-meeting-btn" class="hidden btn-danger px-3.5 py-2 rounded-xl text-xs font-bold">Delete Meeting</button>
        <div class="flex items-center gap-2 ml-auto">
          <button type="button" id="cancel-meeting-modal" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
          <button type="submit" id="save-meeting-btn" class="btn-primary px-5 py-2 rounded-xl text-sm font-bold">Save Meeting</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Attendees Quick Modal -->
<div id="attendees-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md animate-modal-pop overflow-hidden">
    <div class="px-5 py-4 text-white flex items-center justify-between" style="background-color: #0B2545;">
      <h3 class="text-sm font-extrabold">Meeting Attendees (<?= count($visibleAttendees) ?>)</h3>
      <button type="button" id="close-attendees-modal" class="text-blue-200 hover:text-white"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <div class="p-5 flex flex-wrap gap-2 max-h-80 overflow-y-auto">
      <?php foreach ($visibleAttendees as $att): ?>
      <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-50 text-blue-900 border border-blue-200"><?= e($att) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
  window.OPCOM_DASHBOARD_DATA = <?= json_encode([
      'status_summary' => $summary['status_summary'],
      'priority_summary' => $summary['priority_summary'],
      'calendar_items' => $summary['calendar_items'],
      'meetings' => $allMeetings,
      'active_meeting' => $activeMeeting,
      'meeting_date' => $activeMeeting['meeting_date'],
      'scope' => $scope,
  ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php render_footer(['dashboard.js']); ?>
