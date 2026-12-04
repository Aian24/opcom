<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth_page();
$pdo = get_db();
$id = (int) ($_GET['id'] ?? 0);

$item = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM action_items WHERE id = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $item = enrich_action_row($row);
    }
}

$suggestions = get_action_suggestions($pdo);
$isAdmin = (($user['role'] ?? '') === 'admin');
render_header('Submission Confirmation', 'submit', $user);
?>

<div class="animate-fade-up">
  <?php if (!$item): ?>
  <div class="opcom-card p-12 text-center max-w-2xl mx-auto">
    <img src="<?= e(BASE_URL) ?>/images/empty-state.svg" alt="Not found" class="w-44 mx-auto mb-4" />
    <h2 class="text-xl font-extrabold text-slate-900">Action Item Not Found or Deleted</h2>
    <p class="text-sm text-slate-500 mt-1">It may have been moved to the Deleted &amp; Restore archive.</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
      <a href="<?= e(BASE_URL) ?>/pages/deleted-actions.php" class="btn-secondary px-4 py-2.5 rounded-xl text-sm font-semibold">Check Deleted Archive</a>
      <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="btn-primary px-5 py-2.5 rounded-xl text-sm font-semibold">Go to Action Tracker</a>
    </div>
  </div>
  <?php else: ?>

  <!-- Full-Width Success Banner -->
  <section class="rounded-2xl p-6 sm:p-7 text-white mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4" style="background-color: #0B2545;">
    <div class="flex items-start gap-4">
      <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0" style="background-color: #059669;">
        <i data-lucide="check-circle-2" class="w-7 h-7 text-white"></i>
      </div>
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider mb-1.5" style="background-color: #059669;">
          Submitted Successfully
        </div>
        <h1 class="text-2xl font-extrabold">Action <?= e($item['action_code']) ?> Recorded</h1>
        <p class="text-xs sm:text-sm text-blue-200 mt-0.5">Review, update, edit, or delete this action item directly below.</p>
      </div>
    </div>
    <div class="flex flex-wrap gap-2.5">
      <a href="<?= e(BASE_URL) ?>/pages/submit-action.php" class="btn-primary inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Submit Another</span>
      </a>
      <a href="<?= e(BASE_URL) ?>/pages/action-tracker.php" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-blue-100 hover:bg-blue-700 transition" style="background-color: #13315C; border: 1.5px solid #2563EB;">
        <i data-lucide="table-2" class="w-4 h-4"></i>
        <span>View Action Tracker</span>
      </a>
    </div>
  </section>

  <!-- Full-Width Interactive Manage & Edit Card -->
  <section class="opcom-card overflow-hidden">
    <div class="px-6 py-4 bg-blue-50 border-b border-blue-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-3">
        <span class="px-3 py-1 rounded-xl text-sm font-extrabold text-white" style="background-color: #1D4ED8;"><?= e($item['action_code']) ?></span>
        <span id="live-badges" class="flex flex-wrap items-center gap-2"></span>
      </div>
      <button id="delete-record-btn" type="button" class="btn-danger px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
        <span>Delete Item</span>
      </button>
    </div>

    <form id="success-edit-form" class="p-6 sm:p-8 space-y-6">
      <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />

      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="opcom-combo-wrap relative">
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Discussion / Business Area <span class="text-red-600">*</span></label>
          <input id="edit_area" type="text" name="business_area" value="<?= e($item['business_area']) ?>" required autocomplete="off" class="opcom-input" />
        </div>

        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Accountable Person / Department</label>
          <?php if ($isAdmin): ?>
            <select id="edit_owner_id" name="accountable_user_id" class="opcom-select">
              <option value="">-- Select Registered User --</option>
              <?php foreach ($suggestions['users'] as $ru): ?>
              <option value="<?= (int) $ru['id'] ?>" <?= ((int) ($item['accountable_user_id'] ?? 0) === (int) $ru['id'] || ($item['accountable_person'] ?? '') === $ru['full_name']) ? 'selected' : '' ?>>
                <?= e($ru['full_name']) ?><?= !empty($ru['department']) ? ' (' . e($ru['department']) . ')' : '' ?>
              </option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="hidden" name="accountable_user_id" value="<?= (int) $user['id'] ?>" />
            <input type="hidden" name="accountable_person" value="<?= e($user['full_name']) ?>" />
            <div class="opcom-input flex items-center justify-between gap-2 bg-blue-50 border-blue-200 font-bold text-slate-900">
              <span><?= e($user['full_name']) ?></span>
              <?php if (!empty($user['department'])): ?>
              <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-700 text-white"><?= e($user['department']) ?></span>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Requirements / Deliverables <span class="text-red-600">*</span></label>
        <input type="text" name="deliverable" value="<?= e($item['deliverable']) ?>" required class="opcom-input" />
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Actions to Take</label>
          <textarea name="actions_to_take" rows="3" class="opcom-textarea"><?= e($item['actions_to_take'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Expected Results / Success Indicators</label>
          <textarea name="expected_results" rows="3" class="opcom-textarea"><?= e($item['expected_results'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Deadline (Calendar)</label>
          <input type="text" id="edit_deadline" name="deadline" value="<?= e($item['deadline'] ?? '') ?>" class="opcom-input opcom-datepicker" placeholder="Pick date..." />
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Priority (Dropdown)</label>
          <select id="edit_priority" name="priority" class="opcom-select">
            <option value="">-- Select Priority --</option>
            <?php foreach (PRIORITY_OPTIONS as $p): ?>
            <option value="<?= e($p) ?>" <?= ($item['priority'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">Status (Dropdown)</label>
          <select id="edit_status" name="status" class="opcom-select">
            <option value="">-- Select Status --</option>
            <?php foreach (STATUS_OPTIONS as $s): ?>
            <option value="<?= e($s) ?>" <?= ($item['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
        <div id="edit-progress-wrap" class="flex items-center gap-3"></div>
        <button id="save-update-btn" type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2">
          <i data-lucide="save" class="w-4 h-4"></i>
          <span>Update &amp; Save Changes</span>
        </button>
      </div>
    </form>
  </section>

  <!-- Delete Confirmation Modal -->
  <div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md animate-modal-pop p-6">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
          <i data-lucide="trash-2" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 class="text-base font-extrabold text-slate-900">Delete Action <?= e($item['action_code']) ?>?</h3>
          <p class="text-xs text-slate-500">It will move to Deleted &amp; Restore so you can recover it anytime.</p>
        </div>
      </div>
      <div class="flex justify-end gap-2.5 mt-5">
        <button type="button" id="cancel-del" class="btn-secondary px-4 py-2 rounded-xl text-sm font-semibold">Cancel</button>
        <button type="button" id="confirm-del" class="btn-danger px-4 py-2 rounded-xl text-sm font-bold">Move to Trash</button>
      </div>
    </div>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', () => {
    const suggestions = <?= json_encode($suggestions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const form = document.getElementById('success-edit-form');
    const deadlineInp = document.getElementById('edit_deadline');
    const priorityInp = document.getElementById('edit_priority');
    const statusInp = document.getElementById('edit_status');
    const liveBadges = document.getElementById('live-badges');
    const progressWrap = document.getElementById('edit-progress-wrap');
    const saveBtn = document.getElementById('save-update-btn');

    OPCOM.initCombobox(document.getElementById('edit_area'), suggestions.business_areas || []);
    const editOwnerSel = document.getElementById('edit_owner_id');
    if (editOwnerSel) OPCOM.initCustomDropdown(editOwnerSel, {});
    OPCOM.initCustomDropdown(priorityInp, {
      'Critical': '#DC2626', 'High': '#1D4ED8', 'Medium': '#0891B2', 'Low': '#64748B'
    });
    OPCOM.initCustomDropdown(statusInp, {
      'Started': '#64748B', 'In Progress': '#1D4ED8', 'For Follow-up': '#D97706', 'Completed': '#059669', 'Delayed': '#EA580C'
    });

    function syncVisuals() {
      const flag = OPCOM.computeClientFlag(deadlineInp.value, statusInp.value);
      const pct = OPCOM.computeClientProgress(statusInp.value);
      liveBadges.innerHTML = OPCOM.priorityBadge(priorityInp.value) + OPCOM.statusBadge(statusInp.value) + OPCOM.flagBadge(flag);
      progressWrap.innerHTML = `<span class="text-xs font-extrabold uppercase text-slate-500">Progress:</span>` + OPCOM.progressBar(pct);
    }

    deadlineInp.addEventListener('change', syncVisuals);
    priorityInp.addEventListener('change', syncVisuals);
    statusInp.addEventListener('change', syncVisuals);
    syncVisuals();

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const body = Object.fromEntries(new FormData(form).entries());
      saveBtn.disabled = true;
      saveBtn.innerHTML = '<span>Saving...</span>';
      try {
        await OPCOM.api(`actions.php?id=${body.id}`, { method: 'PUT', body });
        OPCOM.toast('Action item updated successfully!', 'success');
      } catch (err) {
        OPCOM.toast(err.message, 'error');
      } finally {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i data-lucide="save" class="w-4 h-4"></i><span>Update &amp; Save Changes</span>';
        if (window.lucide) window.lucide.createIcons({ nodes: [saveBtn] });
      }
    });

    const delModal = document.getElementById('delete-modal');
    document.getElementById('delete-record-btn').addEventListener('click', () => {
      delModal.classList.remove('hidden');
      delModal.classList.add('flex');
    });
    document.getElementById('cancel-del').addEventListener('click', () => {
      delModal.classList.add('hidden');
      delModal.classList.remove('flex');
    });
    document.getElementById('confirm-del').addEventListener('click', async () => {
      try {
        await OPCOM.api(`actions.php?id=<?= (int) $item['id'] ?>`, { method: 'DELETE' });
        window.location.href = `${OPCOM.getBaseUrl()}/pages/deleted-actions.php`;
      } catch (err) {
        OPCOM.toast(err.message, 'error');
      }
    });
  });
  </script>
  <?php endif; ?>
</div>

<?php render_footer(); ?>
