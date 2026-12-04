<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
$pdo = get_db();
$suggestions = get_action_suggestions($pdo);
$isAdmin = (($user['role'] ?? '') === 'admin');

render_header('Action Tracker', 'tracker', $user);
?>

<!-- Full-Width Header Strip -->
<section class="rounded-2xl p-6 text-white mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 animate-fade-up" style="background-color: #0B2545;">
  <div>
    <div class="text-xs font-bold uppercase tracking-wider text-blue-300">RLLD OPCOM | Action &amp; Results Tracker</div>
    <h1 class="text-2xl font-extrabold mt-0.5">Action Commitments &amp; Execution Workspace</h1>
    <p class="text-xs sm:text-sm text-blue-200 mt-1">Switch between Table &amp; Kanban Board views, filter dynamically, and edit items in the slide-over drawer.</p>
  </div>
  <div class="flex flex-wrap items-center gap-2.5">
    <!-- View Switcher -->
    <div class="h-10 inline-flex items-center rounded-xl p-1" style="background-color: #13315C; border: 1px solid #2563EB;">
      <button type="button" id="view-table-btn" class="h-full px-3 rounded-lg text-xs font-bold bg-blue-600 text-white inline-flex items-center gap-1.5 transition">
        <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
        <span>Table View</span>
      </button>
      <button type="button" id="view-board-btn" class="h-full px-3 rounded-lg text-xs font-bold text-blue-200 hover:text-white inline-flex items-center gap-1.5 transition">
        <i data-lucide="kanban" class="w-3.5 h-3.5"></i>
        <span>Board View</span>
      </button>
    </div>

    <a href="<?= e(BASE_URL) ?>/pages/deleted-actions.php" class="h-10 inline-flex items-center gap-2 px-4 rounded-xl text-xs sm:text-sm font-bold text-blue-100 hover:bg-blue-700 transition" style="background-color: #13315C; border: 1px solid #2563EB;">
      <i data-lucide="archive-restore" class="w-4 h-4"></i>
      <span>Deleted</span>
      <span id="tracker-trash-pill" class="px-2 py-0.5 leading-none rounded-full text-[11px] font-extrabold bg-blue-600 text-white">0</span>
    </a>

    <a href="<?= e(BASE_URL) ?>/pages/submit-action.php" class="h-10 btn-primary inline-flex items-center gap-2 px-4 rounded-xl text-xs sm:text-sm font-bold">
      <i data-lucide="plus-circle" class="w-4 h-4"></i>
      <span>Add Action</span>
    </a>
  </div>
</section>

