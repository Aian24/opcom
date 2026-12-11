/**
 * OPCOM Deleted Items & Restore Table Logic
 */
document.addEventListener('DOMContentLoaded', () => {
  const state = { search: '', business_area: '', priority: '', page: 1, limit: '10' };

  const tbody = document.getElementById('trash-tbody');
  const mobileCards = document.getElementById('trash-mobile-cards');
  const limitEl = document.getElementById('trash-limit');
  const areaEl = document.getElementById('trash-area');
  const priorityEl = document.getElementById('trash-priority');
  const searchEl = document.getElementById('trash-search');
  const searchMobileEl = document.getElementById('trash-search-mobile');
  const trashFilterToggle = document.getElementById('trash-filters-toggle');
  const trashFilterPanel = document.getElementById('trash-filters-panel');
  const trashFilterBadge = document.getElementById('trash-filter-badge');
  const showingEl = document.getElementById('trash-showing');
  const paginationEl = document.getElementById('trash-pagination');
  const selectAllEl = document.getElementById('select-all-trash');
  const bulkRestoreBtn = document.getElementById('bulk-restore-btn');
  const selectedCountEl = document.getElementById('selected-count');
  const sidebarTrashCount = document.getElementById('sidebar-trash-count');
  const mobileTrashCount = document.getElementById('mobile-trash-count');

  const selectedIds = new Set();
  let currentItems = [];
  let permTargetId = null;

  function updateSelectionUI() {
    selectedCountEl.textContent = selectedIds.size;
    if (selectedIds.size > 0) {
      bulkRestoreBtn.classList.remove('hidden');
      bulkRestoreBtn.classList.add('inline-flex');
    } else {
      bulkRestoreBtn.classList.add('hidden');
      bulkRestoreBtn.classList.remove('inline-flex');
    }
  }

  function syncTopNavTrash(count) {
    [sidebarTrashCount, mobileTrashCount].forEach((el) => {
      if (!el) return;
      el.textContent = count;
      el.className = `px-1.5 py-0.5 text-[11px] font-extrabold rounded-full ${count > 0 ? 'bg-blue-700 text-white' : 'bg-slate-200 text-slate-700'}`;
    });
  }

  async function loadTrash() {
    const qs = new URLSearchParams({
      search: state.search,
      business_area: state.business_area,
      priority: state.priority,
      page: String(state.page),
      limit: String(state.limit),
    });

    try {
      const res = await OPCOM.api(`trash.php?${qs.toString()}`);
      currentItems = res.items || [];
      syncAreaOptions(res.business_areas || []);
      renderRows(currentItems);
      renderPagination(res.meta);
      syncTopNavTrash(res.meta.trash_count);
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  }

  function syncAreaOptions(areas) {
    const prev = areaEl.value;
    areaEl.innerHTML = '<option value="">All Areas</option>' +
      areas.map((a) => `<option value="${OPCOM.escapeHtml(a)}">${OPCOM.escapeHtml(a)}</option>`).join('');
    areaEl.value = prev;
  }

  function renderRows(items) {
    selectedIds.clear();
    selectAllEl.checked = false;
    updateSelectionUI();

    if (!items.length) {
      const emptyHtml = `
        <div class="p-8 text-center">
          <img src="${OPCOM.getBaseUrl()}/images/empty-state.svg" alt="Empty archive" class="w-40 mx-auto mb-3" />
          <div class="text-sm font-bold text-slate-800">No deleted action items</div>
          <p class="text-xs text-slate-500 mt-1">Deleted records from the Action Tracker will appear here for safe recovery.</p>
        </div>
      `;
      tbody.innerHTML = `<tr><td colspan="9">${emptyHtml}</td></tr>`;
      if (mobileCards) mobileCards.innerHTML = `<div class="bg-white rounded-2xl border border-slate-200">${emptyHtml}</div>`;
      return;
    }

    tbody.innerHTML = items.map((item, idx) => `
      <tr class="row-enter" style="animation-delay:${Math.min(idx * 25, 220)}ms;">
        <td class="px-4 py-3.5 align-top">
          <input type="checkbox" class="trash-check rounded border-slate-300 text-blue-700" data-id="${item.id}" />
        </td>
        <td class="px-4 py-3.5 align-top whitespace-nowrap">
          <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-slate-100 text-slate-700 border border-slate-300">
            ${OPCOM.escapeHtml(item.action_code)}
          </span>
        </td>
        <td class="px-4 py-3.5 align-top font-semibold text-slate-800 whitespace-nowrap">${OPCOM.escapeHtml(item.business_area)}</td>
        <td class="px-4 py-3.5 align-top max-w-sm">
          <div class="font-bold text-slate-900">${OPCOM.escapeHtml(item.deliverable)}</div>
          ${item.actions_to_take ? `<div class="text-xs text-slate-500 mt-0.5">${OPCOM.escapeHtml(item.actions_to_take)}</div>` : ''}
        </td>
        <td class="px-4 py-3.5 align-top text-xs font-semibold text-slate-700 whitespace-nowrap">${OPCOM.escapeHtml(item.accountable_person || '—')}</td>
        <td class="px-4 py-3.5 align-top whitespace-nowrap">${OPCOM.priorityBadge(item.priority)}</td>
        <td class="px-4 py-3.5 align-top whitespace-nowrap">${OPCOM.statusBadge(item.status)}</td>
        <td class="px-4 py-3.5 align-top text-xs text-slate-600 whitespace-nowrap">
          <div>${OPCOM.escapeHtml(item.deleted_at || '')}</div>
          <div class="text-[11px] text-slate-400">by ${OPCOM.escapeHtml(item.deleted_by_name || 'User')}</div>
        </td>
        <td class="px-4 py-3.5 align-top whitespace-nowrap text-right">
          <div class="inline-flex items-center gap-1.5">
            <button type="button" data-restore-id="${item.id}" class="btn-success px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1">
              <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
              <span>Restore</span>
            </button>
            <button type="button" data-perm-id="${item.id}" class="p-2 rounded-xl text-red-600 bg-red-50 hover:bg-red-600 hover:text-white transition" title="Delete Permanently">
              <i data-lucide="x-circle" class="w-4 h-4"></i>
            </button>
          </div>
        </td>
      </tr>
    `).join('');

    if (window.lucide) window.lucide.createIcons({ nodes: [tbody] });

    if (mobileCards) {
      mobileCards.innerHTML = items.map((item, idx) => `
        <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3 row-enter mobile-card-anim" style="animation-delay:${Math.min(idx * 30, 240)}ms;">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <input type="checkbox" class="trash-check rounded border-slate-300 text-blue-700" data-id="${item.id}" />
              <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-slate-100 text-slate-700 border border-slate-300">${OPCOM.escapeHtml(item.action_code)}</span>
              <span class="text-xs font-bold text-slate-600">${OPCOM.escapeHtml(item.business_area)}</span>
            </div>
            ${OPCOM.priorityBadge(item.priority)}
          </div>
          <div>
            <div class="text-sm font-extrabold text-slate-900">${OPCOM.escapeHtml(item.deliverable)}</div>
            ${item.actions_to_take ? `<div class="text-xs text-slate-500 mt-0.5">${OPCOM.escapeHtml(item.actions_to_take)}</div>` : ''}
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
            <span class="font-semibold text-slate-700">${OPCOM.escapeHtml(item.accountable_person || '—')}</span>
            ${OPCOM.statusBadge(item.status)}
          </div>
          <div class="text-[11px] text-slate-400">Deleted ${OPCOM.escapeHtml(item.deleted_at || '')} by ${OPCOM.escapeHtml(item.deleted_by_name || 'User')}</div>
          <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
            <button type="button" data-restore-id="${item.id}" class="btn-success flex-1 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
              <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i><span>Restore</span>
            </button>
            <button type="button" data-perm-id="${item.id}" class="btn-danger px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
              <i data-lucide="x-circle" class="w-3.5 h-3.5"></i><span>Remove</span>
            </button>
          </div>
        </article>
      `).join('');
      if (window.lucide) window.lucide.createIcons({ nodes: [mobileCards] });
    }
  }

  function renderPagination(meta) {
    showingEl.textContent = meta.total === 0
      ? 'Showing 0 entries'
      : `Showing ${meta.from} to ${meta.to} of ${meta.total} deleted entries`;

    if (meta.total_pages <= 1) {
      paginationEl.innerHTML = '';
      return;
    }

    const buttons = [];
    for (let p = 1; p <= meta.total_pages; p++) {
      const active = p === meta.page;
      buttons.push(`<button type="button" data-page="${p}" class="px-3 py-1.5 rounded-xl text-xs font-bold border ${active ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-blue-50'}">${p}</button>`);
    }
    paginationEl.innerHTML = buttons.join('');
  }

  function updateTrashBadge() {
    if (!trashFilterBadge) return;
    const count = [state.business_area, state.priority].filter(Boolean).length;
    trashFilterBadge.textContent = count;
    trashFilterBadge.classList.toggle('hidden', count === 0);
  }
  trashFilterToggle?.addEventListener('click', () => {
    trashFilterPanel?.classList.toggle('hidden');
    trashFilterPanel?.classList.toggle('grid');
  });

  let searchTimer = null;
  const onSearchInput = (val) => {
    if (searchEl && searchEl.value !== val) searchEl.value = val;
    if (searchMobileEl && searchMobileEl.value !== val) searchMobileEl.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.search = val.trim();
      state.page = 1;
      loadTrash();
    }, 220);
  };
  searchEl?.addEventListener('input', () => onSearchInput(searchEl.value));
  searchMobileEl?.addEventListener('input', () => onSearchInput(searchMobileEl.value));

  [[limitEl, 'limit'], [areaEl, 'business_area'], [priorityEl, 'priority']].forEach(([el, k]) => {
    el.addEventListener('change', () => {
      state[k] = el.value;
      state.page = 1;
      updateTrashBadge();
      loadTrash();
    });
  });

  paginationEl.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-page]');
    if (!btn) return;
    state.page = parseInt(btn.dataset.page, 10);
    loadTrash();
  });

  selectAllEl.addEventListener('change', () => {
    document.querySelectorAll('.trash-check').forEach((chk) => {
      chk.checked = selectAllEl.checked;
      const id = parseInt(chk.dataset.id, 10);
      if (chk.checked) selectedIds.add(id);
      else selectedIds.delete(id);
    });
    updateSelectionUI();
  });

  const handleTrashCheckChange = (e) => {
    const chk = e.target.closest('.trash-check');
    if (!chk) return;
    const id = parseInt(chk.dataset.id, 10);
    if (chk.checked) selectedIds.add(id);
    else selectedIds.delete(id);
    updateSelectionUI();
  };
  tbody.addEventListener('change', handleTrashCheckChange);
  mobileCards?.addEventListener('change', handleTrashCheckChange);

  bulkRestoreBtn.addEventListener('click', async () => {
    if (selectedIds.size === 0) return;
    try {
      const res = await OPCOM.api('trash.php?action=restore', {
        method: 'POST',
        body: { ids: Array.from(selectedIds) },
      });
      OPCOM.toast(res.message, 'success');
      loadTrash();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  const permModal = document.getElementById('perm-delete-modal');
  function closePermModal() {
    permModal.classList.add('hidden');
    permModal.classList.remove('flex');
    permTargetId = null;
  }
  document.getElementById('cancel-perm-modal').addEventListener('click', closePermModal);
  permModal.addEventListener('click', (e) => { if (e.target === permModal) closePermModal(); });

  document.getElementById('confirm-perm-btn').addEventListener('click', async () => {
    if (!permTargetId) return;
    try {
      const res = await OPCOM.api('trash.php?action=permanent_delete', {
        method: 'POST',
        body: { id: permTargetId },
      });
      OPCOM.toast(res.message, 'info');
      closePermModal();
      loadTrash();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  const handleTrashActionClick = async (e) => {
    const restoreBtn = e.target.closest('button[data-restore-id]');
    if (restoreBtn) {
      const id = parseInt(restoreBtn.dataset.restoreId, 10);
      try {
        const res = await OPCOM.api('trash.php?action=restore', { method: 'POST', body: { id } });
        OPCOM.toast(res.message, 'success');
        loadTrash();
      } catch (err) {
        OPCOM.toast(err.message, 'error');
      }
      return;
    }

    const permBtn = e.target.closest('button[data-perm-id]');
    if (permBtn) {
      const item = currentItems.find((i) => String(i.id) === permBtn.dataset.permId);
      if (item) {
        permTargetId = item.id;
        document.getElementById('perm-code-label').textContent = item.action_code;
        permModal.classList.remove('hidden');
        permModal.classList.add('flex');
      }
    }
  };
  tbody.addEventListener('click', handleTrashActionClick);
  mobileCards?.addEventListener('click', handleTrashActionClick);

  loadTrash();
});
