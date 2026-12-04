<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
render_header('Deleted & Restore', 'trash', $user);
?>

<section class="rounded-2xl p-6 text-white mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4 animate-fade-up" style="background-color: #0B2545;">
  <div>
    <div class="text-xs font-bold uppercase tracking-wider text-blue-300">OPCOM Recycle Bin</div>
    <h1 class="text-2xl font-extrabold mt-0.5">Deleted Action Items &amp; Recovery</h1>
    <p class="text-xs sm:text-sm text-blue-200 mt-1">Restore deleted commitments back to the Action Tracker or permanently remove them.</p>
  </div>
  <div class="flex flex-wrap items-center gap-2.5">
    <button id="bulk-restore-btn" type="button" class="btn-success hidden items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold">
      <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
      <span>Restore Selected (<span id="selected-count">0</span>)</span>
    </button>
    <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="btn-primary inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold">
      <i data-lucide="arrow-left" class="w-4 h-4"></i>
      <span>Back to Action Tracker</span>
    </a>
  </div>
</section>

<section class="opcom-card p-4 sm:p-5 mb-6 animate-fade-up">
  <div class="flex items-center gap-2 md:hidden">
    <div class="relative flex-1">
      <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
        <i data-lucide="search" class="w-4 h-4"></i>
      </span>
      <input id="trash-search-mobile" type="search" placeholder="Search deleted items..." class="opcom-input opcom-input-icon !py-2" />
    </div>
    <button id="trash-filters-toggle" type="button" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shrink-0">
      <i data-lucide="sliders-horizontal" class="w-4 h-4 text-blue-700"></i>
      <span>Filters</span>
      <span id="trash-filter-badge" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-700 text-white">0</span>
    </button>
  </div>

  <div id="trash-filters-panel" class="hidden md:grid mt-4 md:mt-0 pt-4 md:pt-0 border-t md:border-t-0 border-slate-100 grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end animate-fade-in">
    <div class="lg:col-span-2">
      <label for="trash-limit" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Show Entries</label>
      <select id="trash-limit" class="opcom-select">
        <option value="10" selected>10 entries</option>
        <option value="25">25 entries</option>
        <option value="50">50 entries</option>
        <option value="all">All entries</option>
      </select>
    </div>

    <div class="lg:col-span-3">
      <label for="trash-area" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Business Area</label>
      <select id="trash-area" class="opcom-select">
        <option value="">All Areas</option>
      </select>
    </div>

    <div class="lg:col-span-2">
      <label for="trash-priority" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Priority</label>
      <select id="trash-priority" class="opcom-select">
        <option value="">All Priorities</option>
        <?php foreach (PRIORITY_OPTIONS as $p): ?>
        <option value="<?= e($p) ?>"><?= e($p) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="hidden md:block lg:col-span-5">
      <label for="trash-search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Deleted Items</label>
      <div class="relative">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
          <i data-lucide="search" class="w-4 h-4"></i>
        </span>
        <input id="trash-search" type="search" placeholder="Search by ID, business area, deliverable, or owner..." class="opcom-input opcom-input-icon" />
      </div>
    </div>
  </div>
</section>

<section class="opcom-card overflow-hidden animate-fade-up">
  <div class="hidden md:block overflow-x-auto">
    <table class="w-full text-left border-collapse opcom-table">
      <thead>
        <tr>
          <th class="px-4 py-3 w-10">
            <input id="select-all-trash" type="checkbox" class="rounded border-slate-300 text-blue-700 focus:ring-blue-600" />
          </th>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Business Area</th>
          <th class="px-4 py-3 min-w-[260px]">Deliverables</th>
          <th class="px-4 py-3">Accountable</th>
          <th class="px-4 py-3">Priority</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Deleted On</th>
          <th class="px-4 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody id="trash-tbody" class="text-sm">
        <tr><td colspan="9" class="px-6 py-12 text-center text-slate-400">Loading deleted items...</td></tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile Cards per Deleted Item -->
  <div id="trash-mobile-cards" class="md:hidden p-3.5 space-y-3 bg-slate-50">
    <div class="p-8 text-center text-xs text-slate-400">Loading deleted items...</div>
  </div>

  <div class="px-4 sm:px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div id="trash-showing" class="text-xs font-semibold text-slate-600">Showing 0 entries</div>
    <div id="trash-pagination" class="flex flex-wrap items-center gap-1.5"></div>
  </div>
</section>

<div id="perm-delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md animate-modal-pop p-6">
    <div class="flex items-start gap-3">
      <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Permanently Delete <span id="perm-code-label"></span>?</h3>
        <p class="text-xs text-slate-500 mt-1">This action cannot be undone. The record will be removed from MySQL permanently.</p>
      </div>
    </div>
    <div class="flex justify-end gap-2.5 mt-5">
      <button type="button" id="cancel-perm-modal" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
      <button type="button" id="confirm-perm-btn" class="btn-danger px-4 py-2 rounded-xl text-sm font-bold">Delete Permanently</button>
    </div>
  </div>
</div>

<?php render_footer(['trash.js']); ?>