<!-- Compact Search + Mobile Filter Toggle + Collapsible Filters Panel -->
<section class="opcom-card p-4 sm:p-5 mb-6 animate-fade-up">
  <!-- Mobile Compact Row: Search + Single Filters Button -->
  <div class="flex items-center gap-2 md:hidden">
    <div class="relative flex-1">
      <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
        <i data-lucide="search" class="w-4 h-4"></i>
      </span>
      <input id="dt-search-mobile" type="search" placeholder="Search ID, owner, task..." class="opcom-input opcom-input-icon !py-2" />
    </div>
    <button id="mobile-filters-toggle" type="button" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shrink-0">
      <i data-lucide="sliders-horizontal" class="w-4 h-4 text-blue-700"></i>
      <span>Filters</span>
      <span id="mobile-filter-badge" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-700 text-white">0</span>
    </button>
  </div>

  <!-- Collapsible Filter Panel (Always visible on md+, toggled on mobile) -->
  <div id="tracker-filters-panel" class="hidden md:block mt-4 md:mt-0 pt-4 md:pt-0 border-t md:border-t-0 border-slate-100 animate-fade-in">
    <!-- One-Click Quick Filter Pills -->
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 mr-1">Quick Views:</span>
        <button type="button" class="quick-pill seg-pill active" data-qf="all">All Active</button>
        <button type="button" class="quick-pill seg-pill" data-qf="overdue">Overdue</button>
        <button type="button" class="quick-pill seg-pill" data-qf="duesoon">Due Soon</button>
        <button type="button" class="quick-pill seg-pill" data-qf="critical">Critical Priority</button>
        <button type="button" class="quick-pill seg-pill" data-qf="completed">Completed</button>
      </div>
      <button id="reset-filters-btn" type="button" class="text-xs font-bold text-blue-700 hover:text-blue-900 inline-flex items-center gap-1">
        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
        <span>Reset All Filters</span>
      </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
      <div class="lg:col-span-2">
        <label for="dt-limit" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Show Entries</label>
        <select id="dt-limit" class="opcom-select">
          <option value="10" selected>10 entries</option>
          <option value="25">25 entries</option>
          <option value="50">50 entries</option>
          <option value="100">100 entries</option>
          <option value="all">All entries</option>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label for="filter-area" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Business Area</label>
        <select id="filter-area" class="opcom-select">
          <option value="">All Areas</option>
          <?php foreach ($suggestions['business_areas'] as $area): ?>
          <option value="<?= e($area) ?>"><?= e($area) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label for="filter-priority" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Priority</label>
        <select id="filter-priority" class="opcom-select">
          <option value="">All Priorities</option>
          <?php foreach (PRIORITY_OPTIONS as $p): ?>
          <option value="<?= e($p) ?>"><?= e($p) ?></option>
          <?php endforeach; ?>
          <option value="__unassigned__">Unassigned</option>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label for="filter-status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
        <select id="filter-status" class="opcom-select">
          <option value="">All Statuses</option>
          <?php foreach (STATUS_OPTIONS as $s): ?>
          <option value="<?= e($s) ?>"><?= e($s) ?></option>
          <?php endforeach; ?>
          <option value="__unassigned__">Unset</option>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label for="filter-flag" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Deadline Flag</label>
        <select id="filter-flag" class="opcom-select">
          <option value="">All Flags</option>
          <?php foreach (DEADLINE_FLAG_OPTIONS as $f): ?>
          <option value="<?= e($f) ?>"><?= e($f) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="hidden md:block lg:col-span-2">
        <label for="dt-search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search</label>
        <div class="relative">
          <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
            <i data-lucide="search" class="w-4 h-4"></i>
          </span>
          <input id="dt-search" type="search" placeholder="ID, owner, task..." class="opcom-input opcom-input-icon" />
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TABLE VIEW (Desktop Table + Mobile Cards) -->
<section id="table-view-wrap" class="opcom-card overflow-hidden animate-fade-up">
  <div class="px-4 sm:px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
    <div id="dt-summary-top" class="text-xs font-bold text-slate-600">Loading action items...</div>
    <div class="hidden md:block text-[11px] font-semibold text-slate-400">Click any column header to sort</div>
  </div>

  <!-- Desktop Table -->
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-left border-collapse opcom-table">
      <thead>
        <tr>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="action_code">ID <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="business_area">Business Area <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer min-w-[280px]" data-sort="deliverable">Deliverables &amp; Actions <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="accountable_person">Accountable <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="deadline">Deadline <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="priority">Priority <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="status">Status <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="deadline_flag">Flag <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 sortable cursor-pointer" data-sort="progress_percent">Progress <span class="sort-indicator">⇅</span></th>
          <th class="px-4 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody id="tracker-tbody" class="text-sm">
        <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">Loading tracker rows...</td></tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile Cards per Action Item -->
  <div id="tracker-mobile-cards" class="md:hidden p-3.5 space-y-3 bg-slate-50">
    <div class="p-8 text-center text-xs text-slate-400">Loading tracker items...</div>
  </div>

  <div class="px-4 sm:px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div id="dt-showing" class="text-xs font-semibold text-slate-600">Showing 0 to 0 of 0 entries</div>
    <div id="dt-pagination" class="flex flex-wrap items-center gap-1.5"></div>
  </div>
</section>

<!-- KANBAN BOARD VIEW -->
<section id="board-view-wrap" class="hidden grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 animate-fade-up"></section>

