/**
 * OPCOM Action Tracker: Full-Width Table & Kanban Board Views, Quick Pills,
 * Slide-Over Edit Drawer with Flatpickr Calendar & Animated Dropdowns
 */
document.addEventListener('DOMContentLoaded', () => {
  const state = {
    view: 'table',
    search: '',
    business_area: '',
    priority: '',
    status: '',
    deadline_flag: '',
    sort: 'id',
    dir: 'asc',
    page: 1,
    limit: '10',
  };

  const urlParams = new URLSearchParams(window.location.search);
  ['business_area', 'priority', 'status', 'deadline_flag', 'search'].forEach((k) => {
    if (urlParams.has(k)) state[k] = urlParams.get(k) || '';
  });

  const limitEl = document.getElementById('dt-limit');
  const areaEl = document.getElementById('filter-area');
  const priorityEl = document.getElementById('filter-priority');
  const statusEl = document.getElementById('filter-status');
  const flagEl = document.getElementById('filter-flag');
  const searchEl = document.getElementById('dt-search');
  const searchMobileEl = document.getElementById('dt-search-mobile');
  const mobileFilterToggle = document.getElementById('mobile-filters-toggle');
  const mobileFilterPanel = document.getElementById('tracker-filters-panel');
  const mobileFilterBadge = document.getElementById('mobile-filter-badge');
  const tbody = document.getElementById('tracker-tbody');
  const mobileCards = document.getElementById('tracker-mobile-cards');
  const showingEl = document.getElementById('dt-showing');
  const summaryTopEl = document.getElementById('dt-summary-top');
  const paginationEl = document.getElementById('dt-pagination');
  const trashPill = document.getElementById('tracker-trash-pill');
  const sidebarTrashCount = document.getElementById('sidebar-trash-count');
  const mobileTrashCount = document.getElementById('mobile-trash-count');
  const tableWrap = document.getElementById('table-view-wrap');
  const boardWrap = document.getElementById('board-view-wrap');
  const viewTableBtn = document.getElementById('view-table-btn');
  const viewBoardBtn = document.getElementById('view-board-btn');

  areaEl.value = state.business_area;
  priorityEl.value = state.priority;
  statusEl.value = state.status;
  flagEl.value = state.deadline_flag;
  searchEl.value = state.search;
  if (searchMobileEl) searchMobileEl.value = state.search;

  function updateFilterBadge() {
    if (!mobileFilterBadge) return;
    const count = [state.business_area, state.priority, state.status, state.deadline_flag].filter(Boolean).length;
    mobileFilterBadge.textContent = count;
    mobileFilterBadge.classList.toggle('hidden', count === 0);
  }
  updateFilterBadge();

  mobileFilterToggle?.addEventListener('click', () => {
    mobileFilterPanel?.classList.toggle('hidden');
  });

  let currentItems = [];
  let deleteTargetId = null;

  function syncTrashBadges(count) {
    if (trashPill) trashPill.textContent = count;
    [sidebarTrashCount, mobileTrashCount].forEach((el) => {
      if (!el) return;
      el.textContent = count;
      el.className = `px-1.5 py-0.5 text-[11px] font-extrabold rounded-full ${count > 0 ? 'bg-blue-700 text-white' : 'bg-slate-200 text-slate-700'}`;
    });
  }

  async function loadTable() {
    const qs = new URLSearchParams({
      search: state.search,
      business_area: state.business_area,
      priority: state.priority,
      status: state.status,
      deadline_flag: state.deadline_flag,
      sort: state.sort,
      dir: state.dir,
      page: String(state.page),
      limit: state.view === 'board' ? 'all' : String(state.limit),
    });

    try {
      const res = await OPCOM.api(`actions.php?${qs.toString()}`);
      currentItems = res.items || [];
      if (state.view === 'table') {
        renderRows(currentItems);
        renderPagination(res.meta);
      } else {
        renderBoard(currentItems);
      }
      syncTrashBadges(res.meta.trash_count);
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  }

  function renderRows(items) {
    if (!items.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="10" class="px-6 py-14 text-center">
            <div class="max-w-xs mx-auto">
              <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3">
                <i data-lucide="search-x" class="w-6 h-6"></i>
              </div>
              <div class="text-sm font-bold text-slate-800">No matching action items</div>
              <p class="text-xs text-slate-500 mt-1">Adjust your search or filters, or submit a new action item.</p>
            </div>
          </td>
        </tr>
      `;
      if (window.lucide) window.lucide.createIcons({ nodes: [tbody] });
      return;
    }

    const statusOptions = window.OPCOM_STATUS_OPTIONS || [];

    tbody.innerHTML = items.map((item, idx) => {
      const statusOptsHtml = `<option value="">-- Unset --</option>` + statusOptions
        .map((s) => `<option value="${OPCOM.escapeHtml(s)}" ${item.status === s ? 'selected' : ''}>${OPCOM.escapeHtml(s)}</option>`)
        .join('');
      const delayMs = Math.min(idx * 25, 220);

      return `
        <tr class="row-enter" style="animation-delay:${delayMs}ms;">
          <td class="px-4 py-3.5 align-top whitespace-nowrap">
            <button type="button" data-edit-id="${item.id}" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-700 hover:text-white transition">
              ${OPCOM.escapeHtml(item.action_code)}
            </button>
          </td>
          <td class="px-4 py-3.5 align-top font-semibold text-slate-800 whitespace-nowrap">${OPCOM.escapeHtml(item.business_area)}</td>
          <td class="px-4 py-3.5 align-top max-w-md">
            <div class="font-bold text-slate-900 leading-snug">${OPCOM.escapeHtml(item.deliverable)}</div>
            ${item.actions_to_take ? `<div class="text-xs text-slate-500 mt-1"><span class="font-semibold text-slate-600">Action:</span> ${OPCOM.escapeHtml(item.actions_to_take)}</div>` : ''}
            ${item.expected_results ? `<div class="text-xs text-blue-700 mt-0.5"><span class="font-semibold">Result:</span> ${OPCOM.escapeHtml(item.expected_results)}</div>` : ''}
          </td>
          <td class="px-4 py-3.5 align-top text-xs font-semibold text-slate-700 whitespace-nowrap">${OPCOM.escapeHtml(item.accountable_person || '—')}</td>
          <td class="px-4 py-3.5 align-top text-xs font-semibold text-slate-700 whitespace-nowrap">${OPCOM.formatDate(item.deadline)}</td>
          <td class="px-4 py-3.5 align-top whitespace-nowrap">${OPCOM.priorityBadge(item.priority)}</td>
          <td class="px-4 py-3.5 align-top whitespace-nowrap">
            <select data-quick-status="${item.id}" class="text-xs font-bold rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-slate-800 hover:border-blue-500 focus:border-blue-600 focus:outline-none cursor-pointer">
              ${statusOptsHtml}
            </select>
          </td>
          <td class="px-4 py-3.5 align-top whitespace-nowrap">${OPCOM.flagBadge(item.deadline_flag)}</td>
          <td class="px-4 py-3.5 align-top whitespace-nowrap">${OPCOM.progressBar(item.progress_percent)}</td>
          <td class="px-4 py-3.5 align-top whitespace-nowrap text-right">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" data-edit-id="${item.id}" class="p-2 rounded-xl text-blue-700 bg-blue-50 hover:bg-blue-700 hover:text-white transition" title="Edit in Drawer">
                <i data-lucide="pencil" class="w-4 h-4"></i>
              </button>
              <button type="button" data-delete-id="${item.id}" class="p-2 rounded-xl text-red-600 bg-red-50 hover:bg-red-600 hover:text-white transition" title="Delete (Move to Trash)">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons({ nodes: [tbody] });

    // Render Mobile Cards per item
    if (mobileCards) {
      if (!items.length) {
        mobileCards.innerHTML = `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-500">No matching action items.</div>`;
      } else {
        mobileCards.innerHTML = items.map((item, idx) => {
          const statusOptsHtml = `<option value="">-- Unset --</option>` + statusOptions
            .map((s) => `<option value="${OPCOM.escapeHtml(s)}" ${item.status === s ? 'selected' : ''}>${OPCOM.escapeHtml(s)}</option>`)
            .join('');
          const delayMs = Math.min(idx * 30, 240);

          return `
            <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3 row-enter mobile-card-anim" style="animation-delay:${delayMs}ms;">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <button type="button" data-edit-id="${item.id}" class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-800 border border-blue-200">
                    ${OPCOM.escapeHtml(item.action_code)}
                  </button>
                  <span class="text-xs font-bold text-slate-600">${OPCOM.escapeHtml(item.business_area)}</span>
                </div>
                <div class="flex items-center gap-1.5">
                  ${OPCOM.priorityBadge(item.priority)}
                  ${OPCOM.flagBadge(item.deadline_flag)}
                </div>
              </div>

              <div>
                <h3 class="text-sm font-extrabold text-slate-900 leading-snug">${OPCOM.escapeHtml(item.deliverable)}</h3>
                ${item.actions_to_take ? `<p class="text-xs text-slate-500 mt-1"><span class="font-semibold text-slate-700">Action:</span> ${OPCOM.escapeHtml(item.actions_to_take)}</p>` : ''}
                ${item.expected_results ? `<p class="text-xs text-blue-700 mt-0.5"><span class="font-semibold">Result:</span> ${OPCOM.escapeHtml(item.expected_results)}</p>` : ''}
              </div>

              <div class="grid grid-cols-2 gap-2.5 pt-2.5 border-t border-slate-100 text-xs">
                <div>
                  <div class="text-[10px] font-bold uppercase text-slate-400">Accountable</div>
                  <div class="font-semibold text-slate-800 mt-0.5 truncate">${OPCOM.escapeHtml(item.accountable_person || '—')}</div>
                </div>
                <div>
                  <div class="text-[10px] font-bold uppercase text-slate-400">Deadline</div>
                  <div class="font-semibold text-slate-800 mt-0.5">${OPCOM.formatDate(item.deadline)}</div>
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-100">
                <select data-quick-status="${item.id}" class="text-xs font-bold rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-slate-800">
                  ${statusOptsHtml}
                </select>
                ${OPCOM.progressBar(item.progress_percent)}
              </div>

              <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" data-edit-id="${item.id}" class="btn-secondary flex-1 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
                  <i data-lucide="pencil" class="w-3.5 h-3.5"></i><span>Edit</span>
                </button>
                <button type="button" data-delete-id="${item.id}" class="btn-danger px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Delete</span>
                </button>
              </div>
            </article>
          `;
        }).join('');
        if (window.lucide) window.lucide.createIcons({ nodes: [mobileCards] });
      }
    }
  }

  function renderBoard(items) {
    const columns = [
      { key: 'Started', color: '#64748B', bg: '#F8FAFC' },
      { key: 'In Progress', color: '#1D4ED8', bg: '#EFF6FF' },
      { key: 'For Follow-up', color: '#D97706', bg: '#FFFBEB' },
      { key: 'Delayed', color: '#EA580C', bg: '#FFF7ED' },
      { key: 'Completed', color: '#059669', bg: '#ECFDF5' },
    ];

    boardWrap.innerHTML = columns.map((col) => {
      const colItems = items.filter((i) => (i.status || 'Started') === col.key);
      const cardsHtml = colItems.length
        ? colItems.map((item, idx) => `
          <div class="p-3.5 rounded-xl bg-white border border-slate-200 hover:border-blue-500 shadow-sm transition cursor-pointer row-enter opcom-card-interactive" style="animation-delay:${Math.min(idx * 25, 200)}ms;" data-edit-id="${item.id}">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <span class="text-xs font-extrabold text-blue-700">${OPCOM.escapeHtml(item.action_code)}</span>
              ${OPCOM.priorityBadge(item.priority)}
            </div>
            <div class="text-xs font-bold text-slate-900 leading-snug">${OPCOM.escapeHtml(item.deliverable)}</div>
            <div class="text-[11px] text-slate-500 mt-1.5">${OPCOM.escapeHtml(item.business_area)}</div>
            <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-slate-100">
              <span class="text-[11px] font-semibold text-slate-600">${OPCOM.formatDate(item.deadline)}</span>
              ${OPCOM.flagBadge(item.deadline_flag)}
            </div>
          </div>
        `).join('')
        : `<div class="p-4 text-center text-xs text-slate-400 border border-dashed border-slate-300 rounded-xl">No items</div>`;

      return `
        <div class="rounded-2xl border border-slate-200 p-3.5 flex flex-col gap-3" style="background-color: ${col.bg};">
          <div class="flex items-center justify-between pb-2 border-b border-slate-200">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full" style="background-color:${col.color};"></span>
              <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800">${OPCOM.escapeHtml(col.key)}</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-white border border-slate-200 text-slate-700">${colItems.length}</span>
          </div>
          <div class="space-y-2.5 max-h-[62vh] overflow-y-auto pr-0.5">${cardsHtml}</div>
        </div>
      `;
    }).join('');
  }

  function renderPagination(meta) {
    const info = meta.total === 0 ? 'Showing 0 entries' : `Showing ${meta.from} to ${meta.to} of ${meta.total} entries`;
    showingEl.textContent = info;
    summaryTopEl.textContent = info;

    if (meta.total_pages <= 1) {
      paginationEl.innerHTML = '';
      return;
    }

    const buttons = [];
    const cur = meta.page;
    const total = meta.total_pages;

    buttons.push(`<button type="button" data-page="${cur - 1}" ${cur <= 1 ? 'disabled' : ''} class="px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-blue-50 disabled:opacity-40 disabled:pointer-events-none">Prev</button>`);
    const startPage = Math.max(1, cur - 2);
    const endPage = Math.min(total, startPage + 4);
    for (let p = startPage; p <= endPage; p++) {
      const active = p === cur;
      buttons.push(`<button type="button" data-page="${p}" class="px-3 py-1.5 rounded-xl text-xs font-bold border transition ${active ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-blue-50'}">${p}</button>`);
    }
    buttons.push(`<button type="button" data-page="${cur + 1}" ${cur >= total ? 'disabled' : ''} class="px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-300 bg-white text-slate-700 hover:bg-blue-50 disabled:opacity-40 disabled:pointer-events-none">Next</button>`);
    paginationEl.innerHTML = buttons.join('');
  }

  // View Switching
  viewTableBtn?.addEventListener('click', () => {
    state.view = 'table';
    viewTableBtn.className = 'h-full px-3 rounded-lg text-xs font-bold bg-blue-600 text-white inline-flex items-center gap-1.5 transition';
    viewBoardBtn.className = 'h-full px-3 rounded-lg text-xs font-bold text-blue-200 hover:text-white inline-flex items-center gap-1.5 transition';
    tableWrap.classList.remove('hidden');
    boardWrap.classList.add('hidden');
    boardWrap.classList.remove('grid');
    loadTable();
  });

  viewBoardBtn?.addEventListener('click', () => {
    state.view = 'board';
    viewBoardBtn.className = 'h-full px-3 rounded-lg text-xs font-bold bg-blue-600 text-white inline-flex items-center gap-1.5 transition';
    viewTableBtn.className = 'h-full px-3 rounded-lg text-xs font-bold text-blue-200 hover:text-white inline-flex items-center gap-1.5 transition';
    tableWrap.classList.add('hidden');
    boardWrap.classList.remove('hidden');
    boardWrap.classList.add('grid');
    loadTable();
  });

  // Quick Filter Pills
  document.querySelectorAll('.quick-pill').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.quick-pill').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const qf = btn.dataset.qf;
      state.priority = '';
      state.status = '';
      state.deadline_flag = '';
      if (qf === 'overdue') state.deadline_flag = 'Overdue';
      if (qf === 'duesoon') state.deadline_flag = 'Due Soon';
      if (qf === 'critical') state.priority = 'Critical';
      if (qf === 'completed') state.status = 'Completed';
      priorityEl.value = state.priority;
      statusEl.value = state.status;
      flagEl.value = state.deadline_flag;
      updateFilterBadge();
      state.page = 1;
      loadTable();
    });
  });

  let searchTimer = null;
  const onSearchInput = (val) => {
    if (searchEl && searchEl.value !== val) searchEl.value = val;
    if (searchMobileEl && searchMobileEl.value !== val) searchMobileEl.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.search = val.trim();
      state.page = 1;
      loadTable();
    }, 220);
  };
  searchEl?.addEventListener('input', () => onSearchInput(searchEl.value));
  searchMobileEl?.addEventListener('input', () => onSearchInput(searchMobileEl.value));

  [[limitEl, 'limit'], [areaEl, 'business_area'], [priorityEl, 'priority'], [statusEl, 'status'], [flagEl, 'deadline_flag']].forEach(([el, key]) => {
    el.addEventListener('change', () => {
      state[key] = el.value;
      state.page = 1;
      updateFilterBadge();
      loadTable();
    });
  });

  document.getElementById('reset-filters-btn').addEventListener('click', () => {
    state.search = '';
    state.business_area = '';
    state.priority = '';
    state.status = '';
    state.deadline_flag = '';
    state.sort = 'id';
    state.dir = 'asc';
    state.page = 1;
    searchEl.value = '';
    if (searchMobileEl) searchMobileEl.value = '';
    areaEl.value = '';
    priorityEl.value = '';
    statusEl.value = '';
    flagEl.value = '';
    updateFilterBadge();
    document.querySelectorAll('.quick-pill').forEach((b) => b.classList.toggle('active', b.dataset.qf === 'all'));
    window.history.replaceState({}, '', window.location.pathname);
    loadTable();
  });

  document.querySelectorAll('th.sortable').forEach((th) => {
    th.addEventListener('click', () => {
      const col = th.dataset.sort;
      state.dir = (state.sort === col && state.dir === 'asc') ? 'desc' : 'asc';
      state.sort = col;
      document.querySelectorAll('th.sortable').forEach((h) => h.classList.remove('sort-active'));
      th.classList.add('sort-active');
      loadTable();
    });
  });

  paginationEl.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-page]');
    if (!btn || btn.disabled) return;
    state.page = parseInt(btn.dataset.page, 10);
    loadTable();
  });

  const handleQuickStatusChange = async (e) => {
    const sel = e.target.closest('select[data-quick-status]');
    if (!sel) return;
    const id = sel.dataset.quickStatus;
    try {
      await OPCOM.api(`actions.php?id=${id}`, { method: 'PUT', body: { status: sel.value } });
      OPCOM.toast('Status updated!', 'success');
      loadTable();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
      loadTable();
    }
  };
  tbody.addEventListener('change', handleQuickStatusChange);
  mobileCards?.addEventListener('change', handleQuickStatusChange);

  // Slide-Over Edit Drawer Setup (Comboboxes + Animated Dropdowns + Flatpickr)
  const editModal = document.getElementById('edit-modal');
  const editForm = document.getElementById('edit-action-form');
  const editDeadline = document.getElementById('edit-deadline');
  const editPriority = document.getElementById('edit-priority');
  const editStatus = document.getElementById('edit-status');
  const modalFlagPreview = document.getElementById('modal-flag-preview');
  const modalProgressPreview = document.getElementById('modal-progress-preview');

  const suggestions = window.OPCOM_SUGGESTIONS || {};
  const isAdmin = (document.body.dataset.userRole || 'user') === 'admin';
  const myUserId = document.body.dataset.userId || '';
  const editOwnerSel = document.getElementById('edit-owner-id');
  OPCOM.initCombobox(document.getElementById('edit-business-area'), suggestions.business_areas || []);
  let drawerOwnerDd = null;
  if (isAdmin && editOwnerSel && editOwnerSel.tagName === 'SELECT') {
    drawerOwnerDd = OPCOM.initCustomDropdown(editOwnerSel, {});
  }
  const drawerPrDd = OPCOM.initCustomDropdown(editPriority, {
    'Critical': '#DC2626', 'High': '#1D4ED8', 'Medium': '#0891B2', 'Low': '#64748B'
  });
  const drawerStDd = OPCOM.initCustomDropdown(editStatus, {
    'Started': '#64748B', 'In Progress': '#1D4ED8', 'For Follow-up': '#D97706', 'Completed': '#059669', 'Delayed': '#EA580C'
  });

  function updateModalPreviews() {
    modalFlagPreview.innerHTML = OPCOM.flagBadge(OPCOM.computeClientFlag(editDeadline.value, editStatus.value));
    modalProgressPreview.innerHTML = OPCOM.progressBar(OPCOM.computeClientProgress(editStatus.value));
  }

  editDeadline.addEventListener('change', updateModalPreviews);
  editStatus.addEventListener('change', updateModalPreviews);

  function openEditModal(item) {
    document.getElementById('modal-action-code').textContent = item.action_code;
    document.getElementById('edit-id').value = item.id;
    document.getElementById('edit-business-area').value = item.business_area || '';
    if (isAdmin && editOwnerSel && editOwnerSel.tagName === 'SELECT') {
      let val = item.accountable_user_id ? String(item.accountable_user_id) : '';
      if (!val && item.accountable_person) {
        const matched = (suggestions.users || []).find((u) => u.full_name === item.accountable_person);
        if (matched) val = String(matched.id);
      }
      editOwnerSel.value = val;
      drawerOwnerDd?.sync();
    } else if (editOwnerSel) {
      editOwnerSel.value = myUserId;
    }
    document.getElementById('edit-deliverable').value = item.deliverable || '';
    document.getElementById('edit-actions').value = item.actions_to_take || '';
    document.getElementById('edit-results').value = item.expected_results || '';

    OPCOM.initDatePickers(editModal);
    if (editDeadline._flatpickr) {
      if (item.deadline) editDeadline._flatpickr.setDate(item.deadline, false);
      else editDeadline._flatpickr.clear();
    } else {
      editDeadline.value = item.deadline || '';
    }

    editPriority.value = item.priority || '';
    editStatus.value = item.status || '';
    drawerPrDd?.sync();
    drawerStDd?.sync();
    updateModalPreviews();

    editModal.classList.remove('hidden');
    editModal.classList.add('flex');
  }

  function closeEditModal() {
    editModal.classList.add('hidden');
    editModal.classList.remove('flex');
  }

  document.getElementById('close-edit-modal').addEventListener('click', closeEditModal);
  document.getElementById('cancel-edit-modal').addEventListener('click', closeEditModal);
  editModal.addEventListener('click', (e) => { if (e.target === editModal) closeEditModal(); });

  editForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(editForm).entries());
    const btn = document.getElementById('save-edit-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';
    try {
      await OPCOM.api(`actions.php?id=${body.id}`, { method: 'PUT', body });
      OPCOM.toast('Action item updated.', 'success');
      closeEditModal();
      loadTable();
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Save Updates';
    }
  });

  // Delete Modal
  const delModal = document.getElementById('delete-confirm-modal');
  function closeDelModal() {
    delModal.classList.add('hidden');
    delModal.classList.remove('flex');
    deleteTargetId = null;
  }
  document.getElementById('cancel-del-modal').addEventListener('click', closeDelModal);
  delModal.addEventListener('click', (e) => { if (e.target === delModal) closeDelModal(); });

  document.getElementById('confirm-del-btn').addEventListener('click', async () => {
    if (!deleteTargetId) return;
    const idToDelete = deleteTargetId;
    try {
      const res = await OPCOM.api(`actions.php?id=${idToDelete}`, { method: 'DELETE' });
      closeDelModal();
      loadTable();
      OPCOM.toast(res.message, 'info', {
        label: 'Undo',
        onClick: async () => {
          try {
            await OPCOM.api('trash.php?action=restore', { method: 'POST', body: { id: idToDelete } });
            OPCOM.toast('Action item restored!', 'success');
            loadTable();
          } catch (err) {
            OPCOM.toast(err.message, 'error');
          }
        },
      });
    } catch (err) {
      OPCOM.toast(err.message, 'error');
    }
  });

  const handleEditOrDeleteClick = (e) => {
    const editBtn = e.target.closest('[data-edit-id]');
    if (editBtn) {
      const item = currentItems.find((i) => String(i.id) === editBtn.dataset.editId);
      if (item) openEditModal(item);
      return;
    }
    const delBtn = e.target.closest('[data-delete-id]');
    if (delBtn) {
      const item = currentItems.find((i) => String(i.id) === delBtn.dataset.deleteId);
      if (item) {
        deleteTargetId = item.id;
        document.getElementById('del-code-label').textContent = item.action_code;
        document.getElementById('del-title-label').textContent = item.deliverable;
        delModal.classList.remove('hidden');
        delModal.classList.add('flex');
      }
    }
  };

  tbody.addEventListener('click', handleEditOrDeleteClick);
  mobileCards?.addEventListener('click', handleEditOrDeleteClick);
  boardWrap.addEventListener('click', handleEditOrDeleteClick);

  loadTable();
});
