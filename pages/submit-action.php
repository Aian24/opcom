<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
$pdo = get_db();
$nextCode = generate_next_action_code($pdo);
$suggestions = get_action_suggestions($pdo);
$isAdmin = (($user['role'] ?? '') === 'admin');
$selectedMeetingId = isset($_GET['meeting_id']) && $_GET['meeting_id'] !== '' ? (int) $_GET['meeting_id'] : 0;

render_header('Submit Action Item', 'submit', $user);
?>

<!-- Full-Width Header Banner -->
<section class="rounded-2xl p-6 sm:p-7 text-white mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 animate-fade-up" style="background-color: #0B2545;">
  <div>
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider mb-2" style="background-color: #1D4ED8;">
      <i data-lucide="file-plus-2" class="w-3.5 h-3.5"></i>
      <span>Action &amp; Results Tracker Form</span>
    </div>
    <h1 class="text-2xl font-extrabold tracking-tight">Create New Action Commitment</h1>
    <p class="text-xs sm:text-sm text-blue-200 mt-1">Use the interactive dropdowns, searchable department/owner fields, and deadline calendar below.</p>
  </div>
  <div class="flex items-center gap-3 shrink-0">
    <div class="px-5 py-3 rounded-2xl text-center" style="background-color: #13315C; border: 1.5px solid #2563EB;">
      <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Next Action ID</div>
      <div class="text-xl font-extrabold text-white mt-0.5"><?= e($nextCode) ?></div>
    </div>
  </div>
</section>

