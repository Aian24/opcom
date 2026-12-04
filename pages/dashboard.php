<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
$pdo = get_db();
$summary = build_dashboard_summary($pdo);
$settings = $summary['settings'];
$kpis = $summary['kpis'];

render_header('OPCOM Dashboard', 'dashboard', $user, true);
?>

<!-- Full-Width Executive Hero Banner (Solid Navy) -->
<section class="rounded-2xl p-6 sm:p-8 text-white mb-6 animate-fade-up" style="background-color: #0B2545;">
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
    <div>
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider mb-3" style="background-color: #1D4ED8;">
        <i data-lucide="activity" class="w-3.5 h-3.5"></i>
        <span>Live Executive Dashboard</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?= e($settings['meeting_title']) ?></h1>
      <p class="text-sm text-blue-200 mt-1"><?= e($settings['meeting_subtitle']) ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
      <button id="edit-meeting-btn" type="button" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white transition hover:bg-blue-700" style="background-color: #13315C; border: 1.5px solid #2563EB;">
        <i data-lucide="calendar-cog" class="w-4 h-4"></i>
        <span>Edit Meeting Info</span>
      </button>
      <a href="<?= e(BASE_URL) ?>/pages/submit-action.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-900 bg-white hover:bg-blue-50 transition">
        <i data-lucide="plus-circle" class="w-4 h-4 text-blue-700"></i>
        <span>Submit Action</span>
      </a>
      <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="btn-primary inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold">
        <i data-lucide="table-2" class="w-4 h-4"></i>
        <span>Open Action Tracker</span>
      </a>
    </div>
  </div>

  <!-- Meeting Metadata Strip -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mt-6 pt-5 border-t border-white/15">
    <div class="rounded-xl p-4" style="background-color: #13315C;">
      <div class="text-[11px] font-bold uppercase tracking-wider text-blue-300">Meeting Date</div>
      <div id="meta-meeting-date" class="text-base font-extrabold text-white mt-1"><?= e($settings['meeting_date'] ? date('M d, Y', strtotime($settings['meeting_date'])) : '—') ?></div>
    </div>
    <div class="rounded-xl p-4" style="background-color: #13315C;">
      <div class="text-[11px] font-bold uppercase tracking-wider text-blue-300">Meeting Chair</div>
      <div id="meta-meeting-chair" class="text-base font-extrabold text-white mt-1"><?= e($settings['meeting_chair']) ?></div>
    </div>
    <div class="rounded-xl p-4" style="background-color: #13315C;">
      <div class="text-[11px] font-bold uppercase tracking-wider text-blue-300">Prepared By</div>
      <div id="meta-prepared-by" class="text-base font-extrabold text-white mt-1"><?= e($settings['prepared_by']) ?></div>
    </div>
    <div class="rounded-xl p-4" style="background-color: #13315C;">
      <div class="text-[11px] font-bold uppercase tracking-wider text-blue-300">Next Meeting</div>
      <div id="meta-next-meeting" class="text-base font-extrabold text-white mt-1">
        <?= $settings['next_meeting_date'] ? e(date('M d, Y', strtotime($settings['next_meeting_date']))) : 'To Be Scheduled' ?>
      </div>
    </div>
  </div>
</section>

<!-- 8 Interactive KPI Tiles (Click any tile to filter Action Tracker) -->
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

<!-- Interactive Deadline Calendar + Day Inspector -->
<section class="opcom-card p-6 mb-6 animate-fade-up">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
      <div class="flex items-center gap-2">
        <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
          <i data-lucide="calendar-days" class="w-4 h-4"></i>
        </span>
        <h2 class="text-lg font-extrabold text-slate-900">Interactive Deadline Calendar</h2>
      </div>
      <p class="text-xs text-slate-500 mt-0.5">Click any date to inspect actions due on that day or jump directly to update status.</p>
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
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>Overdue</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Due Soon</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>On Track</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Completed</span>
      </div>
    </div>

    <div class="xl:col-span-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-col">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selected Date</div>
          <div id="cal-selected-title" class="text-sm font-extrabold text-slate-900 mt-0.5">Select a date</div>
        </div>
        <span id="cal-selected-count" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">0</span>
      </div>
      <div id="cal-day-list" class="mt-3 space-y-2.5 flex-1 overflow-y-auto max-h-72"></div>
    </div>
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

<!-- Edit Meeting Metadata Modal (With Modern Flatpickr Calendars) -->
<div id="meeting-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg animate-modal-pop overflow-hidden">
    <div class="px-6 py-4 text-white flex items-center justify-between" style="background-color: #0B2545;">
      <h3 class="text-base font-bold">Update OPCOM Meeting Info</h3>
      <button type="button" id="close-meeting-modal" class="text-blue-200 hover:text-white p-1">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <form id="meeting-form" class="p-6 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Meeting Date</label>
          <input type="text" name="meeting_date" value="<?= e($settings['meeting_date']) ?>" required class="opcom-input opcom-datepicker" placeholder="Select date..." />
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Next Meeting Date</label>
          <input type="text" name="next_meeting_date" value="<?= e($settings['next_meeting_date'] ?? '') ?>" class="opcom-input opcom-datepicker" placeholder="Select date..." />
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Meeting Chair</label>
          <input type="text" name="meeting_chair" value="<?= e($settings['meeting_chair']) ?>" required class="opcom-input" />
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Prepared By</label>
          <input type="text" name="prepared_by" value="<?= e($settings['prepared_by']) ?>" required class="opcom-input" />
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Meeting Focus Note</label>
        <textarea name="executive_notes" rows="3" class="opcom-textarea" placeholder="Key management focus..."><?= e($settings['executive_notes'] ?? '') ?></textarea>
      </div>
      <div class="flex justify-end gap-2.5 pt-2">
        <button type="button" id="cancel-meeting-modal" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
        <button type="submit" class="btn-primary px-5 py-2 rounded-xl text-sm font-bold">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
  window.OPCOM_DASHBOARD_DATA = <?= json_encode([
      'status_summary' => $summary['status_summary'],
      'priority_summary' => $summary['priority_summary'],
      'calendar_items' => $summary['calendar_items'],
      'meeting_date' => $settings['meeting_date'],
  ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php render_footer(['dashboard.js']); ?>