<!-- Modern Right Slide-Over Edit Drawer -->
<div id="edit-modal" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/50">
  <div class="bg-white shadow-2xl w-full max-w-xl h-full flex flex-col animate-drawer-in overflow-hidden border-l border-slate-200">
    <div class="px-6 py-5 text-white flex items-center justify-between shrink-0" style="background-color: #0B2545;">
      <div class="flex items-center gap-3">
        <span id="modal-action-code" class="px-3 py-1 rounded-xl text-xs font-extrabold" style="background-color: #1D4ED8;">OP-000</span>
        <div>
          <h3 class="text-base font-extrabold leading-tight">Edit Action Item</h3>
          <p class="text-[11px] text-blue-200">Changes update the tracker &amp; dashboard immediately</p>
        </div>
      </div>
      <button type="button" id="close-edit-modal" class="text-blue-200 hover:text-white p-1.5 rounded-lg hover:bg-white/10">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <form id="edit-action-form" class="p-6 space-y-5 overflow-y-auto flex-1">
      <input type="hidden" name="id" id="edit-id" />

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="opcom-combo-wrap relative">
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Discussion / Business Area <span class="text-red-600">*</span></label>
          <input type="text" name="business_area" id="edit-business-area" required autocomplete="off" class="opcom-input" />
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Accountable Person / Dept</label>
          <?php if ($isAdmin): ?>
            <select name="accountable_user_id" id="edit-owner-id" class="opcom-select">
              <option value="">-- Select Registered User --</option>
              <?php foreach ($suggestions['users'] as $ru): ?>
              <option value="<?= (int) $ru['id'] ?>"><?= e($ru['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="hidden" name="accountable_user_id" id="edit-owner-id" value="<?= (int) $user['id'] ?>" />
            <div class="opcom-input bg-blue-50 border-blue-200 font-bold text-slate-900 truncate"><?= e($user['full_name']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Requirements / Deliverables <span class="text-red-600">*</span></label>
        <input type="text" name="deliverable" id="edit-deliverable" required class="opcom-input" />
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Actions to Take</label>
        <textarea name="actions_to_take" id="edit-actions" rows="3" class="opcom-textarea"></textarea>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Expected Results / Success Indicators</label>
        <textarea name="expected_results" id="edit-results" rows="3" class="opcom-textarea"></textarea>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Deadline</label>
        <input type="text" name="deadline" id="edit-deadline" class="opcom-input opcom-datepicker" placeholder="Pick target date..." />
        <div class="mt-2 flex flex-wrap gap-1.5">
          <button type="button" class="date-preset-btn" data-date-preset="0" data-date-target="edit-deadline">Today</button>
          <button type="button" class="date-preset-btn" data-date-preset="3" data-date-target="edit-deadline">+3d</button>
          <button type="button" class="date-preset-btn" data-date-preset="7" data-date-target="edit-deadline">+7d</button>
          <button type="button" class="date-preset-btn" data-date-preset="clear" data-date-target="edit-deadline">Clear</button>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Priority</label>
          <select name="priority" id="edit-priority" class="opcom-select">
            <option value="">-- Select --</option>
            <?php foreach (PRIORITY_OPTIONS as $p): ?>
            <option value="<?= e($p) ?>"><?= e($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase text-slate-600 mb-1.5">Status</label>
          <select name="status" id="edit-status" class="opcom-select">
            <option value="">-- Select --</option>
            <?php foreach (STATUS_OPTIONS as $s): ?>
            <option value="<?= e($s) ?>"><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-bold text-blue-900">
          <span>Deadline Flag:</span>
          <span id="modal-flag-preview"></span>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold text-blue-900">
          <span>Progress:</span>
          <span id="modal-progress-preview"></span>
        </div>
      </div>

      <div class="flex justify-end gap-2.5 pt-4 border-t border-slate-200">
        <button type="button" id="cancel-edit-modal" class="btn-secondary px-4 py-2.5 rounded-xl text-sm font-semibold">Cancel</button>
        <button type="submit" id="save-edit-btn" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-bold">Save Updates</button>
      </div>
    </form>
  </div>
</div>

<!-- Soft Delete Confirmation Modal -->
<div id="delete-confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md animate-modal-pop p-6">
    <div class="flex items-start gap-3">
      <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
        <i data-lucide="trash-2" class="w-5 h-5"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Move <span id="del-code-label"></span> to Deleted Archive?</h3>
        <p id="del-title-label" class="text-xs text-slate-500 mt-1"></p>
        <p class="text-xs text-blue-700 font-medium mt-2">You can restore this record anytime from the Deleted &amp; Restore page.</p>
      </div>
    </div>
    <div class="flex justify-end gap-2.5 mt-5">
      <button type="button" id="cancel-del-modal" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
      <button type="button" id="confirm-del-btn" class="btn-danger px-4 py-2 rounded-xl text-sm font-bold">Delete Item</button>
    </div>
  </div>
</div>

<script>
  window.OPCOM_STATUS_OPTIONS = <?= json_encode(STATUS_OPTIONS) ?>;
  window.OPCOM_SUGGESTIONS = <?= json_encode($suggestions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php render_footer(['tracker.js']); ?>