<!-- Full-Width 12-Col Form + Live Interactive Preview -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start animate-fade-up">

  <!-- Main Form (8 cols) -->
  <div class="xl:col-span-8 opcom-card p-6 sm:p-8">
    <form id="submit-action-form" class="space-y-6" novalidate>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- Searchable Combobox: Business Area -->
        <div>
          <label for="business_area" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Discussion / Business Area <span class="text-red-600">*</span>
          </label>
          <div class="relative opcom-combo-wrap">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
              <i data-lucide="building-2" class="w-4 h-4"></i>
            </span>
            <input id="business_area" name="business_area" type="text" required autocomplete="off"
                   value=""
                   placeholder="Choose or type business area..."
                   class="opcom-input opcom-input-icon pr-10" />
            <button type="button" data-combo-toggle class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-700 p-1 rounded-lg" aria-label="Show business areas">
              <i data-lucide="chevron-down" class="w-4 h-4"></i>
            </button>
          </div>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <?php foreach (array_slice($suggestions['business_areas'], 0, 5) as $chip): ?>
            <button type="button" class="area-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 hover:bg-blue-700 hover:text-white transition" data-val="<?= e($chip) ?>"><?= e($chip) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Accountable Person / Department (Based on Logged-in User; Admin can assign any Registered User) -->
        <div>
          <label for="accountable_user_id" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Accountable Person / Department
          </label>
          <?php if ($isAdmin): ?>
            <select id="accountable_user_id" name="accountable_user_id" class="opcom-select">
              <option value="">-- Select Registered User --</option>
              <?php foreach ($suggestions['users'] as $ru): ?>
              <option value="<?= (int) $ru['id'] ?>" <?= (int) $ru['id'] === (int) $user['id'] ? 'selected' : '' ?>>
                <?= e($ru['full_name']) ?><?= !empty($ru['department']) ? ' (' . e($ru['department']) . ')' : '' ?>
              </option>
              <?php endforeach; ?>
            </select>
            <p class="mt-1.5 text-[11px] text-slate-500">Admin view: assign to any registered OPCOM user.</p>
          <?php else: ?>
            <input type="hidden" id="accountable_user_id" name="accountable_user_id" value="<?= (int) $user['id'] ?>" />
            <input type="hidden" id="accountable_person" name="accountable_person" value="<?= e($user['full_name']) ?>" />
            <div class="opcom-input flex items-center justify-between gap-2 bg-blue-50 border-blue-200">
              <span class="flex items-center gap-2 font-bold text-slate-900 truncate">
                <i data-lucide="user-check" class="w-4 h-4 text-blue-700 shrink-0"></i>
                <span><?= e($user['full_name']) ?></span>
              </span>
              <?php if (!empty($user['department'])): ?>
              <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-700 text-white shrink-0"><?= e($user['department']) ?></span>
              <?php endif; ?>
            </div>
            <p class="mt-1.5 text-[11px] text-blue-700 font-semibold">Auto-assigned to your logged-in account.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Requirements / Deliverables -->
      <div>
        <label for="deliverable" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
          Requirements / Deliverables <span class="text-red-600">*</span>
        </label>
        <div class="relative">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
            <i data-lucide="file-text" class="w-4 h-4"></i>
          </span>
          <input id="deliverable" name="deliverable" type="text" required
                 placeholder="e.g. Memorandum: Town hall meeting"
                 class="opcom-input opcom-input-icon" />
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
          <label for="actions_to_take" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Actions to Take
          </label>
          <textarea id="actions_to_take" name="actions_to_take" rows="3"
                    placeholder="Specific execution steps..."
                    class="opcom-textarea"></textarea>
        </div>

        <div>
          <label for="expected_results" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Expected Results / Success Indicators
          </label>
          <textarea id="expected_results" name="expected_results" rows="3"
                    placeholder="Measurable outcome or approval target..."
                    class="opcom-textarea"></textarea>
        </div>
      </div>

      <!-- Modern Calendar + Custom Animated Priority & Status Dropdowns -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
          <label for="deadline" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Deadline
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-blue-700 pointer-events-none z-10">
              <i data-lucide="calendar" class="w-4 h-4"></i>
            </span>
            <input id="deadline" name="deadline" type="text" placeholder="Pick target date..." class="opcom-input opcom-input-icon opcom-datepicker" />
          </div>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <button type="button" class="date-preset-btn" data-date-preset="0" data-date-target="deadline">Today</button>
            <button type="button" class="date-preset-btn" data-date-preset="3" data-date-target="deadline">+3d</button>
            <button type="button" class="date-preset-btn" data-date-preset="7" data-date-target="deadline">+7d</button>
            <button type="button" class="date-preset-btn" data-date-preset="14" data-date-target="deadline">+14d</button>
            <button type="button" class="date-preset-btn" data-date-preset="clear" data-date-target="deadline">Clear</button>
          </div>
        </div>

        <div>
          <label for="priority" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Priority
          </label>
          <select id="priority" name="priority" class="opcom-select">
            <option value="">-- Select Priority --</option>
            <?php foreach (PRIORITY_OPTIONS as $p): ?>
            <option value="<?= e($p) ?>"><?= e($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="status" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
            Status
          </label>
          <select id="status" name="status" class="opcom-select">
            <option value="">-- Select Status --</option>
            <?php foreach (STATUS_OPTIONS as $s): ?>
            <option value="<?= e($s) ?>" <?= $s === 'Started' ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if (!empty($suggestions['meetings'])): ?>
      <div>
        <label for="meeting_id" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
          OPCOM Meeting Session
        </label>
        <select id="meeting_id" name="meeting_id" class="opcom-select">
          <?php foreach ($suggestions['meetings'] as $idx => $m):
            $isSel = $selectedMeetingId > 0 ? ((int) $m['id'] === $selectedMeetingId) : ($idx === 0);
          ?>
          <option value="<?= (int) $m['id'] ?>" <?= $isSel ? 'selected' : '' ?>>
            <?= e(date('M d, Y', strtotime($m['meeting_date']))) ?> — <?= e($m['meeting_title']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

      <!-- Submit Bar -->
      <div class="flex flex-wrap items-center justify-between gap-3 pt-5 border-t border-slate-200">
        <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="btn-secondary px-4 py-2.5 rounded-xl text-sm font-semibold inline-flex items-center gap-2">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Back to Tracker</span>
        </a>
        <div class="flex items-center gap-2.5">
          <button type="reset" id="reset-form-btn" class="btn-secondary px-4 py-2.5 rounded-xl text-sm font-semibold">Reset Form</button>
          <button type="submit" id="submit-btn" class="btn-primary px-7 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2">
            <i data-lucide="send" class="w-4 h-4"></i>
            <span>Submit Action Item</span>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Live Interactive Preview Card (4 cols) -->
  <aside class="xl:col-span-4 space-y-5">
    <div class="opcom-card p-6 border-t-4 border-t-blue-700">
      <div class="flex items-center justify-between mb-4">
        <span class="text-xs font-extrabold uppercase tracking-wider text-blue-700">Live Record Preview</span>
        <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-800 border border-blue-200"><?= e($nextCode) ?></span>
      </div>

      <div class="space-y-4">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Business Area</div>
          <div id="live-area" class="text-sm font-bold text-slate-800 mt-0.5">Not specified yet</div>
        </div>

        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Deliverable</div>
          <div id="live-deliverable" class="text-base font-extrabold text-slate-900 mt-0.5 leading-snug">Your deliverable title will appear here...</div>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
          <div>
            <div class="text-[11px] font-bold uppercase text-slate-400">Accountable</div>
            <div id="live-owner" class="text-xs font-bold text-slate-700 mt-0.5">—</div>
          </div>
          <div>
            <div class="text-[11px] font-bold uppercase text-slate-400">Target Deadline</div>
            <div id="live-deadline" class="text-xs font-bold text-slate-700 mt-0.5">—</div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
          <span id="preview-priority"></span>
          <span id="preview-status"></span>
        </div>
      </div>
    </div>

    <div class="opcom-card p-5" style="background-color: #0B2545; color: #FFFFFF;">
      <div class="flex items-start gap-3">
        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" style="background-color: #1D4ED8;">
          <i data-lucide="check-square" class="w-4 h-4 text-white"></i>
        </span>
        <div>
          <div class="text-sm font-extrabold">Post-Submit Control</div>
          <p class="text-xs text-blue-200 mt-1 leading-relaxed">
            Right after submitting, you’ll land on the confirmation screen where you can immediately edit, update, or soft-delete the record.
          </p>
        </div>
      </div>
    </div>
  </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const suggestions = <?= json_encode($suggestions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
  const loggedInName = <?= json_encode($user['full_name']) ?>;
  const form = document.getElementById('submit-action-form');
  const areaInp = document.getElementById('business_area');
  const ownerSelect = document.getElementById('accountable_user_id');
  const delivInp = document.getElementById('deliverable');
  const deadlineInp = document.getElementById('deadline');
  const priorityInp = document.getElementById('priority');
  const statusInp = document.getElementById('status');
  const submitBtn = document.getElementById('submit-btn');

  // Initialize modern searchable combobox + animated custom dropdowns
  OPCOM.initCombobox(areaInp, suggestions.business_areas || []);
  let ownerDd = null;
  if (isAdmin && ownerSelect && ownerSelect.tagName === 'SELECT') {
    ownerDd = OPCOM.initCustomDropdown(ownerSelect, {});
  }
  const prDropdown = OPCOM.initCustomDropdown(priorityInp, {
    'Critical': '#DC2626', 'High': '#1D4ED8', 'Medium': '#0891B2', 'Low': '#64748B'
  });
  const stDropdown = OPCOM.initCustomDropdown(statusInp, {
    'Started': '#64748B', 'In Progress': '#1D4ED8', 'For Follow-up': '#D97706', 'Completed': '#059669', 'Delayed': '#EA580C'
  });

  // Quick chip selectors
  document.querySelectorAll('.area-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      areaInp.value = btn.dataset.val;
      areaInp.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });

  function getSelectedOwnerLabel() {
    if (!isAdmin) return loggedInName;
    if (ownerSelect && ownerSelect.tagName === 'SELECT') {
      const opt = ownerSelect.options[ownerSelect.selectedIndex];
      return ownerSelect.value ? opt.textContent.trim() : '—';
    }
    return loggedInName;
  }

  function updatePreviews() {
    document.getElementById('live-area').textContent = areaInp.value.trim() || 'Not specified yet';
    document.getElementById('live-deliverable').textContent = delivInp.value.trim() || 'Your deliverable title will appear here...';
    document.getElementById('live-owner').textContent = getSelectedOwnerLabel();
    document.getElementById('live-deadline').textContent = OPCOM.formatDate(deadlineInp.value);

    document.getElementById('preview-priority').innerHTML = OPCOM.priorityBadge(priorityInp.value);
    document.getElementById('preview-status').innerHTML = OPCOM.statusBadge(statusInp.value);
  }

  [areaInp, delivInp].forEach(el => el.addEventListener('input', updatePreviews));
  [areaInp, ownerSelect, deadlineInp, priorityInp, statusInp].filter(Boolean).forEach(el => el.addEventListener('change', updatePreviews));

  document.getElementById('reset-form-btn').addEventListener('click', () => {
    setTimeout(() => {
      if (deadlineInp._flatpickr) deadlineInp._flatpickr.clear();
      ownerDd?.sync();
      prDropdown?.sync();
      stDropdown?.sync();
      updatePreviews();
    }, 20);
  });

  updatePreviews();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(form).entries());
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Submitting...</span>';

    try {
      const res = await OPCOM.api('actions.php', { method: 'POST', body });
      window.location.href = `${OPCOM.getBaseUrl()}/pages/submit-success.php?id=${res.item.id}`;
    } catch (err) {
      OPCOM.toast(err.message, 'error');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i data-lucide="send" class="w-4 h-4"></i><span>Submit Action Item</span>';
      if (window.lucide) window.lucide.createIcons({ nodes: [submitBtn] });
    }
  });
});
</script>

<?php render_footer(); ?>
